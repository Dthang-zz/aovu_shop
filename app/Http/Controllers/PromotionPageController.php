<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\Voucher;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class PromotionPageController extends Controller
{
    /**
     * Trang hiển thị chương trình khuyến mãi và mã giảm giá đang hoạt động.
     */
    public function index(PromotionPricingService $pricing): View
    {
        $now = now();

        $promotions = Schema::hasTable('promotions')
            ? Promotion::query()
                ->with(['products' => function ($query): void {
                    $query->where('trang_thai', true)->orderByDesc('noi_bat')->orderByDesc('id');
                }])
                ->where('trang_thai', true)
                ->where('ngay_bat_dau', '<=', $now)
                ->where('ngay_ket_thuc', '>=', $now)
                ->orderByDesc('phan_tram_giam')
                ->orderBy('id')
                ->get()
            : collect();

        $promoProducts = $promotions
            ->flatMap(fn (Promotion $promotion) => $promotion->products)
            ->unique('id')
            ->values();

        if ($promoProducts->isEmpty() && Schema::hasTable('san_phams')) {
            $promoProducts = Product::query()
                ->where('trang_thai', true)
                ->whereNotNull('gia_khuyen_mai')
                ->whereColumn('gia_khuyen_mai', '<', 'gia_san_pham')
                ->orderByDesc('noi_bat')
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        $vouchers = Schema::hasTable('vouchers')
            ? Voucher::query()
                ->available()
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('client.promotions', [
            'promotions' => $promotions,
            'promoProducts' => $promoProducts,
            'quotes' => $pricing->quotes($promoProducts),
            'vouchers' => $vouchers,
        ]);
    }
}
