<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $table = 'wallets';

    protected $fillable = [
        'tai_khoan_id',
        'balance',
        'pin_hash',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'tai_khoan_id' => 'integer',
            'balance' => 'integer',
            'is_locked' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'wallet_id');
    }

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }
}
