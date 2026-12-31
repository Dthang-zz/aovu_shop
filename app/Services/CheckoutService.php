<?php

namespace App\Services;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use DateTimeImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public const VOUCHER_PERCENTAGE = 1;

    public const FREE_SHIPPING_THRESHOLD = 499_000;

    public const STANDARD_SHIPPING_FEE = 30_000;

    public function __construct(
        private PromotionPricingService $promotionPricing,
        private ?CartService $cartService = null,
        private ?GhnShippingService $ghnShipping = null,
        private ?AddressBookService $addressBook = null
    ) {}

    /**
     * Tính giá giỏ hàng, khuyến mãi, voucher và phí vận chuyển (GHN hoặc fallback tiêu chuẩn).
     *
     * @param  array{to_district_id?: int|string|null, to_ward_code?: string|null}  $shippingDestination
     * @param  array{subtotal: int, quantity: int, shipping: array<string, mixed>}|null  $precomputedShipping
     */
    public function quote(
        array $cart,
        ?string $voucherCode = null,
        bool $lockRows = false,
        array $shippingDestination = [],
        ?array $precomputedShipping = null
    ): array {
        if ($cart === []) {
            throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
        }

        $cartLines = [];
        $productIds = [];
        foreach ($cart as $item) {
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $variantId = filter_var($item['variant_id'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                throw ValidationException::withMessages(['cart' => 'Thông tin sản phẩm trong giỏ hàng không hợp lệ.']);
            }
            $variantId = ($variantId !== false && $variantId > 0) ? (int) $variantId : null;
            $key = $variantId ? 'variant-'.$variantId : 'product-'.$productId;
            $cartLines[$key] = [
                'product_id' => (int) $productId,
                'variant_id' => $variantId,
                'quantity' => (int) (($cartLines[$key]['quantity'] ?? 0) + $quantity),
            ];
            if ($cartLines[$key]['quantity'] > 100) {
                throw ValidationException::withMessages(['cart' => 'Mỗi phân loại chỉ được mua tối đa 100 sản phẩm trong một đơn hàng.']);
            }
            $productIds[] = (int) $productId;
        }

        $productQuery = Product::query()
            ->where('trang_thai', true)
            ->whereIn('id', array_unique($productIds))
            ->orderBy('id');
        if ($lockRows) {
            $productQuery->lockForUpdate();
        }
        $products = $productQuery->get()->keyBy('id');
        if ($products->count() !== count(array_unique($productIds))) {
            throw ValidationException::withMessages(['cart' => 'Một sản phẩm trong giỏ hàng không còn kinh doanh.']);
        }

        $variantIds = collect($cartLines)->pluck('variant_id')->filter()->unique()->values();
        $variants = collect();
        if ($variantIds->isNotEmpty()) {
            $variantQuery = ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->where('status', 'active')
                ->orderBy('id');
            if ($lockRows) {
                $variantQuery->lockForUpdate();
            }
            $variants = $variantQuery->get()->keyBy('id');
            if ($variants->count() !== $variantIds->count()) {
                throw ValidationException::withMessages(['cart' => 'Một phân loại sản phẩm không còn khả dụng. Vui lòng chọn lại.']);
            }
        }

        $promotions = $this->promotionPricing->promotionsFor($products->values());
        $lines = [];
        $grossTotal = 0;
        $promotionDiscount = 0;
        foreach ($cartLines as $key => $cartLine) {
            $product = $products->get($cartLine['product_id']);
            $variant = $cartLine['variant_id'] ? $variants->get($cartLine['variant_id']) : null;
            if ($variant && (int) $variant->product_id !== (int) $product->id) {
                throw ValidationException::withMessages(['cart' => 'Phân loại sản phẩm không khớp với sản phẩm trong giỏ hàng.']);
            }
            if ($variant === null && $cartLine['variant_id'] !== null) {
                throw ValidationException::withMessages(['cart' => 'Phân loại không tồn tại.']);
            }
            if (! $variant && $cartLine['variant_id'] === null
                && $product->variants()->where('status', 'active')->exists()) {
                throw ValidationException::withMessages(['cart' => 'Vui lòng chọn thuộc tính cho sản phẩm "'.$product->ten_san_pham.'" rồi thêm lại vào giỏ hàng.']);
            }
            $quantity = $cartLine['quantity'];
            $availableStock = $variant ? (int) $variant->stock : (int) $product->so_luong_ton;
            if ($availableStock < $quantity) {
                throw ValidationException::withMessages([
                    'cart' => 'Sản phẩm "'.$product->ten_san_pham.'" không còn đủ số lượng cho phân loại đã chọn.',
                ]);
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

            $lines[] = [
                'cart_key' => $key,
                'product' => $product,
                'variant' => $variant,
                'variant_id' => $variant?->id,
                'variant_label' => $variantLabel,
                'quantity' => $quantity,
                'original_price' => $price['original_price'],
                'unit_price' => $price['sale_price'],
                'line_gross' => $lineGross,
                'promotion_discount' => $lineDiscount,
                'line_total' => $lineSubtotal,
                'promotion' => $price['promotion'],
            ];
        }

        if ($grossTotal > 999_999_999_999) {
            throw ValidationException::withMessages(['cart' => 'Tổng giá trị giỏ hàng vượt quá giới hạn cho phép.']);
        }

        $subtotal = $grossTotal - $promotionDiscount;
        $totalQuantity = array_sum(array_map(
            static fn (array $line): int => (int) ($line['quantity'] ?? 0),
            $lines
        ));
        $voucher = $this->findValidVoucher($voucherCode, $subtotal, $lockRows);
        $voucherDiscount = $this->voucherDiscount($voucher, $subtotal);

        if (
            $precomputedShipping !== null
            && $subtotal < self::FREE_SHIPPING_THRESHOLD
            && (int) ($precomputedShipping['subtotal'] ?? -1) === $subtotal
            && (int) ($precomputedShipping['quantity'] ?? -1) === $totalQuantity
        ) {
            $shippingInfo = $precomputedShipping['shipping'];
        } else {
            $shippingInfo = $this->ghnShipping()->calculateShipping($subtotal, $totalQuantity, $shippingDestination);
        }

        $shippingFee = (int) ($shippingInfo['fee'] ?? 0);
        $total = max(0, $subtotal - $voucherDiscount) + $shippingFee;

        return [
            'lines' => $lines,
            'gross_total' => $grossTotal,
            'promotion_discount' => $promotionDiscount,
            'subtotal' => $subtotal,
            'voucher_discount' => $voucherDiscount,
            'total_discount' => $promotionDiscount + $voucherDiscount,
            'shipping_fee' => $shippingFee,
            'shipping_source' => (string) ($shippingInfo['source'] ?? 'fallback_no_address'),
            'shipping_is_fallback' => (bool) ($shippingInfo['is_fallback'] ?? false),
            'shipping_provider' => (string) ($shippingInfo['provider'] ?? 'Biểu phí tiêu chuẩn'),
            'shipping_note' => (string) ($shippingInfo['note'] ?? ''),
            'free_shipping_threshold' => self::FREE_SHIPPING_THRESHOLD,
            'total' => $total,
            'voucher' => $voucher,
            'voucher_code' => $voucher?->ma_voucher,
        ];
    }

    /**
     * Tính phí vận chuyển dựa trên giá trị đơn hàng sau khuyến mãi sản phẩm.
     *
     * @param  array{to_district_id?: int|string|null, to_ward_code?: string|null}  $destination
     */
    public function calculateShippingFee(int $subtotal, int $totalQuantity = 1, array $destination = []): int
    {
        return (int) $this->ghnShipping()->calculateShipping($subtotal, $totalQuantity, $destination)['fee'];
    }

    /**
     * Tạo đơn hàng và lưu phương thức thanh toán.
     */
    public function placeOrder(
        array $customer,
        array $cart,
        ?string $voucherCode,
        int $paymentMethodId
    ): array {
        $shippingDestination = [
            'to_district_id' => $customer['to_district_id'] ?? null,
            'to_ward_code' => $customer['to_ward_code'] ?? null,
            'to_ward_id_v2' => $customer['to_ward_id_v2'] ?? null,
            'to_address_v2' => trim((string) ($customer['dia_chi_nguoi_nhan'] ?? '').', '.(string) ($customer['phuong_xa'] ?? '').', '.(string) ($customer['tinh_thanh'] ?? '')),
        ];

        // Tính trước cước GHN ngoài transaction để không giữ lock DB trong lúc chờ HTTP API.
        $precomputedShipping = $this->precomputeGhnShipping($cart, $shippingDestination);

        $confirmation = DB::transaction(function () use (
            $customer,
            $cart,
            $voucherCode,
            $paymentMethodId,
            $shippingDestination,
            $precomputedShipping
        ): array {

            // Kiểm tra phương thức thanh toán còn hoạt động.
            $paymentMethod = DB::table('phuong_thuc_thanh_toans')
                ->where('id', $paymentMethodId)
                ->where('trang_thai', true)
                ->lockForUpdate()
                ->first();

            if ($paymentMethod === null) {
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'Phương thức thanh toán không khả dụng.',
                ]);
            }

            // Nếu đã đăng nhập, khóa và đọc lại các dòng đang chọn mua trong giỏ hàng DB để chống đặt trùng.
            $lockedCart = $cart;
            if (Auth::check() && Schema::hasTable('gio_hangs') && Schema::hasTable('chi_tiet_gio_hangs')) {
                $lockedCart = $this->cartService()->lockAndGetDatabaseCart((int) Auth::id(), true);
                if ($lockedCart === []) {
                    throw ValidationException::withMessages([
                        'cart' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán hoặc đơn hàng đã được xử lý.',
                    ]);
                }
            } else {
                $lockedCart = $this->cartService()->getSelectedCart($cart);
                if ($lockedCart === []) {
                    throw ValidationException::withMessages([
                        'cart' => 'Vui lòng chọn ít nhất một sản phẩm để thanh toán.',
                    ]);
                }
            }

            // Tính lại giá, phí ship và kiểm tra tồn kho trước khi đặt hàng.
            $quote = $this->quote(
                $lockedCart,
                $voucherCode,
                true,
                $shippingDestination,
                $precomputedShipping
            );

            $orderCode = 'AO'
                .now()->format('ymd')
                .Str::upper(Str::random(8));

            $orderData = [
                'ma_don_hang' => $orderCode,

                'tai_khoan_id' => $this->resolveCustomerAccountId(
                    $customer
                ),

                'ten_nguoi_nhan' => $customer['ten_nguoi_nhan'],
                'email_nguoi_nhan' => $customer['email_nguoi_nhan'],
                'sdt_nguoi_nhan' => $customer['sdt_nguoi_nhan'],
                'dia_chi_nguoi_nhan' => mb_substr(trim((string) $customer['dia_chi_nguoi_nhan'].', '.(string) ($customer['phuong_xa'] ?? '').', '.(string) ($customer['tinh_thanh'] ?? '')), 0, 255),

                'ghi_chu' => $customer['ghi_chu'] ?? null,

                'ngay_dat' => now(),

                'tien_hang' => $quote['gross_total'],
                'phi_van_chuyen' => $quote['shipping_fee'],

                'voucher_id' => $quote['voucher']?->id,

                'tien_giam' => $quote['total_discount'],
                'tong_tien' => $quote['total'],

                // Phương thức thanh toán khách đã chọn.
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,

                // Chưa xác nhận đã thanh toán.
                'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,

                'trang_thai' => Order::STATUS_PENDING,
            ];

            foreach (['tinh_thanh' => $customer['tinh_thanh'] ?? null, 'phuong_xa' => $customer['phuong_xa'] ?? null, 'dia_chi_chi_tiet' => $customer['dia_chi_nguoi_nhan'] ?? null, 'to_province_id' => $customer['to_province_id'] ?? null, 'to_ward_id_v2' => $customer['to_ward_id_v2'] ?? null] as $column => $value) {
                if (Schema::hasColumn('don_hangs', $column)) {
                    $orderData[$column] = $value;
                }
            }

            // Lưu thêm các cột khuyến mãi nếu database có.
            if (
                Schema::hasColumn(
                    'don_hangs',
                    'tien_giam_khuyen_mai'
                )
            ) {
                $orderData['tien_giam_khuyen_mai'] =
                    $quote['promotion_discount'];
            }

            if (
                Schema::hasColumn(
                    'don_hangs',
                    'tien_giam_voucher'
                )
            ) {
                $orderData['tien_giam_voucher'] =
                    $quote['voucher_discount'];
            }

            $walletService = app(WalletService::class);
            $isWalletPayment = $walletService->isWalletPaymentMethod($paymentMethod);

            if ($isWalletPayment && ! Auth::check()) {
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'Vui lòng đăng nhập để thanh toán bằng Ví AOVU.',
                ]);
            }

            // Tạo đơn hàng.
            $orderId = DB::table('don_hangs')->insertGetId(
                $orderData
            );

            if ($isWalletPayment) {
                $walletService->debit(
                    accountId: (int) Auth::id(),
                    amount: (int) $quote['total'],
                    description: 'Thanh toán đơn hàng '.$orderCode,
                    orderId: (int) $orderId,
                    pin: isset($customer['wallet_pin']) ? (string) $customer['wallet_pin'] : null
                );

                $paidUpdates = [
                    'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
                ];
                if (Schema::hasColumn('don_hangs', 'ngay_thanh_toan')) {
                    $paidUpdates['ngay_thanh_toan'] = now();
                }
                DB::table('don_hangs')->where('id', $orderId)->update($paidUpdates);
            }

            // Save order lines and decrement the selected variant (or product stock when no variants exist).
            foreach ($quote['lines'] as $line) {
                $productId = (int) $line['product']->id;
                if ($line['variant']) {
                    $updated = DB::table('product_variants')
                        ->where('id', $line['variant']->id)
                        ->where('product_id', $productId)
                        ->where('status', 'active')
                        ->where('stock', '>=', $line['quantity'])
                        ->decrement('stock', $line['quantity']);
                    if ($updated === 0) {
                        throw ValidationException::withMessages(['cart' => 'Biến thể vừa hết hàng. Vui lòng kiểm tra lại giỏ hàng.']);
                    }
                    $productStockUpdated = Product::query()
                        ->whereKey($productId)
                        ->where('so_luong_ton', '>=', $line['quantity'])
                        ->decrement('so_luong_ton', $line['quantity']);
                    if ($productStockUpdated === 0) {
                        throw ValidationException::withMessages(['cart' => 'Tồn kho tổng của sản phẩm không còn đủ số lượng. Vui lòng kiểm tra lại.']);
                    }
                } else {
                    $updated = Product::query()
                        ->whereKey($productId)
                        ->where('so_luong_ton', '>=', $line['quantity'])
                        ->decrement('so_luong_ton', $line['quantity']);
                    if ($updated === 0) {
                        throw ValidationException::withMessages(['cart' => 'Sản phẩm vừa hết hàng hoặc không còn đủ số lượng. Vui lòng kiểm tra lại giỏ hàng.']);
                    }
                }

                $productLineName = $line['product']->ten_san_pham
                    .($line['variant_label'] !== '' ? ' ('.$line['variant_label'].')' : '');
                $itemData = [
                    'don_hang_id' => $orderId,
                    'san_pham_id' => $productId,
                    'bien_the_id' => null,
                    'product_variant_id' => $line['variant_id'],
                    'ten_san_pham' => $productLineName,
                    'don_gia' => $line['unit_price'],
                    'so_luong' => $line['quantity'],
                    'thanh_tien' => $line['line_total'],
                    'gia_goc' => $line['original_price'],
                    'tien_giam_khuyen_mai' => $line['promotion_discount'],
                    'khuyen_mai_id' => $line['promotion']?->id,
                    'ten_khuyen_mai' => $line['promotion']?->ten_chuong_trinh,
                    'phan_tram_giam' => $line['promotion']?->phan_tram_giam,
                ];

                $availableItemData = array_filter(
                    $itemData,
                    fn (string $column): bool => Schema::hasColumn('chi_tiet_don_hangs', $column),
                    ARRAY_FILTER_USE_KEY
                );
                DB::table('chi_tiet_don_hangs')->insert($availableItemData);
            }

            // Tăng lượt sử dụng voucher có kiểm tra giới hạn tại tầng SQL.
            if ($quote['voucher'] !== null) {
                $voucherUpdated = DB::table('vouchers')
                    ->where('id', $quote['voucher']->id)
                    ->where(function ($query): void {
                        $query->whereNull('so_luong')
                            ->orWhereRaw('COALESCE(da_su_dung, 0) < so_luong');
                    })
                    ->update([
                        'da_su_dung' => DB::raw(
                            'COALESCE(da_su_dung, 0) + 1'
                        ),
                    ]);

                if ($voucherUpdated === 0) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Voucher đã hết lượt sử dụng.',
                    ]);
                }
            }

            $purchasedKeys = array_keys($lockedCart);

            // Chỉ xóa các sản phẩm đã đặt hàng trong DB cùng transaction với tạo đơn & trừ tồn kho.
            if (Auth::check()) {
                $this->cartService()->removeDatabaseItems($purchasedKeys, (int) Auth::id());

                if (! empty($customer['save_address']) && Schema::hasTable('dia_chis')) {
                    $this->addressBook()->createAddress((int) Auth::id(), [
                        'ten_nguoi_nhan' => $customer['ten_nguoi_nhan'],
                        'sdt_nguoi_nhan' => $customer['sdt_nguoi_nhan'],
                        'dia_chi_chi_tiet' => filled($customer['dia_chi_chi_tiet'] ?? null)
                            ? $customer['dia_chi_chi_tiet']
                            : $customer['dia_chi_nguoi_nhan'],
                        'tinh_thanh' => $customer['tinh_thanh'] ?? null,
                        'quan_huyen' => $customer['quan_huyen'] ?? null,
                        'phuong_xa' => $customer['phuong_xa'] ?? null,
                        'to_province_id' => $customer['to_province_id'] ?? null,
                        'to_district_id' => $customer['to_district_id'] ?? null,
                        'to_ward_code' => $customer['to_ward_code'] ?? null,
                        'to_ward_id_v2' => $customer['to_ward_id_v2'] ?? null,
                        'is_default' => (bool) ($customer['save_address_default'] ?? $customer['is_default'] ?? false),
                    ]);
                }
            }

            return [
                'order_code' => $orderCode,
                'subtotal' => $quote['subtotal'],
                'shipping_fee' => $quote['shipping_fee'],
                'total_discount' => $quote['total_discount'],
                'total' => $quote['total'],
                'payment_method' => $paymentMethod->ten_phuong_thuc,
                'payment_method_code' => (string) ($paymentMethod->ma_phuong_thuc ?? ''),
                'purchased_keys' => $purchasedKeys,
            ];
        });

        $purchasedKeys = $confirmation['purchased_keys'] ?? [];
        unset($confirmation['purchased_keys']);

        // Chỉ xóa các sản phẩm đã đặt hàng khỏi Session sau khi transaction DB đã commit thành công.
        $this->cartService()->removeSessionItems($purchasedKeys);

        return $confirmation;
    }

    private function cartService(): CartService
    {
        return $this->cartService ??= app(CartService::class);
    }

    private function ghnShipping(): GhnShippingService
    {
        return $this->ghnShipping ??= app(GhnShippingService::class);
    }

    private function addressBook(): AddressBookService
    {
        return $this->addressBook ??= app(AddressBookService::class);
    }

    /**
     * Tạo lượt thanh toán VNPay riêng cho mỗi lần chuyển hướng sang cổng.
     */
    public function createVnPayPaymentUrl(
        string $orderCode,
        int $amountVnd,
        string $ipAddress,
        VnPayService $vnPayService
    ): string {
        return DB::transaction(function () use ($orderCode, $amountVnd, $ipAddress, $vnPayService): string {
            $order = DB::table('don_hangs')
                ->where('ma_don_hang', $orderCode)
                ->lockForUpdate()
                ->first();

            if (
                $order === null
                || (int) $order->trang_thai !== Order::STATUS_PENDING
                || (int) $order->trang_thai_thanh_toan !== Order::PAYMENT_UNPAID
                || ! $this->isVnPayOrder($order)
                || (int) round((float) $order->tong_tien) !== $amountVnd
            ) {
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'Đơn hàng không đủ điều kiện thanh toán qua VNPay.',
                ]);
            }

            if (! $vnPayService->isConfigured()) {
                throw ValidationException::withMessages([
                    'phuong_thuc_thanh_toan_id' => 'VNPay chưa được cấu hình đầy đủ.',
                ]);
            }

            $transactionReference = Str::upper(Str::random(32));
            $paymentUrl = $vnPayService->createPaymentUrl(
                $orderCode,
                $amountVnd,
                $ipAddress,
                'Thanh toan don hang '.$orderCode,
                null,
                $transactionReference
            );

            DB::table('payment_transactions')->insert([
                'don_hang_id' => $order->id,
                'ma_don_hang' => $order->ma_don_hang,
                'vnp_txn_ref' => $transactionReference,
                'amount' => $amountVnd,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $paymentUrl;
        });
    }

    /**
     * Xác thực phản hồi VNPay (Return URL / IPN) và cập nhật trạng thái thanh toán nguyên tử.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function handleVnPayCallback(array $query, VnPayService $vnPayService): array
    {
        $verified = $vnPayService->verifyCallback($query);

        if (! $verified['is_valid_signature']) {
            return [
                'status' => 'invalid_signature',
                'rsp_code' => '97',
                'message' => 'Chữ ký xác thực VNPay không hợp lệ.',
            ];
        }

        if ($verified['transaction_reference'] === '') {
            return [
                'status' => 'transaction_not_found',
                'rsp_code' => '01',
                'message' => 'Không tìm thấy mã giao dịch trong phản hồi VNPay.',
            ];
        }

        return DB::transaction(function () use ($verified, $query): array {
            $paymentTransaction = DB::table('payment_transactions')
                ->where('vnp_txn_ref', $verified['transaction_reference'])
                ->lockForUpdate()
                ->first();

            if ($paymentTransaction === null) {
                return [
                    'status' => 'transaction_not_found',
                    'rsp_code' => '01',
                    'message' => 'Không tìm thấy lượt thanh toán VNPay tương ứng.',
                ];
            }

            $order = DB::table('don_hangs')
                ->where('id', $paymentTransaction->don_hang_id)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                return [
                    'status' => 'order_not_found',
                    'rsp_code' => '01',
                    'message' => 'Đơn hàng không tồn tại trong hệ thống.',
                ];
            }

            if (
                (string) $order->ma_don_hang !== (string) $paymentTransaction->ma_don_hang
                || ! $this->isVnPayOrder($order)
            ) {
                return [
                    'status' => 'invalid_payment_method',
                    'rsp_code' => '04',
                    'message' => 'Lượt thanh toán không thuộc đơn hàng VNPay hợp lệ.',
                ];
            }

            $expectedAmount = (int) round((float) $order->tong_tien);
            $receivedAmount = $verified['amount'];
            $amountMatches = $receivedAmount !== null
                && $receivedAmount === $expectedAmount
                && (int) $paymentTransaction->amount === $expectedAmount;
            $transactionStatus = $verified['is_success'] && $amountMatches ? 'success' : 'failed';

            DB::table('payment_transactions')
                ->where('id', $paymentTransaction->id)
                ->update([
                    'vnp_transaction_no' => $verified['transaction_no'],
                    'vnp_amount' => $receivedAmount,
                    'vnp_response_code' => $verified['response_code'],
                    'vnp_transaction_status' => $verified['transaction_status'],
                    'status' => $transactionStatus,
                    'transaction_at' => $this->vnpayTransactionDate($query['vnp_PayDate'] ?? null),
                    'updated_at' => now(),
                ]);

            $transaction = DB::table('payment_transactions')
                ->where('id', $paymentTransaction->id)
                ->first();

            if (! $amountMatches) {
                return [
                    'status' => 'amount_mismatch',
                    'rsp_code' => '04',
                    'message' => 'Số tiền phản hồi từ VNPay không khớp với giá trị đơn hàng.',
                    'order' => $order,
                    'transaction' => $transaction,
                ];
            }

            if (! $verified['is_success']) {
                return [
                    'status' => 'payment_failed',
                    'rsp_code' => '00',
                    'message' => $this->vnpayFailureMessage($verified['response_code']),
                    'response_code' => $verified['response_code'],
                    'order' => $order,
                    'transaction' => $transaction,
                ];
            }

            if ((int) $order->trang_thai === Order::STATUS_CANCELLED) {
                return [
                    'status' => 'order_cancelled',
                    'rsp_code' => '02',
                    'message' => 'VNPay đã báo thanh toán thành công nhưng đơn hàng đã bị hủy. Vui lòng liên hệ cửa hàng để được hỗ trợ.',
                    'order' => $order,
                    'transaction' => $transaction,
                ];
            }

            if ((int) $order->trang_thai_thanh_toan === Order::PAYMENT_PAID) {
                return [
                    'status' => 'already_paid',
                    'rsp_code' => '02',
                    'message' => 'Đơn hàng đã được xác nhận thanh toán.',
                    'order' => $order,
                    'transaction' => $transaction,
                ];
            }

            $updateData = [
                'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            ];

            if (Schema::hasColumn('don_hangs', 'cong_thanh_toan')) {
                $updateData['cong_thanh_toan'] = 'VNPAY';
            }
            if (Schema::hasColumn('don_hangs', 'ma_giao_dich_thanh_toan') && filled($verified['transaction_no'])) {
                $updateData['ma_giao_dich_thanh_toan'] = $verified['transaction_no'];
            }
            if (Schema::hasColumn('don_hangs', 'ngay_thanh_toan')) {
                $updateData['ngay_thanh_toan'] = now();
            }

            DB::table('don_hangs')
                ->where('id', $order->id)
                ->update($updateData);

            if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $order->id,
                    'trang_thai' => (int) $order->trang_thai,
                    'ghi_chu' => 'Đã thanh toán trực tuyến qua VNPay'
                        .($verified['transaction_no'] ? ' (Mã GD: '.$verified['transaction_no'].')' : ''),
                    'nguoi_cap_nhat_id' => $order->tai_khoan_id,
                    'ngay_cap_nhat' => now(),
                ]);
            }

            $updatedOrder = DB::table('don_hangs')->where('id', $order->id)->first();

            return [
                'status' => 'paid',
                'rsp_code' => '00',
                'message' => 'Thanh toán VNPay thành công. Đơn hàng của bạn đã được ghi nhận.',
                'order' => $updatedOrder ?? $order,
                'transaction' => $transaction,
            ];
        });
    }

    private function isVnPayOrder(object $order): bool
    {
        $paymentMethod = DB::table('phuong_thuc_thanh_toans')
            ->where('id', $order->phuong_thuc_thanh_toan_id ?? null)
            ->first();

        if ($paymentMethod === null) {
            return false;
        }

        $code = Str::upper(trim((string) ($paymentMethod->ma_phuong_thuc ?? '')));
        $name = Str::lower(trim((string) ($paymentMethod->ten_phuong_thuc ?? '')));

        return $code === 'VNPAY' || Str::contains($name, 'vnpay');
    }

    private function vnpayTransactionDate(mixed $payDate): string
    {
        $payDate = trim((string) $payDate);
        if (! preg_match('/^\d{14}$/D', $payDate)) {
            return now()->format('Y-m-d H:i:s');
        }

        $date = DateTimeImmutable::createFromFormat('!YmdHis', $payDate);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            return now()->format('Y-m-d H:i:s');
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function vnpayFailureMessage(string $responseCode): string
    {
        if ($responseCode === '24') {
            return 'Bạn đã hủy giao dịch trên VNPay (mã phản hồi 24).';
        }

        if ($responseCode === '') {
            return 'VNPay chưa xác nhận giao dịch thành công.';
        }

        return 'Giao dịch VNPay chưa thành công (mã phản hồi '.$responseCode.').';
    }

    /**
     * Hủy an toàn đơn hàng chờ thanh toán online và hoàn lại tồn kho + lượt dùng voucher (chống hoàn trùng).
     */
    public function cancelUnpaidOrder(string $orderCode, ?int $actorId = null): bool
    {
        return DB::transaction(function () use ($orderCode, $actorId): bool {
            $order = DB::table('don_hangs')
                ->where('ma_don_hang', $orderCode)
                ->lockForUpdate()
                ->first();

            if (
                $order === null
                || (int) $order->trang_thai !== Order::STATUS_PENDING
                || (int) $order->trang_thai_thanh_toan !== Order::PAYMENT_UNPAID
            ) {
                return false;
            }

            if (Schema::hasTable('chi_tiet_don_hangs')) {
                $items = DB::table('chi_tiet_don_hangs')
                    ->where('don_hang_id', $order->id)
                    ->get();

                $hasVariantCol = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');
                $hasProductCol = Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');

                foreach ($items as $item) {
                    $qty = max(0, (int) ($item->so_luong ?? 0));
                    if ($qty === 0) {
                        continue;
                    }

                    $variantId = $hasVariantCol ? ($item->product_variant_id ?? null) : null;
                    $productId = $hasProductCol ? ($item->san_pham_id ?? null) : null;

                    if ($variantId !== null && Schema::hasTable('product_variants')) {
                        DB::table('product_variants')
                            ->where('id', $variantId)
                            ->increment('stock', $qty);
                    }

                    if ($productId !== null && Schema::hasTable('san_phams')) {
                        DB::table('san_phams')
                            ->where('id', $productId)
                            ->increment('so_luong_ton', $qty);
                    }
                }
            }

            if (! empty($order->voucher_id) && Schema::hasTable('vouchers')) {
                DB::table('vouchers')
                    ->where('id', $order->voucher_id)
                    ->where('da_su_dung', '>', 0)
                    ->decrement('da_su_dung', 1);
            }

            DB::table('don_hangs')
                ->where('id', $order->id)
                ->update(['trang_thai' => Order::STATUS_CANCELLED]);

            if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $order->id,
                    'trang_thai' => Order::STATUS_CANCELLED,
                    'ghi_chu' => 'Khách hàng hủy đơn chờ thanh toán VNPay.',
                    'nguoi_cap_nhat_id' => $actorId ?? $order->tai_khoan_id,
                    'ngay_cap_nhat' => now(),
                ]);
            }

            return true;
        });
    }

    /**
     * @param  array{to_district_id?: int|string|null, to_ward_code?: string|null}  $shippingDestination
     * @return array{subtotal: int, quantity: int, shipping: array<string, mixed>}|null
     */
    private function precomputeGhnShipping(array $cart, array $shippingDestination): ?array
    {
        $toDistrictId = filter_var($shippingDestination['to_district_id'] ?? null, FILTER_VALIDATE_INT);
        $toWardCode = trim((string) ($shippingDestination['to_ward_code'] ?? ''));

        $wardIdV2 = filter_var($shippingDestination['to_ward_id_v2'] ?? null, FILTER_VALIDATE_INT);
        $addressV2 = trim((string) ($shippingDestination['to_address_v2'] ?? ''));
        $newAddress = $wardIdV2 !== false && $wardIdV2 > 0 && $addressV2 !== '';
        if ((! $newAddress && ($toDistrictId === false || $toDistrictId < 1 || $toWardCode === '')) || ! $this->ghnShipping()->isConfigured()) {
            return null;
        }

        $sourceCart = Auth::check() && Schema::hasTable('gio_hangs') && Schema::hasTable('chi_tiet_gio_hangs')
            ? $this->cartService()->getSelectedCart()
            : $this->cartService()->getSelectedCart($cart);

        if ($sourceCart === []) {
            return null;
        }

        try {
            $previewQuote = $this->quote($sourceCart, null, false, $shippingDestination);
        } catch (\Throwable) {
            return null;
        }

        $quantity = array_sum(array_map(
            static fn (array $line): int => (int) ($line['quantity'] ?? 0),
            $previewQuote['lines'] ?? []
        ));

        return [
            'subtotal' => (int) ($previewQuote['subtotal'] ?? 0),
            'quantity' => $quantity,
            'shipping' => [
                'fee' => (int) ($previewQuote['shipping_fee'] ?? 0),
                'source' => (string) ($previewQuote['shipping_source'] ?? 'fallback_no_address'),
                'is_fallback' => (bool) ($previewQuote['shipping_is_fallback'] ?? false),
                'provider' => (string) ($previewQuote['shipping_provider'] ?? 'Biểu phí tiêu chuẩn'),
                'note' => (string) ($previewQuote['shipping_note'] ?? ''),
            ],
        ];
    }

    /**
     * Liên kết đơn hàng với tài khoản khách hàng (ưu tiên tài khoản đang đăng nhập).
     */
    private function resolveCustomerAccountId(
        array $customer
    ): ?int {
        if (! Schema::hasTable('tai_khoans')) {
            return null;
        }

        if (Auth::check()) {
            return (int) Auth::id();
        }

        $email = Str::lower(
            trim((string) $customer['email_nguoi_nhan'])
        );

        $accountId = TaiKhoan::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->value('id');

        if ($accountId !== null) {
            return (int) $accountId;
        }

        $customerRoleId = Schema::hasTable('chuc_vus')
            ? ChucVu::query()
                ->where('ten_chuc_vu', 'Khách hàng')
                ->value('id')
            : null;

        return (int) TaiKhoan::query()->create([
            'ho_ten' => mb_substr(
                trim((string) $customer['ten_nguoi_nhan']),
                0,
                50
            ),

            'email' => $email,

            'so_dien_thoai' => $customer['sdt_nguoi_nhan'],

            'chuc_vu_id' => $customerRoleId,

            'trang_thai' => true,

            'ngay_tao' => now(),
        ])->getKey();
    }

    /**
     * Kiểm tra voucher hợp lệ.
     */
    private function findValidVoucher(
        ?string $voucherCode,
        int $subtotal,
        bool $lockRows
    ): ?object {
        $voucherCode = trim((string) $voucherCode);

        if ($voucherCode === '') {
            return null;
        }

        if (! Schema::hasTable('vouchers')) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã voucher không hợp lệ.',
            ]);
        }

        $voucherQuery = DB::table('vouchers')
            ->where(
                'ma_voucher',
                Str::upper($voucherCode)
            );

        if ($lockRows) {
            $voucherQuery->lockForUpdate();
        }

        $voucher = $voucherQuery->first();

        if (
            $voucher === null ||
            ! (bool) $voucher->trang_thai ||
            (
                $voucher->ngay_bat_dau &&
                now()->lt($voucher->ngay_bat_dau)
            ) ||
            (
                $voucher->ngay_ket_thuc &&
                now()->gt($voucher->ngay_ket_thuc)
            ) ||
            (
                $voucher->so_luong !== null &&
                (int) $voucher->da_su_dung >= (int) $voucher->so_luong
            )
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher không hoạt động, đã hết hạn hoặc đã hết lượt sử dụng.',
            ]);
        }

        if (
            $voucher->don_toi_thieu !== null &&
            $subtotal < (int) $voucher->don_toi_thieu
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Giá trị đơn hàng chưa đạt mức tối thiểu để sử dụng voucher.',
            ]);
        }

        return $voucher;
    }

    /**
     * Tính số tiền giảm từ voucher.
     */
    private function voucherDiscount(
        ?object $voucher,
        int $subtotal
    ): int {
        if ($voucher === null) {
            return 0;
        }

        $discount = (int) $voucher->loai_giam
            === self::VOUCHER_PERCENTAGE

            ? (int) round(
                $subtotal * (float) $voucher->gia_tri_giam / 100
            )

            : (int) $voucher->gia_tri_giam;

        if (
            $voucher->giam_toi_da !== null &&
            (int) $voucher->giam_toi_da > 0
        ) {
            $discount = min(
                $discount,
                (int) $voucher->giam_toi_da
            );
        }

        return min(
            $subtotal,
            max(0, $discount)
        );
    }

    /**
     * Đánh giá danh sách voucher khả dụng và tính mức giảm thực tế theo tạm tính đơn hàng.
     *
     * @param  array<int, string>  $savedCodes
     * @return array<int, array{
     *     voucher: Voucher,
     *     code: string,
     *     discount: int,
     *     is_eligible: bool,
     *     is_saved: bool,
     *     is_best: bool,
     *     missing_amount: int
     * }>
     */
    public function evaluateAvailableVouchers(int $subtotal, array $savedCodes = []): array
    {
        if (! Schema::hasTable('vouchers') || $subtotal <= 0) {
            return [];
        }

        $savedLookup = [];
        foreach ($savedCodes as $rawCode) {
            $normalized = Str::upper(trim((string) $rawCode));
            if ($normalized !== '') {
                $savedLookup[$normalized] = true;
            }
        }

        $vouchers = Voucher::query()
            ->available()
            ->orderByDesc('id')
            ->get();

        $evaluated = [];
        foreach ($vouchers as $voucher) {
            $code = Str::upper(trim((string) $voucher->ma_voucher));
            if ($code === '') {
                continue;
            }

            $isSaved = isset($savedLookup[$code]);
            $isPersonalLoyaltyVoucher = Str::startsWith(
                (string) ($voucher->mo_ta ?? ''),
                ['Đổi điểm thưởng:', 'Đổi từ điểm thưởng:']
            );
            if ($isPersonalLoyaltyVoucher && ! $isSaved) {
                continue;
            }

            $minOrder = (int) ($voucher->don_toi_thieu ?? 0);
            $isEligible = $subtotal >= $minOrder;
            $discount = $isEligible ? $this->voucherDiscount($voucher, $subtotal) : 0;

            $evaluated[] = [
                'voucher' => $voucher,
                'code' => $code,
                'discount' => $discount,
                'is_eligible' => $isEligible && $discount > 0,
                'is_saved' => $isSaved,
                'is_best' => false,
                'missing_amount' => max(0, $minOrder - $subtotal),
            ];
        }

        usort($evaluated, function (array $a, array $b): int {
            if ($a['is_eligible'] !== $b['is_eligible']) {
                return $a['is_eligible'] ? -1 : 1;
            }

            if ($a['discount'] !== $b['discount']) {
                return $b['discount'] <=> $a['discount'];
            }

            if ($a['is_saved'] !== $b['is_saved']) {
                return $a['is_saved'] ? -1 : 1;
            }

            return ((int) $b['voucher']->id) <=> ((int) $a['voucher']->id);
        });

        if (isset($evaluated[0]) && $evaluated[0]['is_eligible'] && $evaluated[0]['discount'] > 0) {
            $evaluated[0]['is_best'] = true;
        }

        return $evaluated;
    }

    /**
     * Tìm mã giảm giá mang lại số tiền giảm cao nhất cho đơn hàng hiện tại.
     *
     * @param  array<int, string>  $savedCodes
     */
    public function findBestVoucherCode(int $subtotal, array $savedCodes = []): ?string
    {
        $evaluated = $this->evaluateAvailableVouchers($subtotal, $savedCodes);

        foreach ($evaluated as $item) {
            if ($item['is_eligible'] && $item['discount'] > 0) {
                return $item['code'];
            }
        }

        return null;
    }
}
