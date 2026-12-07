<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WishlistItem;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class WishlistController extends Controller
{
    /**
     * Hiển thị danh sách sản phẩm yêu thích (từ DB nếu đã đăng nhập, hoặc session cho khách).
     */
    public function index(PromotionPricingService $pricing): View
    {
        $products = collect();

        if (Auth::check() && Schema::hasTable('yeu_thichs')) {
            $productIds = WishlistItem::query()
                ->where('tai_khoan_id', Auth::id())
                ->orderByDesc('ngay_them')
                ->orderByDesc('id')
                ->pluck('san_pham_id')
                ->all();

            if ($productIds !== []) {
                $products = Product::query()
                    ->where('trang_thai', true)
                    ->whereIn('id', $productIds)
                    ->get()
                    ->sortBy(fn (Product $product) => array_search($product->id, $productIds, true))
                    ->values();
            }
        } else {
            $sessionIds = array_values(array_unique(array_filter(
                array_map('intval', (array) Session::get('storefront_wishlist', [])),
                fn (int $id): bool => $id > 0
            )));

            if ($sessionIds !== []) {
                $products = Product::query()
                    ->where('trang_thai', true)
                    ->whereIn('id', $sessionIds)
                    ->get()
                    ->sortBy(fn (Product $product) => array_search($product->id, $sessionIds, true))
                    ->values();
            }
        }

        return view('client.wishlist', [
            'products' => $products,
            'quotes' => $pricing->quotes($products),
        ]);
    }

    /**
     * Thêm hoặc bỏ một sản phẩm khỏi danh sách yêu thích.
     */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->trang_thai, 404);

        $added = false;

        if (Auth::check() && Schema::hasTable('yeu_thichs')) {
            $existing = WishlistItem::query()
                ->where('tai_khoan_id', Auth::id())
                ->where('san_pham_id', $product->id)
                ->first();

            if ($existing) {
                $existing->delete();
                $added = false;
            } else {
                WishlistItem::create([
                    'tai_khoan_id' => Auth::id(),
                    'san_pham_id' => $product->id,
                    'ngay_them' => now(),
                ]);
                $added = true;
            }
        } else {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) Session::get('storefront_wishlist', [])),
                fn (int $id): bool => $id > 0
            )));

            if (in_array($product->id, $ids, true)) {
                $ids = array_values(array_diff($ids, [$product->id]));
                $added = false;
            } else {
                array_unshift($ids, $product->id);
                $added = true;
            }

            Session::put('storefront_wishlist', $ids);
        }

        $message = $added
            ? 'Đã thêm '.$product->ten_san_pham.' vào danh sách yêu thích.'
            : 'Đã bỏ '.$product->ten_san_pham.' khỏi danh sách yêu thích.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'added' => $added,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
