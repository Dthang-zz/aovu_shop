<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sees_active_promotion_and_prices(): void
    {
        $product = $this->createProduct('STORE-001');
        $this->createPromotion($product, 20);

        $this->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('Áo STORE-001')
            ->assertSee('500.000')
            ->assertSee('400.000')
            ->assertSee('20%');
    }

    public function test_customer_checkout_recalculates_campaign_and_voucher_and_stores_price_snapshots(): void
    {
        $product = $this->createProduct('STORE-002');
        $product->update(['so_luong_ton' => 5]);
        $promotionId = $this->createPromotion($product, 20);
        DB::table('vouchers')->insert([
            'ma_voucher' => 'SAVE10',
            'loai_giam' => 1,
            'gia_tri_giam' => 10,
            'giam_toi_da' => 20000,
            'don_toi_thieu' => 100000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 2],
        ]])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => 'an@example.test',
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'voucher_code' => 'SAVE10',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ])->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionMissing('storefront_cart');

        $order = DB::table('don_hangs')->first();
        $this->assertDatabaseHas('don_hangs', [
            'id' => $order->id,
            'tien_hang' => 1000000,
            'phi_van_chuyen' => 0,
            'tien_giam_khuyen_mai' => 200000,
            'tien_giam_voucher' => 20000,
            'tien_giam' => 220000,
            'tong_tien' => 780000,
        ]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', [
            'don_hang_id' => $order->id,
            'san_pham_id' => $product->id,
            'bien_the_id' => null,
            'product_variant_id' => null,
            'ten_san_pham' => 'Áo STORE-002',
            'don_gia' => 400000,
            'gia_goc' => 500000,
            'so_luong' => 2,
            'thanh_tien' => 800000,
            'tien_giam_khuyen_mai' => 200000,
            'khuyen_mai_id' => $promotionId,
            'ten_khuyen_mai' => 'Giảm giá STORE-002',
            'phan_tram_giam' => 20,
        ]);
        $this->assertDatabaseHas('vouchers', ['ma_voucher' => 'SAVE10', 'da_su_dung' => 1]);
        $this->assertDatabaseHas('san_phams', ['id' => $product->id, 'so_luong_ton' => 3]);
    }

    public function test_checkout_links_order_to_existing_account_with_the_same_email(): void
    {
        $product = $this->createProduct('STORE-010');
        $accountId = DB::table('tai_khoans')->insertGetId([
            'ho_ten' => 'Nguyễn An',
            'email' => 'an@example.test',
        ]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])->post(route('shop.checkout.store'), $this->checkoutPayload('AN@Example.test'))
            ->assertRedirect(route('shop.checkout.success'));

        $this->assertDatabaseHas('don_hangs', ['email_nguoi_nhan' => 'AN@Example.test', 'tai_khoan_id' => $accountId]);
        $this->assertDatabaseCount('tai_khoans', 1);
    }

    public function test_checkout_creates_a_customer_account_for_a_new_email(): void
    {
        $product = $this->createProduct('STORE-011');
        $customerRoleId = (int) (DB::table('chuc_vus')->where('ten_chuc_vu', 'Khách hàng')->value('id')
            ?? DB::table('chuc_vus')->insertGetId(['ten_chuc_vu' => 'Khách hàng']));

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])->post(route('shop.checkout.store'), $this->checkoutPayload('new@example.test'))
            ->assertRedirect(route('shop.checkout.success'));

        $account = DB::table('tai_khoans')->where('email', 'new@example.test')->first();
        $this->assertNotNull($account);
        $this->assertSame('Nguyễn An', $account->ho_ten);
        $this->assertSame('0912345678', $account->so_dien_thoai);
        $this->assertSame($customerRoleId, (int) $account->chuc_vu_id);
        $this->assertDatabaseHas('don_hangs', ['email_nguoi_nhan' => 'new@example.test', 'tai_khoan_id' => $account->id]);
    }

    public function test_product_price_ignores_disabled_upcoming_and_other_product_promotions(): void
    {
        $product = $this->createProduct('STORE-004');
        $otherProduct = $this->createProduct('STORE-005');
        $this->createPromotion($product, 30, ['trang_thai' => false]);
        $this->createPromotion($product, 40, [
            'ngay_bat_dau' => now()->addDay(),
            'ngay_ket_thuc' => now()->addDays(2),
        ]);
        $this->createPromotion($otherProduct, 50);

        $this->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('500.000')
            ->assertDontSee('Giảm 30%')
            ->assertDontSee('Giảm 40%')
            ->assertDontSee('Giảm 50%');
    }

    public function test_customer_cannot_use_voucher_below_minimum_purchase(): void
    {
        $product = $this->createProduct('STORE-003');
        DB::table('vouchers')->insert([
            'ma_voucher' => 'MINIMUM',
            'loai_giam' => 2,
            'gia_tri_giam' => 10000,
            'don_toi_thieu' => 600000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => 'an@example.test',
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'voucher_code' => 'MINIMUM',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ])->assertRedirect()
            ->assertSessionHasErrors('voucher_code');

        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_customer_cannot_place_order_with_a_voucher_that_is_not_active(): void
    {
        $product = $this->createProduct('STORE-006');
        DB::table('vouchers')->insert([
            'ma_voucher' => 'INACTIVE',
            'loai_giam' => 2,
            'gia_tri_giam' => 10000,
            'so_luong' => 10,
            'da_su_dung' => 0,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => false,
        ]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 1],
        ]])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => 'an@example.test',
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'voucher_code' => 'INACTIVE',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ])->assertRedirect()
            ->assertSessionHasErrors('voucher_code');

        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_customer_cannot_place_order_when_product_stock_is_insufficient(): void
    {
        $product = $this->createProduct('STORE-007');
        $product->update(['so_luong_ton' => 1]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 2],
        ]])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => 'an@example.test',
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ])->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $product->id, 'so_luong_ton' => 1]);
    }

    public function test_customer_cannot_checkout_a_cart_over_the_order_amount_limit(): void
    {
        $product = $this->createProduct('STORE-OVER-LIMIT');
        $product->update(['gia_san_pham' => 900000000000]);

        $this->withSession(['storefront_cart' => [
            'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 2],
        ]])->post(route('shop.checkout.store'), [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => 'an@example.test',
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ])->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_checkout_rejects_invalid_vietnam_phone_number(): void
    {
        $product = $this->createProduct('STORE-BAD-PHONE');

        foreach (['abc', '123', '84901234567'] as $invalidPhone) {
            $payload = $this->checkoutPayload('badphone@example.test');
            $payload['sdt_nguoi_nhan'] = $invalidPhone;

            $this->withSession(['storefront_cart' => [
                'product-'.$product->id => ['product_id' => $product->id, 'quantity' => 1],
            ]])->post(route('shop.checkout.store'), $payload)
                ->assertSessionHasErrors('sdt_nguoi_nhan');
        }

        $this->assertDatabaseCount('don_hangs', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(string $email): array
    {
        return [
            'ten_nguoi_nhan' => 'Nguyễn An',
            'email_nguoi_nhan' => $email,
            'sdt_nguoi_nhan' => '0912345678',
            'dia_chi_nguoi_nhan' => '12 đường Mẫu',
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
        ];
    }

    private function codPaymentMethodId(): int
    {
        return (int) DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');
    }

    private function createProduct(string $code): Product
    {
        return Product::create([
            'ma_san_pham' => $code,
            'ten_san_pham' => 'Áo '.$code,
            'gia_san_pham' => 500000,
            'trang_thai' => true,
            'so_luong_ton' => 1000,
        ]);
    }

    private function createPromotion(Product $product, int $discount, array $overrides = []): int
    {
        $promotionId = DB::table('promotions')->insertGetId([
            'ten_chuong_trinh' => 'Giảm giá '.$product->ma_san_pham,
            'phan_tram_giam' => $discount,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
            'created_at' => now(),
            'updated_at' => now(),
            ...$overrides,
        ]);
        DB::table('promotion_products')->insert([
            'promotion_id' => $promotionId,
            'product_id' => $product->id,
        ]);

        return $promotionId;
    }
}
