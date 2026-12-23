<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class ProductRecommendationService
{
    public const SESSION_SEARCH_KEY = 'recent_search_keywords';

    public const SESSION_VIEWED_KEY = 'recent_viewed_products';

    /**
     * Lưu lịch sử tìm kiếm của người dùng vào session và CSDL.
     */
    public function recordSearch(Request $request, string $keyword, int $resultsCount): void
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $keyword) ?? '');
        if ($clean === '' || mb_strlen($clean) < 2) {
            return;
        }

        $clean = mb_substr($clean, 0, 120);

        $sessionKeywords = collect((array) Session::get(self::SESSION_SEARCH_KEY, []))
            ->filter(fn ($item): bool => is_string($item) && trim($item) !== '')
            ->reject(fn (string $item): bool => mb_strtolower($item) === mb_strtolower($clean))
            ->prepend($clean)
            ->take(8)
            ->values()
            ->all();

        Session::put(self::SESSION_SEARCH_KEY, $sessionKeywords);

        if (Schema::hasTable('search_histories')) {
            DB::table('search_histories')->insert([
                'tai_khoan_id' => Auth::id(),
                'session_id' => $request->session()->getId(),
                'keyword' => $clean,
                'results_count' => max(0, $resultsCount),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Lấy danh sách từ khóa tìm kiếm gần đây của người dùng hiện tại.
     *
     * @return array<int, string>
     */
    public function recentKeywords(Request $request, int $limit = 6): array
    {
        $keywords = collect((array) Session::get(self::SESSION_SEARCH_KEY, []))
            ->filter(fn ($item): bool => is_string($item) && trim($item) !== '');

        if (Schema::hasTable('search_histories')) {
            $query = DB::table('search_histories')->orderByDesc('id')->limit(20);
            if (Auth::check()) {
                $query->where('tai_khoan_id', (int) Auth::id());
            } else {
                $query->where('session_id', $request->session()->getId());
            }

            $dbKeywords = $query->pluck('keyword')->filter(fn ($k): bool => is_string($k) && trim($k) !== '');
            $keywords = $keywords->merge($dbKeywords);
        }

        $unique = [];
        $seen = [];
        foreach ($keywords as $word) {
            $trimmed = trim($word);
            $lower = mb_strtolower($trimmed);
            if ($trimmed !== '' && ! isset($seen[$lower])) {
                $seen[$lower] = true;
                $unique[] = $trimmed;
                if (count($unique) >= $limit) {
                    break;
                }
            }
        }

        return $unique;
    }

    /**
     * Xóa lịch sử tìm kiếm của người dùng hiện tại.
     */
    public function clearRecentKeywords(Request $request): void
    {
        Session::forget(self::SESSION_SEARCH_KEY);

        if (Schema::hasTable('search_histories')) {
            $query = DB::table('search_histories');
            if (Auth::check()) {
                $query->where('tai_khoan_id', (int) Auth::id());
            } else {
                $query->where('session_id', $request->session()->getId());
            }
            $query->delete();
        }
    }

    /**
     * Ghi nhận lượt xem sản phẩm để phục vụ gợi ý theo hành vi.
     */
    public function recordProductView(Request $request, Product $product): void
    {
        $productId = (int) $product->id;
        $viewed = collect((array) Session::get(self::SESSION_VIEWED_KEY, []))
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0 && $id !== $productId)
            ->prepend($productId)
            ->take(12)
            ->values()
            ->all();

        Session::put(self::SESSION_VIEWED_KEY, $viewed);

        if (Schema::hasTable('product_views')) {
            DB::table('product_views')->insert([
                'tai_khoan_id' => Auth::id(),
                'session_id' => $request->session()->getId(),
                'san_pham_id' => $productId,
                'viewed_at' => now(),
            ]);
        }

        if (Schema::hasColumn('san_phams', 'luot_xem')) {
            Product::query()->whereKey($productId)->increment('luot_xem');
        }
    }

    /**
     * Gợi ý sản phẩm liên quan (cùng danh mục).
     *
     * @return EloquentCollection<int, Product>
     */
    public function relatedProducts(Product $product, int $limit = 4): EloquentCollection
    {
        if (! Schema::hasTable('san_phams')) {
            return new EloquentCollection;
        }

        $query = Product::query()
            ->with('images')
            ->where('trang_thai', true)
            ->where('id', '!=', $product->id);

        if ($product->danh_muc_id) {
            $query->where('danh_muc_id', $product->danh_muc_id);
        }

        $results = $query
            ->orderByDesc('noi_bat')
            ->orderByDesc('da_ban')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($results->count() < $limit) {
            $excludeIds = $results->pluck('id')->push($product->id)->all();
            $fill = Product::query()
                ->with('images')
                ->where('trang_thai', true)
                ->whereNotIn('id', $excludeIds)
                ->orderByDesc('da_ban')
                ->orderByDesc('id')
                ->limit($limit - $results->count())
                ->get();
            $results = $results->concat($fill);
        }

        return new EloquentCollection($results->all());
    }

    /**
     * Gợi ý combo sản phẩm thường mua kèm (từ lịch sử đơn hàng, bổ sung bằng sản phẩm khác danh mục để phối đồ).
     *
     * @return EloquentCollection<int, Product>
     */
    public function frequentlyBoughtTogether(Product $product, int $limit = 4): EloquentCollection
    {
        if (! Schema::hasTable('san_phams')) {
            return new EloquentCollection;
        }

        $coProductIds = [];
        if (Schema::hasTable('chi_tiet_don_hangs') && Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id')) {
            $orderIds = DB::table('chi_tiet_don_hangs')
                ->where('san_pham_id', $product->id)
                ->pluck('don_hang_id')
                ->filter()
                ->unique()
                ->take(100)
                ->all();

            if ($orderIds !== []) {
                $coProductIds = DB::table('chi_tiet_don_hangs')
                    ->whereIn('don_hang_id', $orderIds)
                    ->whereNotNull('san_pham_id')
                    ->where('san_pham_id', '!=', $product->id)
                    ->groupBy('san_pham_id')
                    ->selectRaw('san_pham_id, COUNT(*) as freq')
                    ->orderByDesc('freq')
                    ->limit($limit)
                    ->pluck('san_pham_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
            }
        }

        $products = $coProductIds !== []
            ? Product::query()
                ->with('images')
                ->where('trang_thai', true)
                ->whereIn('id', $coProductIds)
                ->get()
                ->sortBy(fn (Product $p) => array_search($p->id, $coProductIds, true))
                ->values()
            : new EloquentCollection;

        if ($products->count() < $limit) {
            $excludeIds = $products->pluck('id')->push($product->id)->all();
            $complementary = Product::query()
                ->with('images')
                ->where('trang_thai', true)
                ->whereNotIn('id', $excludeIds)
                ->when($product->danh_muc_id, fn ($q) => $q->where('danh_muc_id', '!=', $product->danh_muc_id))
                ->orderByDesc('da_ban')
                ->orderByDesc('noi_bat')
                ->orderByDesc('id')
                ->limit($limit - $products->count())
                ->get();

            $products = $products->concat($complementary);
        }

        return new EloquentCollection($products->all());
    }

    /**
     * Gợi ý sản phẩm cá nhân hóa dựa trên lịch sử xem sản phẩm và danh mục quan tâm.
     *
     * @param  array<int, int>  $excludeProductIds
     * @return EloquentCollection<int, Product>
     */
    public function personalizedRecommendations(Request $request, int $limit = 5, array $excludeProductIds = []): EloquentCollection
    {
        if (! Schema::hasTable('san_phams')) {
            return new EloquentCollection;
        }

        $viewedIds = collect((array) Session::get(self::SESSION_VIEWED_KEY, []))
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0);

        if (Auth::check() && Schema::hasTable('product_views')) {
            $dbViewed = DB::table('product_views')
                ->where('tai_khoan_id', (int) Auth::id())
                ->orderByDesc('id')
                ->limit(12)
                ->pluck('san_pham_id')
                ->map(fn ($id): int => (int) $id);
            $viewedIds = $viewedIds->merge($dbViewed);
        }
        $viewedIds = $viewedIds->unique()->values()->all();

        $preferredCategoryIds = $viewedIds !== []
            ? Product::query()->whereIn('id', $viewedIds)->whereNotNull('danh_muc_id')->pluck('danh_muc_id')->unique()->all()
            : [];

        $recommended = new EloquentCollection;
        $cleanExclude = array_values(array_unique(array_filter(array_map('intval', $excludeProductIds), fn (int $id): bool => $id > 0)));

        if ($preferredCategoryIds !== []) {
            $query = Product::query()
                ->with(['images', 'category'])
                ->where('trang_thai', true)
                ->whereIn('danh_muc_id', $preferredCategoryIds);

            $skipIds = array_values(array_unique(array_merge(array_slice($viewedIds, 0, 2), $cleanExclude)));
            if ($skipIds !== []) {
                $query->whereNotIn('id', $skipIds);
            }

            $recommended = $query
                ->orderByDesc('noi_bat')
                ->orderByDesc('da_ban')
                ->orderByDesc('luot_xem')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();
        }

        if ($recommended->count() < $limit) {
            $excludeIds = array_values(array_unique(array_merge($recommended->pluck('id')->all(), $cleanExclude)));
            $fallback = Product::query()
                ->with(['images', 'category'])
                ->where('trang_thai', true)
                ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
                ->orderByDesc('luot_xem')
                ->orderByDesc('da_ban')
                ->orderByDesc('id')
                ->limit($limit - $recommended->count())
                ->get();
            $recommended = $recommended->concat($fallback);
        }

        if ($recommended->count() < $limit && $cleanExclude !== []) {
            $currentIds = $recommended->pluck('id')->all();
            $extra = Product::query()
                ->with(['images', 'category'])
                ->where('trang_thai', true)
                ->when($currentIds !== [], fn ($q) => $q->whereNotIn('id', $currentIds))
                ->orderByDesc('luot_xem')
                ->orderByDesc('id')
                ->limit($limit - $recommended->count())
                ->get();
            $recommended = $recommended->concat($extra);
        }

        return new EloquentCollection($recommended->all());
    }

    /**
     * Gợi ý sản phẩm khớp với các từ khóa tìm kiếm gần đây.
     *
     * @return EloquentCollection<int, Product>
     */
    public function productsForRecentSearches(Request $request, int $limit = 4): EloquentCollection
    {
        $keywords = $this->recentKeywords($request, 3);
        if ($keywords === [] || ! Schema::hasTable('san_phams')) {
            return new EloquentCollection;
        }

        return Product::query()
            ->with('images')
            ->where('trang_thai', true)
            ->where(function ($q) use ($keywords): void {
                foreach ($keywords as $word) {
                    $q->orWhere('ten_san_pham', 'like', '%'.$word.'%')
                        ->orWhere('ma_san_pham', 'like', '%'.$word.'%');
                }
            })
            ->orderByDesc('da_ban')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
