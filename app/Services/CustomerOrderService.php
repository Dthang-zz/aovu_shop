<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerOrderService
{
    /**
     * Danh sách tab bộ lọc trạng thái đơn hàng trên Storefront.
     *
     * @return array<string, array{label: string, statuses: array<int, int>}>
     */
    public function filterDefinitions(): array
    {
        return [
            'all' => [
                'label' => 'Tất cả',
                'statuses' => [],
            ],
            'pending' => [
                'label' => 'Chờ xử lý',
                'statuses' => [Order::STATUS_PENDING, Order::STATUS_PROCESSING],
            ],
            'shipping' => [
                'label' => 'Đang giao',
                'statuses' => [Order::STATUS_SHIPPING],
            ],
            'completed' => [
                'label' => 'Hoàn thành',
                'statuses' => [Order::STATUS_COMPLETED],
            ],
            'cancelled' => [
                'label' => 'Đã hủy',
                'statuses' => [Order::STATUS_CANCELLED],
            ],
            'returns' => [
                'label' => 'Đổi / Trả',
                'statuses' => [Order::STATUS_PARTIAL_RETURN, Order::STATUS_RETURNED],
            ],
        ];
    }

    /**
     * Chuẩn hóa tham số lọc trạng thái từ query string.
     *
     * @return array{active_tab: string, statuses: array<int, int>|null}
     */
    public function resolveStatusFilter(?string $rawStatus): array
    {
        $normalized = Str::lower(trim((string) $rawStatus));

        if ($normalized === '' || $normalized === 'all') {
            return ['active_tab' => 'all', 'statuses' => null];
        }

        return match ($normalized) {
            '0', 'pending_confirm' => [
                'active_tab' => 'pending',
                'statuses' => [Order::STATUS_PENDING],
            ],
            '1', 'processing' => [
                'active_tab' => 'pending',
                'statuses' => [Order::STATUS_PROCESSING],
            ],
            'pending' => [
                'active_tab' => 'pending',
                'statuses' => [Order::STATUS_PENDING, Order::STATUS_PROCESSING],
            ],
            '2', 'shipping' => [
                'active_tab' => 'shipping',
                'statuses' => [Order::STATUS_SHIPPING],
            ],
            '3', 'completed' => [
                'active_tab' => 'completed',
                'statuses' => [Order::STATUS_COMPLETED],
            ],
            '4', 'cancelled' => [
                'active_tab' => 'cancelled',
                'statuses' => [Order::STATUS_CANCELLED],
            ],
            '5', 'partial_return' => [
                'active_tab' => 'returns',
                'statuses' => [Order::STATUS_PARTIAL_RETURN],
            ],
            '6', 'returned' => [
                'active_tab' => 'returns',
                'statuses' => [Order::STATUS_RETURNED],
            ],
            'returns' => [
                'active_tab' => 'returns',
                'statuses' => [Order::STATUS_PARTIAL_RETURN, Order::STATUS_RETURNED],
            ],
            default => ['active_tab' => 'all', 'statuses' => null],
        };
    }

    /**
     * Lấy danh sách đơn hàng đã phân trang của riêng tài khoản đang đăng nhập.
     *
     * @return array{
     *     orders: LengthAwarePaginator,
     *     active_tab: string,
     *     raw_status: string,
     *     tab_counts: array<string, int>
     * }
     */
    public function listOrdersForAccount(int $accountId, ?string $rawStatus = null, int $perPage = 10): array
    {
        $resolvedFilter = $this->resolveStatusFilter($rawStatus);

        $query = $this->baseOrderQuery()
            ->where('orders.tai_khoan_id', $accountId);

        if ($resolvedFilter['statuses'] !== null) {
            $query->whereIn('orders.trang_thai', $resolvedFilter['statuses']);
        }

        if (Schema::hasTable('chi_tiet_don_hangs')) {
            $itemSummary = DB::table('chi_tiet_don_hangs')
                ->select('don_hang_id')
                ->selectRaw('COUNT(*) as item_lines_count')
                ->selectRaw('COALESCE(SUM(so_luong), 0) as total_quantity')
                ->selectRaw('MIN(ten_san_pham) as first_product_name')
                ->groupBy('don_hang_id');

            $query->leftJoinSub($itemSummary, 'item_summary', function ($join): void {
                $join->on('item_summary.don_hang_id', '=', 'orders.id');
            })->addSelect([
                DB::raw('COALESCE(item_summary.item_lines_count, 0) as item_lines_count'),
                DB::raw('COALESCE(item_summary.total_quantity, 0) as total_quantity'),
                'item_summary.first_product_name',
            ]);
        }

        $paginator = $query
            ->orderByDesc('orders.ngay_dat')
            ->orderByDesc('orders.id')
            ->paginate($perPage)
            ->withQueryString();

        $orderIds = $paginator->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $itemsByOrderId = $this->loadItemsGroupedByOrders($orderIds);

        $paginator->getCollection()->transform(function (object $order) use ($itemsByOrderId): object {
            $order = $this->decorateOrder($order);
            $order->items = $itemsByOrderId->get((int) $order->id, collect());
            $order->progress_step = match ((int) $order->trang_thai) {
                Order::STATUS_PENDING => 1,
                Order::STATUS_PROCESSING => 2,
                Order::STATUS_SHIPPING => 3,
                Order::STATUS_COMPLETED => 4,
                default => 0,
            };

            return $order;
        });

        return [
            'orders' => $paginator,
            'active_tab' => $resolvedFilter['active_tab'],
            'raw_status' => trim((string) $rawStatus),
            'tab_counts' => $this->countOrdersByTab($accountId),
        ];
    }

    /**
     * Nạp toàn bộ chi tiết sản phẩm của nhiều đơn hàng trong 1 lượt truy vấn (tránh N+1).
     *
     * @param  array<int, int>  $orderIds
     * @return Collection<int, Collection<int, object>>
     */
    private function loadItemsGroupedByOrders(array $orderIds): Collection
    {
        if ($orderIds === [] || ! Schema::hasTable('chi_tiet_don_hangs')) {
            return collect();
        }

        $items = DB::table('chi_tiet_don_hangs')
            ->whereIn('don_hang_id', $orderIds)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $hasProductCol = Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');
        $hasVariantCol = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');

        $productIds = $hasProductCol
            ? $items->pluck('san_pham_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()
            : collect();
        $variantIds = $hasVariantCol
            ? $items->pluck('product_variant_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()
            : collect();

        $products = ($productIds->isNotEmpty() && Schema::hasTable('san_phams'))
            ? DB::table('san_phams')->whereIn('id', $productIds)->get()->keyBy('id')
            : collect();

        $galleryFallbacks = collect();
        if ($productIds->isNotEmpty() && Schema::hasTable('hinh_anh_san_phams')) {
            $galleryFallbacks = DB::table('hinh_anh_san_phams')
                ->whereIn('san_pham_id', $productIds)
                ->orderBy('thu_tu')
                ->orderBy('id')
                ->get()
                ->groupBy('san_pham_id')
                ->map(fn (Collection $rows): ?string => $rows->first()?->link_hinh_anh);
        }

        $variants = ($variantIds->isNotEmpty() && Schema::hasTable('product_variants'))
            ? DB::table('product_variants')->whereIn('id', $variantIds)->get()->keyBy('id')
            : collect();

        return $items
            ->map(function (object $item) use ($hasProductCol, $hasVariantCol, $products, $galleryFallbacks, $variants): object {
                $productId = $hasProductCol && ! empty($item->san_pham_id) ? (int) $item->san_pham_id : null;
                $variantId = $hasVariantCol && ! empty($item->product_variant_id) ? (int) $item->product_variant_id : null;

                $product = $productId ? $products->get($productId) : null;
                $variant = $variantId ? $variants->get($variantId) : null;

                [$parsedName, $parsedVariant] = $this->splitSnapshotNameAndVariant(
                    (string) ($item->ten_san_pham ?? ''),
                    $product?->ten_san_pham
                );

                $variantLabel = $this->resolveVariantLabel($variant) ?: $parsedVariant;
                $imagePath = $product?->hinh_anh ?: ($productId ? $galleryFallbacks->get($productId) : null);

                $item->product_id = $productId;
                $item->product_exists = $product !== null;
                $item->product_is_active = $product !== null && (bool) ($product->trang_thai ?? true);
                $item->display_name = $parsedName !== '' ? $parsedName : ($product?->ten_san_pham ?? 'Sản phẩm');
                $item->variant_label = $variantLabel;
                $item->image_url = $this->resolveImageUrl($imagePath);
                $item->line_total = (int) round((float) ($item->thanh_tien ?? ((float) ($item->don_gia ?? 0) * (int) ($item->so_luong ?? 0))));

                return $item;
            })
            ->groupBy(fn (object $item): int => (int) $item->don_hang_id);
    }

    /**
     * Lấy đầy đủ chi tiết đơn hàng của khách hàng (chặn tuyệt đối IDOR).
     *
     * @return array<string, mixed>
     */
    public function getOrderDetailForAccount(int $orderId, int $accountId): array
    {
        $order = $this->baseOrderQuery()
            ->where('orders.id', $orderId)
            ->first();

        abort_if($order === null, 404);
        abort_unless($this->ownsOrder($order, $accountId), 403);

        $order = $this->decorateOrder($order);
        $items = $this->loadOrderItemsWithReviews((int) $order->id, $accountId);
        $timeline = $this->loadOrderTimeline($order);

        $hasBreakdownColumns = Schema::hasColumn('don_hangs', 'tien_giam_khuyen_mai')
            && Schema::hasColumn('don_hangs', 'tien_giam_voucher');

        $grossTotal = (int) round((float) ($order->tien_hang ?? 0));
        $promotionDiscount = $hasBreakdownColumns
            ? (int) round((float) ($order->tien_giam_khuyen_mai ?? 0))
            : 0;
        $voucherDiscount = $hasBreakdownColumns
            ? (int) round((float) ($order->tien_giam_voucher ?? 0))
            : (int) round((float) ($order->tien_giam ?? 0));
        $subtotalAfterPromo = max(0, $grossTotal - $promotionDiscount);
        $shippingFee = (int) round((float) ($order->phi_van_chuyen ?? 0));
        $grandTotal = (int) round((float) ($order->tong_tien ?? 0));

        $statusInt = (int) ($order->trang_thai ?? Order::STATUS_PENDING);
        $paymentInt = (int) ($order->trang_thai_thanh_toan ?? Order::PAYMENT_UNPAID);

        return [
            'order' => $order,
            'items' => $items,
            'timeline' => $timeline,
            'pricing' => [
                'gross_total' => $grossTotal,
                'promotion_discount' => $promotionDiscount,
                'subtotal' => $subtotalAfterPromo,
                'voucher_discount' => $voucherDiscount,
                'total_discount' => (int) round((float) ($order->tien_giam ?? ($promotionDiscount + $voucherDiscount))),
                'shipping_fee' => $shippingFee,
                'total' => $grandTotal,
                'has_breakdown' => $hasBreakdownColumns,
            ],
            'canCancel' => $statusInt === Order::STATUS_PENDING,
            'canConfirmReceived' => $statusInt === Order::STATUS_SHIPPING,
            'canReview' => $statusInt === Order::STATUS_COMPLETED,
            'canRetryVnPay' => $statusInt === Order::STATUS_PENDING
                && $paymentInt === Order::PAYMENT_UNPAID
                && $this->isVnPayMethod($order)
                && app(VnPayService::class)->isConfigured(),
            'bankTransferInfo' => ($statusInt !== Order::STATUS_CANCELLED && $paymentInt === Order::PAYMENT_UNPAID && $this->isBankTransferMethod($order))
                ? $this->buildBankTransferInfo($order)
                : null,
        ];
    }

    /**
     * Chủ đơn hủy đơn hàng khi chưa xử lý (STATUS_PENDING), hoàn kho và hoàn voucher nguyên tử.
     */
    public function cancelOrder(int $orderId, int $accountId, ?string $reason = null): object
    {
        return DB::transaction(function () use ($orderId, $accountId, $reason): object {
            $lockedOrder = DB::table('don_hangs')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            abort_if($lockedOrder === null, 404);
            abort_unless($this->ownsOrder($lockedOrder, $accountId), 403);

            if ((int) $lockedOrder->trang_thai !== Order::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể hủy đơn hàng khi đơn đang ở trạng thái chờ xác nhận (chưa xử lý).',
                ]);
            }

            $this->restoreResourcesForCancelledOrder($lockedOrder);

            $orderUpdates = [
                'trang_thai' => Order::STATUS_CANCELLED,
            ];

            if ((int) ($lockedOrder->trang_thai_thanh_toan ?? Order::PAYMENT_UNPAID) === Order::PAYMENT_PAID
                && ! empty($lockedOrder->tai_khoan_id)
                && (int) ($lockedOrder->tong_tien ?? 0) > 0) {
                $refundTx = app(WalletService::class)->refundOrderIfEligible(
                    accountId: (int) $lockedOrder->tai_khoan_id,
                    orderId: (int) $lockedOrder->id,
                    amount: (int) $lockedOrder->tong_tien,
                    orderCode: (string) ($lockedOrder->ma_don_hang ?? '#'.$lockedOrder->id),
                    reason: 'Khách hàng hủy đơn'
                );

                if ($refundTx !== null) {
                    $orderUpdates['trang_thai_thanh_toan'] = Order::PAYMENT_REFUNDED;
                }
            }

            DB::table('don_hangs')
                ->where('id', $lockedOrder->id)
                ->update($orderUpdates);

            $cleanReason = trim((string) $reason);
            $historyNote = $cleanReason !== ''
                ? 'Khách hàng hủy đơn: '.$cleanReason
                : 'Khách hàng hủy đơn hàng.';

            if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $lockedOrder->id,
                    'trang_thai' => Order::STATUS_CANCELLED,
                    'ghi_chu' => mb_substr($historyNote, 0, 255),
                    'nguoi_cap_nhat_id' => $accountId,
                    'ngay_cap_nhat' => now(),
                ]);
            }

            return DB::table('don_hangs')->where('id', $lockedOrder->id)->first();
        });
    }

    /**
     * Hoàn tồn kho biến thể/sản phẩm, lượt sử dụng voucher và đóng intent thanh toán khi hủy đơn (chống hoàn trùng).
     */
    public function restoreResourcesForCancelledOrder(object $lockedOrder): void
    {
        if ((int) ($lockedOrder->trang_thai ?? -1) === Order::STATUS_CANCELLED) {
            return;
        }

        if (Schema::hasTable('chi_tiet_don_hangs')) {
            $items = DB::table('chi_tiet_don_hangs')
                ->where('don_hang_id', $lockedOrder->id)
                ->orderBy('id')
                ->get();

            $hasProductCol = Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');
            $hasVariantCol = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');

            $productIds = $hasProductCol
                ? $items->pluck('san_pham_id')->filter()->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all()
                : [];
            $variantIds = $hasVariantCol
                ? $items->pluck('product_variant_id')->filter()->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all()
                : [];

            if ($productIds !== [] && Schema::hasTable('san_phams')) {
                DB::table('san_phams')
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);
            }

            if ($variantIds !== [] && Schema::hasTable('product_variants')) {
                DB::table('product_variants')
                    ->whereIn('id', $variantIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);
            }

            foreach ($items as $item) {
                $qty = max(0, (int) ($item->so_luong ?? 0));
                if ($qty === 0) {
                    continue;
                }

                $variantId = $hasVariantCol && ! empty($item->product_variant_id)
                    ? (int) $item->product_variant_id
                    : null;
                $productId = $hasProductCol && ! empty($item->san_pham_id)
                    ? (int) $item->san_pham_id
                    : null;

                if ($variantId !== null && Schema::hasTable('product_variants')) {
                    DB::table('product_variants')
                        ->where('id', $variantId)
                        ->increment('stock', $qty);
                }

                if ($productId !== null && Schema::hasTable('san_phams')) {
                    DB::table('san_phams')
                        ->where('id', $productId)
                        ->increment('so_luong_ton', $qty);
                }
            }
        }

        if (! empty($lockedOrder->voucher_id) && Schema::hasTable('vouchers')) {
            $lockedVoucher = DB::table('vouchers')
                ->where('id', $lockedOrder->voucher_id)
                ->lockForUpdate()
                ->first();

            if ($lockedVoucher !== null && (int) ($lockedVoucher->da_su_dung ?? 0) > 0) {
                DB::table('vouchers')
                    ->where('id', $lockedVoucher->id)
                    ->where('da_su_dung', '>', 0)
                    ->decrement('da_su_dung', 1);
            }
        }

        if (Schema::hasTable('sepay_payment_intents') && ! empty($lockedOrder->ma_don_hang)) {
            DB::table('sepay_payment_intents')
                ->where('order_code', $lockedOrder->ma_don_hang)
                ->where('status', 'pending')
                ->update(['status' => 'expired', 'updated_at' => now()]);
        }
    }

    /**
     * Chủ đơn xác nhận đã nhận hàng khi đơn đang giao (STATUS_SHIPPING -> STATUS_COMPLETED).
     */
    public function confirmReceived(int $orderId, int $accountId): object
    {
        return DB::transaction(function () use ($orderId, $accountId): object {
            $lockedOrder = DB::table('don_hangs')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            abort_if($lockedOrder === null, 404);
            abort_unless($this->ownsOrder($lockedOrder, $accountId), 403);

            if ((int) $lockedOrder->trang_thai !== Order::STATUS_SHIPPING) {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể xác nhận đã nhận hàng khi đơn hàng đang được giao.',
                ]);
            }

            if (! $this->shouldMarkPaidOnCompletion($lockedOrder)
                && (int) ($lockedOrder->trang_thai_thanh_toan ?? Order::PAYMENT_UNPAID) !== Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng thanh toán online chưa được thanh toán, không thể xác nhận hoàn thành.',
                ]);
            }

            $now = now();
            $updates = [
                'trang_thai' => Order::STATUS_COMPLETED,
            ];

            if (Schema::hasColumn('don_hangs', 'ngay_hoan_thanh')) {
                $updates['ngay_hoan_thanh'] = $now;
            }

            if ($this->shouldMarkPaidOnCompletion($lockedOrder) && (int) ($lockedOrder->trang_thai_thanh_toan ?? Order::PAYMENT_UNPAID) !== Order::PAYMENT_PAID) {
                $updates['trang_thai_thanh_toan'] = Order::PAYMENT_PAID;

                if (Schema::hasColumn('don_hangs', 'ngay_thanh_toan') && empty($lockedOrder->ngay_thanh_toan)) {
                    $updates['ngay_thanh_toan'] = $now;
                }
            }

            DB::table('don_hangs')
                ->where('id', $lockedOrder->id)
                ->update($updates);

            if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $lockedOrder->id,
                    'trang_thai' => Order::STATUS_COMPLETED,
                    'ghi_chu' => 'Khách hàng xác nhận đã nhận được hàng.',
                    'nguoi_cap_nhat_id' => $accountId,
                    'ngay_cap_nhat' => $now,
                ]);
            }

            $this->awardLoyaltyPoints($lockedOrder, $accountId);
            \App\Models\Product::syncSoldCountsForOrder((int) $lockedOrder->id);

            return DB::table('don_hangs')->where('id', $lockedOrder->id)->first();
        });
    }

    /**
     * Gửi đánh giá sản phẩm cho đơn hàng đã hoàn thành (chống đánh giá trùng & sản phẩm ngoài đơn).
     *
     * @param  array{chi_tiet_don_hang_id?: int|null, san_pham_id?: int|null, so_sao: int, noi_dung: string}  $payload
     */
    public function submitReview(int $orderId, int $accountId, array $payload): Review
    {
        return DB::transaction(function () use ($orderId, $accountId, $payload): Review {
            $lockedOrder = DB::table('don_hangs')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            abort_if($lockedOrder === null, 404);
            abort_unless($this->ownsOrder($lockedOrder, $accountId), 403);

            if ((int) $lockedOrder->trang_thai !== Order::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể đánh giá sản phẩm khi đơn hàng đã hoàn thành.',
                ]);
            }

            $orderItems = DB::table('chi_tiet_don_hangs')
                ->where('don_hang_id', $lockedOrder->id)
                ->orderBy('id')
                ->get();

            $requestedItemId = isset($payload['chi_tiet_don_hang_id']) && $payload['chi_tiet_don_hang_id'] !== null
                ? (int) $payload['chi_tiet_don_hang_id']
                : null;
            $requestedProductId = isset($payload['san_pham_id']) && $payload['san_pham_id'] !== null
                ? (int) $payload['san_pham_id']
                : null;

            $matchedItem = null;

            if ($requestedItemId !== null && $requestedItemId > 0) {
                $matchedItem = $orderItems->first(fn (object $item): bool => (int) $item->id === $requestedItemId);

                if ($matchedItem === null) {
                    throw ValidationException::withMessages([
                        'san_pham_id' => 'Sản phẩm không thuộc đơn hàng này.',
                    ]);
                }

                if ($requestedProductId !== null && $requestedProductId > 0 && (int) ($matchedItem->san_pham_id ?? 0) !== $requestedProductId) {
                    throw ValidationException::withMessages([
                        'san_pham_id' => 'Thông tin sản phẩm không khớp với đơn hàng.',
                    ]);
                }
            } elseif ($requestedProductId !== null && $requestedProductId > 0) {
                $matchedItem = $orderItems->first(fn (object $item): bool => (int) ($item->san_pham_id ?? 0) === $requestedProductId);

                if ($matchedItem === null) {
                    throw ValidationException::withMessages([
                        'san_pham_id' => 'Sản phẩm không thuộc đơn hàng này.',
                    ]);
                }
            } else {
                throw ValidationException::withMessages([
                    'san_pham_id' => 'Vui lòng chọn sản phẩm trong đơn hàng để đánh giá.',
                ]);
            }

            $productId = (int) ($matchedItem->san_pham_id ?? 0);
            if ($productId <= 0 || ! DB::table('san_phams')->where('id', $productId)->exists()) {
                throw ValidationException::withMessages([
                    'san_pham_id' => 'Sản phẩm này không còn tồn tại để đánh giá.',
                ]);
            }

            $orderItemIds = $orderItems->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $alreadyReviewed = Review::query()
                ->where(function ($query) use ($matchedItem, $accountId, $productId, $orderItemIds): void {
                    $query->where('chi_tiet_don_hang_id', (int) $matchedItem->id)
                        ->orWhere(function ($subQuery) use ($accountId, $productId, $orderItemIds): void {
                            $subQuery->where('tai_khoan_id', $accountId)
                                ->where('san_pham_id', $productId)
                                ->whereIn('chi_tiet_don_hang_id', $orderItemIds);
                        });
                })
                ->exists();

            if ($alreadyReviewed) {
                throw ValidationException::withMessages([
                    'review' => 'Bạn đã đánh giá sản phẩm này trong đơn hàng này rồi.',
                ]);
            }

            $comment = trim((string) $payload['noi_dung']);
            if ($comment === '') {
                throw ValidationException::withMessages([
                    'noi_dung' => 'Vui lòng nhập nội dung nhận xét cho sản phẩm.',
                ]);
            }

            $variantLabel = null;
            if (! empty($matchedItem->product_variant_id) && Schema::hasTable('product_variants')) {
                $variantRow = DB::table('product_variants')->where('id', $matchedItem->product_variant_id)->first();
                if ($variantRow !== null) {
                    $resolved = $this->resolveVariantLabel($variantRow);
                    $variantLabel = $resolved !== '' ? $resolved : null;
                }
            }
            if (! $variantLabel) {
                [, $parsedVariant] = $this->splitSnapshotNameAndVariant((string) ($matchedItem->ten_san_pham ?? ''), null);
                $variantLabel = $parsedVariant ?: null;
            }

            $reviewAttributes = [
                'san_pham_id' => $productId,
                'tai_khoan_id' => $accountId,
                'chi_tiet_don_hang_id' => (int) $matchedItem->id,
                'so_sao' => (int) $payload['so_sao'],
                'noi_dung' => $comment,
                'ngay_dang' => now(),
                'trang_thai' => Review::STATUS_VISIBLE,
            ];

            if (Schema::hasColumn('danh_gias', 'phan_loai')) {
                $reviewAttributes['phan_loai'] = $variantLabel;
            }
            if (Schema::hasColumn('danh_gias', 'hinh_anh') && ! empty($payload['image_paths'])) {
                $reviewAttributes['hinh_anh'] = array_values((array) $payload['image_paths']);
            }

            return Review::query()->create($reviewAttributes);
        });
    }

    public function ownsOrder(object $order, int $accountId): bool
    {
        return $accountId > 0
            && $order->tai_khoan_id !== null
            && (int) $order->tai_khoan_id === $accountId;
    }

    private function baseOrderQuery()
    {
        $query = DB::table('don_hangs as orders')->select(['orders.*']);

        if (Schema::hasTable('phuong_thuc_thanh_toans')) {
            $hasMethodCode = Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc');

            $query->leftJoin(
                'phuong_thuc_thanh_toans as payment_methods',
                'payment_methods.id',
                '=',
                'orders.phuong_thuc_thanh_toan_id'
            )->addSelect([
                'payment_methods.ten_phuong_thuc as payment_method_name',
                $hasMethodCode
                    ? 'payment_methods.ma_phuong_thuc as payment_method_code'
                    : DB::raw('NULL as payment_method_code'),
            ]);
        } else {
            $query->addSelect([
                DB::raw('NULL as payment_method_name'),
                DB::raw('NULL as payment_method_code'),
            ]);
        }

        if (Schema::hasTable('vouchers') && Schema::hasColumn('don_hangs', 'voucher_id')) {
            $query->leftJoin('vouchers', 'vouchers.id', '=', 'orders.voucher_id')
                ->addSelect(['vouchers.ma_voucher as voucher_code']);
        } else {
            $query->addSelect([DB::raw('NULL as voucher_code')]);
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function countOrdersByTab(int $accountId): array
    {
        $rawCounts = DB::table('don_hangs')
            ->where('tai_khoan_id', $accountId)
            ->select('trang_thai')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('trang_thai')
            ->pluck('aggregate', 'trang_thai')
            ->map(fn ($count): int => (int) $count);

        $total = (int) $rawCounts->sum();

        return [
            'all' => $total,
            'pending' => (int) ($rawCounts->get(Order::STATUS_PENDING, 0) + $rawCounts->get(Order::STATUS_PROCESSING, 0)),
            'shipping' => (int) $rawCounts->get(Order::STATUS_SHIPPING, 0),
            'completed' => (int) $rawCounts->get(Order::STATUS_COMPLETED, 0),
            'cancelled' => (int) $rawCounts->get(Order::STATUS_CANCELLED, 0),
            'returns' => (int) ($rawCounts->get(Order::STATUS_PARTIAL_RETURN, 0) + $rawCounts->get(Order::STATUS_RETURNED, 0)),
        ];
    }

    private function decorateOrder(object $order): object
    {
        $status = (int) ($order->trang_thai ?? Order::STATUS_PENDING);
        $paymentStatus = $order->trang_thai_thanh_toan === null ? null : (int) $order->trang_thai_thanh_toan;

        $order->status_label = Order::statuses()[$status] ?? 'Không xác định';
        $order->status_badge = Order::statusBadges()[$status] ?? 'secondary';
        $order->payment_status_label = Order::paymentStatusLabel($paymentStatus);
        $order->payment_status_badge = Order::paymentStatusBadge($paymentStatus);

        return $order;
    }

    /**
     * @return Collection<int, object>
     */
    private function loadOrderItemsWithReviews(int $orderId, int $accountId): Collection
    {
        if (! Schema::hasTable('chi_tiet_don_hangs')) {
            return collect();
        }

        $items = DB::table('chi_tiet_don_hangs')
            ->where('don_hang_id', $orderId)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $hasProductCol = Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');
        $hasVariantCol = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');

        $productIds = $hasProductCol
            ? $items->pluck('san_pham_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()
            : collect();
        $variantIds = $hasVariantCol
            ? $items->pluck('product_variant_id')->filter()->map(fn ($id): int => (int) $id)->unique()->values()
            : collect();

        $products = ($productIds->isNotEmpty() && Schema::hasTable('san_phams'))
            ? DB::table('san_phams')->whereIn('id', $productIds)->get()->keyBy('id')
            : collect();

        $galleryFallbacks = collect();
        if ($productIds->isNotEmpty() && Schema::hasTable('hinh_anh_san_phams')) {
            $galleryFallbacks = DB::table('hinh_anh_san_phams')
                ->whereIn('san_pham_id', $productIds)
                ->orderBy('thu_tu')
                ->orderBy('id')
                ->get()
                ->groupBy('san_pham_id')
                ->map(fn (Collection $rows): ?string => $rows->first()?->link_hinh_anh);
        }

        $variants = ($variantIds->isNotEmpty() && Schema::hasTable('product_variants'))
            ? DB::table('product_variants')->whereIn('id', $variantIds)->get()->keyBy('id')
            : collect();

        $reviewsByItemId = collect();
        $reviewsByProductId = collect();
        if (Schema::hasTable('danh_gias')) {
            $itemIds = $items->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $reviews = DB::table('danh_gias')
                ->where('tai_khoan_id', $accountId)
                ->whereIn('chi_tiet_don_hang_id', $itemIds)
                ->orderByDesc('id')
                ->get();

            $reviewsByItemId = $reviews->keyBy(fn (object $row): int => (int) $row->chi_tiet_don_hang_id);
            $reviewsByProductId = $reviews
                ->filter(fn (object $row): bool => ! empty($row->san_pham_id))
                ->keyBy(fn (object $row): int => (int) $row->san_pham_id);
        }

        return $items->map(function (object $item) use (
            $hasProductCol,
            $hasVariantCol,
            $products,
            $galleryFallbacks,
            $variants,
            $reviewsByItemId,
            $reviewsByProductId
        ): object {
            $productId = $hasProductCol && ! empty($item->san_pham_id) ? (int) $item->san_pham_id : null;
            $variantId = $hasVariantCol && ! empty($item->product_variant_id) ? (int) $item->product_variant_id : null;

            $product = $productId ? $products->get($productId) : null;
            $variant = $variantId ? $variants->get($variantId) : null;

            [$parsedName, $parsedVariant] = $this->splitSnapshotNameAndVariant(
                (string) ($item->ten_san_pham ?? ''),
                $product?->ten_san_pham
            );

            $variantLabel = $this->resolveVariantLabel($variant) ?: $parsedVariant;
            $imagePath = $product?->hinh_anh ?: ($productId ? $galleryFallbacks->get($productId) : null);

            $item->product_id = $productId;
            $item->product_exists = $product !== null;
            $item->product_is_active = $product !== null && (bool) ($product->trang_thai ?? true);
            $item->display_name = $parsedName !== '' ? $parsedName : ($product?->ten_san_pham ?? 'Sản phẩm');
            $item->variant_label = $variantLabel;
            $item->image_url = $this->resolveImageUrl($imagePath);
            $item->line_total = (int) round((float) ($item->thanh_tien ?? ((float) ($item->don_gia ?? 0) * (int) ($item->so_luong ?? 0))));

            $review = $reviewsByItemId->get((int) $item->id)
                ?? ($productId ? $reviewsByProductId->get($productId) : null);

            if ($review !== null) {
                $review->variant_label = trim((string) ($review->phan_loai ?? '')) !== ''
                    ? trim((string) $review->phan_loai)
                    : $variantLabel;

                $reviewImages = [];
                if (! empty($review->hinh_anh)) {
                    $decodedImages = is_array($review->hinh_anh)
                        ? $review->hinh_anh
                        : json_decode((string) $review->hinh_anh, true);
                    if (is_array($decodedImages)) {
                        foreach ($decodedImages as $imgPath) {
                            if (is_string($imgPath) && trim($imgPath) !== '') {
                                $reviewImages[] = Str::startsWith($imgPath, ['http://', 'https://'])
                                    ? $imgPath
                                    : Storage::disk('public')->url($imgPath);
                            }
                        }
                    }
                }
                $review->review_images = $reviewImages;
            }

            $item->review = $review;
            $item->is_reviewed = $review !== null;

            return $item;
        });
    }

    /**
     * @return Collection<int, object>
     */
    private function loadOrderTimeline(object $order): Collection
    {
        $statuses = Order::statuses();
        $badges = Order::statusBadges();

        $entries = Schema::hasTable('lich_su_trang_thai_don_hangs')
            ? DB::table('lich_su_trang_thai_don_hangs')
                ->where('don_hang_id', $order->id)
                ->orderByDesc('ngay_cap_nhat')
                ->orderByDesc('id')
                ->get()
                ->map(function (object $entry) use ($statuses, $badges): object {
                    $st = (int) ($entry->trang_thai ?? Order::STATUS_PENDING);
                    $entry->status_label = $statuses[$st] ?? 'Cập nhật đơn hàng';
                    $entry->status_badge = $badges[$st] ?? 'secondary';

                    return $entry;
                })
            : collect();

        $hasInitialEntry = $entries->contains(function (object $entry): bool {
            return (int) ($entry->trang_thai ?? -1) === Order::STATUS_PENDING
                && ! Str::contains((string) ($entry->ghi_chu ?? ''), 'VNPay');
        });

        if (! $hasInitialEntry && ! empty($order->ngay_dat)) {
            $entries->push((object) [
                'id' => 0,
                'don_hang_id' => $order->id,
                'trang_thai' => Order::STATUS_PENDING,
                'status_label' => $statuses[Order::STATUS_PENDING] ?? 'Chờ xác nhận',
                'status_badge' => $badges[Order::STATUS_PENDING] ?? 'warning',
                'ghi_chu' => 'Đơn hàng đã được đặt thành công.',
                'ngay_cap_nhat' => $order->ngay_dat,
            ]);
        }

        return $entries->values();
    }

    private function shouldMarkPaidOnCompletion(object $order): bool
    {
        if (empty($order->phuong_thuc_thanh_toan_id) || ! Schema::hasTable('phuong_thuc_thanh_toans')) {
            return true;
        }

        $method = DB::table('phuong_thuc_thanh_toans')
            ->where('id', $order->phuong_thuc_thanh_toan_id)
            ->first();

        if ($method === null) {
            return true;
        }

        $code = Str::upper(trim((string) ($method->ma_phuong_thuc ?? '')));
        $name = Str::lower((string) ($method->ten_phuong_thuc ?? ''));

        return $code === 'COD' || Str::contains($name, ['cod', 'khi nhận hàng']);
    }

    private function isVnPayMethod(object $order): bool
    {
        $code = Str::upper(trim((string) ($order->payment_method_code ?? '')));
        $name = Str::lower((string) ($order->payment_method_name ?? ''));

        return $code === 'VNPAY' || Str::contains($name, 'vnpay');
    }

    private function isBankTransferMethod(object $order): bool
    {
        $code = Str::upper(trim((string) ($order->payment_method_code ?? '')));
        $name = Str::lower((string) ($order->payment_method_name ?? ''));

        return $code === 'BANK_TRANSFER' || Str::contains($name, ['chuyển khoản', 'ngân hàng', 'bank transfer']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildBankTransferInfo(object $order): ?array
    {
        $bank = config('aovu_payment.bank_transfer', []);
        if (! is_array($bank) || empty($bank['bank_bin']) || empty($bank['account_number'])) {
            return null;
        }

        $amount = (int) round((float) ($order->tong_tien ?? 0));
        $transferContent = 'AOVU '.$order->ma_don_hang;
        $qrUrl = 'https://img.vietqr.io/image/'
            .rawurlencode((string) $bank['bank_bin'])
            .'-'
            .rawurlencode((string) $bank['account_number'])
            .'-'
            .rawurlencode((string) ($bank['qr_template'] ?? 'compact2'))
            .'.svg?'
            .http_build_query([
                'amount' => $amount,
                'addInfo' => $transferContent,
                'accountName' => (string) ($bank['account_name'] ?? ''),
            ], '', '&', PHP_QUERY_RFC3986);

        return [
            'bank_name' => (string) ($bank['bank_name'] ?? ''),
            'account_number' => (string) $bank['account_number'],
            'account_name' => (string) ($bank['account_name'] ?? ''),
            'transfer_content' => $transferContent,
            'amount' => $amount,
            'qr_url' => $qrUrl,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitSnapshotNameAndVariant(string $snapshotName, ?string $canonicalProductName): array
    {
        $trimmed = trim($snapshotName);
        if ($trimmed === '') {
            return [trim((string) $canonicalProductName), ''];
        }

        if ($canonicalProductName !== null && $canonicalProductName !== '' && Str::startsWith($trimmed, $canonicalProductName.' (')) {
            $suffix = trim(mb_substr($trimmed, mb_strlen($canonicalProductName)));
            if (Str::startsWith($suffix, '(') && Str::endsWith($suffix, ')')) {
                return [$canonicalProductName, trim(mb_substr($suffix, 1, mb_strlen($suffix) - 2))];
            }
        }

        if (preg_match('/^(.*)\s+\(([^()]+)\)$/u', $trimmed, $matches) === 1) {
            return [trim($matches[1]), trim($matches[2])];
        }

        return [$trimmed, ''];
    }

    private function resolveVariantLabel(?object $variant): string
    {
        if ($variant === null) {
            return '';
        }

        $attributes = [];
        if (! empty($variant->attribute_values)) {
            $decoded = is_array($variant->attribute_values)
                ? $variant->attribute_values
                : json_decode((string) $variant->attribute_values, true);

            if (is_array($decoded)) {
                $attributes = $decoded;
            }
        }

        if ($attributes === []) {
            if (! empty($variant->color)) {
                $attributes['Màu sắc'] = $variant->color;
            }
            if (! empty($variant->size)) {
                $attributes['Kích thước'] = $variant->size;
            }
            if ($attributes === [] && ! empty($variant->sku)) {
                $attributes['SKU'] = $variant->sku;
            }
        }

        return collect($attributes)
            ->filter(fn ($value): bool => $value !== null && trim((string) $value) !== '')
            ->map(fn ($value, $name): string => $name.': '.$value)
            ->implode(' / ');
    }

    private function resolveImageUrl(?string $imagePath): ?string
    {
        if ($imagePath === null || trim($imagePath) === '') {
            return null;
        }

        return Str::startsWith($imagePath, ['http://', 'https://'])
            ? $imagePath
            : Storage::disk('public')->url($imagePath);
    }

    /**
     * Cộng điểm thưởng cho tài khoản khi đơn hàng hoàn thành (1 điểm / 10.000₫, tối đa 1 lần/đơn).
     */
    public function awardLoyaltyPoints(object $order, int $accountId): void
    {
        if (! Schema::hasTable('doi_diem_lich_sus') || ! Schema::hasColumn('tai_khoans', 'diem_tich_luy')) {
            return;
        }

        $vndPerPoint = max(1, SettingService::int('loyalty_vnd_per_point', 10000, 1));
        $points = (int) floor(((float) ($order->tong_tien ?? 0)) / $vndPerPoint);
        if ($points <= 0) {
            return;
        }

        $alreadyAwarded = DB::table('doi_diem_lich_sus')
            ->where('tai_khoan_id', $accountId)
            ->where('don_hang_id', $order->id)
            ->where('loai', 'earn')
            ->exists();

        if ($alreadyAwarded) {
            return;
        }

        DB::table('tai_khoans')->where('id', $accountId)->increment('diem_tich_luy', $points);
        $pointsAfter = (int) DB::table('tai_khoans')->where('id', $accountId)->value('diem_tich_luy');

        $historyData = [
            'tai_khoan_id' => $accountId,
            'diem_thay_doi' => $points,
            'diem_sau_giao_dich' => $pointsAfter,
            'loai' => 'earn',
            'mo_ta' => 'Tích điểm từ đơn hàng '.$order->ma_don_hang,
            'don_hang_id' => $order->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (! Schema::hasColumn('doi_diem_lich_sus', 'diem_sau_giao_dich')) {
            unset($historyData['diem_sau_giao_dich']);
        }
        DB::table('doi_diem_lich_sus')->insert($historyData);
    }
}
