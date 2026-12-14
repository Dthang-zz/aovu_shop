<?php

namespace App\Services;

use App\Models\UserNotification;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletService
{
    /**
     * Lấy hoặc khởi tạo ví cho tài khoản khách hàng.
     */
    public function getOrCreateWallet(int $accountId): Wallet
    {
        return Wallet::firstOrCreate(
            ['tai_khoan_id' => $accountId],
            ['balance' => 0, 'is_locked' => false]
        );
    }

    /**
     * Kiểm tra phương thức thanh toán có phải Ví AOVU không.
     */
    public function isWalletPaymentMethod(?object $paymentMethod): bool
    {
        if (! $paymentMethod) {
            return false;
        }

        $code = strtoupper(trim((string) ($paymentMethod->ma_phuong_thuc ?? '')));
        if ($code === 'WALLET') {
            return true;
        }

        $name = mb_strtolower(trim((string) ($paymentMethod->ten_phuong_thuc ?? '')));

        return str_contains($name, 'ví aovu') || str_contains($name, 'vi aovu') || str_contains($name, 'ví điện tử');
    }

    /**
     * Cộng tiền vào ví (nạp tiền hoặc hoàn tiền) an toàn với khóa dòng.
     */
    public function credit(
        int $accountId,
        int $amount,
        string $type,
        string $description,
        ?int $orderId = null,
        ?string $referenceCode = null
    ): WalletTransaction {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Số tiền giao dịch phải lớn hơn 0.',
            ]);
        }

        return DB::transaction(function () use ($accountId, $amount, $type, $description, $orderId, $referenceCode): WalletTransaction {
            $wallet = $this->getOrCreateWallet($accountId);
            $lockedWallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $newBalance = (int) $lockedWallet->balance + $amount;
            $lockedWallet->update(['balance' => $newBalance]);

            $transaction = WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'tai_khoan_id' => $accountId,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_code' => $referenceCode ?: 'WL-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4)),
                'don_hang_id' => $orderId,
                'description' => $description,
                'status' => 'completed',
            ]);

            if ($type === WalletTransaction::TYPE_REFUND) {
                UserNotification::notifyAccount(
                    accountId: $accountId,
                    type: 'wallet_refund',
                    title: 'Hoàn tiền +'.number_format($amount, 0, ',', '.').'₫ vào Ví AOVU',
                    message: $description,
                    url: route('wallet.index')
                );
            }

            return $transaction;
        });
    }

    /**
     * Trừ tiền từ ví để thanh toán đơn hàng (kiểm tra khóa ví, PIN nếu có, số dư).
     */
    public function debit(
        int $accountId,
        int $amount,
        string $description,
        ?int $orderId = null,
        ?string $pin = null,
        string $type = WalletTransaction::TYPE_PAYMENT
    ): WalletTransaction {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Số tiền thanh toán không hợp lệ.',
            ]);
        }

        return DB::transaction(function () use ($accountId, $amount, $description, $orderId, $pin, $type): WalletTransaction {
            $wallet = $this->getOrCreateWallet($accountId);
            $lockedWallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ($lockedWallet->is_locked) {
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'Ví AOVU của bạn hiện đang bị khóa. Vui lòng liên hệ bộ phận hỗ trợ.',
                ]);
            }

            if ($lockedWallet->hasPin()) {
                if (empty($pin) || ! Hash::check($pin, (string) $lockedWallet->pin_hash)) {
                    throw ValidationException::withMessages([
                        'wallet_pin' => 'Mã PIN Ví AOVU không chính xác.',
                    ]);
                }
            }

            if ((int) $lockedWallet->balance < $amount) {
                $missing = number_format($amount - (int) $lockedWallet->balance, 0, ',', '.');
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'Số dư Ví AOVU không đủ (còn thiếu '.$missing.'₫). Vui lòng nạp thêm tiền vào ví hoặc chọn phương thức thanh toán khác.',
                ]);
            }

            $newBalance = (int) $lockedWallet->balance - $amount;
            $lockedWallet->update(['balance' => $newBalance]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'tai_khoan_id' => $accountId,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_code' => 'WL-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4)),
                'don_hang_id' => $orderId,
                'description' => $description,
                'status' => 'completed',
            ]);
        });
    }

    /**
     * Hoàn tiền đơn hàng đã thanh toán vào ví (chống hoàn tiền trùng lặp cho cùng 1 đơn).
     */
    public function refundOrderIfEligible(int $accountId, int $orderId, int $amount, string $orderCode, string $reason = ''): ?WalletTransaction
    {
        if ($accountId <= 0 || $amount <= 0 || ! Schema::hasTable('wallets') || ! Schema::hasTable('wallet_transactions')) {
            return null;
        }

        $alreadyRefunded = WalletTransaction::query()
            ->where('tai_khoan_id', $accountId)
            ->where('don_hang_id', $orderId)
            ->where('type', WalletTransaction::TYPE_REFUND)
            ->exists();

        if ($alreadyRefunded) {
            return null;
        }

        $desc = 'Hoàn tiền đơn hàng '.$orderCode.($reason !== '' ? ' ('.$reason.')' : '');

        return $this->credit(
            accountId: $accountId,
            amount: $amount,
            type: WalletTransaction::TYPE_REFUND,
            description: Str::limit($desc, 250, ''),
            orderId: $orderId,
            referenceCode: 'RF-'.$orderCode
        );
    }

    /**
     * Thiết lập hoặc đổi mã PIN 6 số bảo mật ví.
     */
    public function setPin(int $accountId, string $newPin, ?string $currentPin = null): Wallet
    {
        $wallet = $this->getOrCreateWallet($accountId);

        if ($wallet->hasPin()) {
            if (empty($currentPin) || ! Hash::check($currentPin, (string) $wallet->pin_hash)) {
                throw ValidationException::withMessages([
                    'current_pin' => 'Mã PIN hiện tại không chính xác.',
                ]);
            }
        }

        $wallet->update([
            'pin_hash' => Hash::make($newPin),
        ]);

        return $wallet->fresh();
    }
}
