<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\NewsComment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class NewsArticleSeeder extends Seeder
{
    /**
     * Tạo chuyên mục và bài viết tin tức / cẩm nang mua sắm mẫu cho AOVU Shop.
     */
    public function run(): void
    {
        if (! Schema::hasTable('news_categories') || ! Schema::hasTable('news_articles')) {
            return;
        }

        $categories = [
            'cam-nang-mua-sam' => [
                'name' => 'Cẩm nang mua sắm',
                'description' => 'Hướng dẫn chọn size, chất liệu và bảo quản trang phục bền đẹp.',
            ],
            'phoi-do-phong-cach' => [
                'name' => 'Phối đồ & Phong cách',
                'description' => 'Gợi ý phối đồ năng động, tinh tế cho gia đình và trẻ nhỏ mỗi ngày.',
            ],
            'xu-huong-bo-suu-tap' => [
                'name' => 'Xu hướng & Bộ sưu tập',
                'description' => 'Tin tức bộ sưu tập mới và các chất liệu công nghệ tại AOVU Shop.',
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $slug => $payload) {
            $categoryMap[$slug] = NewsCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $payload['name'],
                    'description' => $payload['description'],
                    'is_active' => true,
                ]
            );
        }

        $articles = [
            [
                'category_slug' => 'cam-nang-mua-sam',
                'slug' => 'cam-nang-chon-size-quan-ao-chuan-form-tai-aovu',
                'title' => 'Cẩm nang chọn size quần áo chuẩn form theo chiều cao & cân nặng',
                'excerpt' => 'Bí quyết đo số đo cơ thể và đối chiếu bảng size tại AOVU để chọn trang phục vừa vặn ngay từ lần đặt hàng đầu tiên.',
                'featured_image' => 'products/ao-so-mi-unisex-tre-em-viscose-basic-dai-tay/3th26a002-sw001-122-1-u.webp',
                'published_at' => now()->subHours(3),
                'content' => '<p>Khi mua sắm thời trang trực tuyến tại <strong>AOVU Shop</strong>, việc chọn đúng kích cỡ giúp trang phục lên form chuẩn và mang lại sự thoải mái tối đa suốt ngày dài.</p><h3>1. Ưu tiên chiều cao trước, cân nặng sau</h3><p>Với áo sơ mi, áo phông và váy liền, chiều cao quyết định độ dài thân áo và tay áo. Nếu số đo cân nặng nằm giữa hai mức size, bạn nên ưu tiên chọn size lớn hơn một bậc để dễ vận động.</p><h3>2. Lưu ý theo phom dáng thiết kế</h3><ul><li><strong>Form Regular / Basic:</strong> Chọn đúng theo bảng thông số tiêu chuẩn.</li><li><strong>Form Oversize / Dáng suông:</strong> Đã có độ rộng thoải mái, không cần tăng thêm size trừ khi muốn mặc rộng hẳn.</li><li><strong>Áo khoác mùa đông:</strong> Nên cộng thêm 2–3 cm vòng ngực để mặc kèm áo giữ nhiệt hoặc áo len bên trong.</li></ul><p>Nếu vẫn phân vân giữa hai phân loại, đừng ngần ngại nhắn tin qua khung hỗ trợ trực tuyến để đội ngũ AOVU tư vấn chi tiết cho bạn!</p>',
            ],
            [
                'category_slug' => 'cam-nang-mua-sam',
                'slug' => 'chat-lieu-oeko-tex-va-cotton-usa-co-gi-dac-biet',
                'title' => 'Tìm hiểu chứng nhận OEKO-TEX & Cotton USA trên trang phục AOVU',
                'excerpt' => 'Vì sao các dòng áo phông, pyjama và đồ mặc nhà đạt chuẩn OEKO-TEX và Cotton USA lại an toàn tuyệt đối cho làn da nhạy cảm?',
                'featured_image' => 'products/bo-pyjama-be-gai-cotton-oekotex/1ls26w005-cr174-128-0-u.webp',
                'published_at' => now()->subDay(),
                'content' => '<p>Chất liệu là yếu tố cốt lõi làm nên giá trị của mỗi thiết kế tại AOVU. Hầu hết các sản phẩm mặc sát da tại cửa hàng đều sử dụng sợi <strong>Cotton USA</strong> hoặc đạt chứng nhận quốc tế <strong>OEKO-TEX Standard 100</strong>.</p><h3>Chứng nhận OEKO-TEX là gì?</h3><p>Đây là hệ thống kiểm định độc lập toàn cầu đảm bảo sợi vải, chỉ may và phụ liệu hoàn toàn không chứa hóa chất độc hại, an toàn cho cả làn da trẻ nhỏ.</p><h3>Ưu điểm của sợi Cotton USA</h3><ul><li>Thấm hút mồ hôi nhanh và thoáng khí vượt trội trong thời tiết nóng ẩm.</li><li>Sợi bông dài, bền chắc, hạn chế xù lông sau nhiều lần giặt máy.</li><li>Bề mặt mềm mịn tự nhiên, giữ màu sắc tươi sáng lâu dài.</li></ul>',
            ],
            [
                'category_slug' => 'phoi-do-phong-cach',
                'slug' => '5-cong-thuc-phoi-ao-khoac-gio-va-chan-bong-ngay-se-lanh',
                'title' => '5 công thức phối áo khoác gió & áo chần bông ấm áp ngày trở gió',
                'excerpt' => 'Gợi ý cách layering nhiều lớp vừa gọn nhẹ, trượt nước hiệu quả vừa giữ trọn vẻ năng động khi đi học và dạo phố.',
                'featured_image' => 'products/ao-khoac-chan-bong-be-gai-co-mu-water-repellent/1ot26w001-se214-128-1-u.webp',
                'published_at' => now()->subDays(2),
                'content' => '<p>Thời tiết giao mùa với những cơn mưa phùn bất chợt là lúc những chiếc áo khoác trượt nước (<em>Water Repellent</em>) và áo gile chần bông phát huy tối đa công năng.</p><h3>Nguyên tắc phối đồ 3 lớp (Layering)</h3><ol><li><strong>Lớp trong cùng:</strong> Áo phông dài tay hoặc áo body cổ lửng mềm mại giúp giữ nhiệt cơ thể.</li><li><strong>Lớp giữa:</strong> Áo nỉ Cotton hoặc áo len cardigan dễ dàng cởi bỏ khi vào phòng ấm.</li><li><strong>Lớp ngoài:</strong> Áo khoác gió lót nỉ hoặc áo chần bông có mũ cản gió và chống thấm nhẹ.</li></ol><p>Kết hợp cùng quần nỉ dáng barrel hoặc quần dài active nhanh khô sẽ tạo nên tổng thể khỏe khoắn, hiện đại.</p>',
            ],
            [
                'category_slug' => 'cam-nang-mua-sam',
                'slug' => 'bi-quyet-chon-ao-khoac-chong-nang-anti-uv-mua-he',
                'title' => 'Bí quyết chọn áo khoác chống nắng Anti-UV thoáng mát cho ngày nắng gắt',
                'excerpt' => 'Cách nhận biết chỉ số chống tia UV, khả năng thoát ẩm Wicking và mẹo bảo quản áo chống nắng không giảm hiệu quả bảo vệ da.',
                'featured_image' => 'products/ao-khoac-chong-nang-unisex-tre-em-wicking-anti-uv/1ls26w003-sl267-152-0-u.webp',
                'published_at' => now()->subDays(3),
                'content' => '<p>Không phải chiếc áo dài tay nào cũng cản được tia cực tím. Khi chọn mua áo khoác chống nắng tại AOVU, bạn nên chú ý hai công nghệ quan trọng: <strong>Anti-UV</strong> và <strong>Wicking</strong>.</p><h3>Công nghệ dệt cản tia UV</h3><p>Sợi vải mật độ cao được xử lý chuyên biệt giúp phản xạ và hấp thụ tia UVA/UVB trước khi tiếp xúc với làn da, kết hợp thiết kế mũ trùm sâu và tay áo xỏ ngón tiện lợi.</p><h3>Mẹo giặt và bảo quản</h3><ul><li>Giặt ở chế độ nhẹ, không dùng chất tẩy mạnh để bảo vệ cấu trúc sợi vải.</li><li>Phơi nơi thoáng gió, tránh phơi trực tiếp dưới nắng gắt quá lâu khi áo đã khô.</li></ul>',
            ],
            [
                'category_slug' => 'phoi-do-phong-cach',
                'slug' => 'goi-y-phoi-ao-polo-va-cardigan-thanh-lich-di-hoc-di-choi',
                'title' => 'Gợi ý phối áo Polo & Cardigan thanh lịch cho những buổi dạo phố cuối tuần',
                'excerpt' => 'Sự kết hợp ăn ý giữa nét khỏe khoắn của áo Polo dáng suông và vẻ mềm mại của áo khoác Cardigan dệt kim.',
                'featured_image' => 'products/cardigan-be-gai/1tc26w001-sr027-120-1-u.webp',
                'published_at' => now()->subDays(4),
                'content' => '<p>Áo Polo dáng suông và áo khoác Cardigan luôn nằm trong nhóm trang phục dễ phối nhất trong tủ đồ. Chỉ cần thay đổi cách kết hợp màu sắc, bạn đã có ngay diện mạo mới mẻ cho cả tuần.</p><h3>Phối màu tương phản nhẹ</h3><p>Hãy thử khoác một chiếc Cardigan tông đỏ trầm hoặc be sáng bên ngoài áo Polo trắng kem, đi kèm chân váy xếp ly hoặc quần sooc váy cạp chun năng động.</p><p>Đừng quên tận dụng mục <strong>Khuyến mãi &amp; Mã giảm giá</strong> của AOVU để lưu sẵn voucher trước khi đặt mua combo nhiều sản phẩm nhé!</p>',
            ],
            [
                'category_slug' => 'xu-huong-bo-suu-tap',
                'slug' => 'huong-dan-san-voucher-va-tich-diem-doi-qua-tai-aovu-shop',
                'title' => 'Hướng dẫn săn mã giảm giá tự động & tích điểm đổi quà tại AOVU Shop',
                'excerpt' => 'Mẹo lưu ví voucher để hệ thống tự động áp mã giảm sâu nhất khi thanh toán và tích điểm nhận quà tặng độc quyền.',
                'featured_image' => 'products/ao-ni-be-gai-cotton-usa-co-hinh-in/1tw26w002-sb262-128-1-u.webp',
                'published_at' => now()->subDays(5),
                'content' => '<p>Để mỗi đơn hàng tại <strong>AOVU Shop</strong> đều tiết kiệm nhất, cửa hàng đã ra mắt hệ thống ví voucher thông minh và chương trình tích điểm thành viên:</p><ul><li><strong>Lưu và tự động áp mã tốt nhất:</strong> Chỉ cần lưu các mã ưu đãi tại trang Khuyến mãi, khi vào trang Thanh toán hệ thống sẽ tự động tính toán và chọn mã giảm được nhiều tiền nhất cho giỏ hàng của bạn.</li><li><strong>Tích lũy 1 điểm / 10.000₫:</strong> Ngay khi đơn hàng hoàn thành, điểm thưởng sẽ được cộng tự động vào tài khoản.</li><li><strong>Đổi voucher hoặc quà tặng hiện vật:</strong> Dùng điểm tích lũy để đổi ngay mã giảm giá riêng hoặc nhận tất Cotton, túi Tote Canvas phiên bản giới hạn.</li></ul>',
            ],
        ];

        $firstArticle = null;
        foreach ($articles as $item) {
            $category = $categoryMap[$item['category_slug']];
            $article = NewsArticle::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $category->id,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'featured_image' => $item['featured_image'],
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                    'status' => NewsArticle::STATUS_PUBLISHED,
                    'published_at' => $item['published_at'],
                ]
            );

            if ($firstArticle === null) {
                $firstArticle = $article;
            }
        }

        if ($firstArticle !== null && Schema::hasTable('news_comments') && NewsComment::query()->count() === 0) {
            NewsComment::query()->create([
                'news_article_id' => $firstArticle->id,
                'author_name' => 'Minh Thư',
                'content' => 'Cẩm nang rất chi tiết, mình áp dụng chọn size cho bé mặc vừa đẹp luôn!',
                'status' => NewsComment::STATUS_VISIBLE,
            ]);
            NewsComment::query()->create([
                'news_article_id' => $firstArticle->id,
                'author_name' => 'Quốc Huy',
                'content' => 'Cảm ơn AOVU Shop đã chia sẻ mẹo chọn phom áo khoác mùa đông rất hữu ích.',
                'status' => NewsComment::STATUS_VISIBLE,
            ]);
        }
    }
}
