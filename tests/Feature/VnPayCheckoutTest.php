<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\DiaChi;
use App\Models\GioHang;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use App\Services\VnPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VnPayCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.vnpay.tmn_code', 'AOVUSANDBOX');
        Config::set('services.vnpay.hash_secret', 'SANDBOX_SECRET_KEY_FOR_TESTING_512');
        Config::set('services.vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
        Config::set('services.vnpay.return_url', 'http://localhost:8000/checkout/vnpay/return');
    }

    public function test_vnpay_checkout_creates_unpaid_order_and_redirects_to_validly_signed_vnpay_url(): void
    {
        $account = $this->createCustomerAccount('vnpay-buyer@example.test', 'Nguyễn VNPay', '0911222333');
        [$productA, $variantA] = $this->createProductWithVariant('VNP-SEL', price: 300000, stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('VNP-KEEP', price: 200000, stock: 5);

        $cart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 1,
            'is_selected' => true,
        ]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 1,
            'is_selected' => false,
        ]);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'VNP30K',
            'loai_giam' => 2,
            'gia_tri_giam' => 30000,
            'don_toi_thieu' => 100000,
            'so_luong' => 5,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $vnpayMethodId = $this->vnpayPaymentMethodId();

        // Subtotal 300k - voucher 30k + ship 30k = 300.000₫ (vnp_Amount = 30000000)
        $response = $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Nguyễn VNPay',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0911222333',
                'dia_chi_nguoi_nhan' => '123 Nguyễn Huệ, Quận 1, TP.HCM',
                'saved_address_id' => $this->customerAddressId($account),
                'voucher_code' => 'VNP30K',
                'phuong_thuc_thanh_toan_id' => $vnpayMethodId,
            ]);

        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_UNPAID, (int) $order->trang_thai_thanh_toan);
        $this->assertSame(Order::STATUS_PENDING, (int) $order->trang_thai);
        $this->assertSame(300000, (int) $order->tong_tien);

        // Giữ nguyên Partial Checkout: món chưa chọn vẫn còn trong giỏ
        $this->assertSame(1, $cart->chiTiets()->count());
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variantB->id,
            'is_selected' => 0,
        ]);

        $redirectUrl = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $redirectUrl);

        parse_str((string) parse_url($redirectUrl, PHP_URL_QUERY), $queryParams);

        $this->assertSame('AOVUSANDBOX', $queryParams['vnp_TmnCode'] ?? null);
        $this->assertNotSame($order->ma_don_hang, $queryParams['vnp_TxnRef'] ?? null);
        $this->assertSame('30000000', $queryParams['vnp_Amount'] ?? null);
        $this->assertSame('http://localhost:8000/checkout/vnpay/return', $queryParams['vnp_ReturnUrl'] ?? null);
        $this->assertNotEmpty($queryParams['vnp_SecureHash'] ?? null);
        $this->assertTrue(app(VnPayService::class)->isValidSignature($queryParams));
        $this->assertDatabaseHas('payment_transactions', [
            'don_hang_id' => $order->id,
            'ma_don_hang' => $order->ma_don_hang,
            'vnp_txn_ref' => $queryParams['vnp_TxnRef'],
            'amount' => 300000,
            'status' => 'pending',
        ]);
    }

    public function test_vnpay_callback_success_updates_order_to_paid_redirects_to_success_and_prevents_duplicate_credit(): void
    {
        $account = $this->createCustomerAccount('vnpay-ok@example.test', 'Khách Thanh Toán OK', '0922333444');
        [$product, $variant] = $this->createProductWithVariant('VNP-OK', price: 250000, stock: 5);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Thanh Toán OK',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0922333444',
                'dia_chi_nguoi_nhan' => '45 Lê Lợi, Quận 1',
                'saved_address_id' => $this->customerAddressId($account),
                'phuong_thuc_thanh_toan_id' => $this->vnpayPaymentMethodId(),
            ]);

        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(280000, (int) $order->tong_tien);

        $vnPay = app(VnPayService::class);
        $callbackParams = [
            'vnp_Amount' => (string) (280000 * 100),
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$order->ma_don_hang,
            'vnp_PayDate' => now()->format('YmdHis'),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'AOVUSANDBOX',
            'vnp_TransactionNo' => '14998877',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $this->paymentAttemptReference($order),
        ];
        $callbackParams['vnp_SecureHash'] = $vnPay->generateSignature($callbackParams);

        $returnResponse = $this->actingAs($account)
            ->get(route('shop.checkout.vnpay.return', $callbackParams));

        $returnResponse->assertRedirect(route('shop.checkout.success'));

        $this->actingAs($account)
            ->get(route('shop.checkout.success'))
            ->assertOk()
            ->assertSee('Đặt hàng thành công')
            ->assertSee($order->ma_don_hang)
            ->assertSee('Đã thanh toán')
            ->assertSee('Chi tiết giao dịch VNPay')
            ->assertSee('14998877');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'cong_thanh_toan' => 'VNPAY',
            'ma_giao_dich_thanh_toan' => '14998877',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'don_hang_id' => $order->id,
            'vnp_transaction_no' => '14998877',
            'vnp_amount' => 280000,
            'vnp_response_code' => '00',
            'status' => 'success',
        ]);

        $historyCountAfterFirstCallback = DB::table('lich_su_trang_thai_don_hangs')
            ->where('don_hang_id', $order->id)
            ->count();
        $this->assertSame(1, $historyCountAfterFirstCallback);

        // Gọi lại IPN / Return lần 2 không ghi trùng lịch sử thanh toán
        $this->getJson(route('shop.checkout.vnpay.ipn', $callbackParams))
            ->assertOk()
            ->assertJsonPath('RspCode', '02');

        $this->assertSame(
            1,
            DB::table('lich_su_trang_thai_don_hangs')->where('don_hang_id', $order->id)->count()
        );
        $this->assertSame(1, DB::table('payment_transactions')->where('don_hang_id', $order->id)->count());
    }

    public function test_vnpay_callback_rejects_invalid_signature_and_amount_mismatch(): void
    {
        $account = $this->createCustomerAccount('vnpay-sec@example.test', 'Khách Bảo Mật', '0933444555');
        [$product, $variant] = $this->createProductWithVariant('VNP-SEC', price: 250000, stock: 5);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Bảo Mật',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0933444555',
                'dia_chi_nguoi_nhan' => '99 Trần Hưng Đạo',
                'saved_address_id' => $this->customerAddressId($account),
                'phuong_thuc_thanh_toan_id' => $this->vnpayPaymentMethodId(),
            ]);

        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();
        $vnPay = app(VnPayService::class);
        $transactionReference = $this->paymentAttemptReference($order);

        // 1. Chữ ký giả mạo -> từ chối với HTTP 400 (Return) và RspCode 97 (IPN), giữ nguyên Chưa thanh toán
        $forgedParams = [
            'vnp_Amount' => (string) (280000 * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'AOVUSANDBOX',
            'vnp_TransactionNo' => '999999',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $transactionReference,
            'vnp_SecureHash' => str_repeat('a', 128),
        ];

        $this->actingAs($account)
            ->get(route('shop.checkout.vnpay.return', $forgedParams))
            ->assertStatus(400)
            ->assertSee('Chữ ký xác thực VNPay không hợp lệ.');

        $this->getJson(route('shop.checkout.vnpay.ipn', $forgedParams))
            ->assertOk()
            ->assertJsonPath('RspCode', '97');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        $wrongMerchantParams = [
            'vnp_Amount' => (string) (280000 * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'OTHERMERCHANT',
            'vnp_TransactionNo' => '777777',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $transactionReference,
        ];
        $wrongMerchantParams['vnp_SecureHash'] = $vnPay->generateSignature($wrongMerchantParams);

        $this->actingAs($account)
            ->get(route('shop.checkout.vnpay.return', $wrongMerchantParams))
            ->assertStatus(400)
            ->assertSee('Chữ ký xác thực VNPay không hợp lệ.');

        // 2. Chữ ký đúng nhưng sai số tiền -> từ chối với HTTP 400 (Return) và RspCode 04 (IPN)
        $wrongAmountParams = [
            'vnp_Amount' => (string) (10000 * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'AOVUSANDBOX',
            'vnp_TransactionNo' => '888888',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $transactionReference,
        ];
        $wrongAmountParams['vnp_SecureHash'] = $vnPay->generateSignature($wrongAmountParams);

        $this->actingAs($account)
            ->get(route('shop.checkout.vnpay.return', $wrongAmountParams))
            ->assertStatus(400)
            ->assertSee('Số tiền phản hồi từ VNPay không khớp');

        $this->getJson(route('shop.checkout.vnpay.ipn', $wrongAmountParams))
            ->assertOk()
            ->assertJsonPath('RspCode', '04');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'don_hang_id' => $order->id,
            'vnp_amount' => 10000,
            'vnp_response_code' => '00',
            'status' => 'failed',
        ]);
    }

    public function test_vnpay_cancelled_payment_keeps_unpaid_status_and_allows_retry_or_atomic_cancel(): void
    {
        $account = $this->createCustomerAccount('vnpay-cancel@example.test', 'Khách Hủy GD', '0944555666');
        [$product, $variant] = $this->createProductWithVariant('VNP-CAN', price: 250000, stock: 5);
        $this->seedCart($account, $product, $variant, 2);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Hủy GD',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0944555666',
                'dia_chi_nguoi_nhan' => '12 Hai Bà Trưng',
                'saved_address_id' => $this->customerAddressId($account),
                'phuong_thuc_thanh_toan_id' => $this->vnpayPaymentMethodId(),
            ]);

        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 3]);

        $vnPay = app(VnPayService::class);
        $firstTransactionReference = $this->paymentAttemptReference($order);
        $cancelledParams = [
            'vnp_Amount' => (string) ((int) $order->tong_tien * 100),
            'vnp_ResponseCode' => '24',
            'vnp_TmnCode' => 'AOVUSANDBOX',
            'vnp_TransactionStatus' => '02',
            'vnp_TxnRef' => $firstTransactionReference,
        ];
        $cancelledParams['vnp_SecureHash'] = $vnPay->generateSignature($cancelledParams);

        $this->actingAs($account)
            ->get(route('shop.checkout.vnpay.return', $cancelledParams))
            ->assertOk()
            ->assertSee('Thanh toán VNPay chưa hoàn tất')
            ->assertSee('mã phản hồi 24')
            ->assertSee('Thanh toán lại qua VNPay')
            ->assertSee('Hủy đơn hàng');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'don_hang_id' => $order->id,
            'vnp_response_code' => '24',
            'status' => 'failed',
        ]);

        // Cho phép tạo lại URL thanh toán VNPay mới hợp lệ
        $retryResponse = $this->actingAs($account)
            ->post(route('shop.checkout.vnpay.retry', $order->ma_don_hang));
        $retryUrl = (string) $retryResponse->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $retryUrl);
        parse_str((string) parse_url($retryUrl, PHP_URL_QUERY), $retryParams);
        $this->assertNotSame($firstTransactionReference, $retryParams['vnp_TxnRef'] ?? null);
        $this->assertDatabaseHas('payment_transactions', [
            'don_hang_id' => $order->id,
            'vnp_txn_ref' => $retryParams['vnp_TxnRef'],
            'status' => 'pending',
        ]);

        // Cho phép hủy an toàn: hoàn lại đúng 2 sản phẩm vào kho và không hoàn trùng khi bấm lần 2
        $this->actingAs($account)
            ->post(route('shop.checkout.vnpay.cancel', $order->ma_don_hang))
            ->assertRedirect(route('shop.products.index'));

        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'trang_thai' => Order::STATUS_CANCELLED,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 5]);

        $this->actingAs($account)
            ->post(route('shop.checkout.vnpay.cancel', $order->ma_don_hang))
            ->assertRedirect(route('shop.products.index'));

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 5]);
    }

    private function vnpayPaymentMethodId(): int
    {
        return (int) DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'VNPAY')
            ->value('id');
    }

    private function paymentAttemptReference(object $order): string
    {
        return (string) DB::table('payment_transactions')
            ->where('don_hang_id', $order->id)
            ->orderByDesc('id')
            ->value('vnp_txn_ref');
    }

    private function createCustomerAccount(string $email, string $name, string $phone): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(
            ['ten_chuc_vu' => 'Khách hàng'],
            ['mo_ta' => 'Tài khoản khách hàng cửa hàng']
        );

        $account = TaiKhoan::create([
            'ho_ten' => $name,
            'email' => $email,
            'so_dien_thoai' => $phone,
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        DiaChi::query()->create([
            'tai_khoan_id' => $account->id,
            'ten_nguoi_nhan' => $name,
            'sdt_nguoi_nhan' => $phone,
            'tinh_thanh' => 'TP.HCM',
            'phuong_xa' => 'Phường Bến Nghé',
            'dia_chi_chi_tiet' => '123 Đường Kiểm Thử',
            'is_default' => true,
            'mac_dinh' => true,
        ]);

        return $account;
    }

    private function customerAddressId(TaiKhoan $account): int
    {
        return (int) DiaChi::query()
            ->where('tai_khoan_id', $account->id)
            ->value('id');
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithVariant(string $code, int $price, int $stock): array
    {
        $product = Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Áo '.$code,
            'gia_san_pham' => $price,
            'so_luong_ton' => $stock,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $code.'-WHT-L',
            'color' => 'Trắng',
            'size' => 'L',
            'price' => $price,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Trắng', 'Kích thước' => 'L'],
        ]);

        return [$product, $variant];
    }

    private function seedCart(TaiKhoan $account, Product $product, ProductVariant $variant, int $quantity): void
    {
        $cart = GioHang::query()->firstOrCreate(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => $quantity,
            'is_selected' => true,
        ]);
    }
}
