<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_header_menu_banners_categories_products_news_and_footer(): void
    {
        $visibleCategory = Category::create([
            'ten_danh_muc' => 'Áo sơ mi',
            'mo_ta' => 'Thiết kế thanh lịch mặc hằng ngày.',
            'trang_thai' => true,
        ]);
        $hiddenCategory = Category::create([
            'ten_danh_muc' => 'Danh mục đang ẩn',
            'trang_thai' => false,
        ]);

        Banner::create([
            'title' => 'Bộ sưu tập Thu Đông',
            'image_path' => 'banners/fall-winter.jpg',
            'link_url' => 'https://example.com/fall-winter',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        Banner::create([
            'title' => 'Banner ẩn',
            'image_path' => 'banners/hidden.jpg',
            'sort_order' => 0,
            'is_active' => false,
        ]);

        $activeProduct = Product::create([
            'ma_san_pham' => 'HOME-001',
            'ten_san_pham' => 'Áo Linen Trắng',
            'gia_san_pham' => 450000,
            'danh_muc_id' => $visibleCategory->id,
            'trang_thai' => true,
            'noi_bat' => true,
        ]);
        Product::create([
            'ma_san_pham' => 'HOME-HIDDEN',
            'ten_san_pham' => 'Sản phẩm đang ẩn',
            'gia_san_pham' => 300000,
            'danh_muc_id' => $visibleCategory->id,
            'trang_thai' => false,
        ]);

        $newsCategory = NewsCategory::create([
            'name' => 'Xu hướng',
            'slug' => 'xu-huong',
            'is_active' => true,
        ]);
        NewsArticle::create([
            'category_id' => $newsCategory->id,
            'title' => 'Gợi ý phối đồ tối giản',
            'slug' => 'goi-y-phoi-do-toi-gian',
            'excerpt' => 'Phối đồ thanh lịch cùng chất liệu linen.',
            'content' => 'Nội dung bài viết.',
            'status' => NewsArticle::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $this->withSession([
            'storefront_cart' => [
                'product-'.$activeProduct->id => [
                    'product_id' => $activeProduct->id,
                    'quantity' => 2,
                ],
            ],
        ])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('AOVU')
            ->assertSee('Trang chủ')
            ->assertSee('Danh mục')
            ->assertSee('Bộ sưu tập Thu Đông')
            ->assertDontSee('Banner ẩn')
            ->assertSee('Áo sơ mi')
            ->assertDontSee('Danh mục đang ẩn')
            ->assertSee('Áo Linen Trắng')
            ->assertDontSee('Sản phẩm đang ẩn')
            ->assertSee('Gợi ý phối đồ tối giản')
            ->assertSee('support@aovushop.vn')
            ->assertSee('>2<', false);
    }

    public function test_storefront_filters_products_by_parent_category_search_and_sale(): void
    {
        $parent = Category::create([
            'ten_danh_muc' => 'Thời trang nữ',
            'trang_thai' => true,
        ]);
        $child = Category::create([
            'ten_danh_muc' => 'Đầm váy',
            'danh_muc_cha_id' => $parent->id,
            'trang_thai' => true,
        ]);
        $otherCategory = Category::create([
            'ten_danh_muc' => 'Phụ kiện',
            'trang_thai' => true,
        ]);

        $dress = Product::create([
            'ma_san_pham' => 'DRESS-01',
            'ten_san_pham' => 'Đầm Midi Hoa Nhí',
            'gia_san_pham' => 620000,
            'danh_muc_id' => $child->id,
            'trang_thai' => true,
        ]);
        Product::create([
            'ma_san_pham' => 'BAG-01',
            'ten_san_pham' => 'Túi Xách Da',
            'gia_san_pham' => 550000,
            'danh_muc_id' => $otherCategory->id,
            'trang_thai' => true,
        ]);

        $promotionId = DB::table('promotions')->insertGetId([
            'ten_chuong_trinh' => 'Ưu đãi cuối tuần',
            'phan_tram_giam' => 15,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('promotion_products')->insert([
            'promotion_id' => $promotionId,
            'product_id' => $dress->id,
        ]);

        $this->get(route('shop.products.index', ['category' => $parent->id]))
            ->assertOk()
            ->assertSee('Đầm Midi Hoa Nhí')
            ->assertDontSee('Túi Xách Da');

        $this->get(route('shop.products.index', ['q' => 'Túi Xách']))
            ->assertOk()
            ->assertSee('Túi Xách Da')
            ->assertDontSee('Đầm Midi Hoa Nhí');

        $this->get(route('shop.products.index', ['sale' => 1]))
            ->assertOk()
            ->assertSee('Đầm Midi Hoa Nhí')
            ->assertDontSee('Túi Xách Da');
    }
}
