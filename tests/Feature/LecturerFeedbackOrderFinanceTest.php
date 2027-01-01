<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\TaiKhoan;
use App\Services\CustomerOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LecturerFeedbackOrderFinanceTest extends TestCase
{
    use RefreshDatabase;

    private TaiKhoan $admin;

    private TaiKhoan $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        $this->admin = TaiKhoan::create([
            'ho_ten' => 'Admin Kiểm Thử',
            'email' => 'admin-lecturer@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $this->customer = TaiKhoan::create([
            'ho_ten' => 'Khách Hàng Kiểm Thử',
            'email' => 'customer-lecturer@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $customerRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    public function test_1_bank_transfer_refund_does_not_credit_wallet_while_wallet_refund_does(): void
    {
        [$orderId, $item1Id, $item2Id] = $this->seedOrderWithTwoItems(300000, 200000);

        $returnBankId = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $item1Id,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Hoàn qua chuyển khoản ngân hàng',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_INSPECTED,
        ]);

        // Bank transfer refund MUST NOT credit wallet
        $this->actingAs($this->admin)
            ->post(route('admin.finance.refunds.confirm-manual-payment', $returnBankId), [
                'refund_method' => 'bank_transfer',
                'refund_amount' => 300000,
                'refund_reference' => 'VCB-999888',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('admin.finance.refunds.index'));

        $this->assertDatabaseMissing('wallets', [
            'tai_khoan_id' => $this->customer->id,
        ]);
        $this->assertDatabaseMissing('wallet_transactions', [
            'tai_khoan_id' => $this->customer->id,
            'don_hang_id' => $orderId,
        ]);
        $this->assertDatabaseHas('support_return_workflows', [
            'return_request_id' => $returnBankId,
            'refund_method' => 'bank_transfer',
            'refund_amount' => 300000,
        ]);

        // Wallet refund MUST credit wallet
        $returnWalletId = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $item2Id,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Hoàn vào ví nội bộ',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_INSPECTED,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.finance.refunds.confirm-manual-payment', $returnWalletId), [
                'refund_method' => 'wallet',
                'refund_amount' => 200000,
                'refund_reference' => 'WL-REFUND-01',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('admin.finance.refunds.index'));

        $this->assertDatabaseHas('wallets', [
            'tai_khoan_id' => $this->customer->id,
            'balance' => 200000,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'tai_khoan_id' => $this->customer->id,
            'don_hang_id' => $orderId,
            'type' => 'refund',
            'amount' => 200000,
        ]);
    }

    public function test_2_partial_refund_shows_partially_refunded_and_full_refund_shows_refunded_in_admin_and_client(): void
    {
        [$orderId, $item1Id, $item2Id] = $this->seedOrderWithTwoItems(300000, 200000);

        $return1Id = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $item1Id,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Trả món 1',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_INSPECTED,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.finance.refunds.confirm-manual-payment', $return1Id), [
                'refund_method' => 'bank_transfer',
                'refund_amount' => 300000,
                'confirmed' => '1',
            ])
            ->assertRedirect(route('admin.finance.refunds.index'));

        // 0 < 300,000 < 500,000 => PAYMENT_PARTIALLY_REFUNDED
        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_PARTIAL_RETURN,
            'trang_thai_thanh_toan' => Order::PAYMENT_PARTIALLY_REFUNDED,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Hoàn tiền một phần');

        $this->actingAs($this->customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Hoàn tiền một phần');

        // Refund the remaining 200,000 => 500,000 >= 500,000 => PAYMENT_REFUNDED
        $return2Id = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $item2Id,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Trả món 2',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_INSPECTED,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.finance.refunds.confirm-manual-payment', $return2Id), [
                'refund_method' => 'bank_transfer',
                'refund_amount' => 200000,
                'confirmed' => '1',
            ])
            ->assertRedirect(route('admin.finance.refunds.index'));

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_RETURNED,
            'trang_thai_thanh_toan' => Order::PAYMENT_REFUNDED,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Đã hoàn tiền');

        $this->actingAs($this->customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Đã hoàn tiền');
    }

    public function test_3_and_4_revenue_excludes_cancelled_unpaid_fully_refunded_and_never_goes_negative(): void
    {
        $this->travelTo('2026-11-10 12:00:00');

        // 1. Valid completed paid order: 300,000
        DB::table('don_hangs')->insert([
            'ma_don_hang' => 'ORD-VALID-300',
            'ngay_dat' => '2026-11-10 09:00:00',
            'tong_tien' => 300000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);

        // 2. Partial return order: 600,000 paid, 200,000 refunded => net 400,000
        $partialOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-PARTIAL-600',
            'ngay_dat' => '2026-11-10 10:00:00',
            'tong_tien' => 600000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PARTIALLY_REFUNDED,
            'trang_thai' => Order::STATUS_PARTIAL_RETURN,
        ]);
        $partialReturnId = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $partialOrderId,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'trang_thai' => ReturnRequest::STATUS_REFUNDED,
            'ngay_tao' => '2026-11-10 10:30:00',
        ]);
        DB::table('support_return_workflows')->insert([
            'return_request_id' => $partialReturnId,
            'refund_amount' => 200000,
            'refunded_at' => '2026-11-10 11:00:00',
        ]);

        // 3. Cancelled order (even if marked paid): MUST be excluded
        DB::table('don_hangs')->insert([
            'ma_don_hang' => 'ORD-CANCELLED',
            'ngay_dat' => '2026-11-10 08:00:00',
            'tong_tien' => 500000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);

        // 4. Unpaid order: MUST be excluded
        DB::table('don_hangs')->insert([
            'ma_don_hang' => 'ORD-UNPAID',
            'ngay_dat' => '2026-11-10 08:30:00',
            'tong_tien' => 900000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        // 5. Fully returned / refunded order + workflow refund: MUST be excluded & NOT double subtracted
        $fullReturnOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-FULL-RET',
            'ngay_dat' => '2026-11-09 09:00:00',
            'tong_tien' => 400000,
            'trang_thai_thanh_toan' => Order::PAYMENT_REFUNDED,
            'trang_thai' => Order::STATUS_RETURNED,
        ]);
        $fullReturnId = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $fullReturnOrderId,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'trang_thai' => ReturnRequest::STATUS_REFUNDED,
            'ngay_tao' => '2026-11-10 09:00:00',
        ]);
        DB::table('support_return_workflows')->insert([
            'return_request_id' => $fullReturnId,
            'refund_amount' => 400000,
            'refunded_at' => '2026-11-10 09:30:00',
        ]);

        // 6. Refund from an old order placed outside this period: MUST NOT make this period negative
        $oldOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-OLD-MONTH',
            'ngay_dat' => '2026-09-01 09:00:00',
            'tong_tien' => 500000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PARTIALLY_REFUNDED,
            'trang_thai' => Order::STATUS_PARTIAL_RETURN,
        ]);
        $oldReturnId = DB::table('yeu_cau_doi_tras')->insertGetId([
            'don_hang_id' => $oldOrderId,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'trang_thai' => ReturnRequest::STATUS_REFUNDED,
            'ngay_tao' => '2026-11-10 07:00:00',
        ]);
        DB::table('support_return_workflows')->insert([
            'return_request_id' => $oldReturnId,
            'refund_amount' => 500000,
            'refunded_at' => '2026-11-10 07:30:00',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('revenueTotal', 900000.0)
            ->assertViewHas('refundedTotal', 200000.0)
            ->assertViewHas('netRevenue', 700000.0)
            ->assertViewHas('todayRevenue', 700000.0);
    }

    public function test_5_admin_cannot_process_ship_or_complete_unpaid_sepay_or_vnpay_order(): void
    {
        $sepayMethodId = DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'SEPAY')->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ma_phuong_thuc' => 'SEPAY',
                'ten_phuong_thuc' => 'Chuyển khoản QR SePay',
                'trang_thai' => 1,
            ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-SEPAY-UNPAID',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách SePay',
            'ngay_dat' => now(),
            'tong_tien' => 350000,
            'phuong_thuc_thanh_toan_id' => $sepayMethodId,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_PROCESSING,
            ])
            ->assertSessionHasErrors('trang_thai');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);

        // Even if already in STATUS_SHIPPING, cannot complete if still unpaid
        DB::table('don_hangs')->where('id', $orderId)->update(['trang_thai' => Order::STATUS_SHIPPING]);

        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_COMPLETED,
            ])
            ->assertSessionHasErrors('trang_thai');

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_SHIPPING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
        ]);
    }

    public function test_6_sepay_webhook_ignores_late_payment_for_cancelled_order_and_logs_warning(): void
    {
        config([
            'services.sepay.webhook_secret' => '',
            'services.sepay.api_key' => 'test-sepay-key',
            'services.sepay.bank_account' => '0123456789',
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-SEPAY-LATE',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách Hủy Đơn',
            'ngay_dat' => now()->subHour(),
            'tong_tien' => 450000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_CANCELLED,
        ]);

        DB::table('sepay_payment_intents')->insert([
            'reference_code' => 'AOVULATE999',
            'purpose' => 'order',
            'tai_khoan_id' => $this->customer->id,
            'order_code' => 'ORD-SEPAY-LATE',
            'amount' => 450000,
            'status' => 'expired',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subMinutes(10),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Apikey test-sepay-key',
        ])->postJson(route('sepay.webhook'), [
            'id' => 987654,
            'transferAmount' => 450000,
            'transferType' => 'in',
            'accountNumber' => '0123456789',
            'code' => 'AOVULATE999',
            'content' => 'Thanh toan AOVULATE999',
            'referenceCode' => 'FT261110001',
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'late_payment' => true,
            'cancelled_order' => true,
            'manual_reconciliation_required' => true,
        ]);

        $order = DB::table('don_hangs')->where('id', $orderId)->first();
        $this->assertSame(Order::STATUS_CANCELLED, (int) $order->trang_thai);
        $this->assertSame(Order::PAYMENT_UNPAID, (int) $order->trang_thai_thanh_toan);
        $this->assertStringContainsString('CẢNH BÁO TIỀN ĐẾN MUỘN', (string) $order->ghi_chu);
        $this->assertDatabaseHas('sepay_payment_intents', [
            'reference_code' => 'AOVULATE999',
            'status' => 'late_payment_cancelled',
            'sepay_transaction_id' => 987654,
        ]);
    }

    public function test_7_admin_completing_cod_order_sets_payment_status_paid_and_ngay_thanh_toan(): void
    {
        $this->travelTo('2026-11-10 15:30:00');

        $codMethodId = DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'COD')->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ma_phuong_thuc' => 'COD',
                'ten_phuong_thuc' => 'Thanh toán khi nhận hàng (COD)',
                'trang_thai' => 1,
            ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-COD-DONE',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách COD',
            'ngay_dat' => now()->subDays(2),
            'tong_tien' => 250000,
            'phuong_thuc_thanh_toan_id' => $codMethodId,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_SHIPPING,
            'ngay_thanh_toan' => null,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_COMPLETED,
            ])
            ->assertRedirect(route('admin.orders.show', $orderId));

        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_COMPLETED,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'ngay_thanh_toan' => '2026-11-10 15:30:00',
            'ngay_hoan_thanh' => '2026-11-10 15:30:00',
        ]);
    }

    public function test_8a_admin_cancelling_order_restores_variant_stock_and_voucher_usage_idempotently(): void
    {
        $productId = DB::table('san_phams')->insertGetId([
            'ma_san_pham' => 'SP-CANCEL-01',
            'ten_san_pham' => 'Áo Thun Cancel',
            'gia_san_pham' => 200000,
            'so_luong_ton' => 8,
            'trang_thai' => true,
        ]);
        $variantId = DB::table('product_variants')->insertGetId([
            'product_id' => $productId,
            'sku' => 'SP-CANCEL-01-M',
            'size' => 'M',
            'color' => 'Trắng',
            'price' => 200000,
            'stock' => 8,
            'status' => 'active',
        ]);
        $voucherId = DB::table('vouchers')->insertGetId([
            'ma_voucher' => 'GIAM50K',
            'loai_giam' => 2,
            'gia_tri_giam' => 50000,
            'so_luong' => 10,
            'da_su_dung' => 1,
            'trang_thai' => true,
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-ADMIN-CANCEL',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách Hủy',
            'ngay_dat' => now(),
            'tien_hang' => 400000,
            'voucher_id' => $voucherId,
            'tien_giam' => 50000,
            'tong_tien' => 350000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PROCESSING,
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $orderId,
            'san_pham_id' => $productId,
            'product_variant_id' => $variantId,
            'ten_san_pham' => 'Áo Thun Cancel',
            'don_gia' => 200000,
            'so_luong' => 2,
            'thanh_tien' => 400000,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_CANCELLED,
            ])
            ->assertRedirect(route('admin.orders.show', $orderId));

        $this->assertDatabaseHas('product_variants', ['id' => $variantId, 'stock' => 10]);
        $this->assertDatabaseHas('san_phams', ['id' => $productId, 'so_luong_ton' => 10]);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'da_su_dung' => 0]);

        // Calling restore again on an already-cancelled order must be idempotent
        $cancelledOrder = DB::table('don_hangs')->where('id', $orderId)->first();
        app(CustomerOrderService::class)->restoreResourcesForCancelledOrder($cancelledOrder);

        $this->assertDatabaseHas('product_variants', ['id' => $variantId, 'stock' => 10]);
        $this->assertDatabaseHas('san_phams', ['id' => $productId, 'so_luong_ton' => 10]);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'da_su_dung' => 0]);
    }

    public function test_8b_customer_cannot_submit_return_request_when_not_completed_or_past_7_days(): void
    {
        // Case 1: Order still shipping
        [$shippingOrderId, $shippingItemId] = $this->seedOrderWithTwoItems(200000, 100000, Order::STATUS_SHIPPING);

        $this->actingAs($this->customer)
            ->post(route('account.orders.returns.store', $shippingOrderId), [
                'chi_tiet_don_hang_id' => $shippingItemId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Chưa giao xong',
            ])
            ->assertRedirect(route('account.orders.show', $shippingOrderId))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('yeu_cau_doi_tras', ['don_hang_id' => $shippingOrderId]);

        // Case 2: Completed 8 days ago (expired 7-day window)
        [$expiredOrderId, $expiredItemId] = $this->seedOrderWithTwoItems(200000, 100000, Order::STATUS_COMPLETED);
        DB::table('don_hangs')->where('id', $expiredOrderId)->update([
            'ngay_hoan_thanh' => now()->subDays(8),
        ]);

        $this->actingAs($this->customer)
            ->get(route('account.orders.show', $expiredOrderId))
            ->assertOk()
            ->assertSee('Đã quá thời hạn 7 ngày')
            ->assertDontSee(route('account.orders.returns.store', $expiredOrderId));

        $this->actingAs($this->customer)
            ->post(route('account.orders.returns.store', $expiredOrderId), [
                'chi_tiet_don_hang_id' => $expiredItemId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Quá hạn 7 ngày',
            ])
            ->assertRedirect(route('account.orders.show', $expiredOrderId))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('yeu_cau_doi_tras', ['don_hang_id' => $expiredOrderId]);

        // Case 3: Completed 6 days ago (within 7-day window) -> succeeds
        [$validOrderId, $validItemId] = $this->seedOrderWithTwoItems(200000, 100000, Order::STATUS_COMPLETED);
        DB::table('don_hangs')->where('id', $validOrderId)->update([
            'ngay_hoan_thanh' => now()->subDays(6),
        ]);

        $this->actingAs($this->customer)
            ->post(route('account.orders.returns.store', $validOrderId), [
                'chi_tiet_don_hang_id' => $validItemId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Trong hạn 7 ngày',
            ])
            ->assertRedirect(route('account.orders.show', $validOrderId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('yeu_cau_doi_tras', ['don_hang_id' => $validOrderId]);
    }

    /**
     * @return array{int, int, int}
     */
    private function seedOrderWithTwoItems(
        int $price1,
        int $price2,
        int $orderStatus = Order::STATUS_COMPLETED
    ): array {
        $product1Id = DB::table('san_phams')->insertGetId([
            'ma_san_pham' => 'SP-'.uniqid(),
            'ten_san_pham' => 'Sản phẩm 1',
            'gia_san_pham' => $price1,
            'so_luong_ton' => 10,
            'trang_thai' => true,
        ]);
        $product2Id = DB::table('san_phams')->insertGetId([
            'ma_san_pham' => 'SP-'.uniqid(),
            'ten_san_pham' => 'Sản phẩm 2',
            'gia_san_pham' => $price2,
            'so_luong_ton' => 10,
            'trang_thai' => true,
        ]);

        $total = $price1 + $price2;
        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-'.uniqid(),
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => $this->customer->ho_ten,
            'ngay_dat' => now()->subDays(2),
            'ngay_hoan_thanh' => $orderStatus === Order::STATUS_COMPLETED ? now()->subDay() : null,
            'tien_hang' => $total,
            'phi_van_chuyen' => 0,
            'tien_giam' => 0,
            'tong_tien' => $total,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => $orderStatus,
        ]);

        $item1Id = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product1Id,
            'ten_san_pham' => 'Sản phẩm 1',
            'don_gia' => $price1,
            'so_luong' => 1,
            'thanh_tien' => $price1,
        ]);

        $item2Id = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product2Id,
            'ten_san_pham' => 'Sản phẩm 2',
            'don_gia' => $price2,
            'so_luong' => 1,
            'thanh_tien' => $price2,
        ]);

        return [$orderId, $item1Id, $item2Id];
    }
}
