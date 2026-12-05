<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PromotionPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorefrontController extends Controller
{
    /**
     * Trang danh sách sản phẩm.
     */
    public function index(PromotionPricingService $pricing): View
    {
        $products = Product::query()
            ->where('trang_thai', true)
            ->orderByDesc('noi_bat')
            ->orderByDesc('id')
            ->get();

        return view('storefront.products.index', [
            'banners' => Banner::query()->active()->ordered()->get(),
            'products' => $products,
            'quotes' => $pricing->quotes($products),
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
                if ($variant->color) $attributes['Màu sắc'] = $variant->color;
                if ($variant->size) $attributes['Kích thước'] = $variant->size;
                if ($attributes === []) $attributes['Phân loại'] = $variant->sku;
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
            $reviewSummary = DB::table('danh_gias')
                ->where('san_pham_id', $product->id)
                ->selectRaw('COUNT(*) as total, AVG(so_sao) as average_rating')
                ->first();

            $reviewColumns = [
                'reviews.so_sao',
                'reviews.noi_dung',
                'reviews.ngay_dang',
                'accounts.ho_ten as customer_name',
            ];
            $reviewColumns[] = Schema::hasColumn('danh_gias', 'phan_hoi')
                ? 'reviews.phan_hoi'
                : DB::raw('NULL as phan_hoi');

            $reviews = DB::table('danh_gias as reviews')
                ->leftJoin('tai_khoans as accounts', 'accounts.id', '=', 'reviews.tai_khoan_id')
                ->where('reviews.san_pham_id', $product->id)
                ->orderByDesc('reviews.ngay_dang')
                ->orderByDesc('reviews.id')
                ->limit(10)
                ->get($reviewColumns);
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

        return view('storefront.cart', [
            'quote' => $quote,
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
     * Trang thanh toán.
     */
    public function checkout(
        Request $request,
        CartService $cartService,
        CheckoutService $checkout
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

        // Chỉ lấy voucher tại bước thanh toán
        $queryVoucherCode = $request->query('voucher_code');
        $voucherCode = $queryVoucherCode ?? Session::get('checkout_voucher_code');

        $voucherCode = is_string($voucherCode)
            ? trim($voucherCode)
            : null;

        // Tính tổng tiền và giảm giá voucher tại checkout theo các sản phẩm đã chọn
        try {
            $quote = $checkout->quote($selectedCart, $voucherCode);
        } catch (ValidationException $exception) {
            if ($queryVoucherCode === null && Session::has('checkout_voucher_code') && array_key_exists('voucher_code', $exception->errors())) {
                Session::forget('checkout_voucher_code');
                $voucherCode = null;
                $quote = $checkout->quote($selectedCart, null);
            } else {
                throw $exception;
            }
        }

        // Lưu mã voucher hợp lệ trong session checkout
        if ($quote['voucher_code'] !== null) {
            Session::put(
                'checkout_voucher_code',
                $quote['voucher_code']
            );

            $voucherCode = $quote['voucher_code'];
        }

        $customer = $this->prefillAuthenticatedCustomer();

        $paymentMethods = DB::table('phuong_thuc_thanh_toans')
            ->where('trang_thai', true)
            ->orderBy('id')
            ->get();

        return view('storefront.checkout', [
            'quote' => $quote,
            'customer' => $customer,
            'paymentMethods' => $paymentMethods,
            'voucherCode' => $voucherCode,
            'bankTransfer' => config('aovu_payment.bank_transfer'),
        ]);
    }

    /**
     * Lấy thông tin tài khoản đang đăng nhập để điền sẵn vào form đặt hàng.
     *
     * @return array<string, string>
     */
    private function prefillAuthenticatedCustomer(): array
    {
        if (! auth()->check()) {
            return [];
        }

        /** @var \App\Models\TaiKhoan $account */
        $account = auth()->user();
        $defaultAddress = null;

        if (Schema::hasTable('dia_chis')) {
            $defaultAddress = $account->diaChiMacDinh()->first()
                ?? $account->diaChis()->orderByDesc('id')->first();
        }

        $addressText = $defaultAddress?->dia_chi_day_du;
        if (! is_string($addressText) || trim($addressText) === '') {
            $addressText = (string) ($account->dia_chi ?? '');
        }

        return [
            'ten_nguoi_nhan' => filled($account->ho_ten)
                ? (string) $account->ho_ten
                : (string) ($defaultAddress?->ten_nguoi_nhan ?? ''),
            'email_nguoi_nhan' => (string) ($account->email ?? ''),
            'sdt_nguoi_nhan' => filled($account->so_dien_thoai)
                ? (string) $account->so_dien_thoai
                : (string) ($defaultAddress?->sdt_nguoi_nhan ?? ''),
            'dia_chi_nguoi_nhan' => $addressText,
        ];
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

        // quote() kiểm tra trạng thái, thời hạn, lượt dùng, đơn tối thiểu
        // và tính lại tổng tiền trước khi lưu mã vào session.
        $quote = $checkout->quote($selectedCart, $voucherCode);

        if (empty($quote['voucher_code'])) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Không thể áp dụng mã giảm giá này.',
            ]);
        }

        Session::put('checkout_voucher_code', $quote['voucher_code']);

        // AJAX: chỉ trả dữ liệu giảm giá để checkout cập nhật tại chỗ,
        // không redirect và không làm mất thông tin người nhận đang nhập.
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Áp dụng mã giảm giá thành công.',
                'voucher_code' => $quote['voucher_code'],
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'voucher_discount' => (int) $quote['voucher_discount'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'free_shipping_threshold' => (int) $quote['free_shipping_threshold'],
                'total' => (int) $quote['total'],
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
        CartService $cartService,
        CheckoutService $checkout
    ): JsonResponse|RedirectResponse {
        Session::forget('checkout_voucher_code');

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

        // Tính lại tổng tiền không có voucher, vẫn giữ các khuyến mãi sản phẩm.
        $quote = $checkout->quote($selectedCart, null);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gỡ mã giảm giá.',
                'voucher_code' => null,
                'gross_total' => (int) $quote['gross_total'],
                'promotion_discount' => (int) $quote['promotion_discount'],
                'subtotal' => (int) $quote['subtotal'],
                'voucher_discount' => (int) $quote['voucher_discount'],
                'shipping_fee' => (int) $quote['shipping_fee'],
                'free_shipping_threshold' => (int) $quote['free_shipping_threshold'],
                'total' => (int) $quote['total'],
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
        CartService $cartService,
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
                'phuong_thuc_thanh_toan_id' =>
                'Phương thức thanh toán không khả dụng.',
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

        // Nếu khách chọn chuyển khoản, tạo QR VietQR theo đúng mã đơn và số tiền.
        $paymentMethodName = Str::lower((string) ($paymentMethod->ten_phuong_thuc ?? ''));
        $isBankTransfer = Str::contains($paymentMethodName, [
            'chuyển khoản',
            'ngân hàng',
            'bank transfer',
        ]);

        if ($isBankTransfer) {
            $bank = config('aovu_payment.bank_transfer');
            $transferContent = 'AOVU ' . $confirmation['order_code'];

            $qrUrl = 'https://img.vietqr.io/image/'
                . rawurlencode((string) $bank['bank_bin'])
                . '-'
                . rawurlencode((string) $bank['account_number'])
                . '-'
                . rawurlencode((string) ($bank['qr_template'] ?? 'compact2'))
                . '.svg?'
                . http_build_query([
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

        Session::forget('checkout_voucher_code');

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

}
