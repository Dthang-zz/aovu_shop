<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\Banner;
use App\Models\ChucVu;
use App\Models\LoyaltyReward;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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

        // Guests must sign in before submitting a comment.
        $this->post(route('news.comments.store', $article->slug), [
            'content' => 'Bài viết rất hữu ích!',
        ])->assertRedirect(route('login'));

        // Logged-in customer posts a comment that waits for moderation.
        $customer = $this->createCustomer('reader@example.test', 'Hoàng Nam');
        $this->actingAs($customer)
            ->post(route('news.comments.store', $article->slug), [
                'content' => 'Mình chọn size L theo hướng dẫn mặc vừa in!',
            ])
            ->assertRedirect(route('news.show', $article->slug).'#comments');

        $this->assertDatabaseHas('news_comments', [
            'news_article_id' => $article->id,
            'tai_khoan_id' => $customer->id,
            'content' => 'Mình chọn size L theo hướng dẫn mặc vừa in!',
            'status' => 0,
        ]);

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertSee('đang chờ quản trị viên duyệt')
            ->assertDontSee('Mình chọn size L theo hướng dẫn mặc vừa in!');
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

        // Add product to authenticated user's cart via endpoint (persists in gio_hangs + session)
        $this->actingAs($customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('shop.cart'));

        $cartSession = [
            'product-'.$product->id => [
                'product_id' => $product->id,
                'variant_id' => null,
                'quantity' => 1,
            ],
        ];

        $this->actingAs($customer)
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

        // Removing voucher manually prevents unwanted auto-reapply on checkout
        $this->actingAs($customer)
            ->post(route('shop.checkout.voucher.remove'))
            ->assertRedirect(route('shop.checkout'));

        $this->actingAs($customer)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSessionMissing('checkout_voucher_code');

        // Re-apply SAVE65K, place order, and verify discount + checkout-success
        $paymentMethodId = DB::table('phuong_thuc_thanh_toans')->where('trang_thai', true)->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ten_phuong_thuc' => 'Thanh toán khi nhận hàng (COD)',
                'mo_ta' => 'Thanh toán tiền mặt khi nhận hàng',
                'trang_thai' => true,
            ]);

        $this->actingAs($customer)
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

    public function test_catalog_hides_search_keyword_history_and_sorts_by_effective_price_and_criteria(): void
    {
        $customer = $this->createCustomer('search@example.test');

        Product::create([
            'ma_san_pham' => 'SRCH-HIGH',
            'ten_san_pham' => 'Áo Khoác Giá Gốc Cao Nhưng Giảm Sâu',
            'gia_san_pham' => 500000,
            'gia_khuyen_mai' => 199000,
            'da_ban' => 10,
            'trang_thai' => true,
        ]);
        Product::create([
            'ma_san_pham' => 'SRCH-MID',
            'ten_san_pham' => 'Áo Thun Giá Thường 300K',
            'gia_san_pham' => 300000,
            'da_ban' => 50,
            'trang_thai' => true,
        ]);

        // Search still returns matching products, without showing or recording recent search keyword history
        $this->actingAs($customer)
            ->get(route('shop.products.index', ['q' => 'Áo']))
            ->assertOk()
            ->assertSee('Áo Khoác Giá Gốc Cao Nhưng Giảm Sâu')
            ->assertDontSee('Tìm kiếm gần đây')
            ->assertDontSee('GỢI Ý THEO TÌM KIẾM GẦN ĐÂY')
            ->assertDontSee('DANH MỤC ▾');

        $this->assertDatabaseCount('search_histories', 0);

        // Sort by price_asc uses effective sale price (199.000đ < 300.000đ)
        $this->actingAs($customer)
            ->get(route('shop.products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Áo Khoác Giá Gốc Cao Nhưng Giảm Sâu', 'Áo Thun Giá Thường 300K']);

        // Sort by best_selling orders by da_ban desc (50 > 10)
        $this->actingAs($customer)
            ->get(route('shop.products.index', ['sort' => 'best_selling']))
            ->assertOk()
            ->assertSeeInOrder(['Áo Thun Giá Thường 300K', 'Áo Khoác Giá Gốc Cao Nhưng Giảm Sâu']);

        // Sort by discount puts discounted product first
        $this->actingAs($customer)
            ->get(route('shop.products.index', ['sort' => 'discount']))
            ->assertOk()
            ->assertSeeInOrder(['Áo Khoác Giá Gốc Cao Nhưng Giảm Sâu', 'Áo Thun Giá Thường 300K']);

        // Homepage uses Be Vietnam Pro and displays clear section criteria without redundant DANH MỤC nav dropdown
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Be Vietnam Pro')
            ->assertDontSee('DANH MỤC ▾')
            ->assertSee('Sản phẩm khuyến mãi')
            ->assertSee('Sản phẩm bán chạy')
            ->assertSee('Sản phẩm mới nhất');
    }

    public function test_product_detail_records_view_shows_gallery_related_combo_and_homepage_personalization(): void
    {
        $customer = $this->createCustomer('view@example.test');

        $categoryId = DB::table('danh_mucs')->insertGetId([
            'ten_danh_muc' => 'Áo Khoác Trẻ Em',
            'mo_ta' => 'Áo khoác thời trang',
        ]);

        $mainProduct = Product::create([
            'ma_san_pham' => 'GAL-01',
            'ten_san_pham' => 'Áo Khoác Bomber Chính',
            'gia_san_pham' => 450000,
            'gia_khuyen_mai' => 380000,
            'hinh_anh' => 'products/bomber-main.jpg',
            'danh_muc_id' => $categoryId,
            'trang_thai' => true,
        ]);

        $relatedProduct = Product::create([
            'ma_san_pham' => 'GAL-02',
            'ten_san_pham' => 'Áo Khoác Dù Liên Quan',
            'gia_san_pham' => 390000,
            'hinh_anh' => 'products/du-related.jpg',
            'danh_muc_id' => $categoryId,
            'trang_thai' => true,
        ]);

        $comboProduct = Product::create([
            'ma_san_pham' => 'GAL-03',
            'ten_san_pham' => 'Quần Jogger Phối Combo',
            'gia_san_pham' => 260000,
            'hinh_anh' => 'products/jogger-combo.jpg',
            'trang_thai' => true,
        ]);

        // Add extra product image so multi-image gallery renders
        $mainProduct->images()->create([
            'link_hinh_anh' => 'products/bomber-red.jpg',
        ]);

        // Create a past order containing both mainProduct and comboProduct so combo engine recommends comboProduct
        $pastOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-COMBO-01',
            'tai_khoan_id' => $customer->id,
            'ten_nguoi_nhan' => $customer->ho_ten,
            'email_nguoi_nhan' => $customer->email,
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '123 Đường Mẫu',
            'ngay_dat' => now()->subDays(2),
            'tong_tien' => 710000,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);

        DB::table('chi_tiet_don_hangs')->insert([
            [
                'don_hang_id' => $pastOrderId,
                'san_pham_id' => $mainProduct->id,
                'so_luong' => 1,
                'don_gia' => 450000,
                'thanh_tien' => 450000,
            ],
            [
                'don_hang_id' => $pastOrderId,
                'san_pham_id' => $comboProduct->id,
                'so_luong' => 1,
                'don_gia' => 260000,
                'thanh_tien' => 260000,
            ],
        ]);

        $this->actingAs($customer)
            ->get(route('shop.products.show', $mainProduct))
            ->assertOk()
            ->assertSee('product-thumb-strip')
            ->assertSee('Combo thường mua kèm')
            ->assertSee('Quần Jogger Phối Combo')
            ->assertSee('Sản phẩm liên quan')
            ->assertSee('Áo Khoác Dù Liên Quan');

        $this->assertDatabaseHas('product_views', [
            'tai_khoan_id' => $customer->id,
            'san_pham_id' => $mainProduct->id,
        ]);

        // Homepage renders featured/promo and personalized recommendations
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Sản phẩm nổi bật')
            ->assertSee('Gợi ý dành riêng cho bạn');
    }

    public function test_customer_wallet_topup_pin_checkout_payment_and_cancel_auto_refund(): void
    {
        $customer = $this->createCustomer('wallet@example.test');

        $product = Product::create([
            'ma_san_pham' => 'WAL-01',
            'ten_san_pham' => 'Áo Khoác Ví Test',
            'gia_san_pham' => 500000,
            'so_luong_ton' => 10,
            'trang_thai' => true,
        ]);

        // Visit wallet page & top up 600.000đ
        $this->actingAs($customer)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('Ví tiền AOVU');

        $this->actingAs($customer)
            ->post(route('wallet.topup'), [
                'amount' => 600000,
                'channel' => 'bank_qr',
            ])
            ->assertRedirect(route('wallet.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wallets', [
            'tai_khoan_id' => $customer->id,
            'balance' => 600000,
        ]);

        // Set 6-digit PIN
        $this->actingAs($customer)
            ->post(route('wallet.pin'), [
                'pin' => '123456',
                'pin_confirmation' => '123456',
            ])
            ->assertRedirect(route('wallet.index'));

        // Add product to cart (500.000đ -> free shipping >= 499.000đ)
        $this->actingAs($customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('shop.cart'));

        $walletMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ten_phuong_thuc', 'like', '%Ví AOVU%')
            ->value('id');
        $this->assertNotNull($walletMethodId);

        // Wrong PIN is rejected
        $this->actingAs($customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Ví Test',
                'email_nguoi_nhan' => 'wallet@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '12 Nguyễn Huệ, Quận 1',
                'phuong_thuc_thanh_toan_id' => $walletMethodId,
                'wallet_pin' => '999999',
            ])
            ->assertSessionHasErrors('wallet_pin');

        // Correct PIN succeeds, debits 500.000đ, marks order as PAID
        $this->actingAs($customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Ví Test',
                'email_nguoi_nhan' => 'wallet@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '12 Nguyễn Huệ, Quận 1',
                'phuong_thuc_thanh_toan_id' => $walletMethodId,
                'wallet_pin' => '123456',
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('wallets', [
            'tai_khoan_id' => $customer->id,
            'balance' => 100000,
        ]);

        $order = DB::table('don_hangs')->where('email_nguoi_nhan', 'wallet@example.test')->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_PAID, (int) $order->trang_thai_thanh_toan);

        // Cancelling the paid order automatically refunds 500.000đ back to the wallet (total 600.000đ)
        $this->actingAs($customer)
            ->post(route('account.orders.cancel', $order->id), [
                'ly_do_huy' => 'Đổi ý mua mẫu khác',
            ])
            ->assertRedirect(route('account.orders.show', $order->id));

        $this->assertDatabaseHas('wallets', [
            'tai_khoan_id' => $customer->id,
            'balance' => 600000,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'tai_khoan_id' => $customer->id,
            'don_hang_id' => $order->id,
            'type' => 'refund',
            'amount' => 500000,
        ]);
    }

    public function test_customer_can_request_partial_item_return_and_receive_wallet_refund(): void
    {
        $customer = $this->createCustomer('return@example.test');
        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $admin = TaiKhoan::create([
            'ho_ten' => 'Admin Test',
            'email' => 'admin-return@example.test',
            'mat_khau' => Hash::make('password123'),
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $productA = Product::create([
            'ma_san_pham' => 'RET-A',
            'ten_san_pham' => 'Áo Thun Cotton Trắng',
            'gia_san_pham' => 250000,
            'trang_thai' => true,
        ]);
        $productB = Product::create([
            'ma_san_pham' => 'RET-B',
            'ten_san_pham' => 'Quần Jean Bé Trai',
            'gia_san_pham' => 350000,
            'trang_thai' => true,
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-RET-01',
            'tai_khoan_id' => $customer->id,
            'ten_nguoi_nhan' => $customer->ho_ten,
            'email_nguoi_nhan' => $customer->email,
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '123 Đường Mẫu',
            'ngay_dat' => now()->subDays(2),
            'tong_tien' => 600000,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);

        $itemAId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $productA->id,
            'ten_san_pham' => $productA->ten_san_pham,
            'so_luong' => 1,
            'don_gia' => 250000,
            'thanh_tien' => 250000,
        ]);
        DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $productB->id,
            'ten_san_pham' => $productB->ten_san_pham,
            'so_luong' => 1,
            'don_gia' => 350000,
            'thanh_tien' => 350000,
        ]);

        // Customer requests partial return for item A only
        $this->actingAs($customer)
            ->post(route('account.orders.returns.store', $orderId), [
                'chi_tiet_don_hang_id' => $itemAId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Sản phẩm không vừa size / muốn đổi size',
                'ly_do_chi_tiet' => 'Áo hơi chật vai',
            ])
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHas('success');

        $returnRequest = ReturnRequest::query()
            ->where('don_hang_id', $orderId)
            ->where('chi_tiet_don_hang_id', $itemAId)
            ->first();
        $this->assertNotNull($returnRequest);

        // Order detail page displays the submitted return ticket
        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Phiếu #'.$returnRequest->id)
            ->assertSee('Áo hơi chật vai');

        // Simulate CSKH inspecting returned item, then Admin Finance confirms refund -> credits customer wallet!
        $returnRequest->update(['trang_thai' => ReturnRequest::STATUS_INSPECTED]);

        $this->actingAs($admin)
            ->post(route('admin.finance.refunds.confirm-manual-payment', $returnRequest->id), [
                'refund_method' => 'wallet',
                'refund_amount' => 250000,
                'refund_reference' => 'RF-TEST-250K',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('admin.finance.refunds.index'));

        $this->assertDatabaseHas('wallets', [
            'tai_khoan_id' => $customer->id,
            'balance' => 250000,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'tai_khoan_id' => $customer->id,
            'don_hang_id' => $orderId,
            'type' => 'refund',
            'amount' => 250000,
        ]);
    }

    public function test_notifications_are_created_polled_marked_read_and_order_email_is_sent(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('notif@example.test');
        $product = Product::create([
            'ma_san_pham' => 'NTF-01',
            'ten_san_pham' => 'Áo Polo Thông Báo',
            'gia_san_pham' => 300000,
            'so_luong_ton' => 5,
            'trang_thai' => true,
        ]);

        $codId = DB::table('phuong_thuc_thanh_toans')->where('trang_thai', true)->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ten_phuong_thuc' => 'COD',
                'trang_thai' => true,
            ]);

        $this->actingAs($customer)
            ->post(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $this->actingAs($customer)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Nguyễn Văn Minh',
                'email_nguoi_nhan' => 'notif@example.test',
                'sdt_nguoi_nhan' => '0901234567',
                'dia_chi_nguoi_nhan' => '45 Hai Bà Trưng, Hà Nội',
                'phuong_thuc_thanh_toan_id' => $codId,
            ])
            ->assertRedirect(route('shop.checkout.success'));

        Mail::assertSent(OrderPlacedMail::class, function ($mail): bool {
            return $mail->hasTo('notif@example.test');
        });

        // Poll notifications returns unread_count = 1 and recent_purchase social proof
        $this->actingAs($customer)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonStructure(['unread_count', 'notifications', 'recent_purchase']);

        // Mark all read sets unread_count = 0
        $this->actingAs($customer)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($customer)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_admin_can_access_invoice_wallets_loyalty_search_analytics_contacts_and_settings(): void
    {
        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $admin = TaiKhoan::create([
            'ho_ten' => 'Admin Full Test',
            'email' => 'admin-step5@example.test',
            'mat_khau' => Hash::make('password123'),
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-INV-01',
            'ten_nguoi_nhan' => 'Khách In Hóa Đơn',
            'sdt_nguoi_nhan' => '0901234567',
            'dia_chi_nguoi_nhan' => 'Hà Nội',
            'ngay_dat' => now(),
            'tong_tien' => 450000,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.print', $orderId))
            ->assertOk()
            ->assertSee('HÓA ĐƠN BÁN HÀNG')
            ->assertSee('AO-INV-01');

        $this->actingAs($admin)->get(route('admin.wallets.index'))->assertOk()->assertSee('Quản lý Ví AOVU');
        $this->actingAs($admin)->get(route('admin.loyalty.index'))->assertOk()->assertSee('Tích điểm');
        $this->actingAs($admin)->get(route('admin.search-analytics.index'))->assertOk()->assertSee('Phân tích từ khóa tìm kiếm');
        $this->actingAs($admin)->get(route('admin.contacts.index'))->assertOk()->assertSee('Liên hệ');
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->assertSee('Cấu hình chung AOVU Shop');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'store_name' => 'AOVU Shop Pro',
                'store_hotline' => '1900 9999',
                'store_email' => 'care@aovushop.vn',
                'store_address' => '99 Cầu Giấy, Hà Nội',
                'shipping_fee' => 25000,
                'free_shipping_threshold' => 500000,
                'loyalty_vnd_per_point' => 10000,
                'ai_size_guide' => 'Size L: 170–180 cm, 65–75 kg.',
                'ai_return_policy' => 'Đổi size trong 7 ngày.',
                'ai_delivery_time' => 'Giao nội thành trong 1–2 ngày.',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('settings', [
            'key' => 'store_name',
            'value' => 'AOVU Shop Pro',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'ai_size_guide',
            'value' => 'Size L: 170–180 cm, 65–75 kg.',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'ai_return_policy',
            'value' => 'Đổi size trong 7 ngày.',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'ai_delivery_time',
            'value' => 'Giao nội thành trong 1–2 ngày.',
        ]);

        // Admin updates a pending order step-by-step: Processing -> Shipping -> Completed
        $this->actingAs($admin)
            ->get(route('admin.orders.edit', $orderId))
            ->assertOk()
            ->assertSee('Đang xử lý')
            ->assertSee('Đã hủy');

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_PROCESSING,
                'ghi_chu' => 'Đã xác nhận đơn hàng',
            ])
            ->assertRedirect(route('admin.orders.show', $orderId));

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_SHIPPING,
                'ghi_chu' => 'Đã bàn giao cho đơn vị vận chuyển',
            ])
            ->assertRedirect(route('admin.orders.show', $orderId));

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_SHIPPING,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_COMPLETED,
                'ghi_chu' => 'Giao hàng thành công',
            ])
            ->assertRedirect(route('admin.orders.show', $orderId));

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);
    }

    public function test_canifa_ux_search_suggest_quick_view_and_mini_cart_endpoints(): void
    {
        $product = Product::create([
            'ma_san_pham' => 'CNF-01',
            'ten_san_pham' => 'Áo Len Canifa Style Trẻ Em',
            'gia_san_pham' => 350000,
            'so_luong_ton' => 12,
            'trang_thai' => true,
        ]);

        // Live search suggest returns matching product JSON
        $this->getJson(route('shop.search.suggest', ['q' => 'Canifa']))
            ->assertOk()
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.name', 'Áo Len Canifa Style Trẻ Em');

        // Quick-view endpoint returns product info & variants structure
        $this->getJson(route('shop.products.quick-view', $product))
            ->assertOk()
            ->assertJsonPath('id', $product->id)
            ->assertJsonPath('sale_price', 350000);

        // AJAX add to cart + mini-cart drawer endpoint returns updated count & free shipping progress
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('success', true);

        $this->getJson(route('shop.cart.mini'))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('subtotal', 350000)
            ->assertJsonPath('remaining_for_freeship', 149000);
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
