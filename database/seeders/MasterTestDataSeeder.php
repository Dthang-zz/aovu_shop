<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterTestDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Áo sơ mi' => 'Các mẫu áo sơ mi công sở và casual',
            'Áo thun' => 'Áo thun basic và thời trang',
            'Quần dài' => 'Quần âu, quần jean và quần kaki',
            'Quần short' => 'Quần short năng động cho nam',
            'Phụ kiện' => 'Thắt lưng, nón và các phụ kiện thời trang',
        ];

        $categoryIds = [];

        foreach ($categories as $name => $description) {
            DB::table('danh_mucs')->updateOrInsert(
                ['ten_danh_muc' => $name],
                [
                    'danh_muc_cha_id' => null,
                    'mo_ta' => $description,
                    'trang_thai' => 1,
                ],
            );

            $categoryIds[$name] = (int) DB::table('danh_mucs')
                ->where('ten_danh_muc', $name)
                ->value('id');
        }

        $products = [
            [
                'ma_san_pham' => 'SP001',
                'ten_san_pham' => 'Áo sơ mi Linen cao cấp',
                'gia_san_pham' => 250000,
                'gia_khuyen_mai' => 219000,
                'so_luong_ton' => 80,
                'danh_muc_id' => $categoryIds['Áo sơ mi'],
                'noi_bat' => 1,
                'mo_ta' => 'Áo sơ mi linen thoáng mát, form regular phù hợp đi làm và dạo phố.',
                'chat_lieu' => 'Linen 65%, cotton 35%',
                'huong_dan_su_dung' => 'Giặt máy ở chế độ nhẹ, không tẩy, phơi trong bóng mát.',
            ],
            [
                'ma_san_pham' => 'SP002',
                'ten_san_pham' => 'Áo thun Basic Cotton',
                'gia_san_pham' => 180000,
                'gia_khuyen_mai' => null,
                'so_luong_ton' => 120,
                'danh_muc_id' => $categoryIds['Áo thun'],
                'noi_bat' => 1,
                'mo_ta' => 'Áo thun cotton basic mềm mại, co giãn nhẹ và dễ phối đồ.',
                'chat_lieu' => '100% cotton',
                'huong_dan_su_dung' => 'Giặt mặt trái trong nước dưới 40 độ C.',
            ],
            [
                'ma_san_pham' => 'SP003',
                'ten_san_pham' => 'Quần âu Slim Fit',
                'gia_san_pham' => 420000,
                'gia_khuyen_mai' => 379000,
                'so_luong_ton' => 65,
                'danh_muc_id' => $categoryIds['Quần dài'],
                'noi_bat' => 1,
                'mo_ta' => 'Quần âu slim fit cạp cơ bản, giữ form tốt và phù hợp môi trường công sở.',
                'chat_lieu' => 'Polyester 75%, rayon 20%, spandex 5%',
                'huong_dan_su_dung' => 'Giặt máy nhẹ, ủi ở nhiệt độ trung bình.',
            ],
            [
                'ma_san_pham' => 'SP004',
                'ten_san_pham' => 'Quần jean Xanh Regular',
                'gia_san_pham' => 450000,
                'gia_khuyen_mai' => null,
                'so_luong_ton' => 55,
                'danh_muc_id' => $categoryIds['Quần dài'],
                'noi_bat' => 0,
                'mo_ta' => 'Quần jean regular fit bền chắc, wash xanh cổ điển.',
                'chat_lieu' => 'Cotton denim',
                'huong_dan_su_dung' => 'Giặt riêng lần đầu, không ngâm quá lâu.',
            ],
            [
                'ma_san_pham' => 'SP005',
                'ten_san_pham' => 'Quần short Kaki túi hộp',
                'gia_san_pham' => 260000,
                'gia_khuyen_mai' => 239000,
                'so_luong_ton' => 90,
                'danh_muc_id' => $categoryIds['Quần short'],
                'noi_bat' => 0,
                'mo_ta' => 'Quần short kaki trẻ trung, nhiều túi tiện dụng và form thoải mái.',
                'chat_lieu' => 'Kaki cotton',
                'huong_dan_su_dung' => 'Giặt máy nhẹ và phơi nơi thoáng gió.',
            ],
            [
                'ma_san_pham' => 'SP006',
                'ten_san_pham' => 'Áo polo Pique năng động',
                'gia_san_pham' => 320000,
                'gia_khuyen_mai' => null,
                'so_luong_ton' => 75,
                'danh_muc_id' => $categoryIds['Áo thun'],
                'noi_bat' => 1,
                'mo_ta' => 'Áo polo phom sporty, cổ áo chắc form và thoáng khí.',
                'chat_lieu' => 'Pique cotton 95%, spandex 5%',
                'huong_dan_su_dung' => 'Giặt mặt trái, không dùng chất tẩy mạnh.',
            ],
            [
                'ma_san_pham' => 'SP007',
                'ten_san_pham' => 'Thắt lưng da nam Classic',
                'gia_san_pham' => 390000,
                'gia_khuyen_mai' => 350000,
                'so_luong_ton' => 40,
                'danh_muc_id' => $categoryIds['Phụ kiện'],
                'noi_bat' => 0,
                'mo_ta' => 'Thắt lưng da khóa kim tối giản, phù hợp quần tây và quần jean.',
                'chat_lieu' => 'Da PU cao cấp',
                'huong_dan_su_dung' => 'Tránh ngâm nước, lau khô bằng khăn mềm sau khi sử dụng.',
            ],
            [
                'ma_san_pham' => 'SP008',
                'ten_san_pham' => 'Nón lưỡi trai Logo Aovu',
                'gia_san_pham' => 150000,
                'gia_khuyen_mai' => null,
                'so_luong_ton' => 100,
                'danh_muc_id' => $categoryIds['Phụ kiện'],
                'noi_bat' => 0,
                'mo_ta' => 'Nón lưỡi trai form unisex, dễ điều chỉnh kích cỡ.',
                'chat_lieu' => 'Cotton twill',
                'huong_dan_su_dung' => 'Giặt tay nhẹ và để khô tự nhiên.',
            ],
        ];

        foreach ($products as $product) {
            DB::table('san_phams')->updateOrInsert(
                ['ma_san_pham' => $product['ma_san_pham']],
                [
                    ...$product,
                    'hinh_anh' => null,
                    'luot_xem' => 0,
                    'da_ban' => 0,
                    'ngay_nhap' => now(),
                    'trang_thai' => 1,
                ],
            );
        }
    }
}
