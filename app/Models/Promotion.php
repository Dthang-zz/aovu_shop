<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'ten_chuong_trinh',
        'loai_giam',
        'phan_tram_giam',
        'so_tien_giam',
        'ngay_bat_dau',
        'ngay_ket_thuc',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'phan_tram_giam' => 'decimal:2',
            'so_tien_giam' => 'integer',
            'ngay_bat_dau' => 'datetime',
            'ngay_ket_thuc' => 'datetime',
            'trang_thai' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function discountTypes(): array
    {
        return [
            self::TYPE_PERCENT => 'Giảm theo phần trăm (%)',
            self::TYPE_FIXED => 'Giảm số tiền cố định (đ)',
        ];
    }

    public function isFixedDiscount(): bool
    {
        return $this->loai_giam === self::TYPE_FIXED;
    }

    public function formattedDiscount(): string
    {
        if ($this->isFixedDiscount()) {
            return number_format((int) $this->so_tien_giam, 0, ',', '.').' đ';
        }

        return rtrim(rtrim(number_format((float) $this->phan_tram_giam, 2, ',', '.'), '0'), ',').'%';
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_products', 'promotion_id', 'product_id');
    }
}
