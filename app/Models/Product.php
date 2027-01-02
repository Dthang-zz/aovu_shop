<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'san_phams';

    public $timestamps = false;

    protected $fillable = [
        'ma_san_pham',
        'ten_san_pham',
        'gia_san_pham',
        'gia_khuyen_mai',
        'so_luong_ton',
        'hinh_anh',
        'mo_ta',
        'chat_lieu',
        'huong_dan_su_dung',
        'noi_bat',
        'ngay_nhap',
        'danh_muc_id',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'gia_san_pham' => 'integer',
            'gia_khuyen_mai' => 'integer',
            'so_luong_ton' => 'integer',
            'noi_bat' => 'boolean',
            'ngay_nhap' => 'datetime',
            'danh_muc_id' => 'integer',
            'trang_thai' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'danh_muc_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'san_pham_id')->orderBy('thu_tu');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id')->orderBy('id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_products', 'product_id', 'promotion_id');
    }

    public static function resolveMediaUrl(?string $path, string $fallback = 'images/placeholder-product.svg'): string
    {
        $trimmed = trim((string) $path);
        if ($trimmed === '') {
            return asset($fallback);
        }

        if (\Illuminate\Support\Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        $normalized = ltrim($trimmed, '/');
        if (\Illuminate\Support\Str::startsWith($normalized, 'storage/')) {
            $normalized = substr($normalized, 8);
        }

        if ($normalized !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($normalized)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($normalized);
        }

        return asset($fallback);
    }

    /**
     * Giá gốc chuẩn của sản phẩm (ưu tiên giá biến thể mặc định nếu có).
     */
    public function defaultBasePrice(): int
    {
        $base = max(0, (int) ($this->gia_san_pham ?? 0));

        $activeVariants = $this->relationLoaded('variants')
            ? $this->variants->where('status', 'active')->sortBy('id')
            : $this->variants()->where('status', 'active')->orderBy('id')->get();

        $firstWithPrice = $activeVariants->first(
            fn (ProductVariant $variant): bool => $variant->price !== null && (int) $variant->price > 0
        );

        if ($firstWithPrice !== null) {
            return (int) $firstWithPrice->price;
        }

        return $base;
    }

    /**
     * Đồng bộ lại cột da_ban cho các sản phẩm thuộc một đơn hàng (loại trừ đơn chờ/hủy, trừ hàng đã duyệt trả).
     */
    public static function syncSoldCountsForOrder(int $orderId): void
    {
        if (
            ! \Illuminate\Support\Facades\Schema::hasTable('san_phams')
            || ! \Illuminate\Support\Facades\Schema::hasColumn('san_phams', 'da_ban')
            || ! \Illuminate\Support\Facades\Schema::hasTable('chi_tiet_don_hangs')
            || ! \Illuminate\Support\Facades\Schema::hasTable('don_hangs')
        ) {
            return;
        }

        $productIds = \Illuminate\Support\Facades\DB::table('chi_tiet_don_hangs')
            ->where('don_hang_id', $orderId)
            ->whereNotNull('san_pham_id')
            ->pluck('san_pham_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        foreach ($productIds as $productId) {
            self::recalculateSoldCount($productId);
        }
    }

    public static function recalculateSoldCount(int $productId): int
    {
        if (
            $productId <= 0
            || ! \Illuminate\Support\Facades\Schema::hasTable('san_phams')
            || ! \Illuminate\Support\Facades\Schema::hasColumn('san_phams', 'da_ban')
            || ! \Illuminate\Support\Facades\Schema::hasTable('chi_tiet_don_hangs')
            || ! \Illuminate\Support\Facades\Schema::hasTable('don_hangs')
        ) {
            return 0;
        }

        $grossSold = (int) \Illuminate\Support\Facades\DB::table('chi_tiet_don_hangs as items')
            ->join('don_hangs as orders', 'orders.id', '=', 'items.don_hang_id')
            ->where('items.san_pham_id', $productId)
            ->where(function ($query): void {
                $query->whereIn('orders.trang_thai_thanh_toan', [
                    Order::PAYMENT_PAID,
                    Order::PAYMENT_PARTIALLY_REFUNDED,
                ])->orWhereIn('orders.trang_thai', [
                    Order::STATUS_COMPLETED,
                    Order::STATUS_PARTIAL_RETURN,
                ]);
            })
            ->where(function ($query): void {
                $query->whereNull('orders.trang_thai')
                    ->orWhereNotIn('orders.trang_thai', [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_RETURNED,
                    ]);
            })
            ->sum('items.so_luong');

        $returnedQty = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('yeu_cau_doi_tras')) {
            $returnedQty = (int) \Illuminate\Support\Facades\DB::table('yeu_cau_doi_tras as returns')
                ->join('chi_tiet_don_hangs as items', 'items.id', '=', 'returns.chi_tiet_don_hang_id')
                ->join('don_hangs as orders', 'orders.id', '=', 'returns.don_hang_id')
                ->where('items.san_pham_id', $productId)
                ->where('returns.loai_yeu_cau', ReturnRequest::TYPE_RETURN)
                ->whereIn('returns.trang_thai', [
                    ReturnRequest::STATUS_APPROVED,
                    ReturnRequest::STATUS_AWAITING_RETURN,
                    ReturnRequest::STATUS_RETURN_RECEIVED,
                    ReturnRequest::STATUS_INSPECTED,
                    ReturnRequest::STATUS_REFUNDED,
                    ReturnRequest::STATUS_COMPLETED,
                ])
                ->where(function ($query): void {
                    $query->whereNull('orders.trang_thai')
                        ->orWhereNotIn('orders.trang_thai', [
                            Order::STATUS_CANCELLED,
                            Order::STATUS_RETURNED,
                        ]);
                })
                ->sum('returns.so_luong');
        }

        $netSold = max(0, $grossSold - $returnedQty);

        \Illuminate\Support\Facades\DB::table('san_phams')
            ->where('id', $productId)
            ->update(['da_ban' => $netSold]);

        return $netSold;
    }
}
