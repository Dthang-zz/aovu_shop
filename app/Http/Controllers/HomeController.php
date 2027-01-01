<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\NewsArticle;
use App\Models\Product;
use App\Services\ProductRecommendationService;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        PromotionPricingService $pricing,
        ProductRecommendationService $recommendations
    ): View {
        $banners = Schema::hasTable('banners')
            ? Banner::query()->active()->ordered()->get()
            : collect();

        // 1. Sản phẩm nổi bật: được đánh dấu noi_bat = 1, ưu tiên lượt bán & lượt xem cao.
        $featuredProducts = Product::query()
            ->with(['category', 'images'])
            ->where('trang_thai', true)
            ->where('noi_bat', true)
            ->orderByDesc('da_ban')
            ->orderByDesc('luot_xem')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // 2. Sản phẩm khuyến mãi: đang giảm giá trực tiếp hoặc có chương trình khuyến mãi hoạt động.
        $allActiveForPromo = Product::query()
            ->with(['category', 'images'])
            ->where('trang_thai', true)
            ->get();
        $allPromoQuotes = $allActiveForPromo->isNotEmpty()
            ? $pricing->quotes($allActiveForPromo)
            : [];
        $promoEffectiveQuotes = [];
        foreach ($allActiveForPromo as $product) {
            $quote = $allPromoQuotes[$product->id] ?? [
                'original_price' => (int) $product->gia_san_pham,
                'sale_price' => (int) $product->gia_san_pham,
                'discount_percent' => 0,
            ];
            $original = (int) ($quote['original_price'] ?? $product->gia_san_pham);
            $promoSale = (int) ($quote['sale_price'] ?? $original);
            $directSale = (int) ($product->gia_khuyen_mai ?? 0);
            if ($directSale > 0 && $directSale < $promoSale) {
                $promoSale = $directSale;
            }
            $discountPercent = ($original > 0 && $promoSale < $original)
                ? round((($original - $promoSale) / $original) * 100, 1)
                : 0;
            $promoEffectiveQuotes[$product->id] = array_merge($quote, [
                'original_price' => $original,
                'sale_price' => $promoSale,
                'discount_percent' => $discountPercent,
            ]);
        }
        $promoProducts = $allActiveForPromo
            ->filter(function (Product $product) use ($promoEffectiveQuotes): bool {
                $quote = $promoEffectiveQuotes[$product->id] ?? null;

                return $quote !== null && (int) $quote['sale_price'] < (int) $quote['original_price'];
            })
            ->sortByDesc(fn (Product $product): float => (float) ($promoEffectiveQuotes[$product->id]['discount_percent'] ?? 0))
            ->take(5)
            ->values();

        // 3. Sản phẩm bán chạy: chỉ lấy sản phẩm có lượt bán > 0, xếp hạng từ cao đến thấp.
        $bestSellingProducts = Product::query()
            ->with(['category', 'images'])
            ->where('trang_thai', true)
            ->where('da_ban', '>', 0)
            ->orderByDesc('da_ban')
            ->orderByDesc('luot_xem')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // 4. Sản phẩm mới nhất: sắp xếp theo ngày nhập kho gần nhất.
        $latestProducts = Product::query()
            ->with(['category', 'images'])
            ->where('trang_thai', true)
            ->orderByDesc('ngay_nhap')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // 5. Gợi ý dành riêng cho bạn: ưu tiên danh mục/sản phẩm đã xem gần đây, hạn chế trùng với mục trên.
        $shownIds = $featuredProducts->pluck('id')
            ->merge($promoProducts->pluck('id'))
            ->merge($bestSellingProducts->pluck('id'))
            ->merge($latestProducts->pluck('id'))
            ->unique()
            ->values()
            ->all();
        $recommendedProducts = $recommendations->personalizedRecommendations($request, 5, $shownIds);

        $homeQuotes = $promoEffectiveQuotes;

        $homeCategories = collect();
        if (Schema::hasTable('danh_mucs')) {
            $allCats = Category::query()->where('trang_thai', true)->orderBy('ten_danh_muc')->get();
            $childrenByParent = $allCats->groupBy('danh_muc_cha_id');
            $countsByCat = [];
            $imagesByCat = [];

            if (Schema::hasTable('san_phams')) {
                $countsByCat = DB::table('san_phams')
                    ->where('trang_thai', true)
                    ->whereNotNull('danh_muc_id')
                    ->groupBy('danh_muc_id')
                    ->selectRaw('danh_muc_id, COUNT(*) as aggregate')
                    ->pluck('aggregate', 'danh_muc_id')
                    ->map(fn ($count): int => (int) $count)
                    ->all();

                $productImgs = DB::table('san_phams')
                    ->where('trang_thai', true)
                    ->whereNotNull('danh_muc_id')
                    ->whereNotNull('hinh_anh')
                    ->where('hinh_anh', '!=', '')
                    ->orderByDesc('noi_bat')
                    ->orderByDesc('id')
                    ->get(['danh_muc_id', 'hinh_anh']);

                foreach ($productImgs as $row) {
                    $cid = (int) $row->danh_muc_id;
                    if (! isset($imagesByCat[$cid])) {
                        $imagesByCat[$cid] = (string) $row->hinh_anh;
                    }
                }
            }

            $homeCategories = $allCats
                ->filter(fn (Category $cat): bool => $cat->danh_muc_cha_id === null)
                ->values()
                ->map(function (Category $cat) use ($childrenByParent, $countsByCat, $imagesByCat): Category {
                    $children = $childrenByParent->get($cat->id, collect())->values();
                    $ids = array_merge([(int) $cat->id], $children->pluck('id')->map(fn ($id): int => (int) $id)->all());
                    $total = 0;
                    $cover = null;
                    foreach ($ids as $id) {
                        $total += $countsByCat[$id] ?? 0;
                        if ($cover === null && isset($imagesByCat[$id])) {
                            $cover = $imagesByCat[$id];
                        }
                    }
                    $cat->setRelation('children', $children);
                    $cat->setAttribute('total_products_count', $total);
                    $cat->setAttribute('cover_image', $cover);

                    return $cat;
                });
        }

        $latestArticles = Schema::hasTable('news_articles')
            ? NewsArticle::query()
                ->with('category')
                ->where('status', NewsArticle::STATUS_PUBLISHED)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')
                ->limit(3)
                ->get()
            : collect();

        return view('client.home', compact(
            'banners',
            'homeCategories',
            'featuredProducts',
            'promoProducts',
            'bestSellingProducts',
            'latestProducts',
            'recommendedProducts',
            'homeQuotes',
            'latestArticles'
        ));
    }
}
