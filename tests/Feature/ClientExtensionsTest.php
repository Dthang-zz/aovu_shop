<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\ChucVu;
use App\Models\LoyaltyReward;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientExtensionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shopping_guide_article_displays_and_accepts_comments(): void
    {
        $category = NewsCategory::create([
            'name' => 'Cẩm nang phối đồ',
            'slug' => 'cam-nang-phoi-do',
        ]);

        $article = NewsArticle::create([
            'category_id' => $category->id,
            'title' => 'Cẩm nang chọn size áo sơ mi chuẩn form',
            'slug' => 'cam-nang-chon-size-ao-so-mi',
            'excerpt' => 'Hướng dẫn chi tiết cách đo vai và ngực.',
            'content' => '<p>Nội dung cẩm nang mua sắm chi tiết tại AOVU.</p>',
            'status' => NewsArticle::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('Cẩm nang chọn size áo sơ mi chuẩn form');

        // Guest missing author_name fails validation
        $this->post(route('news.comments.store', $article->slug), [
            'content' => 'Bài viết rất hữu ích!',
        ])->assertSessionHasErrors('author_name');

        // Guest with author_name posts comment successfully
        $this->post(route('news.comments.store', $article->slug), [
            'author_name' => 'Minh Anh',
            'content' => 'Cảm ơn shop đã chia sẻ cẩm nang rất chi tiết!',
        ])->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->assertDatabaseHas('news_comments', [
            'news_article_id' => $article->id,
            'author_name' => 'Minh Anh',
            'content' => 'Cảm ơn shop đã chia sẻ cẩm nang rất chi tiết!',
        ]);

        // Logged-in customer posts comment using account name
        $customer = $this->createCustomer('reader@example.test', 'Hoàng Nam');
        $this->actingAs($customer)
            ->post(route('news.comments.store', $article->slug), [
                'content' => 'Mình chọn size L theo hướng dẫn mặc vừa in!',
            ])
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertSee('Minh Anh')
            ->assertSee('Cảm ơn shop đã chia sẻ cẩm nang rất chi tiết!')
            ->assertSee('Hoàng Nam')
            ->assertSee('Mình chọn size L theo hướng dẫn mặc vừa in!');
    }

    public function test_product_review_supports_star_rating_images_and_displays_variant_to_other_customers(): void
    {
        Storage::fake('public');

        $reviewer = $this->createCustomer('reviewer@example.test', 'Nguyễn Thu Hà');
        $viewer = $this->createCustomer('viewer@example.test', 'Lê Quốc Bảo');

        $product = Product::create([
            'ma_san_pham' => 'REV-IMG-01',
            'ten_san_pham' => 'Áo Polo Dệt Kim',
            'gia_san_pham' => 420000,
            'so_luong_ton' => 20,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'POLO-BLK-L',
            'color' => 'Đen',
            'size' => 'L',
            'price' => 420000,
            'stock' => 10,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'L'],
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-REV-001',
            'tai_khoan_id' => $reviewer->id,
            'ten_nguoi_nhan' => $reviewer->ho_ten,
            'email_nguoi_nhan' => $reviewer->email,
            'sdt_nguoi_nhan' => '0911222333',
            'dia_chi_nguoi_nhan' => '88 Nguyễn Trãi',
            'ngay_dat' => now()->subDays(2),
            'tong_tien' => 420000,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);

        $orderItemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'ten_san_pham' => 'Áo Polo Dệt Kim (Màu sắc: Đen / Kích thước: L)',
            'don_gia' => 420000,
            'so_luong' => 1,
            'thanh_tien' => 420000,
        ]);

        $photo = UploadedFile::fake()->image('feedback-polo.jpg', 500, 500);

        $this->actingAs($reviewer)
            ->post(route('account.orders.reviews.store', $orderId), [
                'chi_tiet_don_hang_id' => $orderItemId,
                'san_pham_id' => $product->id,
                'so_sao' => 5,
                'noi_dung' => 'Chất vải dày dặn, màu đen rất sang và đúng form size L.',
                'hinh_anh' => [$photo],
            ])
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHas('success');

        $reviewRow = DB::table('danh_gias')->where('chi_tiet_don_hang_id', $orderItemId)->first();
        $this->assertNotNull($reviewRow);
        $this->assertSame('Màu sắc: Đen / Kích thước: L', $reviewRow->phan_loai);

        $storedPaths = json_decode((string) $reviewRow->hinh_anh, true);
        $this->assertIsArray($storedPaths);
        $this->assertCount(1, $storedPaths);
        Storage::disk('public')->assertExists($storedPaths[0]);

        // Another customer visits the product page and sees reviewer name, variant label, content, and image
        $this->actingAs($viewer)
            ->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('Nguyễn Thu Hà')
            ->assertSee('Phân loại: Màu sắc: Đen / Kích thước: L')
            ->assertSee('Chất vải dày dặn, màu đen rất sang và đúng form size L.')
            ->assertSee($storedPaths[0]);
    }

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

    public function test_customer_can_save_vouchers_and_checkout_auto_applies_highest_discount_voucher(): void
    {
        $customer = $this->createCustomer('voucher@example.test');
        $product = Product::create([
            'ma_san_pham' => 'AUTO-VOUCHER-01',
            'ten_san_pham' => 'Áo Blazer Nam',
            'gia_san_pham' => 500000,
            'so_luong_ton' => 15,
            'trang_thai' => true,
        ]);

        $smallVoucher = Voucher::create([
            'ma_voucher' => 'SAVE10PCT',
            'mo_ta' => 'Giảm 10% tối đa 25.000đ',
            'loai_giam' => Voucher::TYPE_PERCENT,
            'gia_tri_giam' => 10,
            'giam_toi_da' => 25000,
            'don_toi_thieu' => 200000,
            'so_luong' => 20,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $bestVoucher = Voucher::create([
            'ma_voucher' => 'SAVE65K',
            'mo_ta' => 'Giảm 65.000đ đơn từ 450.000đ',
            'loai_giam' => Voucher::TYPE_FIXED,
            'gia_tri_giam' => 65000,
            'don_toi_thieu' => 450000,
            'so_luong' => 20,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        Voucher::create([
            'ma_voucher' => 'VIP150K',
            'mo_ta' => 'Giảm 150.000đ đơn từ 1.200.000đ',
            'loai_giam' => Voucher::TYPE_FIXED,
            'gia_tri_giam' => 150000,
            'don_toi_thieu' => 1200000,
            'so_luong' => 20,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // Save both eligible vouchers
        $this->actingAs($customer)
            ->post(route('promotions.vouchers.save', $smallVoucher))
            ->assertRedirect();
        $this->actingAs($customer)
            ->post(route('promotions.vouchers.save', $bestVoucher))
            ->assertRedirect();

        $this->assertDatabaseHas('tai_khoan_vouchers', [
            'tai_khoan_id' => $customer->id,
            'voucher_id' => $bestVoucher->id,
        ]);

        // Visit checkout with 500.000đ cart -> system auto-selects SAVE65K (65k > 25k, while VIP150K is ineligible)
        $cartSession = [
            'product-'.$product->id => [
                'product_id' => $product->id,
                'variant_id' => null,
                'quantity' => 1,
            ],
        ];

        $this->actingAs($customer)
            ->withSession(['storefront_cart' => $cartSession])
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSessionHas('checkout_voucher_code', 'SAVE65K')
            ->assertSee('SAVE65K')
            ->assertSee('Tự động chọn mã giảm nhiều nhất')
            ->assertSee('-65.000₫')
            ->assertSee('435.000₫');

        // Promotions page now clearly displays the active voucher banner
        $this->actingAs($customer)
            ->withSession(['checkout_voucher_code' => 'SAVE65K'])
            ->get(route('promotions.index'))
            ->assertOk()
            ->assertSee('Mã giảm giá đang áp dụng cho giỏ hàng')
            ->assertSee('SAVE65K');

        // Placing order with the auto-applied voucher records discount and renders checkout-success
        $paymentMethodId = DB::table('phuong_thuc_thanh_toans')->where('trang_thai', true)->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ten_phuong_thuc' => 'Thanh toán khi nhận hàng (COD)',
                'mo_ta' => 'Thanh toán tiền mặt khi nhận hàng',
                'trang_thai' => true,
            ]);

        $this->actingAs($customer)
            ->withSession(['storefront_cart' => $cartSession, 'checkout_voucher_code' => 'SAVE65K'])
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Hàng Test',
                'email_nguoi_nhan' => 'voucher@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '99 Lê Lợi, Quận 1',
                'voucher_code' => 'SAVE65K',
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->actingAs($customer)
            ->get(route('shop.checkout.success'))
            ->assertOk()
            ->assertSee('435.000₫');

        $this->assertDatabaseHas('don_hangs', [
            'email_nguoi_nhan' => 'voucher@example.test',
            'voucher_id' => $bestVoucher->id,
            'tong_tien' => 435000,
        ]);

        // Removing voucher manually prevents unwanted auto-reapply on next cart
        $this->actingAs($customer)
            ->withSession(['storefront_cart' => $cartSession, 'checkout_voucher_code' => 'SAVE65K'])
            ->post(route('shop.checkout.voucher.remove'))
            ->assertRedirect(route('shop.checkout'));

        $this->actingAs($customer)
            ->withSession([
                'storefront_cart' => $cartSession,
                'checkout_voucher_removed_manually' => true,
            ])
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSessionMissing('checkout_voucher_code');
    }

    public function test_guest_and_authenticated_user_can_toggle_wishlist_and_sync_on_login(): void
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

        // Guest adds item again and logs in -> syncs into yeu_thichs table
        $customer = $this->createCustomer('wish@example.test');
        $this->post(route('wishlist.toggle', $product))->assertRedirect();

        $this->post(route('login.store'), [
            'email' => 'wish@example.test',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseHas('yeu_thichs', [
            'tai_khoan_id' => $customer->id,
            'san_pham_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Áo Sơ Mi Oxford');
    }

    public function test_loyalty_points_are_earned_on_order_completion_and_redeemed_for_voucher_or_gift(): void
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
            'tong_tien' => 1400000,
            'trang_thai' => Order::STATUS_SHIPPING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        $this->actingAs($customer)
            ->post(route('account.orders.confirm-received', $orderId))
            ->assertRedirect(route('account.orders.show', $orderId));

        // 1.400.000đ -> 140 điểm
        $customer->refresh();
        $this->assertSame(140, (int) $customer->diem_tich_luy);

        // Redeem a voucher reward (50 points)
        $voucherReward = LoyaltyReward::query()
            ->where('loai_qua', LoyaltyReward::TYPE_VOUCHER)
            ->where('diem_can', 50)
            ->firstOrFail();

        $this->actingAs($customer)
            ->post(route('loyalty.redeem'), ['reward_id' => $voucherReward->id])
            ->assertRedirect(route('loyalty.index'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame(90, (int) $customer->diem_tich_luy);
        $this->assertDatabaseCount('vouchers', 1);
        $this->assertDatabaseCount('tai_khoan_vouchers', 1);

        // Redeem a physical gift reward (60 points -> Set 2 đôi tất Cotton AOVU)
        $giftReward = LoyaltyReward::query()
            ->where('loai_qua', LoyaltyReward::TYPE_GIFT)
            ->where('diem_can', 60)
            ->firstOrFail();

        $this->actingAs($customer)
            ->post(route('loyalty.redeem'), ['reward_id' => $giftReward->id])
            ->assertRedirect(route('loyalty.index'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame(30, (int) $customer->diem_tich_luy);
        // Gift redemption does NOT create a new discount voucher row, but creates a GIFT-XXXXXX claim code in history
        $this->assertDatabaseCount('vouchers', 1);

        $giftHistory = DB::table('doi_diem_lich_sus')
            ->where('tai_khoan_id', $customer->id)
            ->where('phan_qua_id', $giftReward->id)
            ->first();
        $this->assertNotNull($giftHistory);
        $this->assertStringStartsWith('GIFT-', (string) $giftHistory->voucher_code);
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

    public function test_contact_page_displays_store_details_and_stores_customer_inquiries(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Liên hệ AOVU Shop')
            ->assertSee('1900 6868')
            ->assertSee('Gửi lời nhắn cho AOVU');

        $this->post(route('contact.store'), [
            'full_name' => 'Phạm Thanh Tùng',
            'email' => 'tung@example.test',
            'phone' => '0987654321',
            'subject' => 'tu-van-san-pham',
            'message' => 'Cho mình hỏi mẫu áo khoác gió size 140 phù hợp bé bao nhiêu kg ạ?',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'full_name' => 'Phạm Thanh Tùng',
            'email' => 'tung@example.test',
            'subject' => 'Tư vấn sản phẩm & chọn size',
            'status' => 'pending',
        ]);
    }

    private function createCustomer(string $email, string $name = 'Khách Hàng Test'): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        return TaiKhoan::create([
            'ho_ten' => $name,
            'email' => $email,
            'mat_khau' => Hash::make('password123'),
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }
}
