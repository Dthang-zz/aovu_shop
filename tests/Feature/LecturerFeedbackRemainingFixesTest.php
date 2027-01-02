<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChucVu;
use App\Models\LoyaltyReward;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\TaiKhoan;
use App\Services\CartService;
use App\Services\CustomerOrderService;
use App\Services\GhnShippingService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LecturerFeedbackRemainingFixesTest extends TestCase
{
    use RefreshDatabase;

    private TaiKhoan $admin;

    private TaiKhoan $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        SettingService::clearCache();

        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        $this->admin = TaiKhoan::create([
            'ho_ten' => 'Admin Tester',
            'email' => 'admin-batch2@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $this->customer = TaiKhoan::create([
            'ho_ten' => 'Customer Tester',
            'email' => 'customer-batch2@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $customerRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    public function test_1_product_price_is_consistent_across_home_detail_and_cart(): void
    {
        $category = Category::create([
            'ten_danh_muc' => 'Áo Sơ Mi',
            'trang_thai' => true,
        ]);

        $product = Product::create([
            'ma_san_pham' => 'SP-PRICE-01',
            'ten_san_pham' => 'Áo Sơ Mi Đồng Nhất Giá',
            'gia_san_pham' => 300000,
            'gia_khuyen_mai' => 240000,
            'so_luong_ton' => 10,
            'danh_muc_id' => $category->id,
            'noi_bat' => true,
            'trang_thai' => true,
            'ngay_nhap' => now(),
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SP-PRICE-01-M',
            'size' => 'M',
            'color' => 'Trắng',
            'price' => 300000,
            'stock' => 10,
            'status' => 'active',
        ]);

        // 1. Home page shows 240.000₫
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Áo Sơ Mi Đồng Nhất Giá')
            ->assertSee('240.000₫');

        // 2. Detail page shows 240.000₫
        $this->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('240.000₫');

        // 3. Cart uses the exact same 240.000₫ unit_price
        $cart = [
            'variant-'.$variant->id => [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
                'is_selected' => true,
            ],
        ];
        $quote = app(CartService::class)->buildSafeDisplayQuote($cart);
        $this->assertSame(240000, (int) ($quote['lines'][0]['unit_price'] ?? 0));
        $this->assertSame(240000, (int) ($quote['subtotal'] ?? 0));
    }

    public function test_2_sold_count_excludes_pending_unpaid_cancelled_and_subtracts_approved_returns(): void
    {
        $this->travelTo('2026-11-12 10:00:00');

        $product = Product::create([
            'ma_san_pham' => 'SP-SOLD-01',
            'ten_san_pham' => 'Áo Thống Kê Bán',
            'gia_san_pham' => 200000,
            'so_luong_ton' => 50,
            'trang_thai' => true,
            'ngay_nhap' => now(),
        ]);

        // Completed paid order: 5 items
        $paidOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-SOLD-PAID',
            'tai_khoan_id' => $this->customer->id,
            'ngay_dat' => '2026-11-12 08:00:00',
            'tong_tien' => 1000000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);
        $paidItemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $paidOrderId,
            'san_pham_id' => $product->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 200000,
            'so_luong' => 5,
            'thanh_tien' => 1000000,
        ]);

        // Approved return of 2 items from the paid order
        DB::table('yeu_cau_doi_tras')->insert([
            'don_hang_id' => $paidOrderId,
            'chi_tiet_don_hang_id' => $paidItemId,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 2,
            'ly_do' => 'Khách trả 2 cái',
            'ngay_tao' => '2026-11-12 09:00:00',
            'trang_thai' => ReturnRequest::STATUS_APPROVED,
        ]);

        // Pending unpaid order (4 items): MUST NOT be counted
        $pendingOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-SOLD-PEND',
            'tai_khoan_id' => $this->customer->id,
            'ngay_dat' => '2026-11-12 08:30:00',
            'tong_tien' => 800000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $pendingOrderId,
            'san_pham_id' => $product->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 200000,
            'so_luong' => 4,
            'thanh_tien' => 800000,
        ]);

        // Cancelled order (3 items): MUST NOT be counted
        $cancelledOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-SOLD-CANC',
            'tai_khoan_id' => $this->customer->id,
            'ngay_dat' => '2026-11-12 08:45:00',
            'tong_tien' => 600000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $cancelledOrderId,
            'san_pham_id' => $product->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 200000,
            'so_luong' => 3,
            'thanh_tien' => 600000,
        ]);

        // Net sold = 5 - 2 = 3
        $this->assertSame(3, Product::recalculateSoldCount($product->id));

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('productsSold', 3)
            ->assertSee('3 đã bán');
    }

    public function test_3_admin_loyalty_page_returns_200_even_with_earn_and_redeem_history(): void
    {
        // Empty state
        $this->actingAs($this->admin)
            ->get(route('admin.loyalty.index'))
            ->assertOk();

        $reward = LoyaltyReward::create([
            'ten_qua' => 'Voucher 30K',
            'loai_qua' => LoyaltyReward::TYPE_VOUCHER,
            'diem_can' => 30,
            'gia_tri_giam' => 30000,
            'don_toi_thieu' => 100000,
            'trang_thai' => true,
        ]);

        // Insert both 'earn' (phan_qua_id = null) and 'redeem' rows
        DB::table('doi_diem_lich_sus')->insert([
            [
                'tai_khoan_id' => $this->customer->id,
                'diem_thay_doi' => 50,
                'loai' => 'earn',
                'mo_ta' => 'Tích điểm đơn hàng',
                'phan_qua_id' => null,
                'voucher_code' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tai_khoan_id' => $this->customer->id,
                'diem_thay_doi' => -30,
                'loai' => 'redeem',
                'mo_ta' => 'Đổi Voucher 30K',
                'phan_qua_id' => $reward->id,
                'voucher_code' => 'LOYALTY-XYZ',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.loyalty.index'))
            ->assertOk()
            ->assertSee('Voucher 30K')
            ->assertSee('LOYALTY-XYZ')
            ->assertSee('-30');
    }

    public function test_4_5_6_settings_update_clears_cache_and_applies_to_shipping_loyalty_and_contact_info(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), [
                'store_name' => 'AOVU Flagship',
                'store_hotline' => '0988 123 456',
                'store_email' => 'hello@aovuflagship.vn',
                'store_address' => '123 Lê Lợi, Quận 1, TP.HCM',
                'store_hours' => '09:00 – 21:30 (Hàng ngày)',
                'shipping_fee' => 45000,
                'free_shipping_threshold' => 700000,
                'loyalty_vnd_per_point' => 5000,
            ])
            ->assertRedirect(route('admin.settings.index'));

        // 4. Fallback shipping fee & free threshold reflect updated settings immediately
        $belowThreshold = app(GhnShippingService::class)->calculateShipping(500000, 1, []);
        $this->assertSame(45000, $belowThreshold['fee']);
        $this->assertSame(700000, $belowThreshold['free_shipping_threshold']);

        $atThreshold = app(GhnShippingService::class)->calculateShipping(700000, 1, []);
        $this->assertSame(0, $atThreshold['fee']);

        // 5. Loyalty points ratio (100,000 / 5,000 = 20 points)
        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-LOYALTY-RATIO',
            'tai_khoan_id' => $this->customer->id,
            'tong_tien' => 100000,
            'ngay_dat' => now(),
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);
        $order = DB::table('don_hangs')->where('id', $orderId)->first();
        app(CustomerOrderService::class)->awardLoyaltyPoints($order, $this->customer->id);

        $this->assertDatabaseHas('tai_khoans', [
            'id' => $this->customer->id,
            'diem_tich_luy' => 20,
        ]);

        // 6. Store contact info & freeship banner update immediately on Home & Contact pages
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('0988 123 456')
            ->assertSee('hello@aovuflagship.vn')
            ->assertSee('123 Lê Lợi, Quận 1, TP.HCM')
            ->assertSee('700.000₫');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('0988 123 456')
            ->assertSee('hello@aovuflagship.vn')
            ->assertSee('123 Lê Lợi, Quận 1, TP.HCM')
            ->assertSee('09:00 – 21:30 (Hàng ngày)')
            ->assertSee('5.000₫');
    }

    public function test_7_normal_routes_allow_rapid_requests_without_429_while_login_remains_rate_limited(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->getJson(route('shop.search.suggest', ['q' => 'ao']))->assertOk();
            $this->getJson(route('shop.cart.mini'))->assertOk();
        }

        // Brute-force login remains protected by strict rate limiting (returns 429 after repeated failures)
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.store'), [
                'email' => 'brute@example.test',
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => 'brute@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
