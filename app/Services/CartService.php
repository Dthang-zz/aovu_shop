<?php

namespace App\Services;

use App\Models\ChiTietGioHang;
use App\Models\GioHang;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const SESSION_KEY = 'storefront_cart';

    public const MAX_ITEM_QUANTITY = 100;

    public function __construct(
        private PromotionPricingService $promotionPricing
    ) {}

    /**
     * Lấy giỏ hàng hiện tại dưới dạng mảng chuẩn hóa cho CheckoutService.
     *
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    public function getCart(): array
    {
        if (Auth::check() && $this->hasDatabaseCartTables()) {
            return $this->getDatabaseCart((int) Auth::id());
        }

        return $this->getSessionCart();
    }

    /**
     * Tổng số lượng sản phẩm trong giỏ hàng hiện tại.
     */
    public function count(): int
    {
        return array_sum(array_map(
            static fn (array $item): int => (int) ($item['quantity'] ?? 0),
            $this->getCart()
        ));
    }

    /**
     * Thêm sản phẩm hoặc biến thể vào giỏ hàng, kiểm tra tồn kho thực tế.
     *
     * @return array{cart_key: string, product_id: int, variant_id: ?int, quantity: int, available_stock: int, cart_count: int}
     */
    public function addItem(int $productId, ?int $variantId, int $quantity): array
    {
        $this->assertValidQuantity($quantity);

        [$product, $variant, $availableStock] = $this->resolvePurchasableTarget($productId, $variantId);
        $key = $this->buildItemKey($product->id, $variant?->id);

        if (Auth::check() && $this->hasDatabaseCartTables()) {
            $nextQuantity = DB::transaction(function () use ($product, $variant, $quantity, $availableStock): int {
                $cartModel = GioHang::query()->firstOrCreate([
                    'tai_khoan_id' => (int) Auth::id(),
                ]);

                $detail = $this->findDatabaseDetail($cartModel->id, $product->id, $variant?->id, true);
                $currentQty = $detail ? (int) $detail->so_luong : 0;
                $nextQuantity = $currentQty + $quantity;

                $this->assertQuantityWithinLimits($nextQuantity, $availableStock);

                if ($detail) {
                    $detail->update([
                        'san_pham_id' => $product->id,
                        'so_luong' => $nextQuantity,
                    ]);
                } else {
                    ChiTietGioHang::query()->create([
                        'gio_hang_id' => $cartModel->id,
                        'san_pham_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'so_luong' => $nextQuantity,
                    ]);
                }

                return $nextQuantity;
            });
        } else {
            $cart = $this->getSessionCart();
            $currentQty = (int) ($cart[$key]['quantity'] ?? 0);
            $nextQuantity = $currentQty + $quantity;

            $this->assertQuantityWithinLimits($nextQuantity, $availableStock);

            $cart[$key] = [
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity' => $nextQuantity,
            ];
            Session::put(self::SESSION_KEY, $cart);
        }

        return [
            'cart_key' => $key,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $nextQuantity,
            'available_stock' => $availableStock,
            'cart_count' => $this->count(),
        ];
    }

    /**
     * Cập nhật số lượng của một dòng trong giỏ hàng, kiểm tra tồn kho thực tế.
     *
     * @return array{cart_key: string, product_id: int, variant_id: ?int, quantity: int, available_stock: int, cart_count: int}|null
     */
    public function updateItemQuantity(string $itemKey, int $quantity): ?array
    {
        $this->assertValidQuantity($quantity);

        $parsed = $this->parseItemKey($itemKey);
        if ($parsed === null) {
            return null;
        }

        if (Auth::check() && $this->hasDatabaseCartTables()) {
            $cartModel = GioHang::query()
                ->where('tai_khoan_id', (int) Auth::id())
                ->first();

            if (! $cartModel) {
                return null;
            }

            return DB::transaction(function () use ($cartModel, $parsed, $itemKey, $quantity): ?array {
                $detail = $this->findDatabaseDetailByParsedKey($cartModel->id, $parsed, true);
                if (! $detail) {
                    return null;
                }

                $productId = (int) ($detail->san_pham_id ?: $detail->variant?->product_id);
                $variantId = $detail->product_variant_id ? (int) $detail->product_variant_id : null;

                [$product, $variant, $availableStock] = $this->resolvePurchasableTarget($productId, $variantId, 'quantity');
                $this->assertQuantityWithinLimits($quantity, $availableStock);

                $detail->update([
                    'san_pham_id' => $product->id,
                    'so_luong' => $quantity,
                ]);

                return [
                    'cart_key' => $itemKey,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $quantity,
                    'available_stock' => $availableStock,
                    'cart_count' => $this->count(),
                ];
            });
        }

        $cart = $this->getSessionCart();
        if (! isset($cart[$itemKey])) {
            return null;
        }

        $productId = (int) $cart[$itemKey]['product_id'];
        $variantId = $cart[$itemKey]['variant_id'] ? (int) $cart[$itemKey]['variant_id'] : null;

        [$product, $variant, $availableStock] = $this->resolvePurchasableTarget($productId, $variantId, 'quantity');
        $this->assertQuantityWithinLimits($quantity, $availableStock);

        $cart[$itemKey]['quantity'] = $quantity;
        Session::put(self::SESSION_KEY, $cart);

        return [
            'cart_key' => $itemKey,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $quantity,
            'available_stock' => $availableStock,
            'cart_count' => $this->count(),
        ];
    }

    /**
     * Xóa một sản phẩm khỏi giỏ hàng.
     */
    public function removeItem(string $itemKey): bool
    {
        $parsed = $this->parseItemKey($itemKey);
        if ($parsed === null) {
            return false;
        }

        if (Auth::check() && $this->hasDatabaseCartTables()) {
            $cartModel = GioHang::query()
                ->where('tai_khoan_id', (int) Auth::id())
                ->first();

            if (! $cartModel) {
                return false;
            }

            $detail = $this->findDatabaseDetailByParsedKey($cartModel->id, $parsed);
            if (! $detail) {
                return false;
            }

            $detail->delete();

            return true;
        }

        $cart = $this->getSessionCart();
        if (! isset($cart[$itemKey])) {
            return false;
        }

        unset($cart[$itemKey]);
        Session::put(self::SESSION_KEY, $cart);

        return true;
    }

    /**
     * Xóa toàn bộ giỏ hàng hiện tại (cả Session và Database nếu đã đăng nhập).
     */
    public function clear(): void
    {
        $this->clearSession();
        $this->clearDatabaseCart();
    }

    /**
     * Xóa giỏ hàng lưu trong Session.
     */
    public function clearSession(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    /**
     * Xóa giỏ hàng lưu trong Database của tài khoản đang đăng nhập (hoặc tài khoản chỉ định).
     */
    public function clearDatabaseCart(?int $accountId = null): void
    {
        $resolvedAccountId = $accountId ?? (Auth::check() ? (int) Auth::id() : null);

        if ($resolvedAccountId === null || ! $this->hasDatabaseCartTables()) {
            return;
        }

        $cartModel = GioHang::query()
            ->where('tai_khoan_id', $resolvedAccountId)
            ->first();

        if ($cartModel) {
            $cartModel->chiTiets()->delete();
        }
    }

    /**
     * Gộp giỏ hàng Session (storefront_cart) vào Database khi khách đăng nhập thành công.
     */
    public function mergeSessionToAccount(int $accountId): void
    {
        $sessionCart = $this->normalizeCart(Session::get(self::SESSION_KEY, []));

        if ($sessionCart === [] || ! $this->hasDatabaseCartTables()) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        DB::transaction(function () use ($accountId, $sessionCart): void {
            $cartModel = GioHang::query()->firstOrCreate([
                'tai_khoan_id' => $accountId,
            ]);

            // Khóa các dòng chi tiết hiện có của giỏ hàng để tránh race condition khi gộp.
            $cartModel->chiTiets()->lockForUpdate()->get();

            foreach ($sessionCart as $item) {
                $product = Product::query()
                    ->where('trang_thai', true)
                    ->find($item['product_id']);

                if (! $product) {
                    continue;
                }

                $variant = null;
                if ($item['variant_id'] !== null) {
                    $variant = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->where('status', 'active')
                        ->find($item['variant_id']);

                    if (! $variant) {
                        continue;
                    }

                    $availableStock = (int) $variant->stock;
                } else {
                    if ($product->variants()->where('status', 'active')->exists()) {
                        continue;
                    }

                    $availableStock = (int) $product->so_luong_ton;
                }

                if ($availableStock <= 0) {
                    continue;
                }

                $existing = $this->findDatabaseDetail($cartModel->id, $product->id, $variant?->id, true);
                $existingQty = $existing ? (int) $existing->so_luong : 0;
                $mergedQty = min($existingQty + (int) $item['quantity'], $availableStock, self::MAX_ITEM_QUANTITY);

                if ($mergedQty <= 0) {
                    continue;
                }

                if ($existing) {
                    $existing->update([
                        'san_pham_id' => $product->id,
                        'so_luong' => $mergedQty,
                    ]);
                } else {
                    ChiTietGioHang::query()->create([
                        'gio_hang_id' => $cartModel->id,
                        'san_pham_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'so_luong' => $mergedQty,
                    ]);
                }
            }
        });

        Session::forget(self::SESSION_KEY);
    }

    /**
     * Cấu trúc quote rỗng khi giỏ hàng không có sản phẩm.
     *
     * @return array<string, mixed>
     */
    public function emptyQuote(): array
    {
        return [
            'lines' => [],
            'gross_total' => 0,
            'promotion_discount' => 0,
            'subtotal' => 0,
            'voucher_discount' => 0,
            'total_discount' => 0,
            'shipping_fee' => 0,
            'free_shipping_threshold' => CheckoutService::FREE_SHIPPING_THRESHOLD,
            'total' => 0,
            'voucher' => null,
            'voucher_code' => null,
            'has_unavailable_items' => false,
        ];
    }

    /**
     * Tạo dữ liệu hiển thị an toàn khi có dòng trong giỏ bị lỗi tồn kho hoặc ngừng kinh doanh,
     * giúp người dùng vẫn mở được trang /cart để điều chỉnh hoặc xóa sản phẩm.
     *
     * @param  array<string, array{product_id: int, variant_id: ?int, quantity: int}>  $cart
     * @return array<string, mixed>
     */
    public function buildSafeDisplayQuote(array $cart): array
    {
        if ($cart === []) {
            return $this->emptyQuote();
        }

        $productIds = array_values(array_unique(array_column($cart, 'product_id')));
        $products = Product::query()
            ->with(['images'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $productsWithActiveVariants = $productIds !== []
            ? ProductVariant::query()
                ->whereIn('product_id', $productIds)
                ->where('status', 'active')
                ->distinct()
                ->pluck('product_id')
                ->map(fn ($id): int => (int) $id)
                ->all()
            : [];

        $variantIds = collect($cart)->pluck('variant_id')->filter()->unique()->values();
        $variants = $variantIds->isNotEmpty()
            ? ProductVariant::query()->whereIn('id', $variantIds)->get()->keyBy('id')
            : collect();

        $promotions = $this->promotionPricing->promotionsFor($products->values());
        $lines = [];
        $grossTotal = 0;
        $promotionDiscount = 0;
        $hasUnavailableItems = false;

        foreach ($cart as $key => $item) {
            $product = $products->get($item['product_id']);
            $variant = $item['variant_id'] ? $variants->get($item['variant_id']) : null;
            $quantity = (int) $item['quantity'];

            if (! $product) {
                $hasUnavailableItems = true;
                $lines[] = [
                    'cart_key' => $key,
                    'product' => null,
                    'product_name' => 'Sản phẩm không còn tồn tại (#'.$item['product_id'].')',
                    'variant' => null,
                    'variant_id' => $item['variant_id'],
                    'variant_label' => '',
                    'quantity' => $quantity,
                    'available_stock' => 0,
                    'original_price' => 0,
                    'unit_price' => 0,
                    'line_gross' => 0,
                    'promotion_discount' => 0,
                    'line_total' => 0,
                    'promotion' => null,
                    'is_unavailable' => true,
                    'stock_issue_message' => 'Sản phẩm đã ngừng kinh doanh',
                ];

                continue;
            }

            $basePrice = ($variant && $variant->price !== null)
                ? (int) $variant->price
                : (int) $product->gia_san_pham;
            $price = $this->promotionPricing->price($basePrice, $promotions[$product->id] ?? null);
            $lineGross = $price['original_price'] * $quantity;
            $lineDiscount = $price['discount_amount'] * $quantity;
            $lineSubtotal = $price['sale_price'] * $quantity;
            $grossTotal += $lineGross;
            $promotionDiscount += $lineDiscount;

            $attributes = $variant?->attribute_values ?? [];
            if ($variant && $attributes === []) {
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
            $variantLabel = collect($attributes)->map(fn ($value, $name) => $name.': '.$value)->implode(' / ');

            $hasActiveVariants = in_array((int) $product->id, $productsWithActiveVariants, true);
            $isUnavailable = false;
            $stockIssueMessage = null;

            if (! (bool) $product->trang_thai) {
                $isUnavailable = true;
                $stockIssueMessage = 'Sản phẩm đã ngừng kinh doanh';
                $availableStock = 0;
            } elseif ($item['variant_id'] !== null) {
                if (! $variant || (int) $variant->product_id !== (int) $product->id || $variant->status !== 'active') {
                    $isUnavailable = true;
                    $stockIssueMessage = 'Phân loại sản phẩm đã ngừng kinh doanh';
                    $availableStock = 0;
                } else {
                    $availableStock = max(0, (int) $variant->stock);
                }
            } elseif ($hasActiveVariants) {
                $isUnavailable = true;
                $stockIssueMessage = 'Vui lòng chọn phân loại sản phẩm mới';
                $availableStock = 0;
            } else {
                $availableStock = max(0, (int) $product->so_luong_ton);
            }

            if (! $isUnavailable) {
                if ($availableStock <= 0) {
                    $isUnavailable = true;
                    $stockIssueMessage = 'Sản phẩm đã hết hàng';
                } elseif ($quantity > $availableStock) {
                    $isUnavailable = true;
                    $stockIssueMessage = "Chỉ còn {$availableStock} sản phẩm trong kho";
                } elseif ($quantity > self::MAX_ITEM_QUANTITY) {
                    $isUnavailable = true;
                    $stockIssueMessage = 'Mỗi phân loại chỉ được mua tối đa '.self::MAX_ITEM_QUANTITY.' sản phẩm';
                }
            }

            $hasUnavailableItems = $hasUnavailableItems || $isUnavailable;

            $lines[] = [
                'cart_key' => $key,
                'product' => $product,
                'product_name' => $product->ten_san_pham,
                'variant' => $variant,
                'variant_id' => $variant?->id,
                'variant_label' => $variantLabel,
                'quantity' => $quantity,
                'available_stock' => $availableStock,
                'original_price' => $price['original_price'],
                'unit_price' => $price['sale_price'],
                'line_gross' => $lineGross,
                'promotion_discount' => $lineDiscount,
                'line_total' => $lineSubtotal,
                'promotion' => $price['promotion'],
                'is_unavailable' => $isUnavailable,
                'stock_issue_message' => $stockIssueMessage,
            ];
        }

        $subtotal = max(0, $grossTotal - $promotionDiscount);
        $shippingFee = $subtotal > 0 && $subtotal < CheckoutService::FREE_SHIPPING_THRESHOLD
            ? CheckoutService::STANDARD_SHIPPING_FEE
            : 0;

        return [
            'lines' => $lines,
            'gross_total' => $grossTotal,
            'promotion_discount' => $promotionDiscount,
            'subtotal' => $subtotal,
            'voucher_discount' => 0,
            'total_discount' => $promotionDiscount,
            'shipping_fee' => $shippingFee,
            'free_shipping_threshold' => CheckoutService::FREE_SHIPPING_THRESHOLD,
            'total' => $subtotal + $shippingFee,
            'voucher' => null,
            'voucher_code' => null,
            'has_unavailable_items' => $hasUnavailableItems,
        ];
    }

    /**
     * Trích xuất trạng thái tồn kho/hợp lệ của từng dòng trong giỏ hàng cho phản hồi AJAX.
     *
     * @return array<string, array{is_unavailable: bool, stock_issue_message: ?string, available_stock: int}>
     */
    public function extractLineStates(array $quote): array
    {
        $states = [];
        foreach ($quote['lines'] ?? [] as $line) {
            $cartKey = $line['cart_key'] ?? null;
            if (! is_string($cartKey) || $cartKey === '') {
                continue;
            }

            $availableStock = $line['available_stock']
                ?? ($line['variant']
                    ? (int) $line['variant']->stock
                    : (int) ($line['product']?->so_luong_ton ?? 0));

            $states[$cartKey] = [
                'is_unavailable' => (bool) ($line['is_unavailable'] ?? false),
                'stock_issue_message' => $line['stock_issue_message'] ?? null,
                'available_stock' => max(0, (int) $availableStock),
            ];
        }

        return $states;
    }

    /**
     * Chuẩn hóa mảng giỏ hàng theo key duy nhất cho mỗi biến thể hoặc sản phẩm.
     *
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    public function normalizeCart(array $cart): array
    {
        $normalized = [];

        foreach ($cart as $item) {
            if (! is_array($item)) {
                continue;
            }

            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $variantId = filter_var($item['variant_id'] ?? null, FILTER_VALIDATE_INT);

            if ($productId === false || $quantity === false || $productId < 1 || $quantity < 1) {
                continue;
            }

            $variantId = ($variantId !== false && $variantId > 0) ? (int) $variantId : null;
            $key = $this->buildItemKey((int) $productId, $variantId);

            $normalized[$key] = [
                'product_id' => (int) $productId,
                'variant_id' => $variantId,
                'quantity' => (int) (($normalized[$key]['quantity'] ?? 0) + $quantity),
            ];
        }

        return $normalized;
    }

    /**
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    private function getSessionCart(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        $normalized = $this->normalizeCart(is_array($raw) ? $raw : []);

        if ($normalized !== $raw) {
            Session::put(self::SESSION_KEY, $normalized);
        }

        return $normalized;
    }

    /**
     * Khóa và đọc giỏ hàng Database của tài khoản trong transaction thanh toán
     * để tránh xử lý trùng đơn khi gửi nhiều yêu cầu đặt hàng đồng thời.
     *
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    public function lockAndGetDatabaseCart(int $accountId): array
    {
        if (! $this->hasDatabaseCartTables()) {
            return [];
        }

        $cartModel = GioHang::query()
            ->where('tai_khoan_id', $accountId)
            ->lockForUpdate()
            ->first();

        if (! $cartModel) {
            return [];
        }

        $details = $cartModel->chiTiets()
            ->with('variant')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        return $this->mapDatabaseDetailsToCart($details);
    }

    /**
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    private function getDatabaseCart(int $accountId): array
    {
        $cartModel = GioHang::query()
            ->with(['chiTiets.variant'])
            ->where('tai_khoan_id', $accountId)
            ->first();

        if (! $cartModel) {
            return [];
        }

        return $this->mapDatabaseDetailsToCart($cartModel->chiTiets);
    }

    /**
     * @param  iterable<int, ChiTietGioHang>  $details
     * @return array<string, array{product_id: int, variant_id: ?int, quantity: int}>
     */
    private function mapDatabaseDetailsToCart(iterable $details): array
    {
        $items = [];
        foreach ($details as $detail) {
            $productId = (int) ($detail->san_pham_id ?: $detail->variant?->product_id);
            $variantId = $detail->product_variant_id ? (int) $detail->product_variant_id : null;
            $quantity = (int) $detail->so_luong;

            if ($productId < 1 || $quantity < 1) {
                continue;
            }

            $key = $this->buildItemKey($productId, $variantId);
            $items[$key] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => (int) (($items[$key]['quantity'] ?? 0) + $quantity),
            ];
        }

        return $items;
    }

    /**
     * Kiểm tra sản phẩm, biến thể và trả về tồn kho thực tế.
     *
     * @return array{0: Product, 1: ?ProductVariant, 2: int}
     */
    private function resolvePurchasableTarget(
        int $productId,
        ?int $variantId,
        string $variantErrorKey = 'variant_id'
    ): array {
        $product = Product::query()->where('trang_thai', true)->find($productId);
        if (! $product) {
            throw ValidationException::withMessages([
                $variantErrorKey => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
            ]);
        }

        $hasActiveVariants = $product->variants()->where('status', 'active')->exists();
        $variant = null;

        if ($hasActiveVariants) {
            if (empty($variantId)) {
                throw ValidationException::withMessages([
                    $variantErrorKey => 'Vui lòng chọn đầy đủ thuộc tính sản phẩm.',
                ]);
            }

            $variant = $product->variants()->where('status', 'active')->find($variantId);
            if (! $variant) {
                throw ValidationException::withMessages([
                    $variantErrorKey => 'Biến thể sản phẩm không hợp lệ hoặc đã ngừng kinh doanh.',
                ]);
            }

            $availableStock = (int) $variant->stock;
        } else {
            if (! empty($variantId)) {
                throw ValidationException::withMessages([
                    $variantErrorKey => 'Sản phẩm này không có biến thể hợp lệ.',
                ]);
            }

            $availableStock = (int) $product->so_luong_ton;
        }

        if ($availableStock <= 0) {
            throw ValidationException::withMessages([
                'quantity' => $variant
                    ? 'Phân loại sản phẩm đã chọn hiện đã hết hàng.'
                    : 'Sản phẩm này hiện đã hết hàng.',
            ]);
        }

        return [$product, $variant, $availableStock];
    }

    private function assertValidQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Số lượng phải lớn hơn 0.',
            ]);
        }

        if ($quantity > self::MAX_ITEM_QUANTITY) {
            throw ValidationException::withMessages([
                'quantity' => 'Mỗi phân loại chỉ được mua tối đa '.self::MAX_ITEM_QUANTITY.' sản phẩm.',
            ]);
        }
    }

    private function assertQuantityWithinLimits(int $quantity, int $availableStock): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Số lượng phải lớn hơn 0.',
            ]);
        }

        if ($quantity > $availableStock) {
            throw ValidationException::withMessages([
                'quantity' => "Số lượng vượt quá tồn kho hiện tại (chỉ còn {$availableStock} sản phẩm).",
            ]);
        }

        if ($quantity > self::MAX_ITEM_QUANTITY) {
            throw ValidationException::withMessages([
                'quantity' => 'Mỗi phân loại chỉ được mua tối đa '.self::MAX_ITEM_QUANTITY.' sản phẩm trong giỏ hàng.',
            ]);
        }
    }

    private function buildItemKey(int $productId, ?int $variantId): string
    {
        return $variantId ? 'variant-'.$variantId : 'product-'.$productId;
    }

    /**
     * @return array{type: 'variant'|'product', id: int}|null
     */
    private function parseItemKey(string $itemKey): ?array
    {
        if (! preg_match('/^(variant|product)-(\d+)$/', $itemKey, $matches)) {
            return null;
        }

        $id = (int) $matches[2];
        if ($id < 1) {
            return null;
        }

        return [
            'type' => $matches[1],
            'id' => $id,
        ];
    }

    private function findDatabaseDetail(
        int $cartId,
        int $productId,
        ?int $variantId,
        bool $lock = false
    ): ?ChiTietGioHang {
        $query = ChiTietGioHang::query()->where('gio_hang_id', $cartId);

        if ($variantId !== null) {
            $query->where('product_variant_id', $variantId);
        } else {
            $query->where('san_pham_id', $productId)->whereNull('product_variant_id');
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * @param  array{type: 'variant'|'product', id: int}  $parsed
     */
    private function findDatabaseDetailByParsedKey(
        int $cartId,
        array $parsed,
        bool $lock = false
    ): ?ChiTietGioHang {
        $query = ChiTietGioHang::query()->where('gio_hang_id', $cartId);

        if ($parsed['type'] === 'variant') {
            $query->where('product_variant_id', $parsed['id']);
        } else {
            $query->where('san_pham_id', $parsed['id'])->whereNull('product_variant_id');
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function hasDatabaseCartTables(): bool
    {
        return Schema::hasTable('gio_hangs') && Schema::hasTable('chi_tiet_gio_hangs');
    }
}
