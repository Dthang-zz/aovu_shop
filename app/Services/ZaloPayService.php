<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ZaloPayService
{
    public function isConfigured(): bool
    {
        return $this->appId() !== ''
            && $this->key1() !== ''
            && $this->key2() !== ''
            && $this->endpoint() !== '';
    }

    /**
     * Gọi API ZaloPay v2 Sandbox để khởi tạo đơn thanh toán và trả về order_url.
     */
    public function createPaymentUrl(
        string $orderCode,
        int $amountVnd,
        string $appUser = 'aovu_customer',
        ?string $description = null
    ): string {
        $orderCode = trim($orderCode);
        if ($orderCode === '') {
            throw new InvalidArgumentException('Thiếu mã đơn hàng khi tạo giao dịch ZaloPay.');
        }

        if ($amountVnd < 1000) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Số tiền thanh toán qua ZaloPay phải từ 1.000₫ trở lên.',
            ]);
        }

        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Cổng thanh toán ZaloPay Sandbox chưa được cấu hình.',
            ]);
        }

        $appTime = (int) round(microtime(true) * 1000);
        $appTransId = now()->format('ymd').'_'.$orderCode;
        $embedData = json_encode([
            'redirecturl' => $this->resolveRedirectUrl(),
            'order_code' => $orderCode,
        ], JSON_UNESCAPED_UNICODE) ?: '{}';
        $items = '[]';
        $desc = $description !== null && trim($description) !== ''
            ? trim($description)
            : 'AOVU Shop - Thanh toan don hang '.$orderCode;

        $macInput = $this->appId()
            .'|'.$appTransId
            .'|'.$appUser
            .'|'.$amountVnd
            .'|'.$appTime
            .'|'.$embedData
            .'|'.$items;

        $mac = hash_hmac('sha256', $macInput, $this->key1());

        $payload = [
            'app_id' => (int) $this->appId(),
            'app_user' => $appUser,
            'app_time' => $appTime,
            'amount' => $amountVnd,
            'app_trans_id' => $appTransId,
            'embed_data' => $embedData,
            'item' => $items,
            'description' => $desc,
            'bank_code' => '',
            'callback_url' => $this->resolveCallbackUrl(),
            'mac' => $mac,
        ];

        $response = Http::timeout($this->timeoutSeconds())
            ->asForm()
            ->acceptJson()
            ->post($this->endpoint(), $payload);

        $body = $response->json();
        if (! $response->successful() || ! is_array($body) || (int) ($body['return_code'] ?? -1) !== 1 || empty($body['order_url'])) {
            $message = is_array($body) && ! empty($body['return_message'])
                ? (string) $body['return_message']
                : 'Không thể khởi tạo phiên thanh toán ZaloPay Sandbox.';

            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'ZaloPay Sandbox: '.$message,
            ]);
        }

        return (string) $body['order_url'];
    }

    /**
     * Xác thực Server-to-Server Callback (POST) từ ZaloPay bằng key2.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     is_valid_signature: bool,
     *     is_success: bool,
     *     order_code: string,
     *     amount: ?int,
     *     transaction_no: ?string
     * }
     */
    public function verifyCallback(array $payload): array
    {
        $dataStr = (string) ($payload['data'] ?? '');
        $providedMac = trim((string) ($payload['mac'] ?? ''));

        $isValidSignature = false;
        if ($dataStr !== '' && $providedMac !== '' && $this->key2() !== '') {
            $expectedMac = hash_hmac('sha256', $dataStr, $this->key2());
            $isValidSignature = hash_equals(
                Str::lower($expectedMac),
                Str::lower($providedMac)
            );
        }

        $decoded = json_decode($dataStr, true);
        if (! is_array($decoded)) {
            $decoded = [];
        }

        $orderCode = $this->extractOrderCode(
            (string) ($decoded['app_trans_id'] ?? ''),
            (string) ($decoded['embed_data'] ?? '')
        );

        $amount = isset($decoded['amount']) && is_numeric($decoded['amount'])
            ? (int) $decoded['amount']
            : null;

        $zpTransId = isset($decoded['zp_trans_id']) && trim((string) $decoded['zp_trans_id']) !== ''
            ? trim((string) $decoded['zp_trans_id'])
            : null;

        return [
            'is_valid_signature' => $isValidSignature,
            'is_success' => $isValidSignature && $orderCode !== '',
            'order_code' => $orderCode,
            'amount' => $amount,
            'transaction_no' => $zpTransId,
        ];
    }

    /**
     * Xác thực Redirect URL (GET) từ ZaloPay bằng checksum HMAC-SHA256(key2).
     *
     * @param  array<string, mixed>  $query
     * @return array{
     *     is_valid_signature: bool,
     *     is_success: bool,
     *     order_code: string,
     *     amount: ?int,
     *     status: string,
     *     transaction_no: ?string
     * }
     */
    public function verifyReturn(array $query): array
    {
        $providedChecksum = trim((string) ($query['checksum'] ?? ''));
        $isValidSignature = false;

        if ($providedChecksum !== '' && $this->key2() !== '') {
            $expectedChecksum = $this->generateReturnChecksum($query);
            $isValidSignature = hash_equals(
                Str::lower($expectedChecksum),
                Str::lower($providedChecksum)
            );
        }

        $appTransId = trim((string) ($query['apptransid'] ?? ''));
        $orderCode = $this->extractOrderCode($appTransId, '');
        $rawAmount = trim((string) ($query['amount'] ?? ''));
        $amount = ($rawAmount !== '' && ctype_digit($rawAmount)) ? (int) $rawAmount : null;
        $status = trim((string) ($query['status'] ?? ''));

        return [
            'is_valid_signature' => $isValidSignature,
            'is_success' => $isValidSignature && $status === '1',
            'order_code' => $orderCode,
            'amount' => $amount,
            'status' => $status,
            'transaction_no' => $appTransId !== '' ? $appTransId : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function generateReturnChecksum(array $query): string
    {
        $checksumInput = (string) ($query['appid'] ?? $this->appId())
            .'|'.(string) ($query['apptransid'] ?? '')
            .'|'.(string) ($query['pmcid'] ?? '')
            .'|'.(string) ($query['bankcode'] ?? '')
            .'|'.(string) ($query['amount'] ?? '')
            .'|'.(string) ($query['discountamount'] ?? '')
            .'|'.(string) ($query['status'] ?? '');

        return hash_hmac('sha256', $checksumInput, $this->key2());
    }

    public function extractOrderCode(string $appTransId, string $embedDataRaw = ''): string
    {
        if ($embedDataRaw !== '') {
            $embed = json_decode($embedDataRaw, true);
            if (is_array($embed) && ! empty($embed['order_code'])) {
                return trim((string) $embed['order_code']);
            }
        }

        if (str_contains($appTransId, '_')) {
            [, $orderCode] = explode('_', $appTransId, 2);

            return trim($orderCode);
        }

        return trim($appTransId);
    }

    public function resolveCallbackUrl(): string
    {
        $configured = trim((string) config('services.zalopay.callback_url', ''));

        if ($configured !== '' && Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        if ($configured !== '' && Str::startsWith($configured, '/')) {
            return url($configured);
        }

        return route('shop.checkout.zalopay.callback');
    }

    public function resolveRedirectUrl(): string
    {
        $configured = trim((string) config('services.zalopay.redirect_url', ''));

        if ($configured !== '' && Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        if ($configured !== '' && Str::startsWith($configured, '/')) {
            return url($configured);
        }

        return route('shop.checkout.zalopay.return');
    }

    private function appId(): string
    {
        return trim((string) config('services.zalopay.app_id', ''));
    }

    private function key1(): string
    {
        return trim((string) config('services.zalopay.key1', ''));
    }

    private function key2(): string
    {
        return trim((string) config('services.zalopay.key2', ''));
    }

    private function endpoint(): string
    {
        return trim((string) config('services.zalopay.endpoint', ''));
    }

    private function timeoutSeconds(): int
    {
        return max(3, (int) config('services.zalopay.timeout', 15));
    }
}
