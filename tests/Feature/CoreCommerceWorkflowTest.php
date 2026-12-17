<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestWorkflow;
use App\Models\TaiKhoan;
use App\Models\Voucher;
use App\Services\PromotionPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CoreCommerceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private TaiKhoan $admin;

    private TaiKhoan $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Admin']);
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);

        $this->admin = TaiKhoan::create([
            'ho_ten' => 'Quản trị viên',
            'email' => 'admin-core@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $adminRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);

        $this->customer = TaiKhoan::create([
            'ho_ten' => 'Khách hàng A',
            'email' => 'customer-core@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $customerRole->id,
            'trang_thai' => true,
            'ngay_tao' => now(),
        ]);
    }

    public function test_fixed_amount_promotion_hides_percent_and_rejects_percent_value(): void
    {
        $this->actingAs($this->admin);

        $product = Product::create([
            'ma_san_pham' => 'FIX-001',
            'ten_san_pham' => 'Áo Blazer Cao Cấp',
            'gia_san_pham' => 500000,
            'trang_thai' => true,
        ]);

        // Form renders both discount type selector and JS toggle
        $this->get(route('admin.promotions.create'))
            ->assertOk()
            ->assertSee('name="loai_giam"', false)
            ->assertSee('name="phan_tram_giam"', false)
            ->assertSee('name="so_tien_giam"', false)
            ->assertSee('syncDiscountType', false);

        // Server rejects percent value when fixed discount is selected
        $this->from(route('admin.promotions.create'))
            ->post(route('admin.promotions.store'), [
                'ten_chuong_trinh' => 'Giảm cố định sai',
                'loai_giam' => Promotion::TYPE_FIXED,
                'phan_tram_giam' => 15,
                'so_tien_giam' => 50000,
                'san_pham_ids' => [$product->id],
                'ngay_bat_dau' => now()->subHour()->format('Y-m-d\TH:i'),
                'ngay_ket_thuc' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'trang_thai' => '1',
            ])
            ->assertRedirect(route('admin.promotions.create'))
            ->assertSessionHasErrors('phan_tram_giam');

        // Valid fixed-amount promotion succeeds and sets phan_tram_giam = 0
        $this->post(route('admin.promotions.store'), [
            'ten_chuong_trinh' => 'Giảm thẳng 80k',
            'loai_giam' => Promotion::TYPE_FIXED,
            'so_tien_giam' => 80000,
            'san_pham_ids' => [$product->id],
            'ngay_bat_dau' => now()->subHour()->format('Y-m-d\TH:i'),
            'ngay_ket_thuc' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'trang_thai' => '1',
        ])->assertRedirect(route('admin.promotions.index'));

        $this->assertDatabaseHas('promotions', [
            'ten_chuong_trinh' => 'Giảm thẳng 80k',
            'loai_giam' => Promotion::TYPE_FIXED,
            'phan_tram_giam' => 0,
            'so_tien_giam' => 80000,
        ]);

        // Pricing service applies fixed discount accurately
        $quote = app(PromotionPricingService::class)->quotes(collect([$product]))[$product->id];
        $this->assertSame(500000, $quote['original_price']);
        $this->assertSame(80000, $quote['discount_amount']);
        $this->assertSame(420000, $quote['sale_price']);
    }

    public function test_percentage_voucher_applies_max_discount_cap_and_displays_in_admin(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.vouchers.store'), [
            'ma_voucher' => 'SALE20MAX50K',
            'mo_ta' => 'Giảm 20% tối đa 50k',
            'loai_giam' => Voucher::TYPE_PERCENT,
            'gia_tri_giam' => 20,
            'giam_toi_da' => 50000,
            'don_toi_thieu' => 100000,
            'so_luong' => 100,
            'trang_thai' => '1',
        ])->assertRedirect(route('admin.vouchers.index'));

        $voucher = Voucher::query()->where('ma_voucher', 'SALE20MAX50K')->firstOrFail();
        $this->assertSame(50000, $voucher->giam_toi_da);

        // 20% of 500,000 = 100,000 -> capped at 50,000
        $this->assertSame(50000, $voucher->calculateDiscount(500000));
        // 20% of 150,000 = 30,000 -> below cap, returns 30,000
        $this->assertSame(30000, $voucher->calculateDiscount(150000));

        // Fixed voucher clears giam_toi_da to null
        $this->post(route('admin.vouchers.store'), [
            'ma_voucher' => 'FIXED40K',
            'loai_giam' => Voucher::TYPE_FIXED,
            'gia_tri_giam' => 40000,
            'giam_toi_da' => 99999,
            'trang_thai' => '1',
        ])->assertRedirect(route('admin.vouchers.index'));

        $fixedVoucher = Voucher::query()->where('ma_voucher', 'FIXED40K')->firstOrFail();
        $this->assertNull($fixedVoucher->giam_toi_da);
        $this->assertSame(25000, $fixedVoucher->calculateDiscount(25000));

        // Admin voucher list displays max discount cap
        $this->get(route('admin.vouchers.index'))
            ->assertOk()
            ->assertSee('SALE20MAX50K')
            ->assertSee('Tối đa 50.000 đ');
    }

    public function test_order_lifecycle_enforces_valid_transitions_and_blocks_skipping(): void
    {
        $this->actingAs($this->admin);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-LIFE-01',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách hàng A',
            'ngay_dat' => now(),
            'tien_hang' => 300000,
            'phi_van_chuyen' => 0,
            'tien_giam' => 0,
            'tong_tien' => 300000,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'trang_thai' => Order::STATUS_PENDING,
        ]);

        // Invalid skip: PENDING -> SHIPPING
        $this->from(route('admin.orders.edit', $orderId))
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_SHIPPING,
            ])
            ->assertRedirect(route('admin.orders.edit', $orderId))
            ->assertSessionHasErrors('trang_thai');

        // Valid: PENDING -> PROCESSING -> SHIPPING -> COMPLETED
        $this->put(route('admin.orders.update', $orderId), [
            'trang_thai' => Order::STATUS_PROCESSING,
            'ghi_chu' => 'Đã xác nhận đơn',
        ])->assertRedirect(route('admin.orders.show', $orderId));

        $this->assertDatabaseHas('lich_su_trang_thai_don_hangs', [
            'don_hang_id' => $orderId,
            'trang_thai' => Order::STATUS_PROCESSING,
            'nguoi_cap_nhat_id' => $this->admin->id,
        ]);

        $this->put(route('admin.orders.update', $orderId), [
            'trang_thai' => Order::STATUS_SHIPPING,
        ])->assertRedirect(route('admin.orders.show', $orderId));

        $this->put(route('admin.orders.update', $orderId), [
            'trang_thai' => Order::STATUS_COMPLETED,
        ])->assertRedirect(route('admin.orders.show', $orderId));

        // Terminal: COMPLETED -> CANCELLED must fail
        $this->from(route('admin.orders.edit', $orderId))
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_CANCELLED,
            ])
            ->assertSessionHasErrors('trang_thai');
    }

    public function test_partial_return_of_one_of_two_items_refunds_accurately_restocks_and_updates_order_status(): void
    {
        $productA = Product::create([
            'ma_san_pham' => 'RET-A',
            'ten_san_pham' => 'Áo Sơ Mi A',
            'gia_san_pham' => 300000,
            'so_luong_ton' => 5,
            'trang_thai' => true,
        ]);
        $productB = Product::create([
            'ma_san_pham' => 'RET-B',
            'ten_san_pham' => 'Quần Tây B',
            'gia_san_pham' => 200000,
            'so_luong_ton' => 8,
            'trang_thai' => true,
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-PART-01',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách hàng A',
            'ngay_dat' => now()->subDays(2),
            'ngay_hoan_thanh' => now()->subDay(),
            'tien_hang' => 500000,
            'phi_van_chuyen' => 0,
            'tien_giam' => 50000,
            'tien_giam_voucher' => 50000,
            'tong_tien' => 450000,
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);

        $itemAId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $productA->id,
            'ten_san_pham' => 'Áo Sơ Mi A',
            'don_gia' => 300000,
            'so_luong' => 1,
            'thanh_tien' => 300000,
        ]);
        $itemBId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $productB->id,
            'ten_san_pham' => 'Quần Tây B',
            'don_gia' => 200000,
            'so_luong' => 1,
            'thanh_tien' => 200000,
        ]);

        // Customer requests return of 1 of 2 items (Item A)
        $this->actingAs($this->customer)
            ->post(route('account.orders.returns.store', $orderId), [
                'chi_tiet_don_hang_id' => $itemAId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Không vừa size',
            ])
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHas('success');

        $returnRequest = ReturnRequest::query()->firstOrFail();

        // Admin moves return through workflow to INSPECTED
        $this->actingAs($this->admin);
        $this->put(route('admin.returns.update', $returnRequest->id), [
            'trang_thai' => ReturnRequest::STATUS_PROCESSING,
        ])->assertRedirect();
        $this->put(route('admin.returns.update', $returnRequest->id), [
            'trang_thai' => ReturnRequest::STATUS_APPROVED,
            'customer_agreed' => '1',
            'policy_reviewed' => '1',
            'policy_notes' => 'Đủ điều kiện trả hàng',
        ])->assertRedirect();
        $this->put(route('admin.returns.update', $returnRequest->id), [
            'trang_thai' => ReturnRequest::STATUS_AWAITING_RETURN,
        ])->assertRedirect();
        $this->put(route('admin.returns.update', $returnRequest->id), [
            'trang_thai' => ReturnRequest::STATUS_RETURN_RECEIVED,
        ])->assertRedirect();
        $this->put(route('admin.returns.update', $returnRequest->id), [
            'trang_thai' => ReturnRequest::STATUS_INSPECTED,
            'inspection_notes' => 'Hàng nguyên tem mác',
        ])->assertRedirect();

        // Product A restocked (+1 => 6), Product B untouched (8)
        $this->assertSame(6, (int) $productA->fresh()->so_luong_ton);
        $this->assertSame(8, (int) $productB->fresh()->so_luong_ton);

        // Refundable amount for Item A = 300,000 - (50,000 * 300,000 / 500,000) = 270,000
        $this->from(route('admin.finance.refunds.index'))
            ->post(route('admin.finance.refunds.confirm-manual-payment', $returnRequest->id), [
                'refund_amount' => 300000,
                'confirmed' => '1',
            ])
            ->assertSessionHasErrors('refund_amount');

        $this->post(route('admin.finance.refunds.confirm-manual-payment', $returnRequest->id), [
            'refund_amount' => 270000,
            'refund_reference' => 'BANK-PART-01',
            'confirmed' => '1',
        ])->assertRedirect(route('admin.finance.refunds.index'));

        // Order is now STATUS_PARTIAL_RETURN and keeps original tong_tien = 450,000
        $this->assertDatabaseHas('don_hangs', [
            'id' => $orderId,
            'trang_thai' => Order::STATUS_PARTIAL_RETURN,
            'tong_tien' => 450000,
        ]);

        // Customer can still return Item B
        $this->actingAs($this->customer)
            ->post(route('account.orders.returns.store', $orderId), [
                'chi_tiet_don_hang_id' => $itemBId,
                'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
                'so_luong' => 1,
                'ly_do_chinh' => 'Đổi ý',
            ])
            ->assertRedirect(route('account.orders.show', $orderId))
            ->assertSessionHas('success');
    }

    public function test_pending_return_queue_filters_pending_and_open_requests_accurately(): void
    {
        $this->actingAs($this->admin);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-QUEUE-01',
            'tai_khoan_id' => $this->customer->id,
            'ten_nguoi_nhan' => 'Khách hàng Queue',
            'ngay_dat' => now()->subDays(2),
            'ngay_hoan_thanh' => now()->subDay(),
            'tong_tien' => 200000,
            'trang_thai' => Order::STATUS_COMPLETED,
        ]);
        $itemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'ten_san_pham' => 'Áo Test Queue',
            'don_gia' => 200000,
            'so_luong' => 3,
            'thanh_tien' => 600000,
        ]);

        $pending = ReturnRequest::create([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $itemId,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Lý do chờ tiếp nhận',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_PENDING,
        ]);
        $processing = ReturnRequest::create([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $itemId,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Lý do đang xử lý',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_PROCESSING,
        ]);
        $completed = ReturnRequest::create([
            'don_hang_id' => $orderId,
            'chi_tiet_don_hang_id' => $itemId,
            'tai_khoan_id' => $this->customer->id,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do' => 'Lý do đã hoàn tất',
            'ngay_tao' => now(),
            'trang_thai' => ReturnRequest::STATUS_COMPLETED,
        ]);

        // Filter status=0 (Chờ tiếp nhận)
        $this->get(route('admin.returns.index', ['status' => ReturnRequest::STATUS_PENDING]))
            ->assertOk()
            ->assertSee('Lý do chờ tiếp nhận')
            ->assertDontSee('Lý do đang xử lý')
            ->assertDontSee('Lý do đã hoàn tất');

        // Filter status=open (Chưa xử lý - tất cả phiếu mở)
        $this->get(route('admin.returns.index', ['status' => 'open']))
            ->assertOk()
            ->assertSee('Lý do chờ tiếp nhận')
            ->assertSee('Lý do đang xử lý')
            ->assertDontSee('Lý do đã hoàn tất');
    }
}
