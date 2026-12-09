<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_all_order_history_routes(): void
    {
        $this->get('/orders')->assertRedirect(route('login'));
        $this->get('/tai-khoan/don-hang')->assertRedirect(route('login'));
        $this->get('/orders/1')->assertRedirect(route('login'));
        $this->post('/orders/1/cancel')->assertRedirect(route('login'));
        $this->post('/orders/1/confirm-received')->assertRedirect(route('login'));
        $this->post('/orders/1/reviews')->assertRedirect(route('login'));
    }

    public function test_order_list_shows_only_authenticated_user_orders_supports_status_filters_pagination_and_header_link(): void
    {
        $owner = $this->createCustomer('owner@example.test', 'Trần Chủ Đơn');
        $other = $this->createCustomer('other@example.test', 'Lê Khách Khác');

        $pendingOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-MY-PENDING',
            'tai_khoan_id' => $owner->id,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'tong_tien' => 350000,
            'ngay_dat' => now()->subMinutes(5),
        ]);
        $shippingOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-MY-SHIPPING',
            'tai_khoan_id' => $owner->id,
            'trang_thai' => Order::STATUS_SHIPPING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'tong_tien' => 420000,
            'ngay_dat' => now()->subMinutes(4),
        ]);
        $completedOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-MY-DONE',
            'tai_khoan_id' => $owner->id,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'tong_tien' => 590000,
            'ngay_dat' => now()->subMinutes(3),
        ]);
        $cancelledOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-MY-CANCELLED',
            'tai_khoan_id' => $owner->id,
            'trang_thai' => Order::STATUS_CANCELLED,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'tong_tien' => 250000,
            'ngay_dat' => now()->subMinutes(2),
        ]);

        // Đơn của người khác và đơn vãng lai tuyệt đối không xuất hiện
        $this->createOrder([
            'ma_don_hang' => 'AO-OTHER-SECRET',
            'tai_khoan_id' => $other->id,
            'trang_thai' => Order::STATUS_PENDING,
        ]);
        $this->createOrder([
            'ma_don_hang' => 'AO-GUEST-SECRET',
            'tai_khoan_id' => null,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        // Kiểm tra link Header trên trang chủ khi đăng nhập
        $this->actingAs($owner)
            ->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee(route('account.orders.index'), false)
            ->assertSee('Lịch sử đơn hàng');

        // Danh sách Tất cả
        $this->actingAs($owner)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('AO-MY-PENDING')
            ->assertSee('AO-MY-SHIPPING')
            ->assertSee('AO-MY-DONE')
            ->assertSee('AO-MY-CANCELLED')
            ->assertDontSee('AO-OTHER-SECRET')
            ->assertDontSee('AO-GUEST-SECRET')
            ->assertSee(route('account.orders.show', $pendingOrderId), false)
            ->assertSee('Xem chi tiết');

        // Alias tiếng Việt /tai-khoan/don-hang hoạt động đồng nhất
        $this->actingAs($owner)
            ->get('/tai-khoan/don-hang')
            ->assertOk()
            ->assertSee('AO-MY-PENDING')
            ->assertDontSee('AO-OTHER-SECRET');

        // Bộ lọc theo từng trạng thái
        $this->actingAs($owner)
            ->get(route('account.orders.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('AO-MY-PENDING')
            ->assertDontSee('AO-MY-SHIPPING')
            ->assertDontSee('AO-MY-DONE')
            ->assertDontSee('AO-MY-CANCELLED');

        $this->actingAs($owner)
            ->get(route('account.orders.index', ['status' => 'shipping']))
            ->assertOk()
            ->assertSee('AO-MY-SHIPPING')
            ->assertDontSee('AO-MY-PENDING');

        $this->actingAs($owner)
            ->get(route('account.orders.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('AO-MY-DONE')
            ->assertDontSee('AO-MY-PENDING');

        $this->actingAs($owner)
            ->get(route('account.orders.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee('AO-MY-CANCELLED')
            ->assertDontSee('AO-MY-DONE');

        // Kiểm tra phân trang paginate(10): tạo thêm 8 đơn nữa => tổng 12 đơn của $owner
        for ($i = 1; $i <= 8; $i++) {
            $this->createOrder([
                'ma_don_hang' => sprintf('AO-PAGE-%02d', $i),
                'tai_khoan_id' => $owner->id,
                'ngay_dat' => now()->addMinutes($i),
            ]);
        }

        $this->actingAs($owner)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('AO-PAGE-08')
            ->assertDontSee('AO-MY-PENDING');

        $this->actingAs($owner)
            ->get(route('account.orders.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('AO-MY-PENDING')
            ->assertSee('AO-MY-SHIPPING')
            ->assertDontSee('AO-OTHER-SECRET');
    }

    public function test_idor_protection_blocks_viewing_cancelling_confirming_or_reviewing_other_users_orders(): void
    {
        $attacker = $this->createCustomer('attacker@example.test', 'Tài Khoản A');
        $victim = $this->createCustomer('victim@example.test', 'Tài Khoản B');
        [$product, $variant] = $this->createProductWithVariant('IDOR-01', 300000, 5);

        $victimPendingOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-VICTIM-PENDING',
            'tai_khoan_id' => $victim->id,
            'trang_thai' => Order::STATUS_PENDING,
        ]);
        $victimShippingOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-VICTIM-SHIP',
            'tai_khoan_id' => $victim->id,
            'trang_thai' => Order::STATUS_SHIPPING,
        ]);
        $victimCompletedOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-VICTIM-DONE',
            'tai_khoan_id' => $victim->id,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);
        $victimItemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $victimCompletedOrderId,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 300000,
            'so_luong' => 1,
            'thanh_tien' => 300000,
        ]);

        $guestOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-GUEST-ONLY',
            'tai_khoan_id' => null,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        // Xem chi tiết đơn người khác & đơn khách vãng lai -> 403
        $this->actingAs($attacker)
            ->get(route('account.orders.show', $victimPendingOrderId))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->get(route('account.orders.show', $guestOrderId))
            ->assertForbidden();

        // Đơn không tồn tại -> 404
        $this->actingAs($attacker)
            ->get(route('account.orders.show', 999999))
            ->assertNotFound();

        // Hủy đơn người khác -> 403, đơn không đổi trạng thái
        $this->actingAs($attacker)
            ->post(route('account.orders.cancel', $victimPendingOrderId))
            ->assertForbidden();
        $this->assertDatabaseHas('don_hangs', [
            'id' => $victimPendingOrderId,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        // Xác nhận nhận hàng đơn người khác -> 403
        $this->actingAs($attacker)
            ->post(route('account.orders.confirm-received', $victimShippingOrderId))
            ->assertForbidden();
        $this->assertDatabaseHas('don_hangs', [
            'id' => $victimShippingOrderId,
            'trang_thai' => Order::STATUS_SHIPPING,
        ]);

        // Gửi đánh giá vào đơn người khác -> 403
        $this->actingAs($attacker)
            ->post(route('account.orders.reviews.store', $victimCompletedOrderId), [
                'chi_tiet_don_hang_id' => $victimItemId,
                'san_pham_id' => $product->id,
                'so_sao' => 5,
                'noi_dung' => 'Cố tình đánh giá trái phép',
            ])
            ->assertForbidden();
        $this->assertDatabaseCount('danh_gias', 0);
    }

    public function test_order_detail_displays_full_recipient_items_pricing_voucher_and_timeline(): void
    {
        $customer = $this->createCustomer('detail@example.test', 'Nguyễn Chi Tiết');
        [$product, $variant] = $this->createProductWithVariant('DET-01', 350000, 8);
        $product->update(['hinh_anh' => 'products/ao-linen-trang.jpg']);

        $voucherId = DB::table('vouchers')->insertGetId([
            'ma_voucher' => 'AOVUVIP50',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'so_luong' => 10,
            'da_su_dung' => 1,
            'trang_thai' => true,
        ]);

        $codMethodId = $this->codPaymentMethodId();

        $orderId = $this->createOrder([
            'ma_don_hang' => 'AO-DETAIL-99',
            'tai_khoan_id' => $customer->id,
            'ten_nguoi_nhan' => 'Nguyễn Chi Tiết',
            'email_nguoi_nhan' => 'detail@example.test',
            'sdt_nguoi_nhan' => '0988777666',
            'dia_chi_nguoi_nhan' => '88 Đồng Khởi, Phường Bến Nghé, Quận 1, TP.HCM',
            'tien_hang' => 700000,
            'tien_giam_khuyen_mai' => 0,
            'tien_giam_voucher' => 50000,
            'tien_giam' => 50000,
            'phi_van_chuyen' => 30000,
            'tong_tien' => 680000,
            'voucher_id' => $voucherId,
            'phuong_thuc_thanh_toan_id' => $codMethodId,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PROCESSING,
        ]);

        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'ten_san_pham' => $product->ten_san_pham.' (Màu sắc: Kem / Kích thước: M)',
            'don_gia' => 350000,
            'so_luong' => 2,
            'thanh_tien' => 700000,
        ]);

        DB::table('lich_su_trang_thai_don_hangs')->insert([
            'don_hang_id' => $orderId,
            'trang_thai' => Order::STATUS_PROCESSING,
            'ghi_chu' => 'Kho đang đóng gói kiện hàng.',
            'ngay_cap_nhat' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('AO-DETAIL-99')
            ->assertSee('Nguyễn Chi Tiết')
            ->assertSee('0988777666')
            ->assertSee('88 Đồng Khởi, Phường Bến Nghé, Quận 1, TP.HCM')
            ->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertSee('Chưa thanh toán')
            ->assertSee($product->ten_san_pham)
            ->assertSee('Màu sắc: Kem / Kích thước: M')
            ->assertSee('products/ao-linen-trang.jpg')
            ->assertSee('700.000 ₫')
            ->assertSee('AOVUVIP50')
            ->assertSee('-50.000 ₫')
            ->assertSee('30.000 ₫')
            ->assertSee('680.000 ₫')
            ->assertSee('Kho đang đóng gói kiện hàng.');
    }

    public function test_cancelling_pending_order_restores_variant_and_product_stock_and_voucher_and_records_history(): void
    {
        $customer = $this->createCustomer('cancel-ok@example.test', 'Phạm Hủy Đơn');

        // Sản phẩm 1 có biến thể (đã trừ 2 sp khi đặt, còn tồn 3)
        [$variantProduct, $variant] = $this->createProductWithVariant('CAN-VAR', 250000, 3);
        // Sản phẩm 2 không có biến thể (đã trừ 1 sp khi đặt, còn tồn 4)
        $simpleProduct = Product::create([
            'ma_san_pham' => 'CAN-SIMPLE',
            'ten_san_pham' => 'Khăn Lụa CAN-SIMPLE',
            'gia_san_pham' => 150000,
            'so_luong_ton' => 4,
            'trang_thai' => true,
        ]);

        $voucherId = DB::table('vouchers')->insertGetId([
            'ma_voucher' => 'CANCELBACK',
            'loai_giam' => 2,
            'gia_tri_giam' => 40000,
            'so_luong' => 10,
            'da_su_dung' => 3,
            'trang_thai' => true,
        ]);

        $orderId = $this->createOrder([
            'ma_don_hang' => 'AO-CAN-OK',
            'tai_khoan_id' => $customer->id,
            'voucher_id' => $voucherId,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        DB::table('chi_tiet_don_hangs')->insert([
            [
                'don_hang_id' => $orderId,
                'san_pham_id' => $variantProduct->id,
                'product_variant_id' => $variant->id,
                'ten_san_pham' => $variantProduct->ten_san_pham,
                'don_gia' => 250000,
                'so_luong' => 2,
                'thanh_tien' => 500000,
            ],
            [
                'don_hang_id' => $orderId,
                'san_pham_id' => $simpleProduct->id,
                'product_variant_id' => null,
                'ten_san_pham' => $simpleProduct->ten_san_pham,
                'don_gia' => 150000,
                'so_luong' => 1,
                'thanh_tien' => 150000,
            ],
        ]);

        $this->actingAs($customer)
            ->post(route('account.orders.cancel', $orderId), [
                'ly_do_huy' => 'Đặt nhầm kích thước áo',
            ])
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHas('success');

        // Trạng thái đơn chuyển sang Đã hủy
        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);

        // Hoàn lại đúng tồn kho cho cả product_variants và san_phams
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 5,
        ]);
        $this->assertDatabaseHas('san_phams', [
            'id' => $variantProduct->id,
            'so_luong_ton' => 5,
        ]);
        $this->assertDatabaseHas('san_phams', [
            'id' => $simpleProduct->id,
            'so_luong_ton' => 5,
        ]);

        // Hoàn lại đúng 1 lượt dùng voucher (3 -> 2)
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'da_su_dung' => 2,
        ]);

        // Ghi lịch sử trạng thái đơn hàng
        $this->assertDatabaseHas('lich_su_trang_thai_don_hangs', [
            'don_hang_id' => $orderId,
            'trang_thai' => Order::STATUS_CANCELLED,
            'nguoi_cap_nhat_id' => $customer->id,
            'ghi_chu' => 'Khách hàng hủy đơn: Đặt nhầm kích thước áo',
        ]);

        // Chặn hủy lại lần 2 (không được cộng kho hoặc trừ voucher thêm lần nữa)
        $this->actingAs($customer)
            ->post(route('account.orders.cancel', $orderId))
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 5]);
        $this->assertDatabaseHas('san_phams', ['id' => $variantProduct->id, 'so_luong_ton' => 5]);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'da_su_dung' => 2]);
    }

    public function test_blocks_cancelling_processing_shipping_or_completed_orders(): void
    {
        $customer = $this->createCustomer('block-cancel@example.test', 'Hoàng Không Thể Hủy');
        [$product, $variant] = $this->createProductWithVariant('NO-CAN', 300000, 5);

        foreach ([Order::STATUS_PROCESSING, Order::STATUS_SHIPPING, Order::STATUS_COMPLETED] as $lockedStatus) {
            $orderId = $this->createOrder([
                'ma_don_hang' => 'AO-LOCKED-'.$lockedStatus,
                'tai_khoan_id' => $customer->id,
                'trang_thai' => $lockedStatus,
            ]);
            DB::table('chi_tiet_don_hangs')->insert([
                'don_hang_id' => $orderId,
                'san_pham_id' => $product->id,
                'product_variant_id' => $variant->id,
                'ten_san_pham' => $product->ten_san_pham,
                'don_gia' => 300000,
                'so_luong' => 1,
                'thanh_tien' => 300000,
            ]);

            $this->actingAs($customer)
                ->post(route('account.orders.cancel', $orderId))
                ->assertRedirect(route('account.orders.show', $orderId))
                ->assertSessionHasErrors('order');

            $this->assertDatabaseHas('don_hangs', [
                'id' => $orderId,
                'trang_thai' => $lockedStatus,
            ]);
            $this->assertDatabaseHas('product_variants', [
                'id' => $variant->id,
                'stock' => 5,
            ]);
        }
    }

    public function test_customer_can_confirm_received_only_when_order_is_shipping_and_cod_becomes_paid(): void
    {
        $customer = $this->createCustomer('receive@example.test', 'Đặng Nhận Hàng');

        $shippingOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-SHIP-COD',
            'tai_khoan_id' => $customer->id,
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_SHIPPING,
        ]);

        $this->actingAs($customer)
            ->post(route('account.orders.confirm-received', $shippingOrderId))
            ->assertRedirect(route('account.orders.show', $shippingOrderId))
            ->assertSessionHas('success');

        $updatedOrder = DB::table('don_hangs')->where('id', $shippingOrderId)->first();
        $this->assertSame(Order::STATUS_COMPLETED, (int) $updatedOrder->trang_thai);
        $this->assertSame(Order::PAYMENT_PAID, (int) $updatedOrder->trang_thai_thanh_toan);
        $this->assertNotNull($updatedOrder->ngay_hoan_thanh);

        $this->assertDatabaseHas('lich_su_trang_thai_don_hangs', [
            'don_hang_id' => $shippingOrderId,
            'trang_thai' => Order::STATUS_COMPLETED,
            'nguoi_cap_nhat_id' => $customer->id,
            'ghi_chu' => 'Khách hàng xác nhận đã nhận được hàng.',
        ]);

        // Chặn xác nhận lại khi đơn đã hoàn thành hoặc khi đơn đang chờ xử lý / đã hủy
        foreach ([Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_CANCELLED] as $invalidStatus) {
            $invalidOrderId = $this->createOrder([
                'ma_don_hang' => 'AO-NOT-SHIP-'.$invalidStatus,
                'tai_khoan_id' => $customer->id,
                'trang_thai' => $invalidStatus,
            ]);

            $this->actingAs($customer)
                ->post(route('account.orders.confirm-received', $invalidOrderId))
                ->assertRedirect(route('account.orders.show', $invalidOrderId))
                ->assertSessionHasErrors('order');

            $this->assertDatabaseHas('don_hangs', [
                'id' => $invalidOrderId,
                'trang_thai' => $invalidStatus,
            ]);
        }
    }

    public function test_customer_can_review_completed_order_products_and_blocks_duplicates_incomplete_orders_and_foreign_products(): void
    {
        $customer = $this->createCustomer('reviewer@example.test', 'Vũ Đánh Giá');
        [$productA, $variantA] = $this->createProductWithVariant('REV-A', 320000, 5);
        [$productB, $variantB] = $this->createProductWithVariant('REV-B', 280000, 5);
        [$outsideProduct] = $this->createProductWithVariant('REV-OUTSIDE', 190000, 5);

        $completedOrderId = $this->createOrder([
            'ma_don_hang' => 'AO-REVIEW-OK',
            'tai_khoan_id' => $customer->id,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);

        $itemAId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $completedOrderId,
            'san_pham_id' => $productA->id,
            'product_variant_id' => $variantA->id,
            'ten_san_pham' => $productA->ten_san_pham,
            'don_gia' => 320000,
            'so_luong' => 1,
            'thanh_tien' => 320000,
        ]);
        $itemBId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $completedOrderId,
            'san_pham_id' => $productB->id,
            'product_variant_id' => $variantB->id,
            'ten_san_pham' => $productB->ten_san_pham,
            'don_gia' => 280000,
            'so_luong' => 1,
            'thanh_tien' => 280000,
        ]);

        // Trang chi tiết đơn Hoàn thành hiển thị form đánh giá
        $this->actingAs($customer)
            ->get(route('account.orders.show', $completedOrderId))
            ->assertOk()
            ->assertSee('Đánh giá sản phẩm này')
            ->assertSee('Gửi đánh giá');

        // Validate số sao không hợp lệ (6 sao) và bình luận rỗng
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'chi_tiet_don_hang_id' => $itemAId,
                'san_pham_id' => $productA->id,
                'so_sao' => 6,
                'noi_dung' => '',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHasErrors(['so_sao', 'noi_dung']);

        // Gửi đánh giá hợp lệ cho sản phẩm A
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'chi_tiet_don_hang_id' => $itemAId,
                'san_pham_id' => $productA->id,
                'so_sao' => 5,
                'noi_dung' => 'Vải mềm mát, đường may rất tỉ mỉ!',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('danh_gias', [
            'san_pham_id' => $productA->id,
            'tai_khoan_id' => $customer->id,
            'chi_tiet_don_hang_id' => $itemAId,
            'so_sao' => 5,
            'noi_dung' => 'Vải mềm mát, đường may rất tỉ mỉ!',
        ]);

        // Hiển thị badge "Đã đánh giá" kèm số sao trên trang chi tiết đơn hàng
        $this->actingAs($customer)
            ->get(route('account.orders.show', $completedOrderId))
            ->assertOk()
            ->assertSee('Đã đánh giá')
            ->assertSee('5/5 sao')
            ->assertSee('Vải mềm mát, đường may rất tỉ mỉ!');

        // Hiển thị trên trang chi tiết sản phẩm Storefront
        $this->get(route('shop.products.show', $productA))
            ->assertOk()
            ->assertSee('Vải mềm mát, đường may rất tỉ mỉ!')
            ->assertSee('Vũ Đánh Giá');

        // Chống đánh giá trùng cùng sản phẩm A trong cùng đơn hàng (kể cả gửi qua chi_tiet_don_hang_id hay chỉ san_pham_id)
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'chi_tiet_don_hang_id' => $itemAId,
                'san_pham_id' => $productA->id,
                'so_sao' => 4,
                'noi_dung' => 'Đánh giá trùng lần 2',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHasErrors('review');

        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'san_pham_id' => $productA->id,
                'so_sao' => 3,
                'noi_dung' => 'Đánh giá trùng không truyền item id',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHasErrors('review');

        $this->assertDatabaseCount('danh_gias', 1);

        // Chặn đánh giá sản phẩm KHÔNG thuộc đơn hàng này
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'san_pham_id' => $outsideProduct->id,
                'so_sao' => 5,
                'noi_dung' => 'Sản phẩm ngoài đơn hàng',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHasErrors('san_pham_id');

        // Sản phẩm B cùng đơn hàng vẫn đánh giá được bình thường
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $completedOrderId), [
                'chi_tiet_don_hang_id' => $itemBId,
                'san_pham_id' => $productB->id,
                'so_sao' => 4,
                'noi_dung' => 'Form vừa vặn, giao hàng nhanh.',
            ])
            ->assertRedirect(route('account.orders.show', $completedOrderId))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('danh_gias', 2);

        // Chặn đánh giá khi đơn hàng chưa hoàn thành (Chờ xác nhận / Đang giao / Đã hủy)
        foreach ([Order::STATUS_PENDING, Order::STATUS_SHIPPING, Order::STATUS_CANCELLED] as $incompleteStatus) {
            $incompleteOrderId = $this->createOrder([
                'ma_don_hang' => 'AO-INCOMPLETE-'.$incompleteStatus,
                'tai_khoan_id' => $customer->id,
                'trang_thai' => $incompleteStatus,
            ]);
            $incompleteItemId = DB::table('chi_tiet_don_hangs')->insertGetId([
                'don_hang_id' => $incompleteOrderId,
                'san_pham_id' => $productA->id,
                'product_variant_id' => $variantA->id,
                'ten_san_pham' => $productA->ten_san_pham,
                'don_gia' => 320000,
                'so_luong' => 1,
                'thanh_tien' => 320000,
            ]);

            $this->actingAs($customer)
                ->get(route('account.orders.show', $incompleteOrderId))
                ->assertOk()
                ->assertDontSee('Gửi đánh giá');

            $this->actingAs($customer)
                ->post(route('account.orders.reviews.store', $incompleteOrderId), [
                    'chi_tiet_don_hang_id' => $incompleteItemId,
                    'san_pham_id' => $productA->id,
                    'so_sao' => 5,
                    'noi_dung' => 'Thử đánh giá khi đơn chưa hoàn thành',
                ])
                ->assertRedirect(route('account.orders.show', $incompleteOrderId))
                ->assertSessionHasErrors('order');
        }

        $this->assertDatabaseCount('danh_gias', 2);
    }

    public function test_customer_can_attach_one_to_three_images_to_review_and_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');

        $customer = $this->createCustomer('photo-reviewer@example.test', 'Khách Ảnh Thật');
        [$product, $variant] = $this->createProductWithVariant('REV-IMG', 250000, 5);
        [$product2, $variant2] = $this->createProductWithVariant('REV-IMG2', 150000, 5);

        $orderId = $this->createOrder([
            'ma_don_hang' => 'AO-REVIEW-IMG',
            'tai_khoan_id' => $customer->id,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
        ]);
        $itemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 250000,
            'so_luong' => 1,
            'thanh_tien' => 250000,
        ]);
        $item2Id = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product2->id,
            'product_variant_id' => $variant2->id,
            'ten_san_pham' => $product2->ten_san_pham,
            'don_gia' => 150000,
            'so_luong' => 1,
            'thanh_tien' => 150000,
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('multipart/form-data', false)
            ->assertSee('name="images[]"', false);

        $payload = fn (int $id, int $productId, array $images): array => [
            'chi_tiet_don_hang_id' => $id,
            'san_pham_id' => $productId,
            'so_sao' => 5,
            'noi_dung' => 'Ảnh thật sản phẩm',
            'images' => $images,
        ];

        // Quá 3 ảnh bị từ chối
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($itemId, $product->id, [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('c.jpg'),
                UploadedFile::fake()->image('d.jpg'),
            ]))
            ->assertSessionHasErrors('images');

        // Sai định dạng bị từ chối
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($itemId, $product->id, [
                UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('images.0');

        // Ảnh quá 2MB bị từ chối
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($itemId, $product->id, [
                UploadedFile::fake()->image('big.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('danh_gias', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Gửi 3 ảnh hợp lệ
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($itemId, $product->id, [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.png'),
                UploadedFile::fake()->image('c.webp'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $review = Review::query()->where('chi_tiet_don_hang_id', $itemId)->firstOrFail();
        $this->assertCount(3, $review->hinh_anhs);
        foreach ($review->hinh_anhs as $path) {
            $this->assertStringStartsWith('reviews/', $path);
            Storage::disk('public')->assertExists($path);
        }

        // Đánh giá không kèm ảnh vẫn hợp lệ; 1 ảnh
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($item2Id, $product2->id, [
                UploadedFile::fake()->image('one.jpg'),
            ]))
            ->assertSessionHas('success');
        $this->assertCount(1, Review::query()->where('chi_tiet_don_hang_id', $item2Id)->firstOrFail()->hinh_anhs);

        // Trùng đánh giá không lưu thêm ảnh
        $filesBefore = count(Storage::disk('public')->allFiles());
        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', $orderId), $payload($itemId, $product->id, [
                UploadedFile::fake()->image('dup.jpg'),
            ]))
            ->assertSessionHasErrors('review');
        $this->assertCount($filesBefore, Storage::disk('public')->allFiles());

        // Hiển thị ảnh trên chi tiết đơn và chi tiết sản phẩm
        $urls = $review->imageUrls();
        $this->assertCount(3, $urls);

        $orderPage = $this->actingAs($customer)->get(route('account.orders.show', $orderId))->assertOk();
        $productPage = $this->get(route('shop.products.show', $product))->assertOk();
        foreach ($urls as $url) {
            $orderPage->assertSee($url, false);
            $productPage->assertSee($url, false);
        }
        $productPage->assertSee('Ảnh thật sản phẩm');
    }

    private function createCustomer(string $email, string $name): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(
            ['ten_chuc_vu' => 'Khách hàng'],
            ['mo_ta' => 'Tài khoản khách hàng']
        );

        return TaiKhoan::create([
            'ho_ten' => $name,
            'email' => $email,
            'so_dien_thoai' => '0901234567',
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
            'sku' => $code.'-KEM-M',
            'color' => 'Kem',
            'size' => 'M',
            'price' => $price,
            'stock' => $stock,
            'status' => 'active',
            'attribute_values' => ['Màu sắc' => 'Kem', 'Kích thước' => 'M'],
        ]);

        return [$product, $variant];
    }

    private function codPaymentMethodId(): int
    {
        return (int) DB::table('phuong_thuc_thanh_toans')
            ->where('ma_phuong_thuc', 'COD')
            ->value('id');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrder(array $attributes = []): int
    {
        return DB::table('don_hangs')->insertGetId(array_merge([
            'ma_don_hang' => 'AO-'.uniqid(),
            'tai_khoan_id' => null,
            'ten_nguoi_nhan' => 'Khách hàng thử nghiệm',
            'email_nguoi_nhan' => 'buyer@example.test',
            'sdt_nguoi_nhan' => '0909000111',
            'dia_chi_nguoi_nhan' => '123 Lê Lợi, Quận 1, TP.HCM',
            'ngay_dat' => now(),
            'tien_hang' => 300000,
            'phi_van_chuyen' => 30000,
            'tien_giam' => 0,
            'tong_tien' => 330000,
            'phuong_thuc_thanh_toan_id' => $this->codPaymentMethodId(),
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ], $attributes));
    }
}
