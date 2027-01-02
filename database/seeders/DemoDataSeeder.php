<?php

namespace Database\Seeders;

use App\Models\ChucVu;
use App\Models\DonHang;
use App\Models\TaiKhoan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin'], ['mo_ta' => 'Quản trị hệ thống']);
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng'], ['mo_ta' => 'Tài khoản khách hàng mua sắm']);

        $admin = TaiKhoan::updateOrCreate(
            ['email' => 'admin@aovu.vn'],
            [
                'ho_ten' => 'Quản trị viên AOVU',
                'so_dien_thoai' => '0901000001',
                'mat_khau' => 'Admin@123456',
                'chuc_vu_id' => $adminRole->id,
                'trang_thai' => true,
                'ngay_tao' => now(),
            ]
        );

        $customer1 = TaiKhoan::updateOrCreate(
            ['email' => 'khachhang@aovu.vn'],
            [
                'ho_ten' => 'Trần Minh Anh',
                'so_dien_thoai' => '0902000002',
                'mat_khau' => 'Customer@123',
                'chuc_vu_id' => $customerRole->id,
                'trang_thai' => true,
                'ngay_tao' => now(),
            ]
        );

        $customer2 = TaiKhoan::updateOrCreate(
            ['email' => 'nguyenvana@aovu.vn'],
            [
                'ho_ten' => 'Nguyễn Văn A',
                'so_dien_thoai' => '0903000003',
                'mat_khau' => 'Customer@123',
                'chuc_vu_id' => $customerRole->id,
                'trang_thai' => true,
                'ngay_tao' => now(),
            ]
        );

        // Seed product variants for all existing products
        $products = DB::table('san_phams')->get();
        $variantConfigs = [
            'SP007' => [['Đen', 'Freesize'], ['Nâu', 'Freesize']],
            'SP008' => [['Đen', 'Freesize'], ['Be', 'Freesize']],
        ];
        $defaultConfigs = [
            ['Đen', 'M'],
            ['Đen', 'L'],
            ['Trắng', 'M'],
            ['Trắng', 'L'],
        ];

        foreach ($products as $product) {
            $configs = $variantConfigs[$product->ma_san_pham] ?? $defaultConfigs;
            $basePrice = (int) ($product->gia_khuyen_mai ?: $product->gia_san_pham);

            foreach ($configs as $index => [$color, $size]) {
                $sku = $product->ma_san_pham . '-' . strtoupper(substr(md5($color), 0, 3)) . '-' . strtoupper($size);
                DB::table('product_variants')->updateOrInsert(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'color' => $color,
                        'size' => $size,
                        'price' => $basePrice,
                        'stock' => 20 + ($index * 5),
                        'status' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // Seed vouchers
        $vouchers = [
            [
                'ma_voucher' => 'AOVU10',
                'mo_ta' => 'Giảm 10% tối đa 50.000đ cho đơn từ 200.000đ',
                'loai_giam' => 1,
                'gia_tri_giam' => 10,
                'giam_toi_da' => 50000,
                'don_toi_thieu' => 200000,
                'so_luong' => 100,
                'da_su_dung' => 5,
                'ngay_bat_dau' => now()->subDays(7),
                'ngay_ket_thuc' => now()->addMonths(3),
                'trang_thai' => 1,
            ],
            [
                'ma_voucher' => 'GIAM50K',
                'mo_ta' => 'Giảm thẳng 50.000đ cho đơn từ 400.000đ',
                'loai_giam' => 2,
                'gia_tri_giam' => 50000,
                'giam_toi_da' => 50000,
                'don_toi_thieu' => 400000,
                'so_luong' => 50,
                'da_su_dung' => 2,
                'ngay_bat_dau' => now()->subDays(5),
                'ngay_ket_thuc' => now()->addMonths(2),
                'trang_thai' => 1,
            ],
            [
                'ma_voucher' => 'FREESHIP30',
                'mo_ta' => 'Hỗ trợ 30.000đ cho đơn từ 150.000đ',
                'loai_giam' => 2,
                'gia_tri_giam' => 30000,
                'giam_toi_da' => 30000,
                'don_toi_thieu' => 150000,
                'so_luong' => 200,
                'da_su_dung' => 12,
                'ngay_bat_dau' => now()->subDays(10),
                'ngay_ket_thuc' => now()->addMonths(6),
                'trang_thai' => 1,
            ],
        ];

        foreach ($vouchers as $voucher) {
            DB::table('vouchers')->updateOrInsert(
                ['ma_voucher' => $voucher['ma_voucher']],
                $voucher
            );
        }

        // Seed sample orders
        $codMethodId = DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'COD')->value('id');
        $firstProduct = DB::table('san_phams')->where('ma_san_pham', 'SP001')->first();
        $secondProduct = DB::table('san_phams')->where('ma_san_pham', 'SP003')->first();

        if ($firstProduct && $secondProduct && $codMethodId) {
            $firstVariant = DB::table('product_variants')->where('product_id', $firstProduct->id)->first();
            $secondVariant = DB::table('product_variants')->where('product_id', $secondProduct->id)->first();

            $sampleOrders = [
                [
                    'ma_don_hang' => 'AOVU-DEMO-001',
                    'tai_khoan_id' => $customer1->id,
                    'ten_nguoi_nhan' => $customer1->ho_ten,
                    'email_nguoi_nhan' => $customer1->email,
                    'sdt_nguoi_nhan' => $customer1->so_dien_thoai,
                    'dia_chi_nguoi_nhan' => '123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
                    'ngay_dat' => now()->subDays(5),
                    'tien_hang' => 219000,
                    'phi_van_chuyen' => 30000,
                    'tien_giam' => 0,
                    'tong_tien' => 249000,
                    'phuong_thuc_thanh_toan_id' => $codMethodId,
                    'trang_thai_thanh_toan' => 1,
                    'trang_thai' => DonHang::STATUS_COMPLETED,
                    'ngay_hoan_thanh' => now()->subDays(2),
                    'product' => $firstProduct,
                    'variant' => $firstVariant,
                    'qty' => 1,
                    'unit_price' => 219000,
                ],
                [
                    'ma_don_hang' => 'AOVU-DEMO-002',
                    'tai_khoan_id' => $customer1->id,
                    'ten_nguoi_nhan' => $customer1->ho_ten,
                    'email_nguoi_nhan' => $customer1->email,
                    'sdt_nguoi_nhan' => $customer1->so_dien_thoai,
                    'dia_chi_nguoi_nhan' => '123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
                    'ngay_dat' => now()->subDays(1),
                    'tien_hang' => 379000,
                    'phi_van_chuyen' => 30000,
                    'tien_giam' => 0,
                    'tong_tien' => 409000,
                    'phuong_thuc_thanh_toan_id' => $codMethodId,
                    'trang_thai_thanh_toan' => 0,
                    'trang_thai' => DonHang::STATUS_SHIPPING,
                    'ngay_hoan_thanh' => null,
                    'product' => $secondProduct,
                    'variant' => $secondVariant,
                    'qty' => 1,
                    'unit_price' => 379000,
                ],
                [
                    'ma_don_hang' => 'AOVU-DEMO-003',
                    'tai_khoan_id' => $customer2->id,
                    'ten_nguoi_nhan' => $customer2->ho_ten,
                    'email_nguoi_nhan' => $customer2->email,
                    'sdt_nguoi_nhan' => $customer2->so_dien_thoai,
                    'dia_chi_nguoi_nhan' => '45 Lê Lợi, Quận Hải Châu, Đà Nẵng',
                    'ngay_dat' => now()->subHours(3),
                    'tien_hang' => 438000,
                    'phi_van_chuyen' => 30000,
                    'tien_giam' => 0,
                    'tong_tien' => 468000,
                    'phuong_thuc_thanh_toan_id' => $codMethodId,
                    'trang_thai_thanh_toan' => 0,
                    'trang_thai' => DonHang::STATUS_PENDING,
                    'ngay_hoan_thanh' => null,
                    'product' => $firstProduct,
                    'variant' => $firstVariant,
                    'qty' => 2,
                    'unit_price' => 219000,
                ],
            ];

            foreach ($sampleOrders as $orderData) {
                $product = $orderData['product'];
                $variant = $orderData['variant'];
                $qty = $orderData['qty'];
                $unitPrice = $orderData['unit_price'];
                unset($orderData['product'], $orderData['variant'], $orderData['qty'], $orderData['unit_price']);

                DB::table('don_hangs')->updateOrInsert(
                    ['ma_don_hang' => $orderData['ma_don_hang']],
                    $orderData
                );

                $orderId = (int) DB::table('don_hangs')
                    ->where('ma_don_hang', $orderData['ma_don_hang'])
                    ->value('id');

                if ($orderId > 0 && ! DB::table('chi_tiet_don_hangs')->where('don_hang_id', $orderId)->exists()) {
                    DB::table('chi_tiet_don_hangs')->insert([
                        'don_hang_id' => $orderId,
                        'san_pham_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'ten_san_pham' => $product->ten_san_pham,
                        'don_gia' => $unitPrice,
                        'gia_goc' => $product->gia_san_pham,
                        'so_luong' => $qty,
                        'thanh_tien' => $unitPrice * $qty,
                    ]);
                }
            }
        }
    }
}
