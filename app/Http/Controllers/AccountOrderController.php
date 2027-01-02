<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestHistory;
use App\Models\ReturnRequestWorkflow;
use App\Services\CustomerOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountOrderController extends Controller
{
    public function index(Request $request, CustomerOrderService $orderService): View
    {
        $accountId = (int) Auth::id();
        $result = $orderService->listOrdersForAccount(
            $accountId,
            $request->query('status'),
            10
        );

        return view('storefront.orders.index', [
            'orders' => $result['orders'],
            'filterTabs' => $orderService->filterDefinitions(),
            'activeTab' => $result['active_tab'],
            'rawStatus' => $result['raw_status'],
            'tabCounts' => $result['tab_counts'],
        ]);
    }

    public function show(int $order, CustomerOrderService $orderService): View
    {
        $detail = $orderService->getOrderDetailForAccount($order, (int) Auth::id());

        $returnRequests = Schema::hasTable('yeu_cau_doi_tras')
            ? ReturnRequest::query()
                ->where('don_hang_id', $order)
                ->where('tai_khoan_id', (int) Auth::id())
                ->orderByDesc('id')
                ->get()
            : collect();

        $requestedQtyByItem = $returnRequests
            ->where('trang_thai', '!=', ReturnRequest::STATUS_REJECTED)
            ->groupBy('chi_tiet_don_hang_id')
            ->map(fn ($rows): int => (int) $rows->sum('so_luong'))
            ->all();

        $isWithinReturnWindow = ReturnRequest::isWithinReturnWindow($detail['order']);
        $canRequestReturn = in_array((int) $detail['order']->trang_thai, [Order::STATUS_COMPLETED, Order::STATUS_PARTIAL_RETURN], true)
            && $isWithinReturnWindow
            && Schema::hasTable('yeu_cau_doi_tras');

        $returnableItems = $canRequestReturn
            ? collect($detail['items'])
                ->map(function (object $item) use ($requestedQtyByItem): object {
                    $alreadyRequested = (int) ($requestedQtyByItem[(int) $item->id] ?? 0);
                    $remaining = max(0, (int) $item->so_luong - $alreadyRequested);
                    $clone = clone $item;
                    $clone->remaining_returnable_qty = $remaining;

                    return $clone;
                })
                ->filter(fn (object $item): bool => $item->remaining_returnable_qty > 0)
                ->values()
            : collect();

        return view('storefront.orders.show', array_merge($detail, [
            'returnRequests' => $returnRequests,
            'canRequestReturn' => $canRequestReturn,
            'isWithinReturnWindow' => $isWithinReturnWindow,
            'returnableItems' => $returnableItems,
        ]));
    }

    public function storeReturnRequest(
        Request $request,
        int $order,
        CustomerOrderService $orderService
    ): RedirectResponse {
        $accountId = (int) Auth::id();
        $detail = $orderService->getOrderDetailForAccount($order, $accountId);
        $orderRecord = $detail['order'];

        if (! in_array((int) $orderRecord->trang_thai, [Order::STATUS_COMPLETED, Order::STATUS_PARTIAL_RETURN], true)) {
            $message = 'Chỉ có thể gửi yêu cầu đổi/trả cho đơn hàng đã hoàn thành.';
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['order' => $message]);
            }

            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', $message);
        }

        if (! ReturnRequest::isWithinReturnWindow($orderRecord)) {
            $message = 'Đã quá thời hạn 7 ngày kể từ khi nhận/hoàn thành đơn hàng nên không thể gửi yêu cầu đổi/trả.';
            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['order' => $message]);
            }

            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', $message);
        }

        $validated = $request->validate([
            'chi_tiet_don_hang_id' => ['required', 'integer', 'min:1'],
            'loai_yeu_cau' => ['required', 'integer', Rule::in([ReturnRequest::TYPE_EXCHANGE, ReturnRequest::TYPE_RETURN])],
            'so_luong' => ['required', 'integer', 'min:1', 'max:100'],
            'ly_do_chinh' => ['required', 'string', 'max:120'],
            'ly_do_chi_tiet' => ['nullable', 'string', 'max:1000'],
            'hinh_anh' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'chi_tiet_don_hang_id.required' => 'Vui lòng chọn sản phẩm cần đổi/trả.',
            'loai_yeu_cau.required' => 'Vui lòng chọn hình thức đổi hàng hoặc trả hàng hoàn tiền.',
            'so_luong.required' => 'Vui lòng nhập số lượng cần đổi/trả.',
            'ly_do_chinh.required' => 'Vui lòng chọn lý do đổi/trả.',
        ]);

        $item = collect($detail['items'])->firstWhere('id', (int) $validated['chi_tiet_don_hang_id']);
        if (! $item) {
            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', 'Sản phẩm đã chọn không thuộc đơn hàng này.');
        }

        $alreadyRequested = (int) ReturnRequest::query()
            ->where('don_hang_id', $order)
            ->where('chi_tiet_don_hang_id', (int) $item->id)
            ->where('trang_thai', '!=', ReturnRequest::STATUS_REJECTED)
            ->sum('so_luong');

        $remainingQty = max(0, (int) $item->so_luong - $alreadyRequested);
        if ((int) $validated['so_luong'] > $remainingQty) {
            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', 'Số lượng yêu cầu vượt quá số lượng còn lại có thể đổi/trả (tối đa '.$remainingQty.').');
        }

        $imagePath = null;
        if ($request->hasFile('hinh_anh') && $request->file('hinh_anh')->isValid()) {
            $stored = $request->file('hinh_anh')->store('returns', 'public');
            if ($stored !== false) {
                $imagePath = $stored;
            }
        }

        $reason = trim($validated['ly_do_chinh']);
        if (! empty($validated['ly_do_chi_tiet'])) {
            $reason .= ' — '.trim((string) $validated['ly_do_chi_tiet']);
        }

        DB::transaction(function () use ($order, $item, $accountId, $validated, $reason, $imagePath): void {
            $returnRequest = ReturnRequest::query()->create([
                'don_hang_id' => $order,
                'chi_tiet_don_hang_id' => (int) $item->id,
                'tai_khoan_id' => $accountId,
                'loai_yeu_cau' => (int) $validated['loai_yeu_cau'],
                'so_luong' => (int) $validated['so_luong'],
                'ly_do' => mb_substr($reason, 0, 1000),
                'hinh_anh' => $imagePath,
                'ngay_tao' => now(),
                'trang_thai' => ReturnRequest::STATUS_PENDING,
            ]);

            if (Schema::hasTable('support_return_workflows')) {
                ReturnRequestWorkflow::query()->create([
                    'return_request_id' => $returnRequest->getKey(),
                ]);
            }

            if (Schema::hasTable('support_return_histories')) {
                ReturnRequestHistory::query()->create([
                    'return_request_id' => $returnRequest->getKey(),
                    'from_status' => null,
                    'to_status' => ReturnRequest::STATUS_PENDING,
                    'actor_name' => (string) (Auth::user()?->ho_ten ?: 'Khách hàng'),
                    'note' => 'Khách hàng gửi yêu cầu đổi/trả sản phẩm: '.($item->ten_san_pham ?? '#'.$item->id),
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()
            ->route('account.orders.show', $order)
            ->with('success', 'Đã gửi yêu cầu đổi/trả sản phẩm thành công! CSKH AOVU sẽ kiểm tra và phản hồi sớm nhất.');
    }

    public function cancel(
        Request $request,
        int $order,
        CustomerOrderService $orderService
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'ly_do_huy' => ['nullable', 'string', 'max:255'],
        ], [
            'ly_do_huy.max' => 'Lý do hủy đơn không vượt quá 255 ký tự.',
        ]);

        try {
            $cancelledOrder = $orderService->cancelOrder(
                $order,
                (int) Auth::id(),
                $validated['ly_do_huy'] ?? null
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $message = (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể hủy đơn hàng này.');

            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', $message)
                ->withErrors($exception->errors());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã hủy đơn hàng '.$cancelledOrder->ma_don_hang.' thành công.',
                'order_status' => (int) $cancelledOrder->trang_thai,
            ]);
        }

        return redirect()
            ->route('account.orders.show', $order)
            ->with('success', 'Đã hủy đơn hàng '.$cancelledOrder->ma_don_hang.' và hoàn lại tồn kho.');
    }

    public function confirmReceived(
        Request $request,
        int $order,
        CustomerOrderService $orderService
    ): JsonResponse|RedirectResponse {
        try {
            $completedOrder = $orderService->confirmReceived($order, (int) Auth::id());
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $message = (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể xác nhận đã nhận hàng.');

            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', $message)
                ->withErrors($exception->errors());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã xác nhận nhận hàng! Bạn có thể đánh giá sản phẩm ngay bên dưới.',
                'order_status' => (int) $completedOrder->trang_thai,
                'payment_status' => (int) $completedOrder->trang_thai_thanh_toan,
            ]);
        }

        return redirect()
            ->route('account.orders.show', $order)
            ->with('success', 'Cảm ơn bạn đã xác nhận nhận hàng! Bạn có thể đánh giá sản phẩm ngay bên dưới.');
    }

    public function storeReview(
        Request $request,
        int $order,
        CustomerOrderService $orderService
    ): JsonResponse|RedirectResponse {
        try {
            $validated = $request->validate([
                'chi_tiet_don_hang_id' => ['nullable', 'integer', 'min:1'],
                'san_pham_id' => ['nullable', 'integer', 'min:1'],
                'so_sao' => ['required', 'integer', 'between:1,5'],
                'noi_dung' => ['required', 'string', 'max:2000'],
                'hinh_anh' => ['nullable', 'array', 'max:3'],
                'hinh_anh.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            ], [
                'so_sao.required' => 'Vui lòng chọn số sao đánh giá từ 1 đến 5.',
                'so_sao.integer' => 'Số sao đánh giá không hợp lệ.',
                'so_sao.between' => 'Số sao đánh giá phải nằm trong khoảng từ 1 đến 5 sao.',
                'noi_dung.required' => 'Vui lòng nhập nội dung đánh giá sản phẩm.',
                'noi_dung.max' => 'Nội dung đánh giá không vượt quá 2000 ký tự.',
                'hinh_anh.max' => 'Chỉ được tải lên tối đa 3 hình ảnh cho mỗi đánh giá.',
                'hinh_anh.*.image' => 'Tệp đính kèm phải là hình ảnh hợp lệ.',
                'hinh_anh.*.mimes' => 'Hình ảnh đánh giá chỉ hỗ trợ JPG, PNG hoặc WebP.',
                'hinh_anh.*.max' => 'Mỗi hình ảnh đánh giá không vượt quá 3MB.',
            ]);

            $imagePaths = [];
            if ($request->hasFile('hinh_anh')) {
                foreach ((array) $request->file('hinh_anh') as $imageFile) {
                    if ($imageFile && $imageFile->isValid()) {
                        $stored = $imageFile->store('reviews', 'public');
                        if ($stored !== false) {
                            $imagePaths[] = $stored;
                        }
                    }
                }
            }
            $validated['image_paths'] = $imagePaths;
            $review = $orderService->submitReview($order, (int) Auth::id(), $validated);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $message = (string) (collect($exception->errors())->flatten()->first() ?: 'Không thể gửi đánh giá sản phẩm.');

            return redirect()
                ->route('account.orders.show', $order)
                ->withInput()
                ->with('error', $message)
                ->withErrors($exception->errors());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã gửi đánh giá sản phẩm!',
                'review_id' => $review->id,
                'so_sao' => $review->so_sao,
            ], 201);
        }

        return redirect()
            ->route('account.orders.show', $order)
            ->with('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
    }
}
