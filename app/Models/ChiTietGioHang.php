<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietGioHang extends Model
{
    protected $table = 'chi_tiet_gio_hangs';

    protected $fillable = [
        'gio_hang_id',
        'san_pham_id',
        'product_variant_id',
        'so_luong',
        'is_selected',
    ];

    protected $attributes = [
        'is_selected' => true,
    ];

    protected function casts(): array
    {
        return [
            'gio_hang_id' => 'integer',
            'san_pham_id' => 'integer',
            'product_variant_id' => 'integer',
            'so_luong' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $detail): void {
            if ($detail->san_pham_id === null && $detail->product_variant_id !== null) {
                $detail->san_pham_id = ProductVariant::query()
                    ->whereKey($detail->product_variant_id)
                    ->value('product_id');
            }
        });
    }

    public function gioHang(): BelongsTo
    {
        return $this->belongsTo(GioHang::class, 'gio_hang_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'san_pham_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
