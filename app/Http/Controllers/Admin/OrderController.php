<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\UserNotification;
use App\Services\CustomerOrderService;
use App\Services\WalletService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->orderQuery();

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($query) use ($term) {
                $query->where('orders.ma_don_hang', 'like', "%{$term}%")
                    ->orWhere('orders.ten_nguoi_nhan', 'like', "%{$term}%")
                    ->orWhere('orders.email_nguoi_nhan', 'like', "%{$term}%")
                    ->orWhere('orders.sdt_nguoi_nhan', 'like', "%{$term}%")
                    ->orWhere('accounts.ho_ten', 'like', "%{$term}%")
                    ->orWhere('accounts.email', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status') && is_numeric($request->query('status'))) {
            $query->where('orders.trang_thai', (int) $request->query('status'));
        }

        if ($request->filled('payment_status') && is_numeric($request->query('payment_status'))) {
            $query->where('orders.trang_thai_thanh_toan', (int) $request->query('payment_status'));
        }

        $counts = Order::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN trang_thai = ? THEN 1 ELSE 0 END) as pending', [Order::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN trang_thai = ? THEN 1 ELSE 0 END) as processing', [Order::STATUS_PROCESSING])
            ->selectRaw('SUM(CASE WHEN trang_thai = ? THEN 1 ELSE 0 END) as shipping', [Order::STATUS_SHIPPING])
            ->first();

        return view('admin.orders.index', [
            'orders' => $query->orderByDesc('orders.ngay_dat')
                ->orderByDesc('orders.id')
                ->paginate(10)
                ->withQueryString(),
            'statuses' => Order::statuses(),
            'statusBadges' => Order::statusBadges(),
            'counts' => $counts,
        ]);
    }

    public function show(int $order): View
    {
        $order = $this->findOrderForDisplay($order);

        return view('admin.orders.show', [
            'order' => $order,
            'items' => DB::table('chi_tiet_don_hangs')
                ->where('don_hang_id', $order->id)
                ->orderBy('id')
                ->get(),
            'history' => $this->statusHistory($order->id),
            'statuses' => Order::statuses(),
            'statusBadges' => Order::statusBadges(),
            'canEditStatus' => Order::allowedNextStatuses((int) $order->trang_thai) !== [],
            'promotionDiscountsAvailable' => Schema::hasColumn('don_hangs', 'tien_giam_khuyen_mai')
                && Schema::hasColumn('don_hangs', 'tien_giam_voucher'),
        ]);
    }

    public function printInvoice(int $order): View
    {
        $order = $this->findOrderForDisplay($order);
        $items = DB::table('chi_tiet_don_hangs')
            ->where('don_hang_id', $order->id)
            ->orderBy('id')
            ->get();

        $settings = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'key')->all()
            : [];

        return view('admin.orders.print', [
            'order' => $order,
            'items' => $items,
            'settings' => $settings,
        ]);
    }

    public function edit(int $order): View
    {
        $order = $this->findOrderForDisplay($order);

        return view('admin.orders.edit', [
            'order' => $order,
            'history' => $this->statusHistory($order->id),
            'statuses' => Order::statuses(),
            'statusBadges' => Order::statusBadges(),
            'allowedStatuses' => Order::allowedNextStatuses((int) $order->trang_thai),
        ]);
    }

    public function update(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'trang_thai' => ['required', 'integer', Rule::in(array_keys(Order::statuses()))],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ], [
            'trang_thai.required' => 'Vui lòng chọn trạng thái đơn hàng.',
            'trang_thai.in' => 'Trạng thái đơn hàng không hợp lệ.',
            'ghi_chu.max' => 'Ghi chú không được vượt quá 255 ký tự.',
        ]);

        DB::transaction(function () use ($order, $data) {
            $record = Order::query()->whereKey($order)->lockForUpdate()->firstOrFail();
            $targetStatus = (int) $data['trang_thai'];

            if (! in_array($targetStatus, Order::allowedNextStatuses((int) $record->trang_thai), true)) {
                throw ValidationException::withMessages([
                    'trang_thai' => 'Không thể chuyển đơn hàng từ trạng thái hiện tại sang trạng thái đã chọn.',
                ]);
            }

            $changes = ['trang_thai' => $targetStatus];

            if ($targetStatus === Order::STATUS_COMPLETED) {
                if (Schema::hasColumn('don_hangs', 'ngay_hoan_thanh')) {
                    $changes['ngay_hoan_thanh'] = now();
                }

                if ((int) $record->trang_thai_thanh_toan !== Order::PAYMENT_PAID) {
                    $changes['trang_thai_thanh_toan'] = Order::PAYMENT_PAID;
                }
            }

            if ($targetStatus === Order::STATUS_CANCELLED) {
                $this->restockCancelledOrder($record->getKey());

                if ((int) $record->trang_thai_thanh_toan === Order::PAYMENT_PAID
                    && ! empty($record->tai_khoan_id)
                    && (int) $record->tong_tien > 0) {
                    app(WalletService::class)->refundOrderIfEligible(
                        accountId: (int) $record->tai_khoan_id,
                        orderId: (int) $record->getKey(),
                        amount: (int) $record->tong_tien,
                        orderCode: (string) ($record->ma_don_hang ?? '#'.$record->getKey()),
                        reason: 'Quản trị viên hủy đơn'
                    );
                }
            }

            $record->update($changes);

            if ($targetStatus === Order::STATUS_COMPLETED && ! empty($record->tai_khoan_id)) {
                app(CustomerOrderService::class)->awardLoyaltyPoints(
                    $record,
                    (int) $record->tai_khoan_id
                );
            }

            if (! empty($record->tai_khoan_id)) {
                $statusText = Order::statuses()[$targetStatus] ?? 'Đã cập nhật';
                UserNotification::notifyAccount(
                    accountId: (int) $record->tai_khoan_id,
                    type: 'order_status',
                    title: 'Đơn hàng '.($record->ma_don_hang ?? '#'.$record->getKey()).' — '.$statusText,
                    message: trim((string) ($data['ghi_chu'] ?? '')) ?: 'Trạng thái đơn hàng của bạn vừa được cập nhật.',
                    url: route('account.orders.show', $record->getKey())
                );
            }

            if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $record->getKey(),
                    'trang_thai' => $targetStatus,
                    'ghi_chu' => trim((string) ($data['ghi_chu'] ?? '')) ?: null,
                    'nguoi_cap_nhat_id' => Auth::id(),
                    'ngay_cap_nhat' => now(),
                ]);
            }
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    private function findOrderForDisplay(int $orderId): object
    {
        $order = $this->orderQuery()
            ->where('orders.id', $orderId)
            ->firstOrFail();
        $order->status_label = Order::statuses()[$order->trang_thai] ?? 'Không xác định';
        $order->status_badge = Order::statusBadges()[$order->trang_thai] ?? 'secondary';
        $order->payment_status_label = Order::paymentStatusLabel(
            $order->trang_thai_thanh_toan === null ? null : (int) $order->trang_thai_thanh_toan
        );

        return $order;
    }

    private function statusHistory(int $orderId): Collection
    {
        return Schema::hasTable('lich_su_trang_thai_don_hangs')
            ? DB::table('lich_su_trang_thai_don_hangs')
                ->where('don_hang_id', $orderId)
                ->orderByDesc('ngay_cap_nhat')
                ->orderByDesc('id')
                ->get()
            : collect();
    }

    private function restockCancelledOrder(int $orderId): void
    {
        if (
            ! Schema::hasTable('chi_tiet_don_hangs')
            || ! Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id')
        ) {
            return;
        }

        $columns = ['san_pham_id', 'so_luong'];
        $hasVariantColumn = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');
        if ($hasVariantColumn) {
            $columns[] = 'product_variant_id';
        }

        foreach (DB::table('chi_tiet_don_hangs')->where('don_hang_id', $orderId)->whereNotNull('san_pham_id')->get($columns) as $item) {
            if ($hasVariantColumn && ! empty($item->product_variant_id) && Schema::hasTable('product_variants')) {
                DB::table('product_variants')->where('id', $item->product_variant_id)->increment('stock', (int) $item->so_luong);
            }
            DB::table('san_phams')
                ->where('id', $item->san_pham_id)
                ->increment('so_luong_ton', (int) $item->so_luong);
        }
    }

    private function orderQuery()
    {
        return DB::table('don_hangs as orders')
            ->leftJoin('tai_khoans as accounts', 'accounts.id', '=', 'orders.tai_khoan_id')
            ->leftJoin(
                'phuong_thuc_thanh_toans as payment_methods',
                'payment_methods.id',
                '=',
                'orders.phuong_thuc_thanh_toan_id'
            )
            ->select([
                'orders.*',
                'accounts.ho_ten as account_name',
                'payment_methods.ten_phuong_thuc as payment_method_name',
            ]);
    }
}
