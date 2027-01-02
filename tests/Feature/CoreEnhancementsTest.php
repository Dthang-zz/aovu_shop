<?php

namespace Tests\Feature;

use App\Mail\ContactReplyMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\ReturnRequestStatusMail;
use App\Models\ChucVu;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\TaiKhoan;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Services\CheckoutService;
use App\Services\CustomerOrderService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CoreEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_service_wires_shipping_loyalty_and_store_info_and_clears_cache_on_update(): void
    {
        $admin = $this->actingAsAdmin('settings-admin@example.test');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'store_name' => 'AOVU Flagship',
                'store_hotline' => '1900 9999',
                'store_email' => 'care@aovu.vn',
                'store_address' => '99 Lý Thường Kiệt, Hà Nội',
                'social_facebook' => 'https://facebook.com/aovu',
                'shipping_fee' => 45000,
                'free_shipping_threshold' => 800000,
                'loyalty_vnd_per_point' => 20000,
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertSame(45000, SettingService::int('shipping_fee'));
        $this->assertSame(800000, SettingService::int('free_shipping_threshold'));
        $this->assertSame(20000, SettingService::int('loyalty_vnd_per_point'));

        $product = Product::create([
            'ma_san_pham' => 'SET-01',
            'ten_san_pham' => 'Áo Cấu Hình',
            'gia_san_pham' => 500000,
            'so_luong_ton' => 10,
            'trang_thai' => true,
        ]);

        // 500.000 < 800.000 -> áp dụng shipping_fee 45.000 từ settings
        $quote = app(CheckoutService::class)->quote([
            ['product_id' => $product->id, 'quantity' => 1],
        ]);
        $this->assertSame(45000, $quote['shipping_fee']);
        $this->assertSame(800000, $quote['free_shipping_threshold']);

        // Loyalty: 500.000 / 20.000 = 25 điểm
        $customerRole = ChucVu::firstOrCreate(['ten_chuc_vu' => 'Khách hàng']);
        $customer = TaiKhoan::create([
            'ho_ten' => 'Khách Điểm',
            'email' => 'points@example.test',
            'mat_khau' => 'Password123!',
            'chuc_vu_id' => $customerRole->id,
            'trang_thai' => true,
        ]);
        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-LOY-01',
            'tai_khoan_id' => $customer->id,
            'tong_tien' => 500000,
            'trang_thai' => Order::STATUS_COMPLETED,
            'ngay_dat' => now(),
        ]);
        $order = DB::table('don_hangs')->where('id', $orderId)->first();
        app(CustomerOrderService::class)->awardLoyaltyPoints($order, $customer->id);
        $this->assertDatabaseHas('tai_khoans', [
            'id' => $customer->id,
            'diem_tich_luy' => 25,
        ]);

        // Storefront & Contact pages reflect settings
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('AOVU Flagship')
            ->assertSee('1900 9999')
            ->assertSee('care@aovu.vn')
            ->assertSee('99 Lý Thường Kiệt, Hà Nội')
            ->assertSee('https://facebook.com/aovu');
    }

    public function test_remember_me_forgot_reset_password_and_email_verification_work(): void
    {
        Notification::fake();

        // 1. Register sends verification email
        $this->post(route('register.store'), [
            'ho_ten' => 'Người Dùng Mới',
            'email' => 'verify@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertRedirect(route('shop.products.index'));

        $account = TaiKhoan::where('email', 'verify@example.test')->firstOrFail();
        $this->assertNull($account->email_verified_at);
        Notification::assertSentTo($account, VerifyEmailNotification::class);

        // 2. Signed verification link marks email as verified
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $account->id, 'hash' => sha1($account->email)]
        );
        $this->actingAs($account)->get($verifyUrl)->assertRedirect(route('shop.products.index'));
        $this->assertNotNull($account->fresh()->email_verified_at);

        // Logout
        $this->post(route('logout'));

        // 3. Remember me sets remember_token
        $this->get(route('login'))->assertOk()->assertSee('name="remember"', false);
        $this->post(route('login.store'), [
            'email' => 'verify@example.test',
            'password' => 'Password123!',
            'remember' => '1',
        ])->assertRedirect(route('shop.products.index'));
        $this->assertNotEmpty($account->fresh()->remember_token);
        $this->post(route('logout'));

        // 4. Forgot & Reset Password
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => 'verify@example.test'])
            ->assertSessionHas('status');

        $sentToken = null;
        Notification::assertSentTo($account, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use (&$sentToken) {
            $sentToken = $n->token;

            return true;
        });
        $this->assertNotNull($sentToken);

        $this->post(route('password.update'), [
            'token' => $sentToken,
            'email' => 'verify@example.test',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123!', $account->fresh()->mat_khau));
    }

    public function test_admin_actions_send_order_status_return_status_and_contact_reply_emails(): void
    {
        Mail::fake();
        $admin = $this->actingAsAdmin('mail-admin@example.test');

        // 1. Order status updated mail
        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-MAIL-01',
            'ten_nguoi_nhan' => 'Khách Mail',
            'email_nguoi_nhan' => 'buyer@example.test',
            'tong_tien' => 300000,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'ngay_dat' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $orderId), [
                'trang_thai' => Order::STATUS_PROCESSING,
                'ghi_chu' => 'Đơn đã được xác nhận.',
            ])
            ->assertRedirect();

        Mail::assertSent(OrderStatusUpdatedMail::class, fn (OrderStatusUpdatedMail $mail) => $mail->hasTo('buyer@example.test'));

        // 2. Return request status mail
        $returnRequest = ReturnRequest::create([
            'don_hang_id' => $orderId,
            'tai_khoan_id' => null,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'ly_do' => 'Không vừa size',
            'trang_thai' => ReturnRequest::STATUS_PROCESSING,
            'ngay_yeu_cau' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.returns.update', $returnRequest->id), [
                'trang_thai' => ReturnRequest::STATUS_APPROVED,
                'phan_hoi' => 'Shop đã duyệt yêu cầu trả hàng.',
                'customer_agreed' => '1',
                'policy_reviewed' => '1',
                'policy_notes' => 'Đủ điều kiện đổi trả trong 7 ngày.',
            ])
            ->assertRedirect(route('admin.returns.show', $returnRequest->id));

        Mail::assertSent(ReturnRequestStatusMail::class, fn (ReturnRequestStatusMail $mail) => $mail->hasTo('buyer@example.test'));

        // 3. Contact reply mail
        $contact = ContactMessage::create([
            'full_name' => 'Khách Liên Hệ',
            'email' => 'contact@example.test',
            'subject' => 'Hỏi size áo',
            'message' => 'Tư vấn giúp mình size M',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.contacts.update', $contact), [
                'status' => 'pending',
                'reply_message' => 'Chào bạn, size M phù hợp 55-62kg ạ.',
            ])
            ->assertRedirect(route('admin.contacts.index'));

        Mail::assertSent(ContactReplyMail::class, fn (ContactReplyMail $mail) => $mail->hasTo('contact@example.test'));
        $this->assertSame('replied', $contact->fresh()->status);
    }

    public function test_cancel_expired_online_orders_command_cancels_expired_orders_and_restores_stock_and_voucher(): void
    {
        $product = Product::create([
            'ma_san_pham' => 'EXP-01',
            'ten_san_pham' => 'Áo Quá Hạn',
            'gia_san_pham' => 250000,
            'so_luong_ton' => 5,
            'trang_thai' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EXP-01-M',
            'color' => 'Đen',
            'size' => 'M',
            'price' => 250000,
            'stock' => 5,
            'status' => 'active',
        ]);
        $voucherId = DB::table('vouchers')->insertGetId([
            'ma_voucher' => 'EXP20K',
            'loai_giam' => 2,
            'gia_tri_giam' => 20000,
            'don_toi_thieu' => 100000,
            'so_luong' => 10,
            'da_su_dung' => 2,
            'ngay_bat_dau' => now()->subDay(),
            'ngay_ket_thuc' => now()->addDay(),
            'trang_thai' => true,
        ]);

        $vnpayId = DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'VNPAY')->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ma_phuong_thuc' => 'VNPAY',
                'ten_phuong_thuc' => 'Thanh toán trực tuyến qua VNPay',
                'trang_thai' => true,
            ]);
        $codId = DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'COD')->value('id')
            ?? DB::table('phuong_thuc_thanh_toans')->insertGetId([
                'ma_phuong_thuc' => 'COD',
                'ten_phuong_thuc' => 'Thanh toán khi nhận hàng (COD)',
                'trang_thai' => true,
            ]);

        // Expired unpaid online order -> should be cancelled
        $expiredOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-EXPIRED',
            'ten_nguoi_nhan' => 'Khách Quá Hạn',
            'tong_tien' => 230000,
            'voucher_id' => $voucherId,
            'phuong_thuc_thanh_toan_id' => $vnpayId,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'ngay_dat' => now()->subMinutes(20),
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $expiredOrderId,
            'san_pham_id' => $product->id,
            'product_variant_id' => $variant->id,
            'so_luong' => 2,
            'don_gia' => 250000,
            'thanh_tien' => 500000,
        ]);

        // Fresh unpaid online order (5 mins ago) -> should NOT be cancelled
        $freshOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-FRESH',
            'ten_nguoi_nhan' => 'Khách Mới',
            'tong_tien' => 250000,
            'phuong_thuc_thanh_toan_id' => $vnpayId,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'ngay_dat' => now()->subMinutes(5),
        ]);

        // Old COD order -> should NOT be cancelled
        $codOrderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'ORD-COD-OLD',
            'ten_nguoi_nhan' => 'Khách COD',
            'tong_tien' => 250000,
            'phuong_thuc_thanh_toan_id' => $codId,
            'trang_thai' => Order::STATUS_PENDING,
            'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
            'ngay_dat' => now()->subMinutes(60),
        ]);

        $this->artisan('orders:cancel-expired-online --minutes=15')->assertSuccessful();

        $this->assertDatabaseHas('don_hangs', ['id' => $expiredOrderId, 'trang_thai' => Order::STATUS_CANCELLED]);
        $this->assertDatabaseHas('don_hangs', ['id' => $freshOrderId, 'trang_thai' => Order::STATUS_PENDING]);
        $this->assertDatabaseHas('don_hangs', ['id' => $codOrderId, 'trang_thai' => Order::STATUS_PENDING]);
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 7]);
        $this->assertDatabaseHas('san_phams', ['id' => $product->id, 'so_luong_ton' => 7]);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'da_su_dung' => 1]);
    }

    public function test_admin_search_analytics_order_export_and_contact_detail_reply_work(): void
    {
        Mail::fake();
        $admin = $this->actingAsAdmin('admin-features@example.test');

        // 1. Search analytics page & sidebar links
        $this->actingAs($admin)
            ->get(route('admin.search-analytics.index'))
            ->assertOk()
            ->assertSee('Thống kê tìm kiếm')
            ->assertSee(route('account.profile'));

        // 2. Order CSV export with filters & UTF-8 BOM
        DB::table('don_hangs')->insert([
            [
                'ma_don_hang' => 'ORD-EXP-MATCH',
                'ten_nguoi_nhan' => 'Nguyễn Xuất CSV',
                'email_nguoi_nhan' => 'csv@example.test',
                'tong_tien' => 350000,
                'trang_thai' => Order::STATUS_PROCESSING,
                'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
                'ngay_dat' => '2026-12-10 10:00:00',
            ],
            [
                'ma_don_hang' => 'ORD-EXP-OTHER',
                'ten_nguoi_nhan' => 'Khách Khác',
                'email_nguoi_nhan' => 'other@example.test',
                'tong_tien' => 150000,
                'trang_thai' => Order::STATUS_PENDING,
                'trang_thai_thanh_toan' => Order::PAYMENT_UNPAID,
                'ngay_dat' => '2026-12-01 10:00:00',
            ],
        ]);

        $exportResponse = $this->actingAs($admin)->get(route('admin.orders.export', [
            'status' => (string) Order::STATUS_PROCESSING,
            'from' => '2026-12-05',
            'to' => '2026-12-15',
        ]));

        $exportResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $exportResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('ORD-EXP-MATCH', $csv);
        $this->assertStringContainsString('Nguyễn Xuất CSV', $csv);
        $this->assertStringNotContainsString('ORD-EXP-OTHER', $csv);

        // 3. Contact detail & reply persistence
        $contact = ContactMessage::create([
            'full_name' => 'Trần Liên Hệ',
            'email' => 'tran@example.test',
            'subject' => 'Hỏi đơn hàng',
            'message' => 'Cho mình hỏi tiến độ đơn hàng.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contacts.show', $contact))
            ->assertOk()
            ->assertSee('Trần Liên Hệ')
            ->assertSee('Gửi phản hồi qua email');

        $this->actingAs($admin)
            ->from(route('admin.contacts.show', $contact))
            ->patch(route('admin.contacts.update', $contact), [
                'status' => 'pending',
                'reply_message' => 'Đơn hàng của bạn đang được đóng gói.',
            ])
            ->assertRedirect(route('admin.contacts.show', $contact));

        $contact->refresh();
        $this->assertSame('replied', $contact->status);
        $this->assertSame('Đơn hàng của bạn đang được đóng gói.', $contact->reply_message);
        $this->assertNotNull($contact->replied_at);
        $this->assertSame($admin->id, (int) $contact->replied_by);
        Mail::assertSent(ContactReplyMail::class, fn (ContactReplyMail $mail) => $mail->hasTo('tran@example.test'));
    }
}
