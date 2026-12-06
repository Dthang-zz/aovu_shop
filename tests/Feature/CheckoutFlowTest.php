<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\GioHang;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use App\Services\CheckoutService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_checkout_prefills_account_and_default_address_and_allows_editing(): void
    {
        if (! Schema::hasTable('dia_chis')) {
            Schema::create('dia_chis', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('tai_khoan_id')->nullable();
                $table->string('ten_nguoi_nhan', 100)->nullable();
                $table->string('sdt_nguoi_nhan', 15)->nullable();
                $table->string('tinh_thanh', 100)->nullable();
                $table->string('quan_huyen', 100)->nullable();
                $table->string('phuong_xa', 100)->nullable();
                $table->string('dia_chi_chi_tiet', 255)->nullable();
                $table->boolean('mac_dinh')->default(false);
            });
        }

        $account = $this->createCustomerAccount('prefill@example.test', 'Nguyễn Văn Prefill', '0901234567');
        DB::table('dia_chis')->insert([
            'tai_khoan_id' => $account->id,
            'ten_nguoi_nhan' => 'Nguyễn Văn Prefill',
            'sdt_nguoi_nhan' => '0901234567',
            'dia_chi_chi_tiet' => '123 Lê Lợi',
            'phuong_xa' => 'Phường Bến Nghé',
            'quan_huyen' => 'Quận 1',
            'tinh_thanh' => 'TP.HCM',
            'mac_dinh' => true,
        ]);

        [$product, $variant] = $this->createProductWithVariant('PREFILL-01', price: 250000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        $response = $this->actingAs($account)->get(route('shop.checkout'));

        $response->assertOk()
            ->assertSee('value="Nguyễn Văn Prefill"', false)
            ->assertSee('value="prefill@example.test"', false)
            ->assertSee('value="0901234567"', false)
            ->assertSee('123 Lê Lợi, Phường Bến Nghé, Quận 1, TP.HCM')
            ->assertSee('30.000₫')
            ->assertSee('280.000₫');
    }

    public function test_authenticated_user_can_override_prefilled_info_and_shipping_threshold_boundary_applies(): void
    {
        $account = $this->createCustomerAccount('boundary@example.test', 'Tài Khoản Gốc', '0909999999');
        [$productA, $variantA] = $this->createProductWithVariant('BOUND-499', price: 499000, stock: 5);
        $this->seedDatabaseCart($account, $productA, $variantA, 1);

        // Không có bảng dia_chis -> vẫn prefill họ tên, email, SĐT và đạt ngưỡng miễn phí 499.000₫
        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('value="Tài Khoản Gốc"', false)
            ->assertSee('value="boundary@example.test"', false)
            ->assertSee('value="0909999999"', false)
            ->assertSee('Miễn phí')
            ->assertSee('499.000₫');

        // Nếu người dùng sửa lại thông tin nhận hàng nhưng gửi thiếu địa chỉ -> old() giữ lại dữ liệu vừa sửa
        $this->actingAs($account)
            ->from(route('shop.checkout'))
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Tên Đã Sửa',
                'email_nguoi_nhan' => 'edited@example.test',
                'sdt_nguoi_nhan' => '0987654321',
                'dia_chi_nguoi_nhan' => '',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout'))
            ->assertSessionHasErrors('dia_chi_nguoi_nhan');

        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('value="Tên Đã Sửa"', false)
            ->assertSee('value="edited@example.test"', false)
            ->assertSee('value="0987654321"', false);
    }

    public function test_authenticated_user_order_always_links_to_auth_id_even_when_recipient_email_changes(): void
    {
        $loggedInAccount = $this->createCustomerAccount('member@example.test', 'Thành Viên A', '0911111111');
        $otherAccount = $this->createCustomerAccount('friend@example.test', 'Bạn B', '0922222222');
        [$product, $variant] = $this->createProductWithVariant('AUTH-ID-01', price: 500000, stock: 5);
        $this->seedDatabaseCart($loggedInAccount, $product, $variant, 1);

        $paymentMethodId = $this->codPaymentMethodId();

        $this->actingAs($loggedInAccount)
            ->withSession([
                'storefront_cart' => [
                    'variant-'.$variant->id => [
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Người Nhận Hộ',
                'email_nguoi_nhan' => 'friend@example.test',
                'sdt_nguoi_nhan' => '0988888888',
                'dia_chi_nguoi_nhan' => '456 Nguyễn Huệ, Quận 1',
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,
            ])
            ->assertRedirect(route('shop.checkout.success'))
            ->assertSessionMissing('storefront_cart');

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $loggedInAccount->id,
            'ten_nguoi_nhan' => 'Người Nhận Hộ',
            'email_nguoi_nhan' => 'friend@example.test',
            'phi_van_chuyen' => 0,
            'tong_tien' => 500000,
        ]);
        $this->assertDatabaseMissing('don_hangs', [
            'tai_khoan_id' => $otherAccount->id,
        ]);
        $this->assertDatabaseCount('tai_khoans', 2);

        $dbCart = GioHang::query()->where('tai_khoan_id', $loggedInAccount->id)->first();
        $this->assertSame(0, $dbCart->chiTiets()->count());
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 4,
        ]);
    }

    public function test_guest_checkout_falls_back_to_email_account_lookup_and_creation(): void
    {
        $existingAccount = $this->createCustomerAccount('existing-guest@example.test', 'Khách Cũ', '0900000001');
        [$product, $variant] = $this->createProductWithVariant('GUEST-LINK', price: 300000, stock: 10);
        $paymentMethodId = $this->codPaymentMethodId();

        // Guest khớp email có sẵn (không phân biệt hoa thường)
        $this->withSession([
            'storefront_cart' => [
                'variant-'.$variant->id => [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                ],
            ],
        ])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Khách Cũ',
            'email_nguoi_nhan' => 'EXISTING-GUEST@example.test',
            'sdt_nguoi_nhan' => '0900000001',
            'dia_chi_nguoi_nhan' => '12 Đường A',
            'phuong_thuc_thanh_toan_id' => $paymentMethodId,
        ])->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $existingAccount->id,
            'phi_van_chuyen' => 30000,
            'tong_tien' => 330000,
        ]);

        // Guest dùng email mới -> tự tạo tài khoản Khách hàng
        $this->withSession([
            'storefront_cart' => [
                'variant-'.$variant->id => [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ],
            ],
        ])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Khách Mới',
            'email_nguoi_nhan' => 'brandnew@example.test',
            'sdt_nguoi_nhan' => '0900000002',
            'dia_chi_nguoi_nhan' => '34 Đường B',
            'phuong_thuc_thanh_toan_id' => $paymentMethodId,
        ])->assertRedirect(route('shop.checkout.success'));

        $newAccount = TaiKhoan::query()->where('email', 'brandnew@example.test')->first();
        $this->assertNotNull($newAccount);
        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $newAccount->id,
            'phi_van_chuyen' => 0,
            'tong_tien' => 600000,
        ]);
    }

    public function test_ajax_voucher_apply_and_remove_recalculate_total_with_shipping_fee(): void
    {
        $account = $this->createCustomerAccount('voucher-ajax@example.test', 'Voucher User', '0933333333');
        [$product, $variant] = $this->createProductWithVariant('VOUCHER-SHIP', price: 250000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'GIAM50K',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'don_toi_thieu' => 100000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // Áp mã giảm 50k cho đơn 250k + phí ship 30k => tổng 230k
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), [
                'voucher_code' => 'giam50k',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('voucher_code', 'GIAM50K')
            ->assertJsonPath('gross_total', 250000)
            ->assertJsonPath('subtotal', 250000)
            ->assertJsonPath('voucher_discount', 50000)
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('total', 230000)
            ->assertSessionHas('checkout_voucher_code', 'GIAM50K');

        // Gỡ mã => tổng quay về 250k + 30k = 280k
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.remove'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('voucher_code', null)
            ->assertJsonPath('voucher_discount', 0)
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('total', 280000)
            ->assertSessionMissing('checkout_voucher_code');

        // Áp lại rồi đặt hàng để kiểm tra Backend tính đúng tổng tiền cuối cùng
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), [
                'voucher_code' => 'GIAM50K',
            ])
            ->assertOk();

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Voucher User',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0933333333',
                'dia_chi_nguoi_nhan' => '789 Trần Hưng Đạo',
                'voucher_code' => 'GIAM50K',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout.success'))
            ->assertSessionMissing('checkout_voucher_code');

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 250000,
            'phi_van_chuyen' => 30000,
            'tien_giam_voucher' => 50000,
            'tien_giam' => 50000,
            'tong_tien' => 230000,
        ]);
        $this->assertDatabaseHas('vouchers', [
            'ma_voucher' => 'GIAM50K',
            'da_su_dung' => 1,
        ]);
    }

    public function test_checkout_transaction_rolls_back_order_stock_and_keeps_database_cart_on_failure(): void
    {
        $account = $this->createCustomerAccount('rollback@example.test', 'Rollback User', '0944444444');
        [$productA, $variantA] = $this->createProductWithVariant('RB-A', price: 250000, stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('RB-B', price: 250000, stock: 5);

        $cart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 2,
        ]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 3,
        ]);

        // Giả lập variantB bị giảm tồn kho xuống 1 sau khi đã thêm vào giỏ
        $variantB->update(['stock' => 1]);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Rollback User',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0944444444',
                'dia_chi_nguoi_nhan' => '100 Hai Bà Trưng',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('product_variants', ['id' => $variantA->id, 'stock' => 5]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id, 'stock' => 1]);
        $this->assertSame(2, $cart->chiTiets()->count());
    }

    public function test_guest_checkout_failure_preserves_session_cart_and_rolls_back_stock(): void
    {
        [$productA, $variantA] = $this->createProductWithVariant('GRB-A', price: 250000, stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('GRB-B', price: 250000, stock: 1);

        $sessionCart = [
            'variant-'.$variantA->id => ['product_id' => $productA->id, 'variant_id' => $variantA->id, 'quantity' => 2],
            'variant-'.$variantB->id => ['product_id' => $productB->id, 'variant_id' => $variantB->id, 'quantity' => 3],
        ];

        $this->withSession(['storefront_cart' => $sessionCart])
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Guest Rollback',
                'email_nguoi_nhan' => 'guest-rb@example.test',
                'sdt_nguoi_nhan' => '0955555555',
                'dia_chi_nguoi_nhan' => '200 Lý Thường Kiệt',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('storefront_cart', $sessionCart);

        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('product_variants', ['id' => $variantA->id, 'stock' => 5]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id, 'stock' => 1]);
    }

    public function test_backend_ignores_tampered_shipping_fee_total_and_discount_from_request(): void
    {
        $account = $this->createCustomerAccount('tamper@example.test', 'Tamper User', '0966666666');
        $otherAccount = $this->createCustomerAccount('victim@example.test', 'Victim', '0977777777');
        [$product, $variant] = $this->createProductWithVariant('TAMPER-01', price: 250000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Tamper User',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0966666666',
                'dia_chi_nguoi_nhan' => '99 Lê Duẩn',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
                'phi_van_chuyen' => 0,
                'tong_tien' => 1000,
                'tien_hang' => 1000,
                'tien_giam' => 249000,
                'tien_giam_voucher' => 249000,
                'tai_khoan_id' => $otherAccount->id,
                'trang_thai_thanh_toan' => 1,
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 250000,
            'phi_van_chuyen' => 30000,
            'tien_giam' => 0,
            'tien_giam_voucher' => 0,
            'tong_tien' => 280000,
            'trang_thai_thanh_toan' => 0,
        ]);
    }

    public function test_free_shipping_uses_subtotal_before_voucher_and_stays_consistent_between_ajax_and_order(): void
    {
        $account = $this->createCustomerAccount('ship-order@example.test', 'Ship Order', '0961111111');
        [$product, $variant] = $this->createProductWithVariant('SHIP-500K', price: 500000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'GIAM50K_FREESHIP',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'don_toi_thieu' => 100000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // Subtotal = 500.000₫ (>= 499.000₫) => freeship 0₫; sau voucher 50.000₫ => tổng 450.000₫
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), [
                'voucher_code' => 'GIAM50K_FREESHIP',
            ])
            ->assertOk()
            ->assertJsonPath('subtotal', 500000)
            ->assertJsonPath('voucher_discount', 50000)
            ->assertJsonPath('shipping_fee', 0)
            ->assertJsonPath('total', 450000);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Ship Order',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0961111111',
                'dia_chi_nguoi_nhan' => '100 Nguyễn Trãi',
                'voucher_code' => 'GIAM50K_FREESHIP',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 500000,
            'tien_giam_voucher' => 50000,
            'phi_van_chuyen' => 0,
            'tong_tien' => 450000,
        ]);
    }

    public function test_voucher_larger_than_subtotal_is_capped_and_never_produces_negative_total(): void
    {
        $account = $this->createCustomerAccount('cap-voucher@example.test', 'Cap Voucher', '0962222222');
        [$product, $variant] = $this->createProductWithVariant('CAP-200K', price: 200000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'BIG500K',
            'loai_giam' => 2,
            'gia_tri_giam' => 500000,
            'don_toi_thieu' => 0,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // Subtotal 200.000₫, voucher 500.000₫ -> giảm tối đa 200.000₫, cộng ship 30.000₫ = 30.000₫ (không âm)
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), [
                'voucher_code' => 'BIG500K',
            ])
            ->assertOk()
            ->assertJsonPath('subtotal', 200000)
            ->assertJsonPath('voucher_discount', 200000)
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('total', 30000);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Cap Voucher',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0962222222',
                'dia_chi_nguoi_nhan' => '200 Điện Biên Phủ',
                'voucher_code' => 'BIG500K',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 200000,
            'tien_giam_voucher' => 200000,
            'tien_giam' => 200000,
            'phi_van_chuyen' => 30000,
            'tong_tien' => 30000,
        ]);
    }

    public function test_stock_failure_rolls_back_voucher_usage_and_preserves_db_and_session_cart(): void
    {
        $account = $this->createCustomerAccount('voucher-rb@example.test', 'Voucher Rollback', '0963333333');
        [$productA, $variantA] = $this->createProductWithVariant('VRB-A', price: 250000, stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('VRB-B', price: 250000, stock: 5);

        $cart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 2,
        ]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 3,
        ]);
        $variantB->update(['stock' => 1]);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'ROLLBACK50',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'don_toi_thieu' => 100000,
            'so_luong' => 5,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // 1. Authenticated user: giữ nguyên giỏ DB và không tăng da_su_dung
        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Voucher Rollback',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0963333333',
                'dia_chi_nguoi_nhan' => '300 Cách Mạng Tháng 8',
                'voucher_code' => 'ROLLBACK50',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('vouchers', ['ma_voucher' => 'ROLLBACK50', 'da_su_dung' => 0]);
        $this->assertSame(2, $cart->chiTiets()->count());

        // 2. Guest user: giữ nguyên Session cart và không tăng da_su_dung
        auth()->logout();
        $sessionCart = [
            'variant-'.$variantA->id => ['product_id' => $productA->id, 'variant_id' => $variantA->id, 'quantity' => 2],
            'variant-'.$variantB->id => ['product_id' => $productB->id, 'variant_id' => $variantB->id, 'quantity' => 3],
        ];

        $this->withSession(['storefront_cart' => $sessionCart])
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Guest Voucher Rollback',
                'email_nguoi_nhan' => 'guest-vrb@example.test',
                'sdt_nguoi_nhan' => '0964444444',
                'dia_chi_nguoi_nhan' => '400 Võ Văn Tần',
                'voucher_code' => 'ROLLBACK50',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cart')
            ->assertSessionHas('storefront_cart', $sessionCart);

        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('vouchers', ['ma_voucher' => 'ROLLBACK50', 'da_su_dung' => 0]);
    }

    public function test_concurrent_duplicate_place_order_with_stale_cart_is_blocked_for_authenticated_user(): void
    {
        $account = $this->createCustomerAccount('double-submit@example.test', 'Double Submit', '0965555555');
        [$product, $variant] = $this->createProductWithVariant('DBL-01', price: 300000, stock: 10);
        $this->seedDatabaseCart($account, $product, $variant, 2);

        $staleCartSnapshot = [
            'variant-'.$variant->id => [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ],
        ];

        $customer = [
            'ten_nguoi_nhan' => 'Double Submit',
            'email_nguoi_nhan' => $account->email,
            'sdt_nguoi_nhan' => '0965555555',
            'dia_chi_nguoi_nhan' => '500 Ba Tháng Hai',
        ];
        $paymentMethodId = $this->codPaymentMethodId();

        $this->actingAs($account);
        $checkoutService = app(CheckoutService::class);

        // Request đầu tiên thành công và xóa giỏ hàng DB trong transaction
        $checkoutService->placeOrder($customer, $staleCartSnapshot, null, $paymentMethodId);

        // Request thứ hai (bấm đúp) mang theo mảng $staleCartSnapshot cũ phải bị chặn
        $this->expectException(ValidationException::class);
        try {
            $checkoutService->placeOrder($customer, $staleCartSnapshot, null, $paymentMethodId);
        } finally {
            $this->assertDatabaseCount('don_hangs', 1);
            $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 8]);
        }
    }

    public function test_rejected_voucher_on_place_order_clears_hidden_voucher_input_on_checkout_page(): void
    {
        $account = $this->createCustomerAccount('rejected-voucher@example.test', 'Rejected Voucher', '0967777777');
        [$product, $variant] = $this->createProductWithVariant('REJ-VOUCHER', price: 300000, stock: 5);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'EXHAUSTED',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'don_toi_thieu' => 0,
            'so_luong' => 1,
            'da_su_dung' => 1,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $this->actingAs($account)
            ->from(route('shop.checkout'))
            ->withSession(['checkout_voucher_code' => 'EXHAUSTED'])
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Rejected Voucher',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0967777777',
                'dia_chi_nguoi_nhan' => '600 Sư Vạn Hạnh',
                'voucher_code' => 'EXHAUSTED',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout'))
            ->assertSessionHasErrors('voucher_code');

        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSessionMissing('checkout_voucher_code')
            ->assertSee('id="checkout-voucher-code"', false)
            ->assertDontSee('value="EXHAUSTED" id="checkout-voucher-code"', false);
    }

    public function test_ghn_shipping_fee_preview_voucher_and_order_use_selected_items_and_ignore_tampered_fee(): void
    {
        Config::set('services.ghn.token', 'test-ghn-token');
        Config::set('services.ghn.shop_id', '123456');
        Config::set('services.ghn.base_url', 'https://ghn.test/shiip/public-api');

        Http::fake([
            'https://ghn.test/shiip/public-api/v2/shipping-order/fee' => Http::response([
                'code' => 200,
                'message' => 'Success',
                'data' => ['total' => 22000],
            ], 200),
            'https://ghn.test/shiip/public-api/master-data/province' => Http::response([
                'code' => 200,
                'data' => [['ProvinceID' => 202, 'ProvinceName' => 'Hồ Chí Minh']],
            ], 200),
        ]);

        $account = $this->createCustomerAccount('ghn-order@example.test', 'GHN User', '0968888888');
        [$productA, $variantA] = $this->createProductWithVariant('GHN-SEL', price: 250000, stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('GHN-UNSEL', price: 300000, stock: 5);

        $cart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 1,
            'is_selected' => true,
        ]);
        $cart->chiTiets()->create([
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 1,
            'is_selected' => false,
        ]);

        DB::table('vouchers')->insert([
            'ma_voucher' => 'GHN20K',
            'loai_giam' => 2,
            'gia_tri_giam' => 20000,
            'don_toi_thieu' => 100000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        // Preview phí ship GHN theo món được chọn (250k + ship GHN 22k = 272k)
        $this->actingAs($account)
            ->postJson(route('shop.checkout.shipping-fee'), [
                'to_province_id' => 202,
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('subtotal', 250000)
            ->assertJsonPath('shipping_fee', 22000)
            ->assertJsonPath('shipping_source', 'ghn')
            ->assertJsonPath('shipping_is_fallback', false)
            ->assertJsonPath('total', 272000);

        // Áp voucher giữ nguyên cước GHN (250k - 20k + 22k = 252k)
        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), [
                'voucher_code' => 'GHN20K',
                'to_province_id' => 202,
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
            ])
            ->assertOk()
            ->assertJsonPath('subtotal', 250000)
            ->assertJsonPath('voucher_discount', 20000)
            ->assertJsonPath('shipping_fee', 22000)
            ->assertJsonPath('shipping_source', 'ghn')
            ->assertJsonPath('total', 252000);

        // Đặt hàng: server tính lại phí GHN 22k (bỏ qua phi_van_chuyen giả mạo), giữ nguyên item chưa chọn
        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'GHN User',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0968888888',
                'dia_chi_nguoi_nhan' => '10 Nguyễn Huệ, Quận 1, TP.HCM',
                'to_province_id' => 202,
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
                'voucher_code' => 'GHN20K',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
                'phi_van_chuyen' => 0,
                'tong_tien' => 1000,
            ])
            ->assertRedirect(route('shop.checkout.success'))
            ->assertSessionMissing('checkout_shipping_address');

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 250000,
            'tien_giam_voucher' => 20000,
            'phi_van_chuyen' => 22000,
            'tong_tien' => 252000,
        ]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantA->id, 'stock' => 4]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id, 'stock' => 5]);
        $this->assertDatabaseMissing('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variantA->id,
        ]);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variantB->id,
            'is_selected' => 0,
        ]);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/v2/shipping-order/fee')
                && $request->hasHeader('Token', 'test-ghn-token')
                && $request->hasHeader('ShopId', '123456')
                && (int) $request['to_district_id'] === 1442
                && (string) $request['to_ward_code'] === '20101';
        });
    }

    public function test_ghn_shipping_falls_back_safely_on_api_error_timeout_missing_address_and_free_threshold(): void
    {
        Config::set('services.ghn.token', 'test-ghn-token');
        Config::set('services.ghn.shop_id', '123456');
        Config::set('services.ghn.base_url', 'https://ghn.test/shiip/public-api');

        $account = $this->createCustomerAccount('ghn-fallback@example.test', 'GHN Fallback', '0969999999');
        [$product, $variant] = $this->createProductWithVariant('GHN-FB', price: 250000, stock: 10);
        $this->seedDatabaseCart($account, $product, $variant, 1);

        // 1. Thiếu mã quận/phường -> fallback về 30.000đ không gọi HTTP
        Http::fake();
        $this->actingAs($account)
            ->postJson(route('shop.checkout.shipping-fee'), [])
            ->assertOk()
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('shipping_source', 'fallback_no_address')
            ->assertJsonPath('shipping_is_fallback', true)
            ->assertJsonPath('total', 280000);
        Http::assertNothingSent();

        // 2. GHN API timeout (ConnectionException) -> fallback an toàn về 30.000đ và vẫn đặt đơn được
        Http::fake(function () {
            throw new ConnectionException('GHN connection timed out');
        });

        $this->actingAs($account)
            ->postJson(route('shop.checkout.shipping-fee'), [
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
            ])
            ->assertOk()
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('shipping_source', 'fallback_ghn_error')
            ->assertJsonPath('shipping_is_fallback', true)
            ->assertJsonPath('total', 280000);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'GHN Fallback',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0969999999',
                'dia_chi_nguoi_nhan' => '123 Lê Lợi',
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
                'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'phi_van_chuyen' => 30000,
            'tong_tien' => 280000,
        ]);

        // 3. Đơn >= 499.000đ -> miễn phí ship ngay cả khi có mã quận/phường, không tốn lượt gọi GHN
        Http::fake();
        $this->seedDatabaseCart($account, $product, $variant, 2); // 500.000đ
        $this->actingAs($account)
            ->postJson(route('shop.checkout.shipping-fee'), [
                'to_district_id' => 1442,
                'to_ward_code' => '20101',
            ])
            ->assertOk()
            ->assertJsonPath('shipping_fee', 0)
            ->assertJsonPath('shipping_source', 'free_threshold')
            ->assertJsonPath('shipping_is_fallback', false)
            ->assertJsonPath('total', 500000);
        Http::assertNothingSent();
    }

    public function test_ghn_locations_proxy_endpoint_returns_items_and_handles_failures_cleanly(): void
    {
        Config::set('services.ghn.token', 'test-ghn-token');
        Config::set('services.ghn.shop_id', '123456');
        Config::set('services.ghn.base_url', 'https://ghn.test/shiip/public-api');

        Http::fake([
            'https://ghn.test/shiip/public-api/master-data/province' => Http::response([
                'code' => 200,
                'data' => [['ProvinceID' => 201, 'ProvinceName' => 'Hà Nội']],
            ], 200),
            'https://ghn.test/shiip/public-api/master-data/district*' => Http::response([
                'code' => 200,
                'data' => [['DistrictID' => 1485, 'DistrictName' => 'Quận Cầu Giấy']],
            ], 200),
            'https://ghn.test/shiip/public-api/master-data/ward*' => Http::response([], 500),
        ]);

        $this->getJson(route('shop.checkout.ghn-locations', ['type' => 'provinces']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('configured', true)
            ->assertJsonPath('items.0.id', 201)
            ->assertJsonPath('items.0.name', 'Hà Nội');

        $this->getJson(route('shop.checkout.ghn-locations', ['type' => 'districts', 'province_id' => 201]))
            ->assertOk()
            ->assertJsonPath('items.0.id', 1485)
            ->assertJsonPath('items.0.name', 'Quận Cầu Giấy');

        $this->getJson(route('shop.checkout.ghn-locations', ['type' => 'wards', 'district_id' => 1485]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('items', []);
    }

    private function codPaymentMethodId(): int
    {
        return (int) DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');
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
            'sku' => $code.'-BLK-L',
            'color' => 'Đen',
            'size' => 'L',
            'price' => $price,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'L'],
        ]);

        return [$product, $variant];
    }

    private function seedDatabaseCart(TaiKhoan $account, Product $product, ProductVariant $variant, int $quantity): void
    {
        $cart = GioHang::query()->firstOrCreate(['tai_khoan_id' => $account->id]);
        $cart->chiTiets()->create([
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => $quantity,
        ]);
    }
}
