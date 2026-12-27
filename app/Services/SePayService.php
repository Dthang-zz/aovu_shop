<?php

namespace App\Services;

use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SePayService
{
    public function isConfigured(): bool
    {
        return (filled(config('services.sepay.api_key')) || filled(config('services.sepay.webhook_secret')))
            && filled(config('services.sepay.bank_bin'))
            && filled(config('services.sepay.bank_account'));
    }

    public function createIntent(int $accountId, int $amount, string $purpose, ?string $orderCode = null): object
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages(['payment' => 'SePay chưa được cấu hình. Vui lòng liên hệ cửa hàng.']);
        }
        $maximum = $purpose === 'wallet_topup' ? 50000000 : 999999999;
        if ($amount < 10000 || $amount > $maximum) {
            throw ValidationException::withMessages(['amount' => 'Số tiền giao dịch phải từ 10.000₫ đến 50.000.000₫.']);
        }

        $reference = 'AOVU'.Str::upper(Str::random(10));
        DB::table('sepay_payment_intents')->insert([
            'reference_code' => $reference,
            'purpose' => $purpose,
            'tai_khoan_id' => $accountId,
            'order_code' => $orderCode,
            'amount' => $amount,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('sepay_payment_intents')->where('reference_code', $reference)->firstOrFail();
    }

    public function qrUrl(object $intent): string
    {
        return 'https://img.vietqr.io/image/'.rawurlencode((string) config('services.sepay.bank_bin')).'-'.rawurlencode((string) config('services.sepay.bank_account')).'-compact2.png?'.http_build_query([
            'amount' => (int) $intent->amount,
            'addInfo' => (string) $intent->reference_code,
            'accountName' => (string) config('services.sepay.bank_account_name'),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function handleWebhook(array $payload): array
    {
        $transactionId = filter_var($payload['id'] ?? null, FILTER_VALIDATE_INT);
        $amount = filter_var($payload['transferAmount'] ?? null, FILTER_VALIDATE_INT);
        $content = strtoupper(trim((string) ($payload['code'] ?? '').' '.(string) ($payload['content'] ?? '')));
        $direction = strtolower((string) ($payload['transferType'] ?? ''));
        $accountNumber = preg_replace('/\s+/', '', (string) ($payload['accountNumber'] ?? ''));
        $configuredAccount = preg_replace('/\s+/', '', (string) config('services.sepay.bank_account'));

        if (! $transactionId || $amount === false || $amount <= 0 || $direction !== 'in') {
            return ['success' => true, 'ignored' => true];
        }
        if ($configuredAccount !== '' && ! hash_equals($configuredAccount, $accountNumber)) {
            Log::warning('SePay webhook account mismatch.', ['account' => $accountNumber]);

            return ['success' => true, 'ignored' => true];
        }

        return DB::transaction(function () use ($payload, $transactionId, $amount, $content): array {
            if (DB::table('sepay_payment_intents')->where('sepay_transaction_id', $transactionId)->exists()) {
                return ['success' => true, 'duplicate' => true];
            }

            $intent = DB::table('sepay_payment_intents')
                ->where('status', 'pending')
                ->whereRaw("? LIKE CONCAT('%', UPPER(reference_code), '%')", [$content])
                ->lockForUpdate()->first();
            if (! $intent || (int) $intent->amount !== (int) $amount) {
                Log::warning('SePay transaction did not match a pending AOVU payment.', ['transaction_id' => $transactionId, 'amount' => $amount]);

                return ['success' => true, 'unmatched' => true];
            }

            $order = null;
            if ($intent->purpose === 'order' && $intent->order_code) {
                $order = DB::table('don_hangs')->where('ma_don_hang', $intent->order_code)->lockForUpdate()->first();
                if (! $order || (int) round((float) $order->tong_tien) !== (int) $intent->amount || (int) $order->trang_thai_thanh_toan !== 0) {
                    Log::warning('SePay order payment no longer matches its pending order.', ['order_code' => $intent->order_code]);

                    return ['success' => true, 'unmatched' => true];
                }
            }

            DB::table('sepay_payment_intents')->where('id', $intent->id)->update([
                'status' => 'paid',
                'sepay_transaction_id' => $transactionId,
                'bank_reference' => (string) ($payload['referenceCode'] ?? ''),
                'webhook_payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

            if ($intent->purpose === 'wallet_topup') {
                app(WalletService::class)->credit(
                    (int) $intent->tai_khoan_id,
                    (int) $intent->amount,
                    WalletTransaction::TYPE_TOPUP,
                    'Nạp Ví AOVU qua SePay ('.$intent->reference_code.')',
                    null,
                    'SP-'.$transactionId
                );
            } elseif ($intent->purpose === 'order' && $order) {
                $updates = ['trang_thai_thanh_toan' => 1];
                if (Schema::hasColumn('don_hangs', 'cong_thanh_toan')) {
                    $updates['cong_thanh_toan'] = 'SEPAY';
                }
                if (Schema::hasColumn('don_hangs', 'ma_giao_dich_thanh_toan')) {
                    $updates['ma_giao_dich_thanh_toan'] = (string) $transactionId;
                }
                if (Schema::hasColumn('don_hangs', 'ngay_thanh_toan')) {
                    $updates['ngay_thanh_toan'] = now();
                }
                DB::table('don_hangs')->where('id', $order->id)->update($updates);
            }

            return ['success' => true, 'matched' => true];
        });
    }
}
