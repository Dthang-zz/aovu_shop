<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
    public function index(Request $request, PromotionPricingService $pricing): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'min:1'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'min:1'],
            'collection' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'rating' => ['nullable', 'integer', 'in:3,4,5'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,popular'],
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

        if (Schema::hasTable('danh_gias')) {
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

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $query->orderBy('gia_san_pham')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('gia_san_pham')->orderByDesc('id'),
            'popular' => $query->orderByDesc('da_ban')->orderByDesc('luot_xem')->orderByDesc('id'),
            default => $query->orderByDesc('ngay_nhap')->orderByDesc('id'),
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
     * Chi tiết sản phẩm.
     */
    public function show(Product $product, PromotionPricingService $pricing): View
    {
        abort_unless($product->trang_thai, 404);

        $promotion = $pricing->promotionsFor(collect([$product]))[$product->id] ?? null;
        $variants = $product->variants()->where('status', 'active')->orderBy('id')->get();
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
            if ($hasReviewStatus) {
                $summaryQuery->where(fn ($q) => $q->whereNull('trang_thai')->orWhere('trang_thai', 1));
            }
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

            if ($hasReviewStatus) {
                $reviewQuery->where(fn ($q) => $q->whereNull('reviews.trang_thai')->orWhere('reviews.trang_thai', 1));
            }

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

        return view('storefront.products.show', [
            'product' => $product,
            'variants' => $variants,
            'variantAttributes' => $variantAttributes,
            'quote' => $pricing->price((int) $product->gia_san_pham, $promotion),
            'reviews' => $reviews,
            'reviewSummary' => $reviewSummary,
        ]);
    }

    /**
     * Thêm sản phẩm vào giỏ hàng.
     */
    public function addToCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:san_phams,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $product = Product::query()->where('trang_thai', true)->findOrFail($data['product_id']);
        $availableVariants = $product->variants()->where('status', 'active')->exists();
        $variant = null;
        if ($availableVariants) {
            if (empty($data['variant_id'])) {
                throw ValidationException::withMessages(['variant_id' => 'Vui lòng chọn đầy đủ thuộc tính sản phẩm.']);
            }
            $variant = $product->variants()->where('status', 'active')->find($data['variant_id']);
            if (! $variant) {
                throw ValidationException::withMessages(['variant_id' => 'Biến thể sản phẩm không hợp lệ hoặc đã ngừng kinh doanh.']);
            }
        } elseif (! empty($data['variant_id'])) {
            throw ValidationException::withMessages(['variant_id' => 'Sản phẩm này không có biến thể hợp lệ.']);
        }

        $cart = $this->normalizeCart(Session::get('storefront_cart', []));
        $key = $variant ? 'variant-'.$variant->id : 'product-'.$product->id;
        $nextQuantity = (int) ($cart[$key]['quantity'] ?? 0) + (int) $data['quantity'];
        $availableStock = $variant ? (int) $variant->stock : (int) $product->so_luong_ton;

        if ($nextQuantity > $availableStock) {
            return back()->withErrors([
                'quantity' => 'Số lượng vượt quá tồn kho hiện tại của phân loại đã chọn.',
            ])->withInput();
        }

        $cart[$key] = [
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $nextQuantity,
        ];
        Session::put('storefront_cart', $cart);

        return redirect()->route('shop.cart')->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    /**
     * Trang giỏ hàng.
     */
    public function cart(CheckoutService $checkout): View|RedirectResponse
    {
        $cart = $this->normalizeCart(Session::get('storefront_cart', []));
        Session::put('storefront_cart', $cart);

        if ($cart === []) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $quote = $checkout->quote($cart);
        $savedCodes = $this->resolveSavedVoucherCodes();
        $evaluatedVouchers = $checkout->evaluateAvailableVouchers((int) $quote['subtotal'], $savedCodes);
        $bestVoucherCode = $checkout->findBestVoucherCode((int) $quote['subtotal'], $savedCodes);
        $bestVoucherInfo = $bestVoucherCode !== null
            ? collect($evaluatedVouchers)->firstWhere('code', $bestVoucherCode)
            : null;

        return view('storefront.cart', [
            'quote' => $quote,
            'bestVoucherInfo' => $bestVoucherInfo,
            'activeVoucherCode' => Session::get('checkout_voucher_code'),
        ]);
    }

    /**
     * Cập nhật số lượng trong giỏ hàng.
     */
    public function updateCart(Request $request, string $item): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $cart = $this->normalizeCart(Session::get('storefront_cart', []));
        if (! isset($cart[$item])) {
            abort(404);
        }

        $product = Product::query()->findOrFail($cart[$item]['product_id']);
        $variant = ! empty($cart[$item]['variant_id'])
            ? $product->variants()->where('status', 'active')->find($cart[$item]['variant_id'])
            : null;
        if (! empty($cart[$item]['variant_id']) && ! $variant) {
            return back()->withErrors(['quantity' => 'Phân loại này hiện không còn kinh doanh.']);
        }
        $quantity = (int) $data['quantity'];
        $availableStock = $variant ? (int) $variant->stock : (int) $product->so_luong_ton;
        if ($quantity > $availableStock) {
            return back()->withErrors([
                'quantity' => 'Số lượng vượt quá tồn kho hiện tại của phân loại đã chọn.',
            ])->withInput();
        }

        $cart[$item]['quantity'] = $quantity;
        Session::put('storefront_cart', $cart);

        return redirect()->route('shop.cart')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    /**
     * Xóa sản phẩm khỏi giỏ hàng.
     */
    public function removeFromCart(string $item): RedirectResponse
    {
        $cart = $this->normalizeCart(Session::get('storefront_cart', []));

        if (! isset($cart[$item])) {
            abort(404);
        }

        unset($cart[$item]);

        Session::put('storefront_cart', $cart);

        return redirect()
            ->route('shop.cart')
            ->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * Trang thanh toán (tự động chọn mã giảm giá được giảm nhiều nhất nếu khách chưa tự chọn/gỡ).
     */
    public function checkout(
        Request $request,
        CheckoutService $checkout
    ): View|RedirectResponse {
        $cart = $this->normalizeCart(Session::get('storefront_cart', []));

        if ($cart === []) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $baseQuote = $checkout->quote($cart, null);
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
                $quote = $checkout->quote($cart, $queryCode);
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
                $quote = $checkout->quote($cart, $sessionCode);
                $voucherCode = $quote['voucher_code'];
            } catch (ValidationException) {
                Session::forget(['checkout_voucher_code', 'checkout_voucher_manual']);
                if ($bestCode !== null) {
                    $quote = $checkout->quote($cart, $bestCode);
                    $voucherCode = $quote['voucher_code'];
                    $autoAppliedVoucher = $voucherCode !== null;
                }
            }
        } elseif ($bestCode !== null) {
            $quote = $checkout->quote($cart, $bestCode);
            $voucherCode = $quote['voucher_code'];
            $autoAppliedVoucher = $voucherCode !== null;
        }

        if ($voucherCode !== null) {
            Session::put('checkout_voucher_code', $voucherCode);
        } else {
            Session::forget('checkout_voucher_code');
        }

        $paymentMethods = Schema::hasTable('phuong_thuc_thanh_toans')
            ? DB::table('phuong_thuc_thanh_toans')
                ->where('trang_thai', true)
                ->orderBy('id')
                ->get()
            : collect();

        $customer = $this->prefillCheckoutCustomer();

        return view('storefront.checkout', [
            'quote' => $quote,
            'customer' => $customer,
            'paymentMethods' => $paymentMethods,
            'voucherCode' => $voucherCode,
            'bankTransfer' => config('aovu_payment.bank_transfer'),
            'eligibleVouchers' => $eligibleVouchers,
            'autoAppliedVoucher' => $autoAppliedVoucher,
            'savedVoucherCodes' => $savedCodes,
            'estimatedPoints' => (int) floor(((int) ($quote['total'] ?? 0)) / 10000),
        ]);
    }

    /**
     * Áp dụng voucher tại bước thanh toán.
     */
    public function applyVoucher(
        Request $request,
        CheckoutService $checkout
    ): JsonResponse|RedirectResponse {
        $data = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
        ], [
            'voucher_code.required' => 'Vui lòng nhập mã giảm giá.',
            'voucher_code.max' => 'Mã giảm giá không được vượt quá 50 ký tự.',
        ]);

        $cart = $this->normalizeCart(Session::get('storefront_cart', []));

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

        $voucherCode = Str::upper(trim($data['voucher_code']));

        // quote() kiểm tra trạng thái, thời hạn, lượt dùng, đơn tối thiểu
        // và tính lại tổng tiền trước khi lưu mã vào session.
        $quote = $checkout->quote($cart, $voucherCode);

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
            return response()->json([
                'success' => true,
                'message' => 'Áp dụng mã giảm giá thành công.',
                'voucher_code' => $quote['voucher_code'],
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'voucher_discount' => (int) $quote['voucher_discount'],
                'total' => (int) $quote['total'],
                'estimated_points' => (int) floor(((int) $quote['total']) / 10000),
            ]);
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
        CheckoutService $checkout
    ): JsonResponse|RedirectResponse {
        Session::forget([
            'checkout_voucher_code',
            'checkout_voucher_manual',
        ]);
        Session::put('checkout_voucher_removed_manually', true);

        $cart = $this->normalizeCart(Session::get('storefront_cart', []));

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

        // Tính lại tổng tiền không có voucher, vẫn giữ các khuyến mãi sản phẩm.
        $quote = $checkout->quote($cart, null);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gỡ mã giảm giá.',
                'voucher_code' => null,
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'voucher_discount' => (int) $quote['voucher_discount'],
                'total' => (int) $quote['total'],
                'estimated_points' => (int) floor(((int) $quote['total']) / 10000),
            ]);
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
        CheckoutService $checkout
    ): RedirectResponse {
        $customer = $request->validate([
            'ten_nguoi_nhan' => [
                'required',
                'string',
                'max:100',
            ],
            'email_nguoi_nhan' => [
                'required',
                'email',
                'max:255',
            ],
            'sdt_nguoi_nhan' => [
                'required',
                'string',
                'max:15',
            ],
            'dia_chi_nguoi_nhan' => [
                'required',
                'string',
                'max:255',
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
            'phuong_thuc_thanh_toan_id' => [
                'required',
                'integer',
                'exists:phuong_thuc_thanh_toans,id',
            ],
        ]);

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

        $cart = $this->normalizeCart(Session::get('storefront_cart', []));

        if ($cart === []) {
            return redirect()
                ->route('shop.products.index')
                ->with('info', 'Giỏ hàng đang trống.');
        }

        $confirmation = $checkout->placeOrder(
            $customer,
            $cart,
            $customer['voucher_code'] ?? null,
            (int) $customer['phuong_thuc_thanh_toan_id']
        );

        // Nếu khách chọn chuyển khoản, tạo QR VietQR theo đúng mã đơn và số tiền.
        $paymentMethodName = Str::lower((string) ($paymentMethod->ten_phuong_thuc ?? ''));
        $isBankTransfer = Str::contains($paymentMethodName, [
            'chuyển khoản',
            'ngân hàng',
            'bank transfer',
        ]);

        if ($isBankTransfer) {
            $bank = config('aovu_payment.bank_transfer');
            $transferContent = 'AOVU '.$confirmation['order_code'];

            $qrUrl = 'https://img.vietqr.io/image/'
                .rawurlencode((string) $bank['bank_bin'])
                .'-'
                .rawurlencode((string) $bank['account_number'])
                .'-'
                .rawurlencode((string) ($bank['qr_template'] ?? 'compact2'))
                .'.svg?'
                .http_build_query([
                    'amount' => (int) $confirmation['total'],
                    'addInfo' => $transferContent,
                    'accountName' => $bank['account_name'],
                ], '', '&', PHP_QUERY_RFC3986);

            $confirmation['bank_transfer'] = [
                'bank_name' => $bank['bank_name'],
                'bank_bin' => $bank['bank_bin'],
                'account_number' => $bank['account_number'],
                'account_name' => $bank['account_name'],
                'transfer_content' => $transferContent,
                'amount' => (int) $confirmation['total'],
                'qr_url' => $qrUrl,
            ];

            // Đơn chỉ được đánh dấu đã thanh toán sau khi cửa hàng đối soát giao dịch.
            $confirmation['payment_status_label'] = 'Chưa thanh toán';
        }

        Session::forget([
            'storefront_cart',
            'checkout_voucher_code',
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
     * @return array<string, string>
     */
    private function prefillCheckoutCustomer(): array
    {
        if (! Auth::check()) {
            return [];
        }

        $user = Auth::user();
        $addressText = '';

        if (Schema::hasTable('dia_chis')) {
            $defaultAddr = DB::table('dia_chis')
                ->where('tai_khoan_id', (int) $user->id)
                ->orderByDesc('mac_dinh')
                ->orderByDesc('id')
                ->first();

            if ($defaultAddr !== null) {
                $parts = array_filter([
                    trim((string) ($defaultAddr->dia_chi_chi_tiet ?? '')),
                    trim((string) ($defaultAddr->phuong_xa ?? '')),
                    trim((string) ($defaultAddr->quan_huyen ?? '')),
                    trim((string) ($defaultAddr->tinh_thanh ?? '')),
                ]);
                $addressText = implode(', ', $parts);
            }
        }

        return [
            'ten_nguoi_nhan' => (string) ($user->ho_ten ?? ''),
            'email_nguoi_nhan' => (string) ($user->email ?? ''),
            'sdt_nguoi_nhan' => (string) ($user->so_dien_thoai ?? ''),
            'dia_chi_nguoi_nhan' => $addressText,
        ];
    }

    /** Normalize and merge cart rows while keeping each selected variant separate. */
    private function normalizeCart(array $cart): array
    {
        $normalized = [];
        foreach ($cart as $item) {
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $variantId = filter_var($item['variant_id'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $quantity === false || $productId < 1 || $quantity < 1) {
                continue;
            }
            $variantId = ($variantId !== false && $variantId > 0) ? (int) $variantId : null;
            $key = $variantId ? 'variant-'.$variantId : 'product-'.$productId;
            $normalized[$key] = [
                'product_id' => (int) $productId,
                'variant_id' => $variantId,
                'quantity' => (int) (($normalized[$key]['quantity'] ?? 0) + $quantity),
            ];
        }

        return $normalized;
    }
}
