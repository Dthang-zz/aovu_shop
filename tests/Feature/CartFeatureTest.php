<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\GioHang;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_adds_updates_and_removes_variant_via_session_and_ajax(): void
    {
        [$product, $variant] = $this->createProductWithVariant('GUEST-A', stock: 10);
        $cartKey = 'variant-'.$variant->id;

        // 1. Thêm biến thể sản phẩm vào giỏ -> lưu đúng vào Session storefront_cart
        $addResponse = $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $addResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2)
            ->assertJsonPath('item.cart_key', $cartKey)
            ->assertJsonPath('item.product_id', $product->id)
            ->assertJsonPath('item.variant_id', $variant->id)
            ->assertJsonPath('item.quantity', 2)
            ->assertSessionHas('storefront_cart.'.$cartKey, [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ]);

        // 2. Cập nhật số lượng qua AJAX trả về JSON thành công & cập nhật Session
        $updateResponse = $this->patchJson(route('shop.cart.items.update', $cartKey), [
            'quantity' => 5,
        ]);

        $updateResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_key', $cartKey)
            ->assertJsonPath('quantity', 5)
            ->assertJsonPath('cart_count', 5)
            ->assertSessionHas('storefront_cart.'.$cartKey.'.quantity', 5);

        // 3. Xóa sản phẩm qua AJAX trả về JSON thành công & xóa khỏi Session
        $removeResponse = $this->deleteJson(route('shop.cart.items.destroy', $cartKey));

        $removeResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_key', $cartKey)
            ->assertJsonPath('is_empty', true)
            ->assertJsonPath('cart_count', 0);

        $this->assertSame([], session('storefront_cart'));
    }

    public function test_authenticated_user_cart_persists_crud_in_gio_hangs_and_chi_tiet_gio_hangs(): void
    {
        $account = $this->createCustomerAccount('auth-user@example.test');
        [$product, $variant] = $this->createProductWithVariant('AUTH-A', stock: 8);
        $cartKey = 'variant-'.$variant->id;

        // 1. Thêm sản phẩm -> lưu vào gio_hangs và chi_tiet_gio_hangs theo tai_khoan_id
        $this->actingAs($account)
            ->postJson(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertOk()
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

        // 2. Sửa số lượng -> cập nhật DB chi_tiet_gio_hangs
        $this->actingAs($account)
            ->patchJson(route('shop.cart.items.update', $cartKey), [
                'quantity' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quantity', 4)
            ->assertJsonPath('cart_count', 4);

        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 4,
        ]);

        // 3. Xóa sản phẩm -> xóa khỏi DB chi_tiet_gio_hangs
        $this->actingAs($account)
            ->deleteJson(route('shop.cart.items.destroy', $cartKey))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_empty', true)
            ->assertJsonPath('cart_count', 0);

        $this->assertDatabaseMissing('chi_tiet_gio_hangs', [
            'gio_hang_id' => $cart->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_login_merges_two_guest_shirts_with_one_existing_db_shirt_into_three_and_clears_session(): void
    {
        $account = $this->createCustomerAccount('merge-exact@example.test', 'Password123!');
        [$productA, $variantA] = $this->createProductWithVariant('SHIRT-A', stock: 5);

        // Tài khoản trong DB đã có sẵn 1 áo (variant A)
        $dbCart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $dbCart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 1,
        ]);

        // Khách chưa đăng nhập thêm 2 áo (variant A) vào Session
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'quantity' => 2,
        ])->assertOk()
            ->assertSessionHas('storefront_cart.variant-'.$variantA->id.'.quantity', 2);

        // Đăng nhập thành công -> DB gộp thành 3 áo, Session storefront_cart bị xóa sạch
        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('shop.products.index'))
            ->assertSessionMissing('storefront_cart');

        $this->assertAuthenticatedAs($account);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 3,
        ]);
    }

    public function test_login_merge_caps_quantity_at_variant_stock_and_clears_session(): void
    {
        $account = $this->createCustomerAccount('merge-cap@example.test', 'Password123!');
        [$productA, $variantA] = $this->createProductWithVariant('SHIRT-CAP', stock: 2);

        // Tài khoản trong DB có sẵn 1 áo, tồn kho tối đa là 2
        $dbCart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $dbCart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 1,
        ]);

        // Khách thêm 2 áo vào Session (1 + 2 = 3 > tồn kho 2 -> phải chặn trần ở 2)
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'quantity' => 2,
        ])->assertOk();

        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('shop.products.index'))
            ->assertSessionMissing('storefront_cart');

        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 2,
        ]);
    }

    public function test_add_and_update_reject_non_positive_quantities_and_stock_overflow_with_json_errors(): void
    {
        [$product, $variant] = $this->createProductWithVariant('EDGE-A', stock: 3);
        [$oosProduct, $oosVariant] = $this->createProductWithVariant('EDGE-OOS', stock: 0);
        $cartKey = 'variant-'.$variant->id;

        // Thêm số lượng <= 0 (0 và số âm) -> bị chặn 422 + JSON lỗi
        foreach ([0, -2] as $invalidQty) {
            $this->postJson(route('shop.cart.items.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => $invalidQty,
            ])->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);
        }

        // Thêm biến thể hết hàng (stock = 0) -> bị chặn 422 + JSON lỗi
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $oosProduct->id,
            'variant_id' => $oosVariant->id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);

        // Thêm vượt tồn kho thực tế (4 > 3) -> bị chặn 422 + JSON lỗi
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 4,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);

        // Thêm hợp lệ 2 sản phẩm
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('success', true);

        // Thêm cộng dồn vượt tồn kho (2 + 2 = 4 > 3) -> bị chặn 422 + JSON lỗi
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);

        // Cập nhật số lượng <= 0 (0 và số âm) -> bị chặn 422 + JSON lỗi
        foreach ([0, -1] as $invalidQty) {
            $this->patchJson(route('shop.cart.items.update', $cartKey), [
                'quantity' => $invalidQty,
            ])->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);
        }

        // Cập nhật vượt quá tồn kho thực tế (5 > 3) -> bị chặn 422 + JSON lỗi
        $this->patchJson(route('shop.cart.items.update', $cartKey), [
            'quantity' => 5,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['quantity']]);

        // Số lượng trong Session vẫn giữ nguyên giá trị hợp lệ trước đó (2)
        $this->assertSame(2, session('storefront_cart.'.$cartKey.'.quantity'));
    }

    public function test_empty_cart_page_returns_http_200_with_empty_state_for_guest_and_authenticated_user(): void
    {
        // Guest
        $this->get(route('shop.cart'))
            ->assertStatus(200)
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertSee('Tiếp tục mua sắm')
            ->assertSee(route('shop.products.index'));

        // Authenticated user với giỏ hàng trống
        $account = $this->createCustomerAccount('empty-auth@example.test');
        $this->actingAs($account)
            ->get(route('shop.cart'))
            ->assertStatus(200)
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertSee('Tiếp tục mua sắm');
    }

    public function test_checkout_bank_transfer_view_back_to_store_button_does_not_point_to_shop_cart(): void
    {
        $bladePath = resource_path('views/storefront/checkout-bank-transfer.blade.php');
        $this->assertFileExists($bladePath);

        $bladeContent = file_get_contents($bladePath);
        $this->assertIsString($bladeContent);
        $this->assertStringNotContainsString("route('shop.cart')", $bladeContent);
        $this->assertStringNotContainsString('route("shop.cart")', $bladeContent);
        $this->assertStringContainsString("route('shop.products.index')", $bladeContent);

        $confirmation = [
            'order_code' => 'AO261203QA01',
            'total' => 350000,
            'payment_method' => 'Chuyển khoản ngân hàng',
            'bank_transfer' => [
                'bank_name' => 'Vietcombank',
                'bank_bin' => '970436',
                'account_number' => '1234567890',
                'account_name' => 'AOVU SHOP',
                'transfer_content' => 'AOVU AO261203QA01',
                'amount' => 350000,
                'qr_url' => 'https://example.test/qr.svg',
            ],
        ];

        $response = $this->withSession(['last_order_confirmation' => $confirmation])
            ->get(route('shop.checkout.success'));

        $response->assertOk()
            ->assertSee(
                '<a href="'.route('shop.products.index').'" class="bank-action-link bank-action-secondary">Về cửa hàng</a>',
                false
            )
            ->assertDontSee(
                '<a href="'.route('shop.cart').'" class="bank-action-link bank-action-secondary">Về cửa hàng</a>',
                false
            );
    }

    private function createCustomerAccount(string $email, string $password = 'Password123!'): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(
            ['ten_chuc_vu' => 'Khách hàng'],
            ['mo_ta' => 'Tài khoản khách hàng cửa hàng']
        );

        return TaiKhoan::create([
            'ho_ten' => 'Khách QA',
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
            'ten_san_pham' => 'Áo thun '.$code,
            'gia_san_pham' => 250000,
            'so_luong_ton' => $stock,
            'trang_thai' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $code.'-BLK-L',
            'color' => 'Đen',
            'size' => 'L',
            'price' => 250000,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Đen', 'Kích thước' => 'L'],
        ]);

        return [$product, $variant];
    }
}
