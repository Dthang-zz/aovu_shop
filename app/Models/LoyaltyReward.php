<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyReward extends Model
{
    public const TYPE_VOUCHER = 'voucher';

    public const TYPE_GIFT = 'gift';

    protected $table = 'phan_quas';

    protected $fillable = [
        'ten_qua',
        'mo_ta',
        'loai_qua',
        'diem_can',
        'loai_giam',
        'gia_tri_giam',
        'don_toi_thieu',
        'so_luong',
        'da_doi',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'diem_can' => 'integer',
            'loai_giam' => 'integer',
            'gia_tri_giam' => 'integer',
            'don_toi_thieu' => 'integer',
            'so_luong' => 'integer',
            'da_doi' => 'integer',
            'trang_thai' => 'boolean',
        ];
    }

    public function isAvailable(): bool
    {
        if (! $this->trang_thai) {
            return false;
        }

        return $this->so_luong === null || $this->da_doi < $this->so_luong;
    }

    public function formattedDiscount(): string
    {
        if ($this->loai_giam === Voucher::TYPE_PERCENT) {
            return $this->gia_tri_giam.'%';
        }

        return number_format($this->gia_tri_giam, 0, ',', '.').'₫';
    }
}
