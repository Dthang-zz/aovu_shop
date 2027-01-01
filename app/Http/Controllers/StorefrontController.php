<?php

namespace App\Http\Controllers;

use App\Mail\OrderPlacedMail;
use App\Models\Banner;
use App\Models\Category;
use App\Models\DiaChi;
use App\Models\Order;
use App\Models\Product;
use App\Models\TaiKhoan;
use App\Models\UserNotification;
use App\Services\AddressBookService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\GhnShippingService;
use App\Services\MoMoService;
use App\Services\ProductRecommendationService;
use App\Services\PromotionPricingService;
use App\Services\SePayService;
use App\Services\SettingService;
use App\Services\VnPayService;
use App\Services\WalletService;
use App\Services\ZaloPayService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorefrontController extends Controller
{
    /**
     * Trang danh sách sản phẩm.
     */
    public function index(
        Request $request,
        PromotionPricingService $pricing,
        ProductRecommendationService $recommendations
    ): View {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'min:1'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'min:1'],
            'collection' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'sale' => ['nullable', 'in:1,true,on'],
            'rating' => ['nullable', 'integer', 'in:3,4,5'],
            'sort' => ['nullable', 'in:newest,best_selling,popular,price_asc,price_desc,discount,rating,name_asc'],
        ], [
            'rating.in' => 'Mức đánh giá không hợp lệ.',
            'sort.in' => 'Kiểu sắp xếp không hợp lệ.',
        ]);

        if (
            isset($filters['min_price'], $filters['max_price'])
            && (float) $filters['max_price'] < (float) $filters['min_price']
        ) {
            throw ValidationException::withMessages([
                'max_price' => 'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.',
            ]);
        }

        $query = Product::query()
            ->select('san_phams.*')
            ->with(['category', 'images'])
            ->where('trang_thai', true);

        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function ($builder) use ($term): void {
                $builder->where('ten_san_pham', 'like', "%{$term}%")
                    ->orWhere('ma_san_pham', 'like', "%{$term}%")
                    ->orWhere('mo_ta', 'like', "%{$term}%");
            });
        }

        // Chọn danh mục cha sẽ bao gồm cả các danh mục con; hỗ trợ chọn nhiều nhánh.
        $selectedCategoryIds = collect($filters['categories'] ?? [])
            ->merge(! empty($filters['category']) ? [$filters['category']] : [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($selectedCategoryIds->isNotEmpty()) {
            $allCategoryParents = Category::query()
                ->where('trang_thai', true)
                ->get(['id', 'danh_muc_cha_id'])
                ->groupBy('danh_muc_cha_id');

            $includedCategoryIds = collect();
            $collectDescendants = function (int $categoryId) use (&$collectDescendants, $allCategoryParents, $includedCategoryIds): void {
                if ($includedCategoryIds->contains($categoryId)) {
                    return;
                }
                $includedCategoryIds->push($categoryId);
                foreach ($allCategoryParents->get($categoryId, collect()) as $child) {
                    $collectDescendants((int) $child->id);
                }
            };

            foreach ($selectedCategoryIds as $categoryId) {
                $collectDescendants($categoryId);
            }

            $query->whereIn('danh_muc_id', $includedCategoryIds->all());
        }

        // Dự án hiện quản lý bộ sưu tập (bo_suu_tap_id), chưa có bảng thương hiệu riêng.
        if (
            ! empty($filters['collection'])
            && Schema::hasColumn('san_phams', 'bo_suu_tap_id')
            && Schema::hasTable('bo_suu_taps')
        ) {
            $query->where('bo_suu_tap_id', $filters['collection']);
        }

        if (isset($filters['min_price'])) {
            $query->where('gia_san_pham', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('gia_san_pham', '<=', $filters['max_price']);
        }

        if (! empty($filters['sale'])) {
            $query->where(function ($builder): void {
                $builder->where(function ($sub): void {
                    $sub->whereNotNull('san_phams.gia_khuyen_mai')
                        ->where('san_phams.gia_khuyen_mai', '>', 0)
                        ->whereColumn('san_phams.gia_khuyen_mai', '<', 'san_phams.gia_san_pham');
                });

                if (Schema::hasTable('promotions') && Schema::hasTable('promotion_products')) {
                    $now = now();
                    $promoProductIds = DB::table('promotion_products')
                        ->join('promotions', 'promotions.id', '=', 'promotion_products.promotion_id')
                        ->where('promotions.trang_thai', true)
                        ->where('promotions.ngay_bat_dau', '<=', $now)
                        ->where('promotions.ngay_ket_thuc', '>=', $now)
                        ->pluck('promotion_products.product_id')
                        ->map(fn ($id): int => (int) $id)
                        ->unique()
                        ->all();

                    if ($promoProductIds !== []) {
                        $builder->orWhereIn('san_phams.id', $promoProductIds);
                    }
                }
            });
        }

        $hasReviewStats = Schema::hasTable('danh_gias');
        if ($hasReviewStats) {
            $ratingStats = DB::table('danh_gias')
                ->select('san_pham_id')
                ->selectRaw('AVG(so_sao) as average_rating')
                ->selectRaw('COUNT(so_sao) as review_count')
                ->groupBy('san_pham_id');

            $query->leftJoinSub($ratingStats, 'rating_stats', function ($join): void {
                $join->on('rating_stats.san_pham_id', '=', 'san_phams.id');
            })->addSelect([
                'san_phams.*',
                'rating_stats.average_rating as average_rating',
                'rating_stats.review_count as review_count',
            ]);

            if (! empty($filters['rating'])) {
                $query->where('rating_stats.average_rating', '>=', (int) $filters['rating']);
            }
        } else {
            $query->selectRaw('NULL as average_rating')
                ->selectRaw('0 as review_count');
        }

        $effectivePriceSql = 'CASE WHEN san_phams.gia_khuyen_mai IS NOT NULL AND san_phams.gia_khuyen_mai > 0 AND san_phams.gia_khuyen_mai < san_phams.gia_san_pham THEN san_phams.gia_khuyen_mai ELSE san_phams.gia_san_pham END';

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderByRaw($effectivePriceSql.' ASC')->orderByDesc('san_phams.id'),
            'price_desc' => $query->orderByRaw($effectivePriceSql.' DESC')->orderByDesc('san_phams.id'),
            'best_selling', 'popular' => $query->orderByDesc('san_phams.da_ban')->orderByDesc('san_phams.luot_xem')->orderByDesc('san_phams.id'),
            'discount' => $query->orderByRaw('CASE WHEN san_phams.gia_san_pham > 0 AND san_phams.gia_khuyen_mai IS NOT NULL AND san_phams.gia_khuyen_mai > 0 AND san_phams.gia_khuyen_mai < san_phams.gia_san_pham THEN ((san_phams.gia_san_pham - san_phams.gia_khuyen_mai) * 1.0 / san_phams.gia_san_pham) ELSE 0 END DESC')->orderByDesc('san_phams.id'),
            'rating' => $hasReviewStats
                ? $query->orderByRaw('COALESCE(rating_stats.average_rating, 0) DESC')->orderByRaw('COALESCE(rating_stats.review_count, 0) DESC')->orderByDesc('san_phams.id')
                : $query->orderByDesc('san_phams.da_ban')->orderByDesc('san_phams.id'),
            'name_asc' => $query->orderBy('san_phams.ten_san_pham')->orderByDesc('san_phams.id'),
            default => $query->orderByDesc('san_phams.ngay_nhap')->orderByDesc('san_phams.id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $quotes = $pricing->quotes($products->getCollection());

        $flatCategories = Category::query()
            ->where('trang_thai', true)
            ->orderBy('ten_danh_muc')
            ->get();
        $categoriesByParent = $flatCategories->groupBy('danh_muc_cha_id');
        $buildCategoryTree = function ($parentId = null) use (&$buildCategoryTree, $categoriesByParent) {
            return $categoriesByParent->get($parentId, collect())->map(function ($category) use (&$buildCategoryTree) {
                $category->setRelation('children', $buildCategoryTree($category->id));

                return $category;
            });
        };
        $categories = $buildCategoryTree();
        $selectedCategories = $selectedCategoryIds ?? collect($filters['category'] ?? []);
        $selectedCategories = collect($selectedCategories)->map(fn ($id) => (string) $id)->all();

        $collections = Schema::hasTable('bo_suu_taps')
            ? DB::table('bo_suu_taps')->where('trang_thai', true)->orderBy('thu_tu')->orderBy('ten_bo_suu_tap')->get(['id', 'ten_bo_suu_tap'])
            : collect();

        return view('storefront.products.index', [
            'banners' => Banner::query()->active()->ordered()->get(),
            'products' => $products,
            'quotes' => $quotes,
            'categories' => $categories,
            'selectedCategories' => $selectedCategories,
            'collections' => $collections,
            'filters' => $filters,
            'sort' => $sort,
            'totalProducts' => Product::query()->where('trang_thai', true)->count(),
        ]);
    }

    /**
     * Gợi ý tìm kiếm tức thì (AJAX autocomplete kiểu Canifa).
     */
    public function searchSuggest(
        Request $request,
        PromotionPricingService $pricing
    ): JsonResponse {
        $keyword = trim((string) $request->query('q', ''));

        $productsQuery = Product::query()
            ->with(['images', 'category'])
            ->where('trang_thai', true);

        if ($keyword !== '') {
            $productsQuery->where(function ($query) use ($keyword): void {
                $query->where('ten_san_pham', 'like', '%'.$keyword.'%')
                    ->orWhere('ma_san_pham', 'like', '%'.$keyword.'%');
            })->orderByDesc('da_ban')->orderByDesc('id');
        } else {
            $productsQuery->orderByDesc('noi_bat')->orderByDesc('da_ban')->orderByDesc('id');
        }

        $products = $productsQuery->limit(6)->get();
        $quotes = $pricing->quotes($products);

        $items = $products->map(function (Product $product) use ($quotes): array {
            $quote = $quotes[$product->id] ?? [
                'original_price' => (int) $product->gia_san_pham,
                'sale_price' => (int) $product->gia_san_pham,
                'discount_percent' => 0,
            ];
            $imagePath = $product->images->first()?->link_hinh_anh ?: $product->hinh_anh;
            $imageUrl = $imagePath
                ? Product::resolveMediaUrl($imagePath)
                : null;

            return [
                'id' => (int) $product->id,
                'name' => $product->ten_san_pham,
                'category' => $product->category?->ten_danh_muc ?? 'Thời trang AOVU',
                'image' => $imageUrl,
                'sale_price' => (int) $quote['sale_price'],
                'original_price' => (int) $quote['original_price'],
                'discount_percent' => (float) ($quote['discount_percent'] ?? 0),
                'url' => route('shop.products.show', $product),
            ];
        })->values()->all();

        return response()->json([
            'keyword' => $keyword,
            'products' => $items,
            'search_url' => route('shop.products.index', $keyword !== '' ? ['q' => $keyword] : []),
        ]);
    }

    /**
     * Xem nhanh sản phẩm & chọn biến thể (AJAX Quick-View Modal).
     */
    public function quickView(
        Product $product,
        PromotionPricingService $pricing
    ): JsonResponse {
        abort_unless($product->trang_thai, 404);

        $product->load(['images', 'category']);
        $variants = $product->variants()->where('status', 'active')->orderBy('id')->get();
        $promotion = $pricing->promotionsFor(collect([$product]))[$product->id] ?? null;
        $quote = $pricing->effectiveQuote($product, $promotion);

        $gallery = collect();
        if (! empty($product->hinh_anh)) {
            $gallery->push((string) $product->hinh_anh);
        }
        foreach ($product->images as $img) {
            if (! empty($img->link_hinh_anh)) {
                $gallery->push((string) $img->link_hinh_anh);
            }
        }
        $galleryUrls = $gallery
            ->unique()
            ->map(fn (string $path): string => Product::resolveMediaUrl($path))
            ->values()
            ->all();

        $variantAttributes = [];
        $variantItems = [];
        foreach ($variants as $variant) {
            $attrs = $variant->attribute_values ?? [];
            if ($attrs === []) {
                if ($variant->color) {
                    $attrs['Màu sắc'] = $variant->color;
                }
                if ($variant->size) {
                    $attrs['Kích thước'] = $variant->size;
                }
                if ($attrs === []) {
                    $attrs['Phân loại'] = $variant->sku;
                }
            }
            foreach ($attrs as $attrName => $attrVal) {
                $variantAttributes[$attrName] ??= [];
                if (! in_array($attrVal, $variantAttributes[$attrName], true)) {
                    $variantAttributes[$attrName][] = $attrVal;
                }
            }
            $variantQuote = $pricing->effectiveQuote($product, $promotion, $variant);
            $variantItems[] = [
                'id' => (int) $variant->id,
                'attributes' => $attrs,
                'price' => (int) $variantQuote['sale_price'],
                'stock' => (int) $variant->stock,
                'sku' => $variant->sku,
            ];
        }

        return response()->json([
            'id' => (int) $product->id,
            'name' => $product->ten_san_pham,
            'sku' => $product->ma_san_pham,
            'category' => $product->category?->ten_danh_muc ?? 'Thời trang AOVU',
            'description' => Str::limit(strip_tags((string) ($product->mo_ta ?? '')), 180),
            'stock' => (int) $product->so_luong_ton,
            'sale_price' => (int) $quote['sale_price'],
            'original_price' => (int) $quote['original_price'],
            'discount_percent' => (float) ($quote['discount_percent'] ?? 0),
            'images' => $galleryUrls,
            'variant_attributes' => $variantAttributes,
            'variants' => $variantItems,
            'url' => route('shop.products.show', $product),
        ]);
    }

    /**
     * Dữ liệu Mini-Cart Drawer (AJAX trượt bên phải kiểu Canifa).
     */
    public function miniCart(CartService $cartService): JsonResponse
    {
        $cart = $cartService->getCart();
        $threshold = SettingService::int('free_shipping_threshold', CheckoutService::FREE_SHIPPING_THRESHOLD, 0);

        if ($cart === []) {
            return response()->json([
                'count' => 0,
                'subtotal' => 0,
                'free_shipping_threshold' => $threshold,
                'remaining_for_freeship' => $threshold,
                'items' => [],
                'cart_url' => route('shop.cart'),
                'checkout_url' => route('shop.checkout'),
            ]);
        }

        [$quote] = $this->resolveCartQuoteForDisplay($cart, $cartService);
        $lineProducts = collect($quote['lines'] ?? [])->pluck('product')->filter();
        if ($lineProducts->isNotEmpty()) {
            (new EloquentCollection($lineProducts->all()))->loadMissing('images');
        }

        $items = [];
        $totalCount = 0;
        foreach ($quote['lines'] ?? [] as $line) {
            $product = $line['product'];
            $imagePath = $product->images->first()?->link_hinh_anh ?: $product->hinh_anh;
            $imageUrl = $imagePath
                ? Product::resolveMediaUrl($imagePath)
                : null;
            $qty = (int) ($line['quantity'] ?? 1);
            $totalCount += $qty;
            $key = (string) ($line['cart_key'] ?? '');

            $items[] = [
                'key' => $key,
                'product_id' => (int) $product->id,
                'name' => $product->ten_san_pham,
                'variant_label' => (string) ($line['variant_label'] ?? ''),
                'image' => $imageUrl,
                'unit_price' => (int) ($line['unit_price'] ?? 0),
                'quantity' => $qty,
                'line_total' => (int) ($line['line_total'] ?? 0),
                'url' => route('shop.products.show', $product),
                'update_url' => route('shop.cart.items.update', $key),
                'remove_url' => route('shop.cart.items.destroy', $key),
            ];
        }

        $subtotal = (int) ($quote['subtotal'] ?? 0);

        return response()->json([
            'count' => $totalCount,
            'subtotal' => $subtotal,
            'free_shipping_threshold' => $threshold,
            'remaining_for_freeship' => max(0, $threshold - $subtotal),
            'items' => $items,
            'cart_url' => route('shop.cart'),
            'checkout_url' => route('shop.checkout'),
        ]);
    }

    /**
     * Xóa lịch sử tìm kiếm của người dùng hiện tại.
     */
    public function clearSearchHistory(Request $request, ProductRecommendationService $recommendations): RedirectResponse
    {
        $recommendations->clearRecentKeywords($request);

        return redirect()
            ->route('shop.products.index')
            ->with('success', 'Đã xóa lịch sử tìm kiếm gần đây.');
    }

    /**
     * Chi tiết sản phẩm.
     */
    public function show(
        Request $request,
        Product $product,
        PromotionPricingService $pricing,
        ProductRecommendationService $recommendations
    ): View {
        abort_unless($product->trang_thai, 404);

        $product->load(['images', 'category']);
        $recommendations->recordProductView($request, $product);

        $promotion = $pricing->promotionsFor(collect([$product]))[$product->id] ?? null;
        $variants = $product->variants()->where('status', 'active')->orderBy('id')->get();

        $galleryImages = collect();
        if (! empty($product->hinh_anh)) {
            $galleryImages->push((string) $product->hinh_anh);
        }
        foreach ($product->images as $img) {
            if (! empty($img->link_hinh_anh)) {
                $galleryImages->push((string) $img->link_hinh_anh);
            }
        }
        foreach ($variants as $variant) {
            if (! empty($variant->image)) {
                $galleryImages->push((string) $variant->image);
            }
        }
        $galleryImages = $galleryImages
            ->unique()
            ->map(fn (string $path): string => Product::resolveMediaUrl($path))
            ->values()
            ->all();
        $variantAttributes = [];
        foreach ($variants as $variant) {
            $attributes = $variant->attribute_values ?? [];
            if ($attributes === []) {
                if ($variant->color) {
                    $attributes['Màu sắc'] = $variant->color;
                }
                if ($variant->size) {
                    $attributes['Kích thước'] = $variant->size;
                }
                if ($attributes === []) {
                    $attributes['Phân loại'] = $variant->sku;
                }
            }
            $variant->setAttribute('display_attributes', $attributes);
            foreach ($attributes as $name => $value) {
                $variantAttributes[$name][$value] = true;
            }
        }
        $variantAttributes = collect($variantAttributes)->map(fn ($values) => array_keys($values))->all();
        $reviews = collect();
        $reviewSummary = (object) ['total' => 0, 'average_rating' => null];

        if (Schema::hasTable('danh_gias')) {
            $hasReviewStatus = Schema::hasColumn('danh_gias', 'trang_thai');

            $summaryQuery = DB::table('danh_gias')->where('san_pham_id', $product->id);
            $reviewSummary = $summaryQuery
                ->selectRaw('COUNT(*) as total, AVG(so_sao) as average_rating')
                ->first();

            $reviewColumns = [
                'reviews.so_sao',
                'reviews.noi_dung',
                'reviews.ngay_dang',
                'reviews.chi_tiet_don_hang_id',
                'accounts.ho_ten as customer_name',
            ];
            $reviewColumns[] = Schema::hasColumn('danh_gias', 'phan_hoi')
                ? 'reviews.phan_hoi'
                : DB::raw('NULL as phan_hoi');
            $reviewColumns[] = Schema::hasColumn('danh_gias', 'phan_loai')
                ? 'reviews.phan_loai'
                : DB::raw('NULL as phan_loai');
            $reviewColumns[] = Schema::hasColumn('danh_gias', 'hinh_anh')
                ? 'reviews.hinh_anh'
                : DB::raw('NULL as hinh_anh');

            $reviewQuery = DB::table('danh_gias as reviews')
                ->leftJoin('tai_khoans as accounts', 'accounts.id', '=', 'reviews.tai_khoan_id')
                ->where('reviews.san_pham_id', $product->id);

            if (Schema::hasTable('chi_tiet_don_hangs')) {
                $reviewQuery->leftJoin('chi_tiet_don_hangs as order_items', 'order_items.id', '=', 'reviews.chi_tiet_don_hang_id');
                $reviewColumns[] = 'order_items.ten_san_pham as snapshot_name';
                if (Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id') && Schema::hasTable('product_variants')) {
                    $reviewQuery->leftJoin('product_variants as review_variants', 'review_variants.id', '=', 'order_items.product_variant_id');
                    $reviewColumns[] = 'review_variants.attribute_values as variant_attribute_values';
                    $reviewColumns[] = 'review_variants.color as variant_color';
                    $reviewColumns[] = 'review_variants.size as variant_size';
                    $reviewColumns[] = 'review_variants.sku as variant_sku';
                }
            }

            $reviews = $reviewQuery
                ->orderByDesc('reviews.ngay_dang')
                ->orderByDesc('reviews.id')
                ->limit(20)
                ->get($reviewColumns)
                ->map(function (object $row): object {
                    $variantLabel = trim((string) ($row->phan_loai ?? ''));
                    if ($variantLabel === '') {
                        $attrs = [];
                        if (! empty($row->variant_attribute_values)) {
                            $decoded = json_decode((string) $row->variant_attribute_values, true);
                            if (is_array($decoded)) {
                                $attrs = $decoded;
                            }
                        }
                        if ($attrs === []) {
                            if (! empty($row->variant_color)) {
                                $attrs['Màu sắc'] = $row->variant_color;
                            }
                            if (! empty($row->variant_size)) {
                                $attrs['Kích thước'] = $row->variant_size;
                            }
                        }
                        if ($attrs !== []) {
                            $variantLabel = collect($attrs)
                                ->filter(fn ($val) => $val !== null && trim((string) $val) !== '')
                                ->map(fn ($val, $key) => $key.': '.$val)
                                ->implode(' / ');
                        } elseif (! empty($row->snapshot_name) && preg_match('/\(([^()]+)\)\s*$/u', (string) $row->snapshot_name, $m)) {
                            $variantLabel = trim($m[1]);
                        }
                    }

                    $images = [];
                    if (! empty($row->hinh_anh)) {
                        $decodedImgs = is_array($row->hinh_anh) ? $row->hinh_anh : json_decode((string) $row->hinh_anh, true);
                        if (is_array($decodedImgs)) {
                            foreach ($decodedImgs as $imgPath) {
                                if (is_string($imgPath) && trim($imgPath) !== '') {
                                    $images[] = Str::startsWith($imgPath, ['http://', 'https://'])
                                        ? $imgPath
                                        : Storage::disk('public')->url($imgPath);
                                }
                            }
                        }
                    }

                    $row->variant_label = $variantLabel !== '' ? $variantLabel : null;
                    $row->review_images = $images;

                    return $row;
                });
        }

        $relatedProducts = $recommendations->relatedProducts($product, 4);
        $comboProducts = $recommendations->frequentlyBoughtTogether($product, 4);

        return view('storefront.products.show', [
            'product' => $product,
            'galleryImages' => $galleryImages,
            'variants' => $variants,
            'variantAttributes' => $variantAttributes,
            'quote' => $pricing->effectiveQuote($product, $promotion, $variants->first()),
            'reviews' => $reviews,
            'reviewSummary' => $reviewSummary,
            'relatedProducts' => $relatedProducts,
            'relatedQuotes' => $pricing->quotes($relatedProducts),
            'comboProducts' => $comboProducts,
            'comboQuotes' => $pricing->quotes($comboProducts),
        ]);
    }

    /**
     * Thêm sản phẩm vào giỏ hàng.
     */
    public function addToCart(Request $request, CartService $cartService): JsonResponse|RedirectResponse
    {
        try {
            $data = $request->validate([
                'product_id' => ['required', 'integer', 'exists:san_phams,id'],
                'variant_id' => ['nullable', 'integer'],
                'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            ], [
                'product_id.required' => 'Thiếu thông tin sản phẩm.',
                'product_id.exists' => 'Sản phẩm không tồn tại.',
                'quantity.required' => 'Vui lòng nhập số lượng.',
                'quantity.integer' => 'Số lượng không hợp lệ.',
                'quantity.min' => 'Số lượng phải lớn hơn 0.',
                'quantity.max' => 'Mỗi lần thêm tối đa 100 sản phẩm.',
            ]);

            $variantId = isset($data['variant_id']) && $data['variant_id'] !== '' && $data['variant_id'] !== null
                ? (int) $data['variant_id']
                : null;

            $result = $cartService->addItem(
                (int) $data['product_id'],
                $variantId,
                (int) $data['quantity']
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể thêm sản phẩm vào giỏ hàng.'),
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                'item' => $result,
                'cart_count' => $result['cart_count'],
            ]);
        }

        return redirect()->route('shop.cart')->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    /**
     * Trang giỏ hàng.
     */
    public function cart(
        CartService $cartService,
        CheckoutService $checkout,
        PromotionPricingService $pricing
    ): View {
        $cart = $cartService->getCart();
        $recommended = $this->recommendedProductsForCart($cart, $pricing);

        if ($cart === []) {
            return view('storefront.cart', [
                'quote' => $cartService->emptyQuote(),
                'cartError' => null,
                'canCheckout' => false,
                'recommendedProducts' => $recommended['products'],
                'recommendedQuotes' => $recommended['quotes'],
            ]);
        }

        [$quote, $canCheckout, $cartError] = $this->resolveCartQuoteForDisplay($cart, $cartService);

        $lineProducts = collect($quote['lines'] ?? [])->pluck('product')->filter();
        if ($lineProducts->isNotEmpty()) {
            (new EloquentCollection($lineProducts->all()))->loadMissing('images');
        }

        $savedCodes = $this->resolveSavedVoucherCodes();
        $evaluatedVouchers = $checkout->evaluateAvailableVouchers((int) ($quote['subtotal'] ?? 0), $savedCodes);
        $bestVoucherCode = $checkout->findBestVoucherCode((int) ($quote['subtotal'] ?? 0), $savedCodes);
        $bestVoucherInfo = $bestVoucherCode !== null
            ? collect($evaluatedVouchers)->firstWhere('code', $bestVoucherCode)
            : null;

        return view('storefront.cart', [
            'quote' => $quote,
            'bestVoucherInfo' => $bestVoucherInfo,
            'activeVoucherCode' => Session::get('checkout_voucher_code'),
            'cartError' => $cartError,
            'canCheckout' => $canCheckout,
            'recommendedProducts' => $recommended['products'],
            'recommendedQuotes' => $recommended['quotes'],
        ]);
    }

    /**
     * Cập nhật số lượng trong giỏ hàng.
     */
    public function updateCart(
        Request $request,
        string $item,
        CartService $cartService
    ): JsonResponse|RedirectResponse {
        try {
            $data = $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            ], [
                'quantity.required' => 'Vui lòng nhập số lượng.',
                'quantity.integer' => 'Số lượng không hợp lệ.',
                'quantity.min' => 'Số lượng phải lớn hơn 0.',
                'quantity.max' => 'Số lượng tối đa cho mỗi sản phẩm là 100.',
            ]);

            $updated = $cartService->updateItemQuantity($item, (int) $data['quantity']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) (collect($exception->errors())->flatten()->first() ?: 'Số lượng không hợp lệ.'),
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        }

        if ($updated === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không tồn tại trong giỏ hàng.',
                ], 404);
            }

            abort(404);
        }

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            [$quote, $canCheckout, $cartError] = $this->resolveCartQuoteForDisplay($cart, $cartService);
            $updatedLine = collect($quote['lines'])->firstWhere('cart_key', $item);

            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật giỏ hàng.',
                'cart_key' => $item,
                'quantity' => (int) ($updatedLine['quantity'] ?? $updated['quantity']),
                'available_stock' => (int) $updated['available_stock'],
                'unit_price' => (int) ($updatedLine['unit_price'] ?? 0),
                'line_promotion_discount' => (int) ($updatedLine['promotion_discount'] ?? 0),
                'line_total' => (int) ($updatedLine['line_total'] ?? 0),
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'total' => (int) $quote['total'],
                'cart_count' => (int) $updated['cart_count'],
                'selected_count' => (int) ($quote['selected_count'] ?? 0),
                'selected_quantity' => (int) ($quote['selected_quantity'] ?? 0),
                'all_selected' => (bool) ($quote['all_selected'] ?? false),
                'can_checkout' => $canCheckout,
                'cart_error' => $cartError ?? '',
                'line_states' => $cartService->extractLineStates($quote),
            ]);
        }

        return redirect()->route('shop.cart')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    /**
     * Chọn hoặc bỏ chọn mua cho một dòng sản phẩm trong giỏ hàng.
     */
    public function updateCartSelection(
        Request $request,
        string $item,
        CartService $cartService
    ): JsonResponse|RedirectResponse {
        try {
            $data = $request->validate([
                'is_selected' => ['required', 'boolean'],
            ], [
                'is_selected.required' => 'Thiếu trạng thái chọn sản phẩm.',
                'is_selected.boolean' => 'Trạng thái chọn sản phẩm không hợp lệ.',
            ]);

            $updated = $cartService->updateSelection($item, (bool) $data['is_selected']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể chọn sản phẩm này.'),
                    'errors' => $exception->errors(),
                ], 422);
            }

            return redirect()
                ->route('shop.cart')
                ->with('error', (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể chọn sản phẩm này.'));
        }

        if ($updated === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không tồn tại trong giỏ hàng.',
                ], 404);
            }

            abort(404);
        }

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            [$quote, $canCheckout, $cartError] = $this->resolveCartQuoteForDisplay($cart, $cartService);

            return response()->json([
                'success' => true,
                'message' => $updated['is_selected'] ? 'Đã chọn sản phẩm để thanh toán.' : 'Đã bỏ chọn sản phẩm.',
                'cart_key' => $item,
                'is_selected' => (bool) $updated['is_selected'],
                'cart_count' => $cartService->count(),
                'selected_count' => (int) ($quote['selected_count'] ?? 0),
                'selected_quantity' => (int) ($quote['selected_quantity'] ?? 0),
                'all_selected' => (bool) ($quote['all_selected'] ?? false),
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'total' => (int) $quote['total'],
                'can_checkout' => $canCheckout,
                'cart_error' => $cartError ?? '',
                'quote' => [
                    'gross_total' => (int) $quote['gross_total'],
                    'promotion_discount' => (int) $quote['promotion_discount'],
                    'subtotal' => (int) $quote['subtotal'],
                    'shipping_fee' => (int) $quote['shipping_fee'],
                    'total' => (int) $quote['total'],
                ],
                'line_states' => $cartService->extractLineStates($quote),
            ]);
        }

        return redirect()->route('shop.cart');
    }

    /**
     * Chọn hoặc bỏ chọn tất cả sản phẩm hợp lệ trong giỏ hàng.
     */
    public function toggleCartSelectAll(
        Request $request,
        CartService $cartService
    ): JsonResponse|RedirectResponse {
        $data = $request->validate([
            'is_selected' => ['required', 'boolean'],
        ], [
            'is_selected.required' => 'Thiếu trạng thái chọn tất cả.',
            'is_selected.boolean' => 'Trạng thái chọn tất cả không hợp lệ.',
        ]);

        $selected = (bool) $data['is_selected'];
        $cart = $cartService->toggleSelectAll($selected);

        if ($request->expectsJson()) {
            if ($cart === []) {
                $quote = $cartService->emptyQuote();
                $canCheckout = false;
                $cartError = '';
            } else {
                [$quote, $canCheckout, $resolvedError] = $this->resolveCartQuoteForDisplay($cart, $cartService);
                $cartError = $resolvedError ?? '';
            }

            return response()->json([
                'success' => true,
                'message' => $selected ? 'Đã chọn tất cả sản phẩm khả dụng.' : 'Đã bỏ chọn tất cả sản phẩm.',
                'cart_count' => $cartService->count(),
                'selected_count' => (int) ($quote['selected_count'] ?? 0),
                'selected_quantity' => (int) ($quote['selected_quantity'] ?? 0),
                'all_selected' => (bool) ($quote['all_selected'] ?? false),
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'total' => (int) $quote['total'],
                'can_checkout' => $canCheckout,
                'cart_error' => $cartError,
                'quote' => [
                    'gross_total' => (int) $quote['gross_total'],
                    'promotion_discount' => (int) $quote['promotion_discount'],
                    'subtotal' => (int) $quote['subtotal'],
                    'shipping_fee' => (int) $quote['shipping_fee'],
                    'total' => (int) $quote['total'],
                ],
                'line_states' => $cartService->extractLineStates($quote),
            ]);
        }

        return redirect()->route('shop.cart');
    }

    /**
     * Xóa sản phẩm khỏi giỏ hàng.
     */
    public function removeFromCart(
        Request $request,
        string $item,
        CartService $cartService
    ): JsonResponse|RedirectResponse {
        if (! $cartService->removeItem($item)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không tồn tại trong giỏ hàng.',
                ], 404);
            }

            abort(404);
        }

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            $cartError = '';
            $canCheckout = false;

            if ($cart === []) {
                $quote = $cartService->emptyQuote();
            } else {
                [$quote, $canCheckout, $resolvedError] = $this->resolveCartQuoteForDisplay($cart, $cartService);
                $cartError = $resolvedError ?? '';
            }

            return response()->json([
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
                'cart_key' => $item,
                'is_empty' => $cart === [],
                'cart_count' => $cartService->count(),
                'selected_count' => (int) ($quote['selected_count'] ?? 0),
                'selected_quantity' => (int) ($quote['selected_quantity'] ?? 0),
                'all_selected' => (bool) ($quote['all_selected'] ?? false),
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'total' => (int) $quote['total'],
                'can_checkout' => $canCheckout,
                'cart_error' => $cartError,
                'line_states' => $cartService->extractLineStates($quote),
            ]);
        }

        return redirect()
            ->route('shop.cart')
            ->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * Tính quote hiển thị cho trang giỏ hàng theo các dòng đã chọn, đồng thời giữ và đánh dấu các dòng lỗi.
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, quantity: int, is_selected?: bool}>  $cart
     * @return array{0: array<string, mixed>, 1: bool, 2: ?string}
     */
    private function resolveCartQuoteForDisplay(
        array $cart,
        CartService $cartService
    ): array {
        $quote = $cartService->buildSafeDisplayQuote($cart);
        $canCheckout = (int) ($quote['selected_count'] ?? 0) > 0;
        $cartError = null;

        if (! empty($quote['has_unavailable_items'])) {
            $firstIssue = collect($quote['lines'] ?? [])
                ->first(fn (array $line): bool => (bool) ($line['is_unavailable'] ?? false));
            $cartError = (string) ($firstIssue['stock_issue_message'] ?? 'Một số sản phẩm trong giỏ hàng cần được kiểm tra lại.');
        }

        return [$quote, $canCheckout, $cartError];
    }

    /**
     * Lấy tối đa 4 sản phẩm gợi ý cùng danh mục với giỏ hàng (hoặc nổi bật/mới nhất khi giỏ trống).
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, quantity: int}>  $cart
     * @return array{products: EloquentCollection<int, Product>, quotes: array<int, array<string, mixed>>}
     */
    private function recommendedProductsForCart(array $cart, PromotionPricingService $pricing): array
    {
        $cartProductIds = collect($cart)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $categoryIds = $cartProductIds !== []
            ? Product::query()
                ->whereIn('id', $cartProductIds)
                ->whereNotNull('danh_muc_id')
                ->pluck('danh_muc_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all()
            : [];

        $query = Product::query()
            ->with(['images'])
            ->where('trang_thai', true)
            ->when($cartProductIds !== [], fn ($q) => $q->whereNotIn('id', $cartProductIds))
            ->where(function ($q): void {
                $q->whereHas('variants', function ($variantQuery): void {
                    $variantQuery->where('status', 'active')
                        ->where('stock', '>', 0);
                })->orWhere(function ($simpleQuery): void {
                    $simpleQuery->whereDoesntHave('variants', function ($variantQuery): void {
                        $variantQuery->where('status', 'active');
                    })->where('so_luong_ton', '>', 0);
                });
            });

        if ($categoryIds !== []) {
            $query->whereIn('danh_muc_id', $categoryIds);
        }

        $products = $query
            ->orderByDesc('noi_bat')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return [
            'products' => $products,
            'quotes' => $pricing->quotes($products),
        ];
    }

    /**
     * Trang thanh toán (tự động chọn mã giảm giá được giảm nhiều nhất nếu khách chưa tự chọn/gỡ).
     */
    public function checkout(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout,
        GhnShippingService $ghnShipping,
        AddressBookService $addressBook
    ): View|RedirectResponse {
        $cart = $cartService->getCart();

        if ($cart === []) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $selectedCart = $cartService->getSelectedCart($cart);

        if ($selectedCart === []) {
            return redirect()
                ->route('shop.cart')
                ->with('error', 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.');
        }

        $savedAddresses = auth()->check()
            ? $addressBook->listForAccount((int) auth()->id())
            : new EloquentCollection;
        $selectedSavedAddress = $this->resolveSelectedSavedAddress($request, $savedAddresses);
        $shippingDestination = $this->resolveCheckoutShippingDestination($request, false, $selectedSavedAddress);

        $baseQuote = $checkout->quote($selectedCart, null, false, $shippingDestination);
        $savedCodes = $this->resolveSavedVoucherCodes();
        $eligibleVouchers = $checkout->evaluateAvailableVouchers((int) $baseQuote['subtotal'], $savedCodes);
        $bestCode = $checkout->findBestVoucherCode((int) $baseQuote['subtotal'], $savedCodes);

        $quote = $baseQuote;
        $voucherCode = null;
        $autoAppliedVoucher = false;

        $queryCode = $request->query('voucher_code');
        $queryCode = is_string($queryCode) ? trim($queryCode) : '';
        $sessionCode = Session::get('checkout_voucher_code');
        $sessionCode = is_string($sessionCode) ? trim($sessionCode) : '';
        $manuallyChosen = (bool) Session::get('checkout_voucher_manual', false);
        $manuallyRemoved = (bool) Session::get('checkout_voucher_removed_manually', false);

        if ($queryCode !== '') {
            try {
                $quote = $checkout->quote($selectedCart, $queryCode, false, $shippingDestination);
                $voucherCode = $quote['voucher_code'];
                Session::put('checkout_voucher_manual', true);
                Session::forget('checkout_voucher_removed_manually');
            } catch (ValidationException) {
                $quote = $baseQuote;
                $voucherCode = null;
            }
        } elseif ($manuallyRemoved) {
            $quote = $baseQuote;
            $voucherCode = null;
        } elseif ($manuallyChosen && $sessionCode !== '') {
            try {
                $quote = $checkout->quote($selectedCart, $sessionCode, false, $shippingDestination);
                $voucherCode = $quote['voucher_code'];
            } catch (ValidationException) {
                Session::forget(['checkout_voucher_code', 'checkout_voucher_manual']);
                if ($bestCode !== null) {
                    $quote = $checkout->quote($selectedCart, $bestCode, false, $shippingDestination);
                    $voucherCode = $quote['voucher_code'];
                    $autoAppliedVoucher = $voucherCode !== null;
                }
            }
        } elseif ($bestCode !== null) {
            $quote = $checkout->quote($selectedCart, $bestCode, false, $shippingDestination);
            $voucherCode = $quote['voucher_code'];
            $autoAppliedVoucher = $voucherCode !== null;
        }

        if ($voucherCode !== null) {
            Session::put('checkout_voucher_code', $voucherCode);
        } else {
            Session::forget('checkout_voucher_code');
        }

        $customer = $this->prefillAuthenticatedCustomer($selectedSavedAddress);

        // Checkout chỉ hỗ trợ COD, Ví AOVU và SePay. Các phương thức cũ
        // (chuyển khoản thủ công/VNPay) vẫn được giữ trong DB để không ảnh hưởng
        // dữ liệu đơn hàng lịch sử, nhưng không hiển thị hoặc chấp nhận khi đặt hàng mới.
        $paymentMethods = DB::table('phuong_thuc_thanh_toans')
            ->where('trang_thai', true)
            ->orderBy('id')
            ->get()
            ->filter(function (object $method): bool {
                return in_array(Order::resolvePaymentMethodCode($method), ['COD', 'WALLET', 'SEPAY', 'MOMO', 'ZALOPAY'], true);
            })
            ->values();

        $ghnConfigured = $ghnShipping->isConfigured();
        $ghnProvinces = $ghnShipping->getProvincesNew();
        $selectedProvinceId = (int) ($shippingDestination['to_province_id'] ?? 0);
        $selectedDistrictId = 0;
        $selectedWardIdV2 = (int) ($shippingDestination['to_ward_id_v2'] ?? 0);
        $ghnDistricts = [];
        $ghnWards = $selectedProvinceId > 0 ? $ghnShipping->getWardsNew($selectedProvinceId) : [];

        $sePayConfigured = app(SePayService::class)->isConfigured();
        $momoConfigured = app(MoMoService::class)->isConfigured();
        $zaloPayConfigured = app(ZaloPayService::class)->isConfigured();
        // Mặc định ưu tiên COD; SePay vẫn hiện để người mua biết phương thức
        // này có sẵn nhưng sẽ bị khóa nếu cửa hàng chưa cấu hình SePay.
        $defaultPaymentMethod = $paymentMethods->first(function (object $method): bool {
            return Str::upper(trim((string) ($method->ma_phuong_thuc ?? ''))) === 'COD';
        }) ?? $paymentMethods->first(function (object $method): bool {
            return Str::upper(trim((string) ($method->ma_phuong_thuc ?? ''))) === 'WALLET';
        }) ?? $paymentMethods->first();

        $wallet = Auth::check() && Schema::hasTable('wallets')
            ? app(WalletService::class)->getOrCreateWallet((int) Auth::id())
            : null;

        return view('storefront.checkout', [
            'quote' => $quote,
            'customer' => $customer,
            'wallet' => $wallet,
            'savedAddresses' => $savedAddresses,
            'selectedSavedAddress' => $selectedSavedAddress,
            'paymentMethods' => $paymentMethods,
            'defaultPaymentMethodId' => $defaultPaymentMethod?->id,
            'sePayConfigured' => $sePayConfigured,
            'momoConfigured' => $momoConfigured,
            'zaloPayConfigured' => $zaloPayConfigured,
            'voucherCode' => $voucherCode,
            'shippingDestination' => $shippingDestination,
            'ghnConfigured' => $ghnConfigured,
            'ghnProvinces' => $ghnProvinces,
            'ghnDistricts' => $ghnDistricts,
            'ghnWards' => $ghnWards,
            'eligibleVouchers' => $eligibleVouchers,
            'autoAppliedVoucher' => $autoAppliedVoucher,
            'savedVoucherCodes' => $savedCodes,
            'estimatedPoints' => (int) floor(((int) ($quote['total'] ?? 0)) / max(1, SettingService::int('loyalty_vnd_per_point', 10000, 1))),
        ]);
    }

    /**
     * API AJAX tính trước phí vận chuyển (GHN hoặc biểu phí fallback) khi khách đổi khu vực nhận hàng.
     */
    public function previewShippingFee(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout,
        AddressBookService $addressBook
    ): JsonResponse {
        $data = $request->validate([
            'saved_address_id' => ['nullable', 'integer', 'min:1'],
            'to_province_id' => ['nullable', 'integer', 'min:1'],
            'to_district_id' => ['nullable', 'integer', 'min:1'],
            'to_ward_code' => ['nullable', 'string', 'max:30'],
            'to_ward_id_v2' => ['nullable', 'integer', 'min:1'],
            'to_address_v2' => ['nullable', 'string', 'max:500'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ]);

        $selectedAddress = Auth::check() && ! empty($data['saved_address_id'])
            ? $addressBook->findForAccount((int) Auth::id(), (int) $data['saved_address_id'])
            : null;

        if (Auth::check() && ! empty($data['saved_address_id']) && $selectedAddress === null) {
            return response()->json(['success' => false, 'message' => 'Địa chỉ nhận hàng không hợp lệ.'], 422);
        }

        $shippingDestination = $selectedAddress ? [
            'to_province_id' => $selectedAddress->to_province_id,
            'to_ward_id_v2' => $selectedAddress->to_ward_id_v2,
            'to_address_v2' => trim($selectedAddress->dia_chi_chi_tiet.', '.$selectedAddress->phuong_xa.', '.$selectedAddress->tinh_thanh),
        ] : [
            'to_province_id' => isset($data['to_province_id']) ? (int) $data['to_province_id'] : null,
            'to_district_id' => isset($data['to_district_id']) ? (int) $data['to_district_id'] : null,
            'to_ward_code' => isset($data['to_ward_code']) ? trim((string) $data['to_ward_code']) : null,
            'to_ward_id_v2' => isset($data['to_ward_id_v2']) ? (int) $data['to_ward_id_v2'] : null,
            'to_address_v2' => isset($data['to_address_v2']) ? trim((string) $data['to_address_v2']) : null,
        ];
        Session::put('checkout_shipping_address', $shippingDestination);

        $cart = $cartService->getCart();
        if ($cart === []) {
            return response()->json([
                'success' => false,
                'message' => 'Giỏ hàng đang trống.',
            ], 422);
        }

        $selectedCart = $cartService->getSelectedCart($cart);
        if ($selectedCart === []) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.',
            ], 422);
        }

        $voucherCode = $data['voucher_code'] ?? Session::get('checkout_voucher_code');
        $voucherCode = is_string($voucherCode) && trim($voucherCode) !== '' ? trim($voucherCode) : null;

        try {
            $quote = $checkout->quote($selectedCart, $voucherCode, false, $shippingDestination);
        } catch (ValidationException $exception) {
            if (array_key_exists('voucher_code', $exception->errors())) {
                $quote = $checkout->quote($selectedCart, null, false, $shippingDestination);
            } else {
                throw $exception;
            }
        }

        return response()->json($this->formatCheckoutSummaryPayload(
            $quote,
            (string) ($quote['shipping_note'] ?? 'Đã cập nhật phí vận chuyển.')
        ));
    }

    /**
     * Proxy nhẹ lấy Tỉnh/Quận/Phường từ GHN Master Data để không lộ token ở trình duyệt.
     */
    public function ghnLocations(Request $request, GhnShippingService $ghnShipping): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:provinces,districts,wards,provinces_new,wards_new'],
            'province_id' => ['nullable', 'integer', 'min:1'],
            'district_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $items = match ($data['type']) {
            'provinces' => $ghnShipping->getProvinces(),
            'districts' => isset($data['province_id']) ? $ghnShipping->getDistricts((int) $data['province_id']) : [],
            'wards' => isset($data['district_id']) ? $ghnShipping->getWards((int) $data['district_id']) : [],
            'provinces_new' => $ghnShipping->getProvincesNew(),
            'wards_new' => isset($data['province_id']) ? $ghnShipping->getWardsNew((int) $data['province_id']) : [],
        };

        return response()->json([
            'success' => true,
            'configured' => $ghnShipping->isConfigured(),
            'items' => $items,
        ]);
    }

    /**
     * Lấy thông tin tài khoản đang đăng nhập để điền sẵn vào form đặt hàng.
     *
     * @return array<string, string>
     */
    private function prefillAuthenticatedCustomer(?DiaChi $selectedAddress = null): array
    {
        if (! auth()->check()) {
            return [];
        }

        /** @var TaiKhoan $account */
        $account = auth()->user();
        $defaultAddress = $selectedAddress;

        if ($defaultAddress === null && Schema::hasTable('dia_chis')) {
            $defaultAddress = app(AddressBookService::class)->getDefaultOrLatestForAccount((int) $account->getKey());
        }

        $addressText = (string) ($defaultAddress?->dia_chi_chi_tiet ?? $account->dia_chi ?? '');

        return [
            'ten_nguoi_nhan' => filled($defaultAddress?->ten_nguoi_nhan)
                ? (string) $defaultAddress->ten_nguoi_nhan
                : (string) ($account->ho_ten ?? ''),
            'email_nguoi_nhan' => (string) ($account->email ?? ''),
            'sdt_nguoi_nhan' => filled($defaultAddress?->sdt_nguoi_nhan)
                ? (string) $defaultAddress->sdt_nguoi_nhan
                : (string) ($account->so_dien_thoai ?? ''),
            'dia_chi_nguoi_nhan' => $addressText,
            'dia_chi_chi_tiet' => (string) ($defaultAddress?->dia_chi_chi_tiet ?? ''),
            'tinh_thanh' => (string) ($defaultAddress?->tinh_thanh ?? ''),
            'quan_huyen' => (string) ($defaultAddress?->quan_huyen ?? ''),
            'phuong_xa' => (string) ($defaultAddress?->phuong_xa ?? ''),
        ];
    }

    /**
     * @param  EloquentCollection<int, DiaChi>  $savedAddresses
     */
    private function resolveSelectedSavedAddress(Request $request, EloquentCollection $savedAddresses): ?DiaChi
    {
        if ($savedAddresses->isEmpty()) {
            return null;
        }

        $requestedId = filter_var(
            $request->input('saved_address_id', $request->old('saved_address_id')),
            FILTER_VALIDATE_INT
        );

        if ($requestedId !== false && $requestedId > 0) {
            $matched = $savedAddresses->firstWhere('id', (int) $requestedId);
            if ($matched !== null) {
                return $matched;
            }
        }

        return $savedAddresses->first(fn (DiaChi $addr): bool => $addr->isDefaultAddress())
            ?? $savedAddresses->first();
    }

    /**
     * Áp dụng voucher tại bước thanh toán.
     */
    public function applyVoucher(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout
    ): JsonResponse|RedirectResponse {
        $data = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
        ], [
            'voucher_code.required' => 'Vui lòng nhập mã giảm giá.',
            'voucher_code.max' => 'Mã giảm giá không được vượt quá 50 ký tự.',
        ]);

        $cart = $cartService->getCart();

        if ($cart === []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giỏ hàng đang trống.',
                ], 422);
            }

            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $selectedCart = $cartService->getSelectedCart($cart);

        if ($selectedCart === []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.',
                ], 422);
            }

            return redirect()
                ->route('shop.cart')
                ->with('error', 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.');
        }

        $voucherCode = Str::upper(trim($data['voucher_code']));
        $shippingDestination = $this->resolveCheckoutShippingDestination($request, true);

        // quote() kiểm tra trạng thái, thời hạn, lượt dùng, đơn tối thiểu
        // và tính lại tổng tiền trước khi lưu mã vào session.
        $quote = $checkout->quote($selectedCart, $voucherCode, false, $shippingDestination);

        if (empty($quote['voucher_code'])) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Không thể áp dụng mã giảm giá này.',
            ]);
        }

        Session::put('checkout_voucher_code', $quote['voucher_code']);
        Session::put('checkout_voucher_manual', true);
        Session::forget('checkout_voucher_removed_manually');

        // AJAX: chỉ trả dữ liệu giảm giá để checkout cập nhật tại chỗ,
        // không redirect và không làm mất thông tin người nhận đang nhập.
        if ($request->expectsJson()) {
            return response()->json($this->formatCheckoutSummaryPayload(
                $quote,
                'Áp dụng mã giảm giá thành công.'
            ));
        }

        return redirect()
            ->route('shop.checkout')
            ->with('success', 'Áp dụng mã giảm giá thành công.');
    }

    /**
     * Gỡ voucher đang áp dụng tại bước thanh toán.
     */
    public function removeVoucher(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout
    ): JsonResponse|RedirectResponse {
        Session::forget([
            'checkout_voucher_code',
            'checkout_voucher_manual',
        ]);
        Session::put('checkout_voucher_removed_manually', true);

        $cart = $cartService->getCart();

        if ($cart === []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giỏ hàng đang trống.',
                ], 422);
            }

            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $selectedCart = $cartService->getSelectedCart($cart);

        if ($selectedCart === []) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.',
                ], 422);
            }

            return redirect()
                ->route('shop.cart')
                ->with('error', 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.');
        }

        $shippingDestination = $this->resolveCheckoutShippingDestination($request, true);

        // Tính lại tổng tiền không có voucher, vẫn giữ các khuyến mãi sản phẩm.
        $quote = $checkout->quote($selectedCart, null, false, $shippingDestination);

        if ($request->expectsJson()) {
            return response()->json($this->formatCheckoutSummaryPayload(
                $quote,
                'Đã gỡ mã giảm giá.'
            ));
        }

        return redirect()
            ->route('shop.checkout')
            ->with('success', 'Đã gỡ mã giảm giá.');
    }

    /**
     * Xử lý đặt hàng.
     */
    public function placeOrder(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout,
        AddressBookService $addressBook,
        VnPayService $vnPayService
    ): RedirectResponse {
        $customer = $request->validate([
            'ten_nguoi_nhan' => [
                'required_without:saved_address_id',
                'nullable',
                'string',
                'max:100',
            ],
            'email_nguoi_nhan' => [
                'required_without:saved_address_id',
                'nullable',
                'email',
                'max:255',
            ],
            'sdt_nguoi_nhan' => [
                'required_without:saved_address_id',
                'nullable',
                'string',
                'max:15',
            ],
            'dia_chi_nguoi_nhan' => [
                'required_without:saved_address_id',
                'nullable',
                'string',
                'max:255',
            ],
            'dia_chi_chi_tiet' => [
                'nullable',
                'string',
                'max:255',
            ],
            'tinh_thanh' => [
                'nullable',
                'string',
                'max:120',
            ],
            'quan_huyen' => [
                'nullable',
                'string',
                'max:100',
            ],
            'phuong_xa' => [
                'nullable',
                'string',
                'max:120',
            ],
            'ghi_chu' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'voucher_code' => [
                'nullable',
                'string',
                'max:50',
            ],
            'saved_address_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:dia_chis,id',
            ],
            'save_address' => [
                'nullable',
                'boolean',
            ],
            'save_address_default' => [
                'nullable',
                'boolean',
            ],
            'is_default' => [
                'nullable',
                'boolean',
            ],
            'to_province_id' => ['nullable', 'integer', 'min:1'],
            'to_district_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'to_ward_code' => ['nullable', 'string', 'max:30'],
            'to_ward_id_v2' => ['nullable', 'integer', 'min:1'],
            'phuong_thuc_thanh_toan_id' => [
                'required',
                'integer',
                'exists:phuong_thuc_thanh_toans,id',
            ],
            'wallet_pin' => [
                'nullable',
                'string',
                'max:10',
            ],
        ]);

        if (! empty($customer['saved_address_id'])) {
            $savedAddress = Auth::check()
                ? $addressBook->findForAccount((int) Auth::id(), (int) $customer['saved_address_id'])
                : null;
            if ($savedAddress === null) {
                throw ValidationException::withMessages([
                    'saved_address_id' => 'Địa chỉ nhận hàng không hợp lệ. Vui lòng chọn lại địa chỉ trong sổ địa chỉ.',
                ]);
            }

            // Dữ liệu người nhận luôn lấy từ sổ địa chỉ phía máy chủ, không tin các hidden input từ trình duyệt.
            if (app(GhnShippingService::class)->isConfigured()
                && app(GhnShippingService::class)->getProvincesNew() !== []
                && (! $savedAddress->to_province_id || ! $savedAddress->to_ward_id_v2)) {
                throw ValidationException::withMessages([
                    'saved_address_id' => 'Địa chỉ này chưa có mã Tỉnh/Thành và Phường/Xã GHN. Hãy sửa địa chỉ trong Sổ địa chỉ rồi thử lại.',
                ]);
            }

            $customer['ten_nguoi_nhan'] = (string) $savedAddress->ten_nguoi_nhan;
            $customer['email_nguoi_nhan'] = (string) (Auth::user()->email ?? '');
            $customer['sdt_nguoi_nhan'] = (string) $savedAddress->sdt_nguoi_nhan;
            $customer['dia_chi_nguoi_nhan'] = (string) $savedAddress->dia_chi_chi_tiet;
            $customer['dia_chi_chi_tiet'] = (string) $savedAddress->dia_chi_chi_tiet;
            $customer['tinh_thanh'] = (string) ($savedAddress->tinh_thanh ?? '');
            $customer['phuong_xa'] = (string) ($savedAddress->phuong_xa ?? '');
            $customer['quan_huyen'] = null;
            $customer['to_province_id'] = $savedAddress->to_province_id;
            $customer['to_ward_id_v2'] = $savedAddress->to_ward_id_v2;
            $customer['to_district_id'] = null;
            $customer['to_ward_code'] = null;
            $customer['save_address'] = false;
        } else {
            $customer['save_address'] = Auth::check() && $request->boolean('save_address');
        }
        $customer['save_address_default'] = $request->boolean('save_address_default') || $request->boolean('is_default');

        $paymentMethod = DB::table('phuong_thuc_thanh_toans')
            ->where(
                'id',
                $customer['phuong_thuc_thanh_toan_id']
            )
            ->where('trang_thai', true)
            ->first();

        if (! $paymentMethod) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Phương thức thanh toán không khả dụng.',
            ]);
        }

        $resolvedCode = Order::resolvePaymentMethodCode($paymentMethod);
        $isCOD = $resolvedCode === 'COD';
        $isWallet = $resolvedCode === 'WALLET';
        $isSePay = $resolvedCode === 'SEPAY';
        $isVnPay = $resolvedCode === 'VNPAY';
        $isMoMo = $resolvedCode === 'MOMO';
        $isZaloPay = $resolvedCode === 'ZALOPAY';

        if (! $isCOD && ! $isWallet && ! $isSePay && ! $isVnPay && ! $isMoMo && ! $isZaloPay) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'Checkout chỉ hỗ trợ COD, Ví AOVU, SePay, VNPay, MoMo hoặc ZaloPay.',
            ]);
        }

        if ($isVnPay && ! $vnPayService->isConfigured()) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'VNPay chưa được cấu hình đầy đủ.',
            ]);
        }

        $moMoService = app(MoMoService::class);
        if ($isMoMo && ! $moMoService->isConfigured()) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'MoMo Sandbox chưa được cấu hình đầy đủ.',
            ]);
        }

        $zaloPayService = app(ZaloPayService::class);
        if ($isZaloPay && ! $zaloPayService->isConfigured()) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'ZaloPay Sandbox chưa được cấu hình đầy đủ.',
            ]);
        }

        $sePayService = app(SePayService::class);
        if ($isSePay && (! Auth::check() || ! $sePayService->isConfigured())) {
            throw ValidationException::withMessages([
                'phuong_thuc_thanh_toan_id' => 'SePay chưa được cấu hình đầy đủ. Vui lòng chọn COD hoặc Ví AOVU, hoặc cấu hình SePay trước.',
            ]);
        }

        $cart = $cartService->getCart();

        if ($cart === []) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $selectedCart = $cartService->getSelectedCart($cart);

        if ($selectedCart === []) {
            return redirect()
                ->route('shop.cart')
                ->with('error', 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.')
                ->withErrors(['cart' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.']);
        }

        $confirmation = $checkout->placeOrder(
            $customer,
            $selectedCart,
            $customer['voucher_code'] ?? null,
            (int) $customer['phuong_thuc_thanh_toan_id']
        );

        if (Auth::check()) {
            UserNotification::notifyAccount(
                accountId: (int) Auth::id(),
                type: 'order_placed',
                title: 'Đặt hàng thành công '.$confirmation['order_code'],
                message: 'Đơn hàng trị giá '.number_format((int) $confirmation['total'], 0, ',', '.').'₫ đã được tiếp nhận.',
                url: route('account.orders.index')
            );
        }

        if (! empty($customer['email_nguoi_nhan'])) {
            try {
                Mail::to((string) $customer['email_nguoi_nhan'])
                    ->send(new OrderPlacedMail($confirmation, $customer));
            } catch (\Throwable) {
                // Không làm gián đoạn luồng đặt hàng nếu SMTP chưa cấu hình.
            }
        }

        Session::forget('checkout_voucher_code');
        Session::forget('checkout_shipping_address');

        if ($isSePay) {
            $intent = $sePayService->createIntent((int) Auth::id(), (int) $confirmation['total'], 'order', (string) $confirmation['order_code']);

            return redirect()->route('sepay.payment', ['reference' => $intent->reference_code]);
        }

        if ($isVnPay) {
            Session::put('pending_vnpay_order_code', (string) $confirmation['order_code']);
            $paymentUrl = $vnPayService->createPaymentUrl(
                (string) $confirmation['order_code'],
                (int) round((float) $confirmation['total']),
                (string) ($request->ip() ?: '127.0.0.1')
            );

            return redirect()->away($paymentUrl);
        }

        if ($isMoMo) {
            try {
                $paymentUrl = $moMoService->createPaymentUrl(
                    (string) $confirmation['order_code'],
                    (int) round((float) $confirmation['total'])
                );
            } catch (ValidationException $exception) {
                $checkout->cancelUnpaidOrder(
                    (string) $confirmation['order_code'],
                    auth()->check() ? (int) auth()->id() : null
                );
                throw $exception;
            }

            return redirect()->away($paymentUrl);
        }

        if ($isZaloPay) {
            try {
                $appUser = Auth::check() ? 'aovu_user_'.Auth::id() : 'aovu_guest';
                $paymentUrl = $zaloPayService->createPaymentUrl(
                    (string) $confirmation['order_code'],
                    (int) round((float) $confirmation['total']),
                    $appUser
                );
            } catch (ValidationException $exception) {
                $checkout->cancelUnpaidOrder(
                    (string) $confirmation['order_code'],
                    auth()->check() ? (int) auth()->id() : null
                );
                throw $exception;
            }

            return redirect()->away($paymentUrl);
        }

        Session::forget([
            'checkout_voucher_manual',
            'checkout_voucher_removed_manually',
        ]);

        Session::put(
            'last_order_confirmation',
            $confirmation
        );

        return redirect()
            ->route('shop.checkout.success')
            ->with('success', 'Đơn hàng của bạn đã được ghi nhận.');
    }

    /**
     * Callback trình duyệt khách quay về từ cổng VNPay (Return URL).
     */
    public function vnpayReturn(
        Request $request,
        CheckoutService $checkout,
        VnPayService $vnPayService
    ): View|RedirectResponse|JsonResponse|Response {
        $result = $checkout->handleVnPayCallback($request->query(), $vnPayService);
        $status = (string) ($result['status'] ?? 'invalid_signature');
        $order = $result['order'] ?? null;

        if (in_array($status, ['paid', 'already_paid'], true) && $order !== null) {
            Session::forget('pending_vnpay_order_code');
            Session::put('last_order_confirmation', [
                'order_code' => (string) $order->ma_don_hang,
                'subtotal' => max(0, (int) ($order->tien_hang ?? 0) - (int) ($order->tien_giam_khuyen_mai ?? 0)),
                'shipping_fee' => (int) ($order->phi_van_chuyen ?? 0),
                'total_discount' => (int) ($order->tien_giam ?? 0),
                'total' => (int) round((float) ($order->tong_tien ?? 0)),
                'payment_method' => 'Thanh toán trực tuyến qua VNPay',
                'payment_status_label' => 'Đã thanh toán',
            ]);

            return redirect()
                ->route('shop.checkout.success')
                ->with('success', (string) ($result['message'] ?? 'Thanh toán VNPay thành công.'));
        }

        $isRejected = in_array($status, ['invalid_signature', 'order_not_found', 'amount_mismatch'], true);
        $httpCode = $isRejected ? 400 : 200;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'status' => $status,
                'code' => $result['rsp_code'] ?? '99',
                'message' => $result['message'] ?? 'Giao dịch VNPay không thành công.',
            ], $httpCode);
        }

        $canManageUnpaidOrder = ! $isRejected
            && $order !== null
            && (int) ($order->trang_thai ?? -1) === Order::STATUS_PENDING
            && (int) ($order->trang_thai_thanh_toan ?? -1) === Order::PAYMENT_UNPAID
            && $this->canAccessUnpaidVnPayOrder($order);

        return response()->view('storefront.checkout-vnpay-failed', [
            'status' => $status,
            'message' => (string) ($result['message'] ?? 'Giao dịch thanh toán chưa hoàn tất.'),
            'order' => $isRejected ? null : $order,
            'canRetryOrCancel' => $canManageUnpaidOrder,
        ], $httpCode);
    }

    /**
     * Webhook IPN từ VNPay (Server-to-Server).
     */
    public function vnpayIpn(
        Request $request,
        CheckoutService $checkout,
        VnPayService $vnPayService
    ): JsonResponse {
        $result = $checkout->handleVnPayCallback($request->query(), $vnPayService);

        return response()->json([
            'RspCode' => (string) ($result['rsp_code'] ?? '99'),
            'Message' => (string) ($result['message'] ?? 'Unknown error'),
        ]);
    }

    /**
     * Callback trình duyệt khách quay về từ MoMo Sandbox (Return URL).
     */
    public function momoReturn(
        Request $request,
        CheckoutService $checkout,
        MoMoService $moMoService
    ): View|RedirectResponse|JsonResponse|Response {
        $result = $checkout->handleMoMoCallback($request->query(), $moMoService);

        return $this->respondOnlineGatewayReturn(
            $request,
            $result,
            'Thanh toán trực tuyến qua MoMo'
        );
    }

    /**
     * Webhook IPN từ MoMo Sandbox (Server-to-Server POST).
     */
    public function momoIpn(
        Request $request,
        CheckoutService $checkout,
        MoMoService $moMoService
    ): JsonResponse {
        $result = $checkout->handleMoMoCallback($request->all(), $moMoService);
        $status = (string) ($result['status'] ?? 'invalid_signature');
        $resultCode = in_array($status, ['paid', 'already_paid', 'order_cancelled'], true) ? 0 : 1;

        return response()->json([
            'resultCode' => $resultCode,
            'message' => (string) ($result['message'] ?? 'Unknown error'),
        ]);
    }

    /**
     * Callback trình duyệt khách quay về từ ZaloPay Sandbox (Redirect URL).
     */
    public function zaloPayReturn(
        Request $request,
        CheckoutService $checkout,
        ZaloPayService $zaloPayService
    ): View|RedirectResponse|JsonResponse|Response {
        $result = $checkout->handleZaloPayReturn($request->query(), $zaloPayService);

        return $this->respondOnlineGatewayReturn(
            $request,
            $result,
            'Thanh toán trực tuyến qua ZaloPay'
        );
    }

    /**
     * Webhook Callback từ ZaloPay Sandbox (Server-to-Server POST).
     */
    public function zaloPayCallback(
        Request $request,
        CheckoutService $checkout,
        ZaloPayService $zaloPayService
    ): JsonResponse {
        $result = $checkout->handleZaloPayCallback($request->all(), $zaloPayService);
        $status = (string) ($result['status'] ?? 'invalid_signature');
        $returnCode = match (true) {
            in_array($status, ['paid', 'already_paid', 'order_cancelled'], true) => 1,
            $status === 'invalid_signature' => -1,
            default => 0,
        };

        return response()->json([
            'return_code' => $returnCode,
            'return_message' => (string) ($result['message'] ?? 'Unknown error'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function respondOnlineGatewayReturn(
        Request $request,
        array $result,
        string $paymentMethodLabel
    ): View|RedirectResponse|JsonResponse|Response {
        $status = (string) ($result['status'] ?? 'invalid_signature');
        $order = $result['order'] ?? null;

        if (in_array($status, ['paid', 'already_paid'], true) && $order !== null) {
            Session::put('last_order_confirmation', [
                'order_code' => (string) $order->ma_don_hang,
                'subtotal' => max(0, (int) ($order->tien_hang ?? 0) - (int) ($order->tien_giam_khuyen_mai ?? 0)),
                'shipping_fee' => (int) ($order->phi_van_chuyen ?? 0),
                'total_discount' => (int) ($order->tien_giam ?? 0),
                'total' => (int) round((float) ($order->tong_tien ?? 0)),
                'payment_method' => $paymentMethodLabel,
                'payment_status_label' => 'Đã thanh toán',
            ]);

            return redirect()
                ->route('shop.checkout.success')
                ->with('success', (string) ($result['message'] ?? 'Thanh toán thành công.'));
        }

        $isRejected = in_array($status, ['invalid_signature', 'order_not_found', 'amount_mismatch'], true);
        $httpCode = $isRejected ? 400 : 200;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'status' => $status,
                'code' => $result['rsp_code'] ?? '99',
                'message' => $result['message'] ?? 'Giao dịch thanh toán không thành công.',
            ], $httpCode);
        }

        return response()->view('storefront.checkout-vnpay-failed', [
            'status' => $status,
            'message' => (string) ($result['message'] ?? 'Giao dịch thanh toán chưa hoàn tất.'),
            'order' => $isRejected ? null : $order,
            'canRetryOrCancel' => false,
        ], $httpCode);
    }

    /**
     * Cho phép khách thử thanh toán lại qua VNPay cho đơn đang chờ thanh toán.
     */
    public function retryVnPay(
        Request $request,
        string $orderCode,
        VnPayService $vnPayService
    ): RedirectResponse {
        $order = DB::table('don_hangs')->where('ma_don_hang', $orderCode)->first();
        abort_if($order === null || ! $this->canAccessUnpaidVnPayOrder($order), 403);

        if ((int) $order->trang_thai_thanh_toan === Order::PAYMENT_PAID) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Đơn hàng này đã được thanh toán trước đó.');
        }

        if ((int) $order->trang_thai === Order::STATUS_CANCELLED || ! $vnPayService->isConfigured()) {
            return redirect()
                ->route('shop.products.index')
                ->with('error', 'Không thể thực hiện thanh toán lại cho đơn hàng này.');
        }

        $paymentUrl = $vnPayService->createPaymentUrl(
            (string) $order->ma_don_hang,
            (int) round((float) $order->tong_tien),
            (string) ($request->ip() ?: '127.0.0.1')
        );

        return redirect()->away($paymentUrl);
    }

    /**
     * Cho phép khách hủy đơn chờ thanh toán VNPay an toàn (hoàn lại tồn kho & voucher, không cộng trùng).
     */
    public function cancelVnPay(
        string $orderCode,
        CheckoutService $checkout
    ): RedirectResponse {
        $order = DB::table('don_hangs')->where('ma_don_hang', $orderCode)->first();
        abort_if($order === null || ! $this->canAccessUnpaidVnPayOrder($order), 403);

        $cancelled = $checkout->cancelUnpaidOrder(
            $orderCode,
            auth()->check() ? (int) auth()->id() : null
        );
        Session::forget('pending_vnpay_order_code');

        if (! $cancelled) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Đơn hàng đã được xử lý hoặc hủy trước đó.');
        }

        return redirect()
            ->route('shop.products.index')
            ->with('success', 'Đã hủy đơn hàng chờ thanh toán '.$orderCode.'.');
    }

    private function canAccessUnpaidVnPayOrder(object $order): bool
    {
        if (auth()->check() && (int) ($order->tai_khoan_id ?? 0) === (int) auth()->id()) {
            return true;
        }

        return Session::get('pending_vnpay_order_code') === (string) ($order->ma_don_hang ?? '');
    }

    /**
     * Trang xác nhận đơn hàng.
     */
    public function orderConfirmation(): View|RedirectResponse
    {
        $confirmation = Session::pull(
            'last_order_confirmation'
        );

        if (! is_array($confirmation)) {
            return redirect()->route('shop.products.index');
        }

        if (! empty($confirmation['bank_transfer'])) {
            return view('storefront.checkout-bank-transfer', [
                'confirmation' => $confirmation,
            ]);
        }

        return view('storefront.checkout-success', [
            'confirmation' => $confirmation,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function resolveSavedVoucherCodes(): array
    {
        $codes = collect((array) Session::get('saved_voucher_codes', []))
            ->map(fn ($code): string => Str::upper(trim((string) $code)))
            ->filter();

        if (Auth::check() && Schema::hasTable('tai_khoan_vouchers') && Schema::hasTable('vouchers')) {
            $dbCodes = DB::table('tai_khoan_vouchers')
                ->join('vouchers', 'vouchers.id', '=', 'tai_khoan_vouchers.voucher_id')
                ->where('tai_khoan_vouchers.tai_khoan_id', (int) Auth::id())
                ->pluck('vouchers.ma_voucher')
                ->map(fn ($code): string => Str::upper(trim((string) $code)))
                ->filter();

            $codes = $codes->merge($dbCodes);
        }

        return $codes->unique()->values()->all();
    }

    /**
     * Đọc thông tin Quận/Huyện & Phường/Xã giao hàng từ request, old() hoặc session checkout.
     *
     * @return array{to_province_id: ?int, to_district_id: ?int, to_ward_code: ?string}
     */
    private function resolveCheckoutShippingDestination(
        Request $request,
        bool $persistFromRequest = false,
        ?DiaChi $selectedSavedAddress = null
    ): array {
        $session = Session::get('checkout_shipping_address', []);
        $session = is_array($session) ? $session : [];
        if ($request->hasAny(['to_province_id', 'to_district_id', 'to_ward_code', 'to_ward_id_v2'])) {
            $provinceId = filter_var($request->input('to_province_id'), FILTER_VALIDATE_INT);
            $districtId = filter_var($request->input('to_district_id'), FILTER_VALIDATE_INT);
            $wardCode = trim((string) $request->input('to_ward_code', ''));
            $wardId = filter_var($request->input('to_ward_id_v2'), FILTER_VALIDATE_INT);
            $resolved = [
                'to_province_id' => ($provinceId !== false && $provinceId > 0) ? (int) $provinceId : null,
                'to_district_id' => ($districtId !== false && $districtId > 0) ? (int) $districtId : null,
                'to_ward_code' => $wardCode !== '' ? $wardCode : null,
                'to_ward_id_v2' => ($wardId !== false && $wardId > 0) ? (int) $wardId : null,
                'to_address_v2' => trim((string) $request->input('to_address_v2', $request->input('dia_chi_nguoi_nhan', ''))),
            ];
            if ($persistFromRequest) {
                Session::put('checkout_shipping_address', $resolved);
            }

            return $resolved;
        }
        if ($selectedSavedAddress === null && $request->filled('saved_address_id') && auth()->check()) {
            $selectedSavedAddress = app(AddressBookService::class)->findForAccount((int) auth()->id(), (int) $request->input('saved_address_id'));
        }
        if ($selectedSavedAddress === null && auth()->check()) {
            $selectedSavedAddress = app(AddressBookService::class)->getDefaultOrLatestForAccount((int) auth()->id());
        }
        if ($selectedSavedAddress) {
            return [
                'to_province_id' => $selectedSavedAddress->to_province_id,
                'to_district_id' => $selectedSavedAddress->to_district_id,
                'to_ward_code' => $selectedSavedAddress->to_ward_code,
                'to_ward_id_v2' => $selectedSavedAddress->to_ward_id_v2,
                'to_address_v2' => $selectedSavedAddress->dia_chi_chi_tiet.', '.$selectedSavedAddress->phuong_xa.', '.$selectedSavedAddress->tinh_thanh,
            ];
        }

        return [
            'to_province_id' => $request->old('to_province_id', $session['to_province_id'] ?? null),
            'to_district_id' => $request->old('to_district_id', $session['to_district_id'] ?? null),
            'to_ward_code' => $request->old('to_ward_code', $session['to_ward_code'] ?? null),
            'to_ward_id_v2' => $request->old('to_ward_id_v2', $session['to_ward_id_v2'] ?? null),
            'to_address_v2' => $request->old('dia_chi_nguoi_nhan', $session['to_address_v2'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private function formatCheckoutSummaryPayload(array $quote, string $message): array
    {
        return [
            'success' => true,
            'message' => $message,
            'voucher_code' => $quote['voucher_code'] ?? null,
            'gross_total' => (int) ($quote['gross_total'] ?? 0),
            'promotion_discount' => (int) ($quote['promotion_discount'] ?? 0),
            'subtotal' => (int) ($quote['subtotal'] ?? 0),
            'voucher_discount' => (int) ($quote['voucher_discount'] ?? 0),
            'shipping_fee' => (int) ($quote['shipping_fee'] ?? 0),
            'shipping_source' => (string) ($quote['shipping_source'] ?? 'fallback_no_address'),
            'shipping_is_fallback' => (bool) ($quote['shipping_is_fallback'] ?? false),
            'shipping_provider' => (string) ($quote['shipping_provider'] ?? 'Biểu phí tiêu chuẩn'),
            'shipping_note' => (string) ($quote['shipping_note'] ?? ''),
            'free_shipping_threshold' => (int) ($quote['free_shipping_threshold'] ?? SettingService::int('free_shipping_threshold', CheckoutService::FREE_SHIPPING_THRESHOLD, 0)),
            'total' => (int) ($quote['total'] ?? 0),
            'estimated_points' => (int) floor(((int) ($quote['total'] ?? 0)) / max(1, SettingService::int('loyalty_vnd_per_point', 10000, 1))),
        ];
    }
}
