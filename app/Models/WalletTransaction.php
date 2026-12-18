<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    public const TYPE_TOPUP = 'topup';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_REFUND = 'refund';

    public const TYPE_WITHDRAW = 'withdraw';

    protected $table = 'wallet_transactions';

    protected $fillable = [
        'wallet_id',
        'tai_khoan_id',
        'type',
        'amount',
        'balance_after',
        'reference_code',
        'don_hang_id',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'wallet_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'amount' => 'integer',
            'balance_after' => 'integer',
            'don_hang_id' => 'integer',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function isCredit(): bool
    {
        return in_array($this->type, [self::TYPE_TOPUP, self::TYPE_REFUND], true);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_TOPUP => 'Nạp tiền vào ví',
            self::TYPE_PAYMENT => 'Thanh toán đơn hàng',
            self::TYPE_REFUND => 'Hoàn tiền vào ví',
            self::TYPE_WITHDRAW => 'Rút tiền khỏi ví',
            default => 'Giao dịch ví',
        };
    }
}
