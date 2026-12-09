<?php

namespace App\Http\Controllers;

use App\Services\CustomerOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        return view('storefront.orders.show', $detail);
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
