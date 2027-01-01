<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Services\CartService;
use App\Services\SettingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            request()->header('X-Forwarded-Proto') === 'https'
            || str_contains((string) request()->getHost(), 'ngrok')
        ) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFour();

        View::composer('layouts.admin', function ($view): void {
            $pendingOrderCount = Schema::hasTable('don_hangs') && Schema::hasColumn('don_hangs', 'trang_thai')
                ? DB::table('don_hangs')->where('trang_thai', 0)->count()
                : 0;
            $pendingReturnCount = Schema::hasTable('yeu_cau_doi_tras')
                ? ReturnRequest::where('trang_thai', ReturnRequest::STATUS_PENDING)->count()
                : 0;

            $view->with([
                'productCount' => Product::count(),
                'pendingOrderCount' => $pendingOrderCount,
                'pendingReturnCount' => $pendingReturnCount,
                'notificationCount' => $pendingOrderCount + $pendingReturnCount,
            ]);
        });

        View::composer('layouts.client', function ($view): void {
            $navCategories = collect();

            if (Schema::hasTable('danh_mucs')) {
                $hasProducts = Schema::hasTable('san_phams');
                $categoryQuery = Category::query()
                    ->whereNull('danh_muc_cha_id')
                    ->where('trang_thai', true)
                    ->with([
                        'children' => function ($query) use ($hasProducts): void {
                            $query->where('trang_thai', true)->orderBy('ten_danh_muc');
                            if ($hasProducts) {
                                $query->withCount(['products' => fn ($q) => $q->where('trang_thai', true)]);
                            }
                        },
                    ])
                    ->orderBy('ten_danh_muc');

                if ($hasProducts) {
                    $categoryQuery->withCount(['products' => fn ($q) => $q->where('trang_thai', true)]);
                }

                $navCategories = $categoryQuery->get();
            }

            $cart = Session::get('storefront_cart', []);
            $cartItemCount = 0;
            if (is_array($cart)) {
                foreach ($cart as $item) {
                    $qty = filter_var($item['quantity'] ?? 0, FILTER_VALIDATE_INT);
                    if ($qty !== false && $qty > 0) {
                        $cartItemCount += $qty;
                    }
                }
            }

            $wishlistProductIds = [];
            if (Auth::check() && Schema::hasTable('yeu_thichs')) {
                $wishlistProductIds = DB::table('yeu_thichs')
                    ->where('tai_khoan_id', (int) Auth::id())
                    ->pluck('san_pham_id')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            } else {
                $wishlistProductIds = array_values(array_unique(array_filter(
                    array_map('intval', (array) Session::get('storefront_wishlist', [])),
                    fn (int $id): bool => $id > 0
                )));
            }

            $cartCount = app(CartService::class)->count();

            $view->with([
                'navCategories' => $navCategories,
                'cartItemCount' => $cartCount ?: $cartItemCount,
                'cartCount' => $cartCount,
                'wishlistProductIds' => $wishlistProductIds,
                'wishlistCount' => count($wishlistProductIds),
                'storeSettings' => SettingService::storeInfo(),
            ]);
        });

        View::composer('client.contact', function ($view): void {
            $view->with('storeSettings', SettingService::storeInfo());
        });
    }
}
