<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\ChucVu;
use App\Models\LoyaltyReward;
use App\Models\Order;
use App\Models\Product;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientExtensionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotions_page_displays_active_vouchers_and_campaigns(): void
    {
        $product = Product::create([
            'ma_san_pham' => 'PROMO-01',
            'ten_san_pham' => 'Áo Khoác Denim',
            'gia_san_pham' => 600000,
            'trang_thai' => true,
        ]);

        $promotionId = DB::table('promotions')->insertGetId([
            'ten_chuong_trinh' => 'Sale Mùa Đông',
            'phan_tram_giam' => 25,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('promotion_products')->insert([
            'promotion_id' => $promotionId,
            'product_id' => $product->id,
        ]);

        Voucher::create([
            'ma_voucher' => 'WINTER20',
            'mo_ta' => 'Giảm 20.000đ cho đơn từ 200.000đ',
            'loai_giam' => Voucher::TYPE_FIXED,
            'gia_tri_giam' => 20000,
            'don_toi_thieu' => 200000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);
        Voucher::create([
            'ma_voucher' => 'EXPIRED99',
            'loai_giam' => Voucher::TYPE_FIXED,
            'gia_tri_giam' => 99000,
            'ngay_bat_dau' => now()->subDays(5),
            'ngay_ket_thuc' => now()->subDay(),
            'trang_thai' => true,
        ]);

        $this->get(route('promotions.index'))
            ->assertOk()
            ->assertSee('Sale Mùa Đông')
            ->assertSee('Áo Khoác Denim')
            ->assertSee('450.000₫')
            ->assertSee('WINTER20')
            ->assertDontSee('EXPIRED99');
    }

    public function test_guest_and_authenticated_user_can_toggle_wishlist(): void
    {
        $product = Product::create([
            'ma_san_pham' => 'WISH-01',
            'ten_san_pham' => 'Áo Sơ Mi Oxford',
            'gia_san_pham' => 390000,
            'trang_thai' => true,
        ]);

        // Guest toggle via session
        $this->post(route('wishlist.toggle', $product))->assertRedirect();
        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Áo Sơ Mi Oxford');

        $this->post(route('wishlist.toggle', $product))->assertRedirect();
        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Danh sách yêu thích đang trống');

        // Authenticated user toggle via yeu_thichs table
        $customer = $this->createCustomer('wish@example.test');
        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('yeu_thichs', [
            'tai_khoan_id' => $customer->id,
            'san_pham_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Áo Sơ Mi Oxford');
    }

    public function test_loyalty_points_are_earned_on_order_completion_and_redeemed_for_voucher(): void
    {
        $customer = $this->createCustomer('loyalty@example.test');

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-LOYAL-01',
            'tai_khoan_id' => $customer->id,
            'ten_nguoi_nhan' => $customer->ho_ten,
            'email_nguoi_nhan' => $customer->email,
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '123 Đường Mẫu',
            'ngay_dat' => now()->subDay(),
            'tong_tien' => 600000,
            'trang_thai' => Order::STATUS_SHIPPING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        $this->actingAs($customer)
            ->post(route('account.orders.confirm-received', $orderId))
            ->assertRedirect(route('account.orders.show', $orderId));

        // 600.000đ -> 60 điểm
        $customer->refresh();
        $this->assertSame(60, (int) $customer->diem_tich_luy);

        $reward = LoyaltyReward::query()->where('diem_can', 50)->firstOrFail();

        $this->actingAs($customer)
            ->post(route('loyalty.redeem'), ['reward_id' => $reward->id])
            ->assertRedirect(route('loyalty.index'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame(10, (int) $customer->diem_tich_luy);
        $this->assertDatabaseHas('doi_diem_lich_sus', [
            'tai_khoan_id' => $customer->id,
            'loai' => 'redeem',
            'phan_qua_id' => $reward->id,
        ]);
        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_homepage_renders_active_banners_in_order_and_safe_fallback_when_empty(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('aovu-fashion-hero.png');

        Banner::create([
            'title' => 'Banner Ẩn',
            'image_path' => 'banners/hidden.jpg',
            'sort_order' => 0,
            'is_active' => false,
        ]);
        Banner::create([
            'title' => 'Bộ sưu tập Thứ Hai',
            'image_path' => 'banners/second.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        Banner::create([
            'title' => 'Bộ sưu tập Đầu Tiên',
            'image_path' => 'banners/first.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Bộ sưu tập Đầu Tiên', 'Bộ sưu tập Thứ Hai'])
            ->assertDontSee('Banner Ẩn');
    }

    private function createCustomer(string $email): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        return TaiKhoan::create([
            'ho_ten' => 'Khách Hàng Test',
            'email' => $email,
            'mat_khau' => Hash::make('password123'),
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }
}
