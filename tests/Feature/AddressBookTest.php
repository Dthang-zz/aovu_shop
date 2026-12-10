<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\DiaChi;
use App\Models\GioHang;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_can_crud_addresses_and_maintain_at_most_one_default(): void
    {
        $this->get(route('account.addresses.index'))
            ->assertRedirect(route('login'));

        $account = $this->createCustomerAccount('address-crud@example.test', 'Nguyễn Sổ Địa Chỉ', '0901112222');

        // 1. Tạo địa chỉ đầu tiên (dù truyền is_default = false vẫn tự thành mặc định đầu tiên)
        $this->actingAs($account)
            ->post(route('account.addresses.store'), [
                'ten_nguoi_nhan' => 'Người Nhận 1',
                'sdt_nguoi_nhan' => '0901111111',
                'tinh_thanh' => 'TP. Hồ Chí Minh',
                'quan_huyen' => 'Quận 1',
                'phuong_xa' => 'Phường Bến Nghé',
                'dia_chi_chi_tiet' => '10 Lê Lợi',
                'to_province_id' => 202,
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
                'is_default' => false,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $address1 = DiaChi::query()->where('tai_khoan_id', $account->id)->firstOrFail();
        $this->assertTrue((bool) $address1->is_default);
        $this->assertSame(202, $address1->to_province_id);
        $this->assertSame(1442, $address1->to_district_id);
        $this->assertSame('20101', $address1->to_ward_code);

        // 2. Tạo địa chỉ thứ 2 không mặc định -> chỉ địa chỉ 1 là mặc định
        $this->actingAs($account)
            ->postJson(route('account.addresses.store'), [
                'ten_nguoi_nhan' => 'Người Nhận 2',
                'sdt_nguoi_nhan' => '0902222222',
                'dia_chi_chi_tiet' => '20 Nguyễn Huệ',
                'to_province_id' => 202,
                'to_district_id' => 1450,
                'to_ward_code' => '20804',
                'is_default' => false,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('address.is_default', false);

        $address2 = DiaChi::query()->where('ten_nguoi_nhan', 'Người Nhận 2')->firstOrFail();
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());

        // 3. Tạo địa chỉ thứ 3 đặt làm mặc định -> tự hạ cờ của địa chỉ 1
        $this->actingAs($account)
            ->post(route('account.addresses.store'), [
                'ten_nguoi_nhan' => 'Người Nhận 3',
                'sdt_nguoi_nhan' => '0903333333',
                'dia_chi_chi_tiet' => '30 Cầu Giấy',
                'to_province_id' => 201,
                'to_district_id' => 1485,
                'to_ward_code' => '1A0602',
                'is_default' => true,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $address3 = DiaChi::query()->where('ten_nguoi_nhan', 'Người Nhận 3')->firstOrFail();
        $this->assertTrue((bool) $address3->fresh()->is_default);
        $this->assertFalse((bool) $address1->fresh()->is_default);
        $this->assertFalse((bool) $address2->fresh()->is_default);
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());

        // 4. Đổi mặc định sang địa chỉ 2
        $this->actingAs($account)
            ->patch(route('account.addresses.default', $address2))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertTrue((bool) $address2->fresh()->is_default);
        $this->assertFalse((bool) $address3->fresh()->is_default);
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());

        // 5. Cập nhật địa chỉ 1 và đặt lại làm mặc định
        $this->actingAs($account)
            ->put(route('account.addresses.update', $address1), [
                'ten_nguoi_nhan' => 'Người Nhận 1 Đã Sửa',
                'sdt_nguoi_nhan' => '0909998887',
                'dia_chi_chi_tiet' => '99 Pasteur',
                'tinh_thanh' => 'TP. Hồ Chí Minh',
                'quan_huyen' => 'Quận 3',
                'phuong_xa' => 'Phường Võ Thị Sáu',
                'to_province_id' => 202,
                'to_district_id' => 1444,
                'to_ward_code' => '20308',
                'is_default' => true,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('dia_chis', [
            'id' => $address1->id,
            'ten_nguoi_nhan' => 'Người Nhận 1 Đã Sửa',
            'dia_chi_chi_tiet' => '99 Pasteur',
            'to_district_id' => 1444,
            'to_ward_code' => '20308',
            'is_default' => 1,
        ]);
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());

        // 6. Xóa địa chỉ mặc định hiện tại -> tự chuyển mặc định sang 1 địa chỉ còn lại
        $this->actingAs($account)
            ->delete(route('account.addresses.destroy', $address1))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseMissing('dia_chis', ['id' => $address1->id]);
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());
    }

    public function test_customer_cannot_update_delete_or_set_default_on_another_accounts_address(): void
    {
        $owner = $this->createCustomerAccount('owner@example.test', 'Chủ Sổ', '0911000111');
        $intruder = $this->createCustomerAccount('intruder@example.test', 'Người Lạ', '0922000222');

        $address = DiaChi::query()->create([
            'tai_khoan_id' => $owner->id,
            'ten_nguoi_nhan' => 'Chủ Sổ',
            'sdt_nguoi_nhan' => '0911000111',
            'dia_chi_chi_tiet' => '123 Bảo Mật',
            'is_default' => true,
            'mac_dinh' => true,
        ]);

        $this->actingAs($intruder)
            ->put(route('account.addresses.update', $address), [
                'ten_nguoi_nhan' => 'Hack',
                'sdt_nguoi_nhan' => '0999999999',
                'dia_chi_chi_tiet' => 'Địa chỉ giả',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->patch(route('account.addresses.default', $address))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('account.addresses.destroy', $address))
            ->assertForbidden();

        $this->assertDatabaseHas('dia_chis', [
            'id' => $address->id,
            'ten_nguoi_nhan' => 'Chủ Sổ',
        ]);
    }

    public function test_checkout_prefills_default_ghn_address_allows_switching_and_saves_new_default_on_order(): void
    {
        Config::set('services.ghn.token', 'test-ghn-token');
        Config::set('services.ghn.shop_id', '123456');
        Config::set('services.ghn.base_url', 'https://ghn.test/shiip/public-api');

        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/v2/shipping-order/fee')) {
                $fee = (int) ($request['to_district_id'] ?? 0) === 1442 ? 21000 : 34000;

                return Http::response([
                    'code' => 200,
                    'message' => 'Success',
                    'data' => ['total' => $fee],
                ], 200);
            }

            if (str_contains($url, '/master-data/province')) {
                return Http::response([
                    'code' => 200,
                    'data' => [['ProvinceID' => 202, 'ProvinceName' => 'Hồ Chí Minh']],
                ], 200);
            }

            if (str_contains($url, '/master-data/district')) {
                return Http::response([
                    'code' => 200,
                    'data' => [
                        ['DistrictID' => 1442, 'DistrictName' => 'Quận 1'],
                        ['DistrictID' => 1450, 'DistrictName' => 'TP. Thủ Đức'],
                    ],
                ], 200);
            }

            if (str_contains($url, '/master-data/ward')) {
                return Http::response([
                    'code' => 200,
                    'data' => [
                        ['WardCode' => '20101', 'WardName' => 'Phường Bến Nghé'],
                        ['WardCode' => '20804', 'WardName' => 'Phường Hiệp Phú'],
                    ],
                ], 200);
            }

            return Http::response(['code' => 200, 'data' => []], 200);
        });

        $account = $this->createCustomerAccount('checkout-addr@example.test', 'Tài Khoản Gốc', '0900000000');

        $secondaryAddress = DiaChi::query()->create([
            'tai_khoan_id' => $account->id,
            'ten_nguoi_nhan' => 'Người Nhận Phụ',
            'sdt_nguoi_nhan' => '0912340002',
            'tinh_thanh' => 'Hồ Chí Minh',
            'quan_huyen' => 'TP. Thủ Đức',
            'phuong_xa' => 'Phường Hiệp Phú',
            'dia_chi_chi_tiet' => '55 Xa Lộ Hà Nội',
            'to_province_id' => 202,
            'to_district_id' => 1450,
            'to_ward_code' => '20804',
            'is_default' => false,
            'mac_dinh' => false,
        ]);

        $defaultAddress = DiaChi::query()->create([
            'tai_khoan_id' => $account->id,
            'ten_nguoi_nhan' => 'Người Nhận Mặc Định',
            'sdt_nguoi_nhan' => '0912340001',
            'tinh_thanh' => 'Hồ Chí Minh',
            'quan_huyen' => 'Quận 1',
            'phuong_xa' => 'Phường Bến Nghé',
            'dia_chi_chi_tiet' => '88 Đồng Khởi',
            'to_province_id' => 202,
            'to_district_id' => 1442,
            'to_ward_code' => '20101',
            'is_default' => true,
            'mac_dinh' => true,
        ]);

        [$product, $variant] = $this->createProductWithVariant('ADDR-CHK-01', price: 250000, stock: 10);
        $cart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 1,
            'is_selected' => true,
        ]);

        // 1. Vào /checkout tự prefill địa chỉ mặc định + mã Tỉnh/Quận/Phường GHN -> phí ship GHN = 21.000₫, tổng 271.000₫
        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('Chọn nhanh từ sổ địa chỉ đã lưu')
            ->assertSee('Lưu địa chỉ này vào sổ địa chỉ')
            ->assertSee('value="Người Nhận Mặc Định"', false)
            ->assertSee('value="0912340001"', false)
            ->assertSee('88 Đồng Khởi, Phường Bến Nghé, Quận 1, Hồ Chí Minh')
            ->assertSee('21.000₫')
            ->assertSee('271.000₫');

        // 2. Chọn nhanh sang địa chỉ phụ đã lưu -> tự đổi người nhận & tính lại cước GHN 34.000₫ (tổng 284.000₫)
        $this->actingAs($account)
            ->get(route('shop.checkout', ['saved_address_id' => $secondaryAddress->id]))
            ->assertOk()
            ->assertSee('value="Người Nhận Phụ"', false)
            ->assertSee('value="0912340002"', false)
            ->assertSee('55 Xa Lộ Hà Nội, Phường Hiệp Phú, TP. Thủ Đức, Hồ Chí Minh')
            ->assertSee('34.000₫')
            ->assertSee('284.000₫');

        // 3. Đặt hàng kèm checkbox "Lưu địa chỉ này vào sổ địa chỉ" + đặt làm mặc định
        $codId = (int) DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'COD')->value('id');

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Người Nhận Mới Lưu',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0988777666',
                'dia_chi_nguoi_nhan' => '77 Nguyễn Thị Minh Khai, Quận 1, Hồ Chí Minh',
                'tinh_thanh' => 'Hồ Chí Minh',
                'quan_huyen' => 'Quận 1',
                'phuong_xa' => 'Phường Bến Nghé',
                'to_province_id' => 202,
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
                'save_address' => '1',
                'save_address_default' => '1',
                'phuong_thuc_thanh_toan_id' => $codId,
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('dia_chis', [
            'tai_khoan_id' => $account->id,
            'ten_nguoi_nhan' => 'Người Nhận Mới Lưu',
            'sdt_nguoi_nhan' => '0988777666',
            'dia_chi_chi_tiet' => '77 Nguyễn Thị Minh Khai, Quận 1, Hồ Chí Minh',
            'to_province_id' => 202,
            'to_district_id' => 1442,
            'to_ward_code' => '20101',
            'is_default' => 1,
        ]);
        $this->assertFalse((bool) $defaultAddress->fresh()->is_default);
        $this->assertSame(1, DiaChi::query()->where('tai_khoan_id', $account->id)->where('is_default', true)->count());
    }

    public function test_address_book_rejects_invalid_vietnam_phone_number(): void
    {
        $account = $this->createCustomerAccount('invalid-phone@example.test', 'Khách Test', '0901112233');

        foreach (['abc', '123', '84901234567'] as $invalidPhone) {
            $this->actingAs($account)
                ->post(route('account.addresses.store'), [
                    'ten_nguoi_nhan' => 'Nguyễn Văn Test',
                    'sdt_nguoi_nhan' => $invalidPhone,
                    'dia_chi_chi_tiet' => '123 Đường Test',
                ])
                ->assertSessionHasErrors('sdt_nguoi_nhan');
        }

        $this->assertDatabaseCount('dia_chis', 0);
    }

    private function createCustomerAccount(string $email, string $name, string $phone): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(
            ['ten_chuc_vu' => 'Khách hàng'],
            ['mo_ta' => 'Tài khoản khách hàng cửa hàng']
        );

        return TaiKhoan::create([
            'ho_ten' => $name,
            'email' => $email,
            'so_dien_thoai' => $phone,
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithVariant(string $code, int $price, int $stock): array
    {
        $product = Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Áo '.$code,
            'gia_san_pham' => $price,
            'so_luong_ton' => $stock,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $code.'-BLK-M',
            'color' => 'Đen',
            'size' => 'M',
            'price' => $price,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'M'],
        ]);

        return [$product, $variant];
    }
}
