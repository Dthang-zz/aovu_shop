<?php

namespace Tests\Feature;

use App\Models\Category;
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

    public function test_cart_highlights_out_of_stock_insufficient_and_discontinued_items_and_syncs_ajax_line_states(): void
    {
        [$oosProduct, $oosVariant] = $this->createProductWithVariant('HIGHLIGHT-OOS', stock: 3);
        [$lowProduct, $lowVariant] = $this->createProductWithVariant('HIGHLIGHT-LOW', stock: 5);
        [$stoppedProduct, $stoppedVariant] = $this->createProductWithVariant('HIGHLIGHT-STOP', stock: 5);
        $deletedProduct = Product::create([
            'ma_san_pham' => 'HIGHLIGHT-DEL',
            'ten_san_pham' => 'Sản phẩm sắp xóa',
            'gia_san_pham' => 150000,
            'so_luong_ton' => 5,
            'trang_thai' => true,
        ]);
        $deletedProductId = $deletedProduct->id;

        // Giả lập trạng thái thay đổi sau khi khách đã thêm sản phẩm vào giỏ
        $oosVariant->update(['stock' => 0]);
        $oosProduct->update(['so_luong_ton' => 0]);
        $lowVariant->update(['stock' => 2]);
        $lowProduct->update(['so_luong_ton' => 2]);
        $stoppedProduct->update(['trang_thai' => false]);
        $deletedProduct->delete();

        $sessionCart = [
            'variant-'.$oosVariant->id => [
                'product_id' => $oosProduct->id,
                'variant_id' => $oosVariant->id,
                'quantity' => 1,
            ],
            'variant-'.$lowVariant->id => [
                'product_id' => $lowProduct->id,
                'variant_id' => $lowVariant->id,
                'quantity' => 4,
            ],
            'variant-'.$stoppedVariant->id => [
                'product_id' => $stoppedProduct->id,
                'variant_id' => $stoppedVariant->id,
                'quantity' => 1,
            ],
            'product-'.$deletedProductId => [
                'product_id' => $deletedProductId,
                'variant_id' => null,
                'quantity' => 1,
            ],
        ];

        $response = $this->withSession(['storefront_cart' => $sessionCart])
            ->get(route('shop.cart'));

        $response->assertOk()
            ->assertSee('cart-item-unavailable', false)
            ->assertSee('Sản phẩm đã hết hàng')
            ->assertSee('Chỉ còn 2 sản phẩm trong kho')
            ->assertSee('Sản phẩm đã ngừng kinh doanh')
            ->assertSee('Sản phẩm không còn tồn tại (#'.$deletedProductId.')')
            ->assertSee('aria-disabled="true"', false);

        // Giảm số lượng item thiếu tồn kho về mức hợp lệ qua AJAX -> line_states của chính dòng đó hết lỗi và cho phép thanh toán dòng hợp lệ đó (các dòng lỗi tự bỏ chọn)
        $this->withSession(['storefront_cart' => $sessionCart])
            ->patchJson(route('shop.cart.items.update', 'variant-'.$lowVariant->id), [
                'quantity' => 2,
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('can_checkout', true)
            ->assertJsonPath('selected_count', 1)
            ->assertJsonPath('line_states.variant-'.$lowVariant->id.'.is_unavailable', false)
            ->assertJsonPath('line_states.variant-'.$lowVariant->id.'.is_selected', true)
            ->assertJsonPath('line_states.variant-'.$lowVariant->id.'.stock_issue_message', null)
            ->assertJsonPath('line_states.variant-'.$oosVariant->id.'.is_unavailable', true)
            ->assertJsonPath('line_states.variant-'.$oosVariant->id.'.is_selected', false)
            ->assertJsonPath('line_states.variant-'.$oosVariant->id.'.stock_issue_message', 'Sản phẩm đã hết hàng');

        // Nếu xóa item hợp lệ và chỉ còn item hết hàng -> can_checkout chuyển về false
        $this->withSession([
            'storefront_cart' => [
                'variant-'.$oosVariant->id => $sessionCart['variant-'.$oosVariant->id],
                'variant-'.$lowVariant->id => [
                    'product_id' => $lowProduct->id,
                    'variant_id' => $lowVariant->id,
                    'quantity' => 2,
                ],
            ],
        ])->deleteJson(route('shop.cart.items.destroy', 'variant-'.$lowVariant->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('can_checkout', false)
            ->assertJsonPath('selected_count', 0)
            ->assertJsonPath('line_states.variant-'.$oosVariant->id.'.is_unavailable', true);

        // Khi chỉ còn item hợp lệ sau khi xóa hết item lỗi -> can_checkout chuyển về true
        $this->withSession([
            'storefront_cart' => [
                'variant-'.$oosVariant->id => $sessionCart['variant-'.$oosVariant->id],
                'variant-'.$lowVariant->id => [
                    'product_id' => $lowProduct->id,
                    'variant_id' => $lowVariant->id,
                    'quantity' => 2,
                ],
            ],
        ])->deleteJson(route('shop.cart.items.destroy', 'variant-'.$oosVariant->id))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('can_checkout', true)
            ->assertJsonPath('line_states.variant-'.$lowVariant->id.'.is_unavailable', false);
    }

    public function test_cart_displays_up_to_four_in_stock_same_category_recommendations_excluding_cart_items(): void
    {
        $categoryA = Category::create(['ten_danh_muc' => 'Áo khoác', 'trang_thai' => true]);
        $categoryB = Category::create(['ten_danh_muc' => 'Quần dài', 'trang_thai' => true]);

        [$cartProduct, $cartVariant] = $this->createProductWithVariant('REC-IN-CART', stock: 5, categoryId: $categoryA->id);

        // 5 sản phẩm hợp lệ cùng danh mục A (chỉ lấy tối đa 4)
        $validRecs = [];
        for ($i = 1; $i <= 5; $i++) {
            [$recProduct] = $this->createProductWithVariant('REC-VALID-'.$i, stock: 4, categoryId: $categoryA->id, featured: $i >= 2);
            $validRecs[] = $recProduct;
        }

        // Khuyến mãi cho 1 sản phẩm gợi ý để kiểm tra hiển thị giá giảm + giá gốc
        $promoId = DB::table('promotions')->insertGetId([
            'ten_chuong_trinh' => 'Sale gợi ý',
            'phan_tram_giam' => 20,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('promotion_products')->insert([
            'promotion_id' => $promoId,
            'product_id' => $validRecs[4]->id,
        ]);

        // Sản phẩm cùng danh mục nhưng hết hàng hoặc ngừng kinh doanh -> không được gợi ý
        [$oosSameCat] = $this->createProductWithVariant('REC-OOS-CAT', stock: 0, categoryId: $categoryA->id, featured: true);
        [$inactiveSameCat] = $this->createProductWithVariant('REC-INACTIVE-CAT', stock: 10, categoryId: $categoryA->id, active: false, featured: true);
        // Sản phẩm khác danh mục -> không được gợi ý khi giỏ có danh mục A
        [$otherCatProduct] = $this->createProductWithVariant('REC-OTHER-CAT', stock: 10, categoryId: $categoryB->id, featured: true);

        $response = $this->withSession([
            'storefront_cart' => [
                'variant-'.$cartVariant->id => [
                    'product_id' => $cartProduct->id,
                    'variant_id' => $cartVariant->id,
                    'quantity' => 1,
                ],
            ],
        ])->get(route('shop.cart'));

        $response->assertOk()
            ->assertSee('CÓ THỂ BẠN CŨNG THÍCH')
            ->assertSee($validRecs[4]->ten_san_pham)
            ->assertSee('200.000 ₫')
            ->assertSee('250.000 ₫')
            ->assertDontSee($oosSameCat->ten_san_pham)
            ->assertDontSee($inactiveSameCat->ten_san_pham)
            ->assertDontSee($otherCatProduct->ten_san_pham);

        // Không hiển thị lại sản phẩm đã có trong giỏ ở block gợi ý
        $recommendedSection = strstr((string) $response->getContent(), 'id="cart-recommended-section"');
        $this->assertNotFalse($recommendedSection);
        $this->assertStringNotContainsString($cartProduct->ten_san_pham, $recommendedSection);
        $this->assertSame(4, substr_count($recommendedSection, 'product-quick-link'));

        // Khi giỏ trống -> vẫn hiển thị sản phẩm nổi bật/mới nhất còn tồn kho
        $this->withSession(['storefront_cart' => []])
            ->get(route('shop.cart'))
            ->assertOk()
            ->assertSee('id="cart-empty-card" class="card storefront-card "', false)
            ->assertSee('Giỏ hàng của bạn đang trống')
            ->assertSee('CÓ THỂ BẠN CŨNG THÍCH')
            ->assertSee($otherCatProduct->ten_san_pham);
    }

    public function test_authenticated_partial_checkout_toggles_selection_persists_across_reload_and_keeps_unselected_items(): void
    {
        $account = $this->createCustomerAccount('partial-auth@example.test');
        [$productA, $variantA] = $this->createProductWithVariant('PART-A', stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('PART-B', stock: 5);
        $variantA->update(['price' => 200000]);
        $variantB->update(['price' => 300000]);

        $paymentMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');

        $this->actingAs($account)->postJson(route('shop.cart.items.store'), [
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($account)->postJson(route('shop.cart.items.store'), [
            'product_id' => $productB->id,
            'variant_id' => $variantB->id,
            'quantity' => 2,
        ])->assertOk();

        // Bỏ chọn item B qua AJAX -> tạm tính chỉ còn 200.000₫ (chỉ tính item A)
        $this->actingAs($account)
            ->patchJson(route('shop.cart.items.selection', 'variant-'.$variantB->id), [
                'is_selected' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_selected', false)
            ->assertJsonPath('selected_count', 1)
            ->assertJsonPath('all_selected', false)
            ->assertJsonPath('subtotal', 200000)
            ->assertJsonPath('shipping_fee', 30000)
            ->assertJsonPath('total', 230000)
            ->assertJsonPath('can_checkout', true)
            ->assertJsonPath('line_states.variant-'.$variantA->id.'.is_selected', true)
            ->assertJsonPath('line_states.variant-'.$variantB->id.'.is_selected', false);

        // Reload lại trang /cart vẫn giữ đúng trạng thái chọn trong DB và tạm tính 200.000 ₫
        $this->actingAs($account)
            ->get(route('shop.cart'))
            ->assertOk()
            ->assertSee('200.000 ₫')
            ->assertSee('<strong id="cart-selected-count">1</strong>', false);

        // Thêm thêm số lượng của item B đang bỏ chọn -> không ép reset is_selected về true
        $this->actingAs($account)->postJson(route('shop.cart.items.store'), [
            'product_id' => $productB->id,
            'variant_id' => $variantB->id,
            'quantity' => 1,
        ])->assertOk();

        $dbCart = GioHang::query()->where('tai_khoan_id', $account->id)->firstOrFail();
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 3,
            'is_selected' => 0,
        ]);

        // Chọn tất cả rồi bỏ chọn tất cả qua AJAX
        $this->actingAs($account)
            ->patchJson(route('shop.cart.selection'), ['is_selected' => true])
            ->assertOk()
            ->assertJsonPath('selected_count', 2)
            ->assertJsonPath('all_selected', true)
            ->assertJsonPath('subtotal', 1100000)
            ->assertJsonPath('shipping_fee', 0)
            ->assertJsonPath('can_checkout', true);

        $this->actingAs($account)
            ->patchJson(route('shop.cart.selection'), ['is_selected' => false])
            ->assertOk()
            ->assertJsonPath('selected_count', 0)
            ->assertJsonPath('all_selected', false)
            ->assertJsonPath('subtotal', 0)
            ->assertJsonPath('can_checkout', false);

        // Khi chưa chọn món nào -> chặn cả GET /checkout, voucher và POST /checkout
        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHas('error');

        $this->actingAs($account)
            ->postJson(route('shop.checkout.voucher.apply'), ['voucher_code' => 'ANYCODE'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Partial',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0912345678',
                'dia_chi_nguoi_nhan' => '123 Đường Test',
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,
            ])
            ->assertRedirect(route('shop.cart'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('don_hangs', 0);

        // Chọn lại chỉ item A -> trang checkout chỉ hiển thị item A (200k + ship 30k)
        $this->actingAs($account)
            ->patchJson(route('shop.cart.items.selection', 'variant-'.$variantA->id), ['is_selected' => true])
            ->assertOk();

        $this->actingAs($account)
            ->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee($productA->ten_san_pham)
            ->assertDontSee($productB->ten_san_pham)
            ->assertSee('230.000₫');

        // Đặt hàng chỉ mua item A -> chỉ trừ kho và xóa item A, giữ nguyên item B trong DB
        $this->actingAs($account)
            ->post(route('shop.checkout.store'), [
                'ten_nguoi_nhan' => 'Khách Partial',
                'email_nguoi_nhan' => $account->email,
                'sdt_nguoi_nhan' => '0912345678',
                'dia_chi_nguoi_nhan' => '123 Đường Test',
                'phuong_thuc_thanh_toan_id' => $paymentMethodId,
            ])
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', [
            'tai_khoan_id' => $account->id,
            'tien_hang' => 200000,
            'phi_van_chuyen' => 30000,
            'tong_tien' => 230000,
        ]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantA->id, 'stock' => 4]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id, 'stock' => 5]);
        $this->assertDatabaseMissing('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantA->id,
        ]);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 3,
            'is_selected' => 0,
        ]);
    }

    public function test_guest_partial_checkout_preserves_selection_on_login_merge_and_checkout(): void
    {
        $account = $this->createCustomerAccount('guest-merge-sel@example.test', 'Password123!');
        [$productA, $variantA] = $this->createProductWithVariant('GPART-A', stock: 5);
        [$productB, $variantB] = $this->createProductWithVariant('GPART-B', stock: 5);
        [$oosProduct, $oosVariant] = $this->createProductWithVariant('GPART-OOS', stock: 3);

        // Khách vãng lai thêm A, B và C(OOS)
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'quantity' => 1,
        ])->assertOk();
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productB->id,
            'variant_id' => $variantB->id,
            'quantity' => 1,
        ])->assertOk();
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $oosProduct->id,
            'variant_id' => $oosVariant->id,
            'quantity' => 1,
        ])->assertOk();

        // Sản phẩm C hết hàng sau khi thêm -> bị chặn chọn lên true (422)
        $oosVariant->update(['stock' => 0]);
        $oosProduct->update(['so_luong_ton' => 0]);

        $this->patchJson(route('shop.cart.items.selection', 'variant-'.$oosVariant->id), [
            'is_selected' => true,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Khách bỏ chọn B (chỉ chọn A)
        $this->patchJson(route('shop.cart.items.selection', 'variant-'.$variantB->id), [
            'is_selected' => false,
        ])->assertOk()
            ->assertJsonPath('selected_count', 1)
            ->assertJsonPath('subtotal', 250000);

        // Tài khoản DB có sẵn item A ở trạng thái bỏ chọn trước đó -> khi login merge, DB giữ nguyên is_selected = false của A, còn B (mới) giữ is_selected = false từ Session
        $dbCart = GioHang::query()->create(['tai_khoan_id' => $account->id]);
        $dbCart->chiTiets()->create([
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 1,
            'is_selected' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('shop.products.index'));

        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantA->id,
            'so_luong' => 2,
            'is_selected' => 0,
        ]);
        $this->assertDatabaseHas('chi_tiet_gio_hangs', [
            'gio_hang_id' => $dbCart->id,
            'product_variant_id' => $variantB->id,
            'so_luong' => 1,
            'is_selected' => 0,
        ]);

        // Kiểm tra lại luồng Guest đặt hàng giữ lại item chưa chọn trong Session
        auth()->logout();
        $paymentMethodId = DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');

        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productA->id,
            'variant_id' => $variantA->id,
            'quantity' => 1,
        ])->assertOk();
        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $productB->id,
            'variant_id' => $variantB->id,
            'quantity' => 1,
        ])->assertOk();

        $this->patchJson(route('shop.cart.items.selection', 'variant-'.$variantB->id), [
            'is_selected' => false,
        ])->assertOk();

        $this->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Guest Partial',
            'email_nguoi_nhan' => 'guest-partial@example.test',
            'sdt_nguoi_nhan' => '0987654321',
            'dia_chi_nguoi_nhan' => '456 Đường Test',
            'phuong_thuc_thanh_toan_id' => $paymentMethodId,
        ])->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('product_variants', ['id' => $variantA->id, 'stock' => 4]);
        $this->assertDatabaseHas('product_variants', ['id' => $variantB->id, 'stock' => 5]);
        $this->assertNull(session('storefront_cart.variant-'.$variantA->id));
        $this->assertSame(1, session('storefront_cart.variant-'.$variantB->id.'.quantity'));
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
    private function createProductWithVariant(
        string $code,
        int $stock,
        ?int $categoryId = null,
        bool $active = true,
        bool $featured = false
    ): array {
        $product = Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Sản phẩm '.$code,
            'gia_san_pham' => 250000,
            'so_luong_ton' => $stock,
            'danh_muc_id' => $categoryId,
            'noi_bat' => $featured,
            'trang_thai' => $active,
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
