<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\GioHang;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_cart_renders_empty_state_instead_of_redirecting(): void
    {
        $this->get(route('shop.cart'))
            ->assertOk()
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertSee('Tiếp tục mua sắm')
            ->assertSee(route('shop.products.index'));
    }

    public function test_bank_transfer_confirmation_back_to_store_link_points_to_shop_not_cart(): void
    {
        $confirmation = [
            'order_code' => 'AO261203TEST01',
            'total' => 500000,
            'payment_method' => 'Chuyển khoản ngân hàng',
            'bank_transfer' => [
                'bank_name' => 'Vietcombank',
                'bank_bin' => '970436',
                'account_number' => '1234567890',
                'account_name' => 'AOVU SHOP',
                'transfer_content' => 'AOVU AO261203TEST01',
                'amount' => 500000,
                'qr_url' => 'https://example.test/qr.svg',
            ],
        ];

        $this->withSession(['last_order_confirmation' => $confirmation])
            ->get(route('shop.checkout.success'))
            ->assertOk()
            ->assertSee('<a href="'.route('shop.products.index').'" class="bank-action-link bank-action-secondary">Về cửa hàng</a>', false);
    }

    public function test_guest_cart_operations_use_session_and_enforce_variant_stock_via_ajax(): void
    {
        [$product, $variant] = $this->createProductWithVariant('CART-GUEST-01', stock: 3);

        // Chặn số lượng <= 0
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 0,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'errors' => ['quantity']]);

        // Chặn vượt quá tồn kho
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 4,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Thêm hợp lệ
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2)
            ->assertSessionHas('storefront_cart.variant-'.$variant->id.'.quantity', 2);

        // Thêm cộng dồn vượt tồn kho (2 + 2 > 3)
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Cập nhật AJAX <= 0 hoặc > tồn kho bị chặn
        $this->patchJson(route('shop.cart.items.update', 'variant-'.$variant->id), [
            'quantity' => -1,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->patchJson(route('shop.cart.items.update', 'variant-'.$variant->id), [
            'quantity' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Cập nhật AJAX hợp lệ
        $this->patchJson(route('shop.cart.items.update', 'variant-'.$variant->id), [
            'quantity' => 3,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quantity', 3)
            ->assertJsonPath('cart_count', 3)
            ->assertSessionHas('storefront_cart.variant-'.$variant->id.'.quantity', 3);

        // Xóa AJAX
        $this->deleteJson(route('shop.cart.items.destroy', 'variant-'.$variant->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_empty', true)
            ->assertJsonPath('cart_count', 0);
    }

    public function test_authenticated_user_cart_persists_in_database_without_using_session(): void
    {
        $account = $this->createCustomerAccount('authcart@example.test');
        [$product, $variant] = $this->createProductWithVariant('CART-AUTH-01', stock: 5);

        $this->actingAs($account)
            ->postJson(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2)
            ->assertSessionMissing('storefront_cart');

        $cart = GioHang::query()->where('tai_khoan_id', $account->id)->first();
        $this->assertNotNull($cart);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 2,
        ]);

        // Cập nhật số lượng qua AJAX ghi vào DB và chặn vượt tồn kho
        $this->actingAs($account)
            ->patchJson(route('shop.cart.items.update', 'variant-'.$variant->id), [
                'quantity' => 6,
            ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($account)
            ->patchJson(route('shop.cart.items.update', 'variant-'.$variant->id), [
                'quantity' => 4,
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quantity', 4);

        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 4,
        ]);

        // Mở trang giỏ hàng đọc từ DB
        $this->actingAs($account)
            ->get(route('shop.cart'))
            ->assertOk()
            ->assertSee($product->ten_san_pham)
            ->assertSee('value="4"', false);

        // Xóa item khỏi DB
        $this->actingAs($account)
            ->deleteJson(route('shop.cart.items.destroy', 'variant-'.$variant->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_empty', true);

        $this->assertDatabaseMissing('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_login_merges_session_cart_into_database_capping_at_stock_and_clears_session(): void
    {
        $account = $this->createCustomerAccount('merge@example.test', 'Password123!');
        [$productA, $variantA] = $this->createProductWithVariant('MERGE-A', stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('MERGE-B', stock: 4);

        // Tài khoản đã có sẵn 3 sản phẩm variantA và 1 sản phẩm variantB trong DB
        $dbCart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $dbCart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 3,
        ]);
        $dbCart->chiTiets()->create([
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 1,
        ]);

        // Khách thêm thêm vào session trước khi đăng nhập:
        // variantA: 3 + 4 = 7 -> giới hạn tồn kho là 5
        // variantB: 1 + 2 = 3 -> <= tồn kho 4
        $this->withSession([
            'storefront_cart' => [
                'variant-'.$variantA->id => [
                    'product_id' => $productA->id,
                    'variant_id' => $variantA->id,
                    'quantity' => 4,
                ],
                'variant-'.$variantB->id => [
                    'product_id' => $productB->id,
                    'variant_id' => $variantB->id,
                    'quantity' => 2,
                ],
            ],
        ])->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('shop.products.index'))
            ->assertSessionMissing('storefront_cart');

        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 5,
        ]);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 3,
        ]);
    }

    public function test_register_merges_session_cart_into_new_account_database_cart(): void
    {
        [$product, $variant] = $this->createProductWithVariant('REG-MERGE-01', stock: 5);

        $this->withSession([
            'storefront_cart' => [
                'variant-'.$variant->id => [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ],
            ],
        ])->post(route('register.store'), [
            'ho_ten' => 'New Customer',
            'email' => 'newmerge@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertRedirect(route('shop.products.index'))
            ->assertSessionMissing('storefront_cart');

        $account = TaiKhoan::query()->where('email', 'newmerge@example.test')->firstOrFail();
        $cart = GioHang::query()->where('tai_khoan_id', $account->id)->first();
        $this->assertNotNull($cart);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 2,
        ]);
    }

    public function test_out_of_stock_variant_is_blocked_on_add_to_cart(): void
    {
        [$product, $variant] = $this->createProductWithVariant('OOS-01', stock: 0);

        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_user_checkout_clears_database_cart(): void
    {
        $account = $this->createCustomerAccount('checkoutdb@example.test');
        [$product, $variant] = $this->createProductWithVariant('CHK-DB-01', stock: 5);

        $paymentMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');

        $this->actingAs($account)
            ->postJson(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])->assertOk();

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Hàng Test',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0912345678',
                'dia_chi_nguoi_nhan' => '123 Đường Test',
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,
            ])->assertRedirect(route('shop.checkout.success'));

        $dbCart = GioHang::query()->where('tai_khoan_id', $account->id)->first();
        $this->assertSame(0, $dbCart->chiTiets()->count());
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 3,
        ]);
    }

    private function createCustomerAccount(string $email, string $password = 'Password123!'): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        return TaiKhoan::create([
            'ho_ten' => 'Khách Test',
            'email' => $email,
            'mat_khau' => $password,
            'chuc_vu_id' => $role->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createProductWithVariant(string $code, int $stock): array
    {
        $product = Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Sản phẩm '.$code,
            'gia_san_pham' => 250000,
            'so_luong_ton' => $stock,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $code.'-BLK-M',
            'color' => 'Đen',
            'size' => 'M',
            'price' => 250000,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'M'],
        ]);

        return [$product, $variant];
    }
}
