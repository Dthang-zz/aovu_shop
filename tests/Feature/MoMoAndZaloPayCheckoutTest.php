<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\Product;
use App\Models\TaiKhoan;
use App\Services\MoMoService;
use App\Services\ZaloPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MoMoAndZaloPayCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private TaiKhoan $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $custRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        $this->customer = TaiKhoan::create([
            'ho_ten' => 'Khách MoMo ZaloPay',
            'email' => 'ewallet@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $custRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $this->product = Product::create([
            'ma_san_pham' => 'SP-EW-01',
            'ten_san_pham' => 'Áo Polo Sandbox',
            'gia_san_pham' => 500000,
            'so_luong_ton' => 10,
            'trang_thai' => true,
            'ngay_nhap' => now(),
        ]);

        config([
            'services.momo.partner_code' => 'MOMO_PARTNER',
            'services.momo.access_key' => 'MOMO_ACCESS',
            'services.momo.secret_key' => 'MOMO_SECRET',
            'services.momo.endpoint' => 'https://test-payment.momo.vn/v2/gateway/api/create',
            'services.zalopay.app_id' => '2553',
            'services.zalopay.key1' => 'ZALO_KEY1',
            'services.zalopay.key2' => 'ZALO_KEY2',
            'services.zalopay.endpoint' => 'https://sb-openapi.zalopay.vn/v2/create',
        ]);
    }

    public function test_momo_sandbox_checkout_return_and_ipn_flow(): void
    {
        $momoMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'MOMO')
            ->value('id');
        $this->assertNotNull($momoMethodId);

        Http::fake([
            'https://test-payment.momo.vn/*' => Http::response([
                'resultCode' => 0,
                'message' => 'Successful.',
                'payUrl' => 'https://test-payment.momo.vn/v2/gateway/pay?t=sandbox123',
            ], 200),
        ]);

        $this->actingAs($this->customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $this->product->id,
                'quantity' => 1,
            ]);

        $this->actingAs($this->customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Nguyễn Văn MoMo',
                'email_nguoi_nhan' => 'ewallet@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '123 Cầu Giấy, Hà Nội',
                'phuong_thuc_thanh_toan_id' => $momoMethodId,
            ])
            ->assertRedirect('https://test-payment.momo.vn/v2/gateway/pay?t=sandbox123');

        $order = DB::table('don_hangs')->where('tai_khoan_id', $this->customer->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_UNPAID, (int) $order->trang_thai_thanh_toan);

        $momo = app(MoMoService::class);
        $callbackParams = [
            'partnerCode' => 'MOMO_PARTNER',
            'orderId' => $order->ma_don_hang,
            'requestId' => $order->ma_don_hang.'-REQ',
            'amount' => (string) ((int) round((float) $order->tong_tien)),
            'orderInfo' => 'Thanh toan don hang '.$order->ma_don_hang,
            'orderType' => 'momo_wallet',
            'transId' => '9900112233',
            'resultCode' => '0',
            'message' => 'Successful.',
            'payType' => 'qr',
            'responseTime' => '1700000000000',
            'extraData' => '',
        ];
        $callbackParams['signature'] = $momo->generateCallbackSignature($callbackParams);

        // Return URL marks order paid and redirects to success
        $this->get(route('shop.checkout.momo.return', $callbackParams))
            ->assertRedirect(route('shop.checkout.success'));

        $updated = DB::table('don_hangs')->where('id', $order->id)->first();
        $this->assertSame(Order::PAYMENT_PAID, (int) $updated->trang_thai_thanh_toan);
        $this->assertSame('MOMO', $updated->cong_thanh_toan);
        $this->assertSame('9900112233', $updated->ma_giao_dich_thanh_toan);
        $this->assertNotNull($updated->ngay_thanh_toan);

        // Invalid signature IPN is rejected
        $badParams = array_merge($callbackParams, ['signature' => 'invalid-sig']);
        $this->postJson(route('shop.checkout.momo.ipn'), $badParams)
            ->assertOk()
            ->assertJson(['resultCode' => 1]);
    }

    public function test_momo_api_failure_restores_stock_and_cancels_unpaid_order(): void
    {
        $momoMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'MOMO')
            ->value('id');

        Http::fake([
            'https://test-payment.momo.vn/*' => Http::response([
                'resultCode' => 1006,
                'message' => 'Gateway error',
            ], 200),
        ]);

        $this->actingAs($this->customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $this->product->id,
                'quantity' => 2,
            ]);

        $this->actingAs($this->customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Nguyễn Văn MoMo',
                'email_nguoi_nhan' => 'ewallet@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '123 Cầu Giấy, Hà Nội',
                'phuong_thuc_thanh_toan_id' => $momoMethodId,
            ])
            ->assertSessionHasErrors('phuong_thuc_thanh_toan_id');

        $this->assertSame(10, (int) $this->product->fresh()->so_luong_ton);
        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $this->customer->id,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);
    }

    public function test_zalopay_sandbox_checkout_callback_and_return_flow(): void
    {
        $zaloMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'ZALOPAY')
            ->value('id');
        $this->assertNotNull($zaloMethodId);

        Http::fake([
            'https://sb-openapi.zalopay.vn/*' => Http::response([
                'return_code' => 1,
                'return_message' => 'Giao dịch thành công',
                'order_url' => 'https://qcgateway.zalopay.vn/openinapp?order=zalo123',
            ], 200),
        ]);

        $this->actingAs($this->customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $this->product->id,
                'quantity' => 1,
            ]);

        $this->actingAs($this->customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Trần Thị ZaloPay',
                'email_nguoi_nhan' => 'ewallet@example.test',
                'sdt_nguoi_nhan' => '0909876543',
                'dia_chi_nguoi_nhan' => '456 Xuân Thủy, Hà Nội',
                'phuong_thuc_thanh_toan_id' => $zaloMethodId,
            ])
            ->assertRedirect('https://qcgateway.zalopay.vn/openinapp?order=zalo123');

        $order = DB::table('don_hangs')->where('tai_khoan_id', $this->customer->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_UNPAID, (int) $order->trang_thai_thanh_toan);

        $dataJson = json_encode([
            'app_id' => 2553,
            'app_trans_id' => now()->format('ymd').'_'.$order->ma_don_hang,
            'embed_data' => json_encode(['order_code' => $order->ma_don_hang]),
            'amount' => (int) round((float) $order->tong_tien),
            'zp_trans_id' => 240101000012345,
        ]);
        $mac = hash_hmac('sha256', $dataJson, 'ZALO_KEY2');

        // Invalid mac rejected
        $this->postJson(route('shop.checkout.zalopay.callback'), [
            'data' => $dataJson,
            'mac' => 'wrong-mac',
        ])->assertOk()->assertJson(['return_code' => -1]);

        // Valid callback marks order paid
        $this->postJson(route('shop.checkout.zalopay.callback'), [
            'data' => $dataJson,
            'mac' => $mac,
        ])->assertOk()->assertJson(['return_code' => 1]);

        $updated = DB::table('don_hangs')->where('id', $order->id)->first();
        $this->assertSame(Order::PAYMENT_PAID, (int) $updated->trang_thai_thanh_toan);
        $this->assertSame('ZALOPAY', $updated->cong_thanh_toan);
        $this->assertSame('240101000012345', $updated->ma_giao_dich_thanh_toan);
        $this->assertNotNull($updated->ngay_thanh_toan);

        // Return URL with valid checksum redirects to checkout success
        $zalo = app(ZaloPayService::class);
        $returnQuery = [
            'appid' => '2553',
            'apptransid' => now()->format('ymd').'_'.$order->ma_don_hang,
            'pmcid' => '38',
            'bankcode' => '',
            'amount' => (string) ((int) round((float) $order->tong_tien)),
            'discountamount' => '0',
            'status' => '1',
        ];
        $returnQuery['checksum'] = $zalo->generateReturnChecksum($returnQuery);

        $this->get(route('shop.checkout.zalopay.return', $returnQuery))
            ->assertRedirect(route('shop.checkout.success'));
    }

    public function test_zalopay_callback_does_not_mark_cancelled_order_paid(): void
    {
        $orderCode = 'ORD-ZALO-CANC';
        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => $orderCode,
            'tai_khoan_id' => $this->customer->id,
            'ngay_dat' => now(),
            'tong_tien' => 500000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);

        $dataJson = json_encode([
            'app_id' => 2553,
            'app_trans_id' => now()->format('ymd').'_'.$orderCode,
            'embed_data' => json_encode(['order_code' => $orderCode]),
            'amount' => 500000,
            'zp_trans_id' => 240101999999,
        ]);
        $mac = hash_hmac('sha256', $dataJson, 'ZALO_KEY2');

        $this->postJson(route('shop.checkout.zalopay.callback'), [
            'data' => $dataJson,
            'mac' => $mac,
        ])->assertOk()->assertJson(['return_code' => 1]);

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_CANCELLED,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);
    }

    public function test_admin_cannot_complete_unpaid_momo_or_zalopay_orders(): void
    {
        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $admin = TaiKhoan::create([
            'ho_ten' => 'Admin EWallet',
            'email' => 'admin-ewallet@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        foreach (['MOMO', 'ZALOPAY'] as $code) {
            $methodId = DB::table('phuong_thuc_thanh_toans')
                ->where('ma_phuong_thuc', $code)
                ->value('id');

            $orderId = DB::table('don_hangs')->insertGetId([
                'ma_don_hang' => 'ORD-UNPAID-'.$code,
                'tai_khoan_id' => $this->customer->id,
                'ten_nguoi_nhan' => 'Khách Unpaid',
                'ngay_dat' => now(),
                'tong_tien' => 500000,
                'phuong_thuc_thanh_toan_id' => $methodId,
                'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
                'trang_thai' => Order::STATUS_SHIPPING,
            ]);

            $this->actingAs($admin)
                ->put(route('admin.orders.update', $orderId), [
                    'trang_thai' => Order::STATUS_COMPLETED,
                ])
                ->assertSessionHasErrors('trang_thai');

            $this->assertDatabaseHas('don_hangs', [
                'id' => $orderId,
                'trang_thai' => Order::STATUS_SHIPPING,
                'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            ]);
        }
    }

    public function test_cancel_expired_online_command_cancels_expired_momo_and_zalopay_orders_and_restores_stock_and_voucher(): void
    {
        $voucherId = DB::table('vouchers')->insertGetId([
            'ma_voucher' => 'EXPIRE50K',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'so_luong' => 10,
            'da_su_dung' => 2,
            'trang_thai' => true,
        ]);

        foreach (['MOMO', 'ZALOPAY'] as $code) {
            $methodId = DB::table('phuong_thuc_thanh_toans')
                ->where('ma_phuong_thuc', $code)
                ->value('id');

            $orderId = DB::table('don_hangs')->insertGetId([
                'ma_don_hang' => 'ORD-EXP-'.$code,
                'tai_khoan_id' => $this->customer->id,
                'ngay_dat' => now()->subMinutes(30),
                'tien_hang' => 500000,
                'voucher_id' => $voucherId,
                'tien_giam' => 50000,
                'tong_tien' => 450000,
                'phuong_thuc_thanh_toan_id' => $methodId,
                'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
                'trang_thai' => Order::STATUS_PENDING,
            ]);

            DB::table('chi_tiet_don_hangs')->insert([
                'don_hang_id' => $orderId,
                'san_pham_id' => $this->product->id,
                'ten_san_pham' => $this->product->ten_san_pham,
                'don_gia' => 500000,
                'so_luong' => 1,
                'thanh_tien' => 500000,
            ]);
        }

        $this->artisan('orders:cancel-expired-online --minutes=15')
            ->assertSuccessful();

        $this->assertDatabaseHas('don_hangs', ['ma_don_hang' => 'ORD-EXP-MOMO', 'trang_thai' => Order::STATUS_CANCELLED]);
        $this->assertDatabaseHas('don_hangs', ['ma_don_hang' => 'ORD-EXP-ZALOPAY', 'trang_thai' => Order::STATUS_CANCELLED]);
        $this->assertSame(12, (int) $this->product->fresh()->so_luong_ton);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'da_su_dung' => 0]);
    }
}
