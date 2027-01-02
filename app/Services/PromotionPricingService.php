<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PromotionPricingService
{
    /**
     * @param  Collection<int, Product>  $products
     * @param  array<int, int>  $basePrices
     * @return array<int, array{original_price: int, discount_amount: int, sale_price: int, discount_percent: float, promotion: object|null}>
     */
    public function quotes(Collection $products, array $basePrices = []): array
    {
        if ($products->isEmpty()) {
            return [];
        }

        $resolvedBasePrices = [];
        foreach ($products as $product) {
            $productId = (int) $product->getKey();
            $resolvedBasePrices[$productId] = max(
                0,
                (int) ($basePrices[$productId] ?? $product->defaultBasePrice())
            );
        }

        $promotions = $this->promotionsFor($products, $resolvedBasePrices);
        $quotes = [];
        foreach ($products as $product) {
            $productId = (int) $product->getKey();
            $quotes[$productId] = $this->effectiveQuote(
                $product,
                $promotions[$productId] ?? null,
                null,
                $resolvedBasePrices[$productId]
            );
        }

        return $quotes;
    }

    /**
     * Tính giá thống nhất cho sản phẩm/biến thể: kết hợp giá gốc (hoặc giá biến thể), khuyến mãi chiến dịch và giá khuyến mãi trực tiếp.
     *
     * @return array{original_price: int, discount_amount: int, sale_price: int, discount_percent: float, promotion: object|null}
     */
    public function effectiveQuote(
        Product $product,
        ?object $promotion = null,
        ?ProductVariant $variant = null,
        ?int $overrideBasePrice = null
    ): array {
        if ($overrideBasePrice !== null) {
            $originalPrice = max(0, $overrideBasePrice);
        } elseif ($variant !== null && $variant->price !== null) {
            $originalPrice = max(0, (int) $variant->price);
        } else {
            $originalPrice = $product->defaultBasePrice();
        }

        $quote = $this->price($originalPrice, $promotion);

        $directSale = (int) ($product->gia_khuyen_mai ?? 0);
        $matchesProductBase = $variant === null
            || $variant->price === null
            || (int) $variant->price === (int) ($product->gia_san_pham ?? 0);

        if ($matchesProductBase && $directSale > 0 && $directSale < $quote['sale_price'] && $directSale < $originalPrice) {
            $discountAmount = $originalPrice - $directSale;
            $quote['sale_price'] = $directSale;
            $quote['discount_amount'] = $discountAmount;
            $quote['discount_percent'] = $originalPrice > 0
                ? round(($discountAmount / $originalPrice) * 100, 1)
                : 0.0;
        }

        return $quote;
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<int, int>  $basePrices
     * @return array<int, object>
     */
    public function promotionsFor(Collection $products, array $basePrices = []): array
    {
        if ($products->isEmpty()) {
            return [];
        }

        $productsById = $products->keyBy(fn (Product $product): int => (int) $product->getKey());
        $productIds = $productsById->keys()->all();

        $hasDiscountType = Schema::hasColumn('promotions', 'loai_giam');
        $hasFixedAmount = Schema::hasColumn('promotions', 'so_tien_giam');

        $columns = [
            'promotion_products.product_id',
            'promotions.id',
            'promotions.ten_chuong_trinh',
            'promotions.phan_tram_giam',
        ];
        if ($hasDiscountType) {
            $columns[] = 'promotions.loai_giam';
        }
        if ($hasFixedAmount) {
            $columns[] = 'promotions.so_tien_giam';
        }

        $rows = DB::table('promotions')
            ->join('promotion_products', 'promotion_products.promotion_id', '=', 'promotions.id')
            ->whereIn('promotion_products.product_id', $productIds)
            ->where('promotions.trang_thai', true)
            ->where('promotions.ngay_bat_dau', '<=', now())
            ->where('promotions.ngay_ket_thuc', '>=', now())
            ->orderBy('promotion_products.product_id')
            ->orderBy('promotions.id')
            ->get($columns);

        $bestByProduct = [];
        $bestDiscountByProduct = [];

        foreach ($rows as $row) {
            $productId = (int) $row->product_id;
            $product = $productsById->get($productId);
            $originalPrice = max(0, (int) ($basePrices[$productId] ?? $product?->gia_san_pham ?? 0));
            $quote = $this->price($originalPrice, $row);
            $discount = $quote['discount_amount'];

            if (! isset($bestByProduct[$productId]) || $discount > $bestDiscountByProduct[$productId]) {
                $bestByProduct[$productId] = $row;
                $bestDiscountByProduct[$productId] = $discount;
            }
        }

        return $bestByProduct;
    }

    /**
     * @return array{original_price: int, discount_amount: int, sale_price: int, discount_percent: float, promotion: object|null}
     */
    public function price(int $originalPrice, ?object $promotion): array
    {
        $originalPrice = max(0, $originalPrice);

        if ($promotion === null) {
            return [
                'original_price' => $originalPrice,
                'discount_amount' => 0,
                'sale_price' => $originalPrice,
                'discount_percent' => 0.0,
                'promotion' => null,
            ];
        }

        $discountType = $promotion->loai_giam ?? Promotion::TYPE_PERCENT;
        if ($discountType === Promotion::TYPE_FIXED) {
            $rawFixed = max(0, (int) round((float) ($promotion->so_tien_giam ?? 0)));
            $discountAmount = min($originalPrice, $rawFixed);
            $discountPercent = $originalPrice > 0
                ? round(($discountAmount / $originalPrice) * 100, 2)
                : 0.0;
        } else {
            $discountPercent = max(0.0, (float) $promotion->phan_tram_giam);
            $discountAmount = min($originalPrice, (int) round($originalPrice * $discountPercent / 100));
        }

        return [
            'original_price' => $originalPrice,
            'discount_amount' => $discountAmount,
            'sale_price' => max(0, $originalPrice - $discountAmount),
            'discount_percent' => $discountPercent,
            'promotion' => $promotion,
        ];
    }
}
