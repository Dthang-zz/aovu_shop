<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerReturnRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_submits_return_request_with_evidence_and_admin_sees_it(): void
    {
        Storage::fake('public');
        $customer = $this->createAccount('rr-owner@example.test', 'Khách Đổi Trả', 'Khách hàng');
        [$orderId, $itemId] = $this->createCompletedOrder($customer);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Yêu cầu đổi / trả hàng')
            ->assertSee(route('account.orders.return-requests.store', $orderId), false);

        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId, [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.png'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $request = ReturnRequest::query()->firstOrFail();
        $this->assertSame($customer->id, $request->tai_khoan_id);
        $this->assertSame(ReturnRequest::STATUS_PENDING, $request->trang_thai);
        $this->assertSame(ReturnRequest::TYPE_RETURN, $request->loai_yeu_cau);
        $this->assertStringContainsString('Lỗi kỹ thuật', $request->ly_do);

        $paths = json_decode($request->hinh_anh, true);
        $this->assertCount(2, $paths);
        foreach ($paths as $path) {
            $this->assertStringStartsWith('returns/', $path);
            Storage::disk('public')->assertExists($path);
        }

        $this->assertDatabaseHas('support_return_histories', [
            'return_request_id' => $request->id,
            'to_status' => ReturnRequest::STATUS_PENDING,
            'actor_name' => 'Khách hàng',
        ]);
        $this->assertDatabaseHas('support_return_workflows', ['return_request_id' => $request->id]);

        // Card theo dõi hiển thị cho khách, không còn nút gửi mới
        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Chờ tiếp nhận')
            ->assertSee('Trả hàng')
            ->assertDontSee('id="returnRequestForm"', false);

        // Admin nhìn thấy yêu cầu mới
        $admin = $this->createAccount('rr-admin@example.test', 'Quản trị viên', 'Admin');
        $this->actingAs($admin)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('Áo đổi trả');
        $this->actingAs($admin)
            ->get(route('admin.returns.show', $request->id))
            ->assertOk()
            ->assertSee('Lỗi kỹ thuật')
            ->assertSee(Storage::disk('public')->url($paths[0]), false);
    }

    public function test_non_owner_gets_403_and_nothing_is_created(): void
    {
        $owner = $this->createAccount('rr-a@example.test', 'Chủ đơn', 'Khách hàng');
        $other = $this->createAccount('rr-b@example.test', 'Người lạ', 'Khách hàng');
        [$orderId, $itemId] = $this->createCompletedOrder($owner);

        $this->actingAs($other)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId))
            ->assertForbidden();

        $this->assertDatabaseCount('yeu_cau_doi_tras', 0);
    }

    public function test_cannot_submit_for_incomplete_order(): void
    {
        $customer = $this->createAccount('rr-inc@example.test', 'Khách', 'Khách hàng');
        [$orderId, $itemId] = $this->createCompletedOrder($customer, Order::STATUS_SHIPPING);

        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId))
            ->assertSessionHasErrors('order');

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertDontSee('Yêu cầu đổi / trả hàng');

        $this->assertDatabaseCount('yeu_cau_doi_tras', 0);
    }

    public function test_cannot_submit_duplicate_while_a_request_is_open_and_validates_uploads(): void
    {
        Storage::fake('public');
        $customer = $this->createAccount('rr-dup@example.test', 'Khách', 'Khách hàng');
        [$orderId, $itemId] = $this->createCompletedOrder($customer);

        $tooMany = array_map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg"), [1, 2, 3, 4]);
        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId, $tooMany))
            ->assertSessionHasErrors('images');
        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId, [
                UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('yeu_cau_doi_tras', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId))
            ->assertSessionHas('success');

        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId, [
                UploadedFile::fake()->image('dup.jpg'),
            ]))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseCount('yeu_cau_doi_tras', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Sau khi bị từ chối, khách có thể gửi lại
        ReturnRequest::query()->update(['trang_thai' => ReturnRequest::STATUS_REJECTED]);
        $this->actingAs($customer)
            ->post(route('account.orders.return-requests.store', $orderId), $this->payload($itemId))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('yeu_cau_doi_tras', 2);
    }

    /**
     * @param  array<int, UploadedFile>  $images
     * @return array<string, mixed>
     */
    private function payload(int $itemId, array $images = []): array
    {
        return [
            'chi_tiet_don_hang_id' => $itemId,
            'loai_yeu_cau' => ReturnRequest::TYPE_RETURN,
            'so_luong' => 1,
            'ly_do_loai' => 'defect',
            'mo_ta' => 'Đường may bị bung ở tay áo.',
            'images' => $images,
        ];
    }

    private function createAccount(string $email, string $name, string $roleName): TaiKhoan
    {
        $role = ChucVu::firstOrCreate(['ten_chuc_vu' => $roleName]);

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
     * @return array{0: int, 1: int}
     */
    private function createCompletedOrder(TaiKhoan $customer, int $status = Order::STATUS_COMPLETED): array
    {
        $product = Product::create([
            'ma_san_pham' => 'RR-'.uniqid(),
            'ten_san_pham' => 'Áo đổi trả',
            'gia_san_pham' => 300000,
            'trang_thai' => true,
        ]);

        $orderId = DB::table('don_hangs')->insertGetId([
            'ma_don_hang' => 'AO-RR-'.uniqid(),
            'tai_khoan_id' => $customer->id,
            'ten_nguoi_nhan' => 'Khách hàng thử nghiệm',
            'email_nguoi_nhan' => 'buyer@example.test',
            'sdt_nguoi_nhan' => '0909000111',
            'dia_chi_nguoi_nhan' => '123 Lê Lợi, Quận 1, TP.HCM',
            'ngay_dat' => now(),
            'tien_hang' => 300000,
            'phi_van_chuyen' => 30000,
            'tien_giam' => 0,
            'tong_tien' => 330000,
            'phuong_thuc_thanh_toan_id' => (int) DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'COD')->value('id'),
            'trang_thai_thanh_toan' => Order::PAYMENT_PAID,
            'trang_thai' => $status,
        ]);

        $itemId = DB::table('chi_tiet_don_hangs')->insertGetId([
            'don_hang_id' => $orderId,
            'san_pham_id' => $product->id,
            'ten_san_pham' => $product->ten_san_pham,
            'don_gia' => 300000,
            'so_luong' => 2,
            'thanh_tien' => 600000,
        ]);

        return [$orderId, $itemId];
    }
}
