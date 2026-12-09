<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmedMail;
use App\Models\ChucVu;
use App\Models\GioHang;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use App\Services\CheckoutService;
use App\Services\VnPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderConfirmationMailTest extends TestCase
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

    public function test_cod_order_sends_exactly_one_confirmation_email_to_recipient(): void
    {
        Mail::fake();
        $account = $this->createCustomerAccount('owner@example.test', 'Chá»§ TÃ i Khoáº£n');
        [$product, $variant] = $this->createProductWithVariant('MAIL-COD', 250000);
        $this->seedCart($account, $product, $variant, 2);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), $this->checkoutPayload('nguoinhan@example.test', 'COD'))
            ->assertRedirect(route('shop.checkout.success'));

        Mail::assertSent(OrderConfirmedMail::class, 1);
        Mail::assertSent(OrderConfirmedMail::class, function (OrderConfirmedMail $mail): bool {
            return $mail->hasTo('nguoinhan@example.test')
                && ! $mail->hasTo('owner@example.test')
                && $mail->chiTietDonHangs->count() === 1
                && $mail->orderUrl !== null;
        });
    }

    public function test_bank_transfer_order_sends_one_email_and_falls_back_to_auth_user_email(): void
    {
        Mail::fake();
        $account = $this->createCustomerAccount('owner2@example.test', 'Chá»§ TÃ i Khoáº£n');
        [$product, $variant] = $this->createProductWithVariant('MAIL-BANK', 250000);
        $this->seedCart($account, $product, $variant, 1);

        // Gá»i service trá»±c tiáº¿p vá»›i email rá»—ng Ä‘á»ƒ kiá»ƒm tra fallback sang email tÃ i khoáº£n Ä‘Äƒng nháº­p.
        $this->actingAs($account);
        $orderCode = $this->placeOrderAndGetCode($account, 'BANK_TRANSFER');
        DB::table('don_hangs')->where('ma_don_hang', $orderCode)->update(['email_nguoi_nhan' => '']);
        Mail::fake();
        Cache::flush();
        app(CheckoutService::class)->sendOrderConfirmationMail($orderCode, true);

        Mail::assertSent(OrderConfirmedMail::class, 1);
        Mail::assertSent(OrderConfirmedMail::class, fn (OrderConfirmedMail $mail): bool => $mail->hasTo('owner2@example.test'));
    }

    public function test_bank_transfer_checkout_sends_one_email(): void
    {
        Mail::fake();
        $account = $this->createCustomerAccount('bank@example.test', 'KhÃ¡ch Chuyá»ƒn Khoáº£n');
        [$product, $variant] = $this->createProductWithVariant('MAIL-BANK2', 250000);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), $this->checkoutPayload('bank@example.test', 'BANK_TRANSFER'));

        Mail::assertSent(OrderConfirmedMail::class, 1);
        Mail::assertSent(OrderConfirmedMail::class, fn (OrderConfirmedMail $mail): bool => $mail->hasTo('bank@example.test'));
    }

    public function test_vnpay_checkout_does_not_send_email_until_payment_succeeds_and_never_duplicates(): void
    {
        Mail::fake();
        $account = $this->createCustomerAccount('vnpay@example.test', 'KhÃ¡ch VNPay');
        [$product, $variant] = $this->createProductWithVariant('MAIL-VNP', 250000);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), $this->checkoutPayload('vnpay@example.test', 'VNPAY'));

        Mail::assertNothingSent();

        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();
        $this->assertNotNull($order);
        $params = $this->vnpayParams($order->ma_don_hang, (int) $order->tong_tien);

        $this->get(route('shop.checkout.vnpay.ipn', $params))->assertOk();
        $this->actingAs($account)->get(route('shop.checkout.vnpay.return', $params));
        $this->getJson(route('shop.checkout.vnpay.ipn', $params))->assertOk();

        $this->assertDatabaseHas('don_hangs', ['id' => $order->id, 'trang_thai_thanh_toan' => Order::PAYMENT_PAID]);
        Mail::assertSent(OrderConfirmedMail::class, 1);
        Mail::assertSent(OrderConfirmedMail::class, fn (OrderConfirmedMail $mail): bool => $mail->hasTo('vnpay@example.test'));
    }

    public function test_failed_vnpay_payment_does_not_send_email(): void
    {
        Mail::fake();
        $account = $this->createCustomerAccount('vnpayfail@example.test', 'KhÃ¡ch VNPay Lá»—i');
        [$product, $variant] = $this->createProductWithVariant('MAIL-VNPF', 250000);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), $this->checkoutPayload('vnpayfail@example.test', 'VNPAY'));
        $order = DB::table('don_hangs')->where('tai_khoan_id', $account->id)->first();

        $params = $this->vnpayParams($order->ma_don_hang, (int) $order->tong_tien, '24');
        $this->get(route('shop.checkout.vnpay.return', $params));

        Mail::assertNothingSent();
    }

    public function test_order_is_still_created_when_sending_email_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP connection refused'));
        $account = $this->createCustomerAccount('fail@example.test', 'KhÃ¡ch Lá»—i Mail');
        [$product, $variant] = $this->createProductWithVariant('MAIL-FAIL', 250000);
        $this->seedCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), $this->checkoutPayload('fail@example.test', 'COD'))
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', ['tai_khoan_id' => $account->id, 'email_nguoi_nhan' => 'fail@example.test']);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 4]);
    }

    private function placeOrderAndGetCode(TaiKhoan $account, string $methodCode): string
    {
        $this->post(route('shop.checkout.store'), $this->checkoutPayload('x@example.test', $methodCode));

        return (string) DB::table('don_hangs')->where('tai_khoan_id', $account->id)->value('ma_don_hang');
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(string $email, string $methodCode): array
    {
        return [
            'ten_nguoi_nhan' => 'NgÆ°á»i Nháº­n',
            'email_nguoi_nhan' => $email,
            'sdt_nguoi_nhan' => '0911222333',
            'dia_chi_nguoi_nhan' => '12 LÃª Lá»£i, Quáº­n 1',
            'phuong_thuc_thanh_toan_id' => (int) DB::table('phuong_thuc_thanh_toans')
                ->where('ma_phuong_thuc', $methodCode)
                ->value('id'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function vnpayParams(string $orderCode, int $amount, string $responseCode = '00'): array
    {
        $params = [
            'vnp_Amount' => (string) ($amount * 100),
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$orderCode,
            'vnp_PayDate' => now()->format('YmdHis'),
            'vnp_ResponseCode' => $responseCode,
            'vnp_TmnCode' => 'AOVUSANDBOX',
            'vnp_TransactionNo' => '14998877',
            'vnp_TransactionStatus' => $responseCode,
            'vnp_TxnRef' => $orderCode,
        ];
        $params['vnp_SecureHash'] = app(VnPayService::class)->generateSignature($params);

        return $params;
    }

    private function createCustomerAccount(string $email, string $name): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(
            ['ten_chuc_vu' => 'KhÃ¡ch hÃ ng'],
            ['mo_ta' => 'TÃ i khoáº£n khÃ¡ch hÃ ng cá»­a hÃ ng']
        );

        return TaiKhoan::create([
            'ho_ten' => $name,
            'email' => $email,
            'so_dien_thoai' => '0900000000',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithVariant(string $code, int $price): array
    {
        $product = Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Ão '.$code,
            'gia_san_pham' => $price,
            'so_luong_ton' => 5,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $code.'-BLK-L',
            'color' => 'Äen',
            'size' => 'L',
            'price' => $price,
            'stock' => 5,
            'status' => 'active',
            'attribute_values' => ['MÃ u sáº¯c' => 'Äen', 'KÃ­ch thÆ°á»›c' => 'L'],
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
