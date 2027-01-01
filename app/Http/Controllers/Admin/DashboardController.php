<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], [
            'start_date.required_with' => 'Vui lòng chọn ngày bắt đầu.',
            'start_date.date_format' => 'Ngày bắt đầu không đúng định dạng.',
            'end_date.required_with' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.date_format' => 'Ngày kết thúc không đúng định dạng.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
        ]);
        if ($validator->fails()) {
            return redirect()->route('admin.dashboard')
                ->withErrors($validator)
                ->withInput($request->query());
        }
        $validated = $validator->validated();
        $hasCustomRange = isset($validated['start_date'], $validated['end_date']);
        $period = $request->query('period', '7d');
        if ($hasCustomRange) {
            $period = 'custom';
        } elseif (! in_array($period, ['7d', '30d', '12m'], true)) {
            $period = '7d';
        }

        $today = now()->startOfDay();
        $start = $hasCustomRange
            ? Carbon::createFromFormat('!Y-m-d', $validated['start_date'])
            : match ($period) {
                '30d' => $today->copy()->subDays(29),
                '12m' => $today->copy()->startOfMonth()->subMonths(11),
                default => $today->copy()->subDays(6),
            };
        $periodEnd = $hasCustomRange
            ? Carbon::createFromFormat('!Y-m-d', $validated['end_date'])->endOfDay()
            : $today->copy()->endOfDay();
        $ordersAvailable = Schema::hasTable('don_hangs');
        $accountsAvailable = Schema::hasTable('tai_khoans');
        $orderItemsAvailable = Schema::hasTable('chi_tiet_don_hangs');
        $productsAvailable = Schema::hasTable('san_phams');
        $periodOrders = fn (): Builder => DB::table('don_hangs')->whereBetween('ngay_dat', [$start, $periodEnd]);
        $eligibleRevenueFilter = function (Builder $query): void {
            $query->whereIn('trang_thai_thanh_toan', [
                Order::PAYMENT_PAID,
                Order::PAYMENT_PARTIALLY_REFUNDED,
            ])->where(function (Builder $statusQuery): void {
                $statusQuery->whereNull('trang_thai')
                    ->orWhereNotIn('trang_thai', [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_RETURNED,
                    ]);
            });
        };

        $computeRefundsByOrder = function (array $orderIds): array {
            if (
                $orderIds === []
                || ! Schema::hasTable('support_return_workflows')
                || ! Schema::hasTable('yeu_cau_doi_tras')
            ) {
                return [];
            }

            return DB::table('support_return_workflows as workflow')
                ->join('yeu_cau_doi_tras as returns', 'returns.id', '=', 'workflow.return_request_id')
                ->whereIn('returns.don_hang_id', $orderIds)
                ->where('returns.loai_yeu_cau', ReturnRequest::TYPE_RETURN)
                ->whereNotNull('workflow.refunded_at')
                ->groupBy('returns.don_hang_id')
                ->selectRaw('returns.don_hang_id, SUM(COALESCE(workflow.refund_amount, 0)) as refunded_sum')
                ->pluck('refunded_sum', 'returns.don_hang_id')
                ->map(fn ($amount): float => max(0.0, (float) $amount))
                ->all();
        };

        $todayRevenue = 0.0;
        if ($ordersAvailable) {
            $todayOrders = DB::table('don_hangs')
                ->whereDate('ngay_dat', $today)
                ->tap($eligibleRevenueFilter)
                ->get(['id', 'tong_tien']);
            $todayRefunds = $computeRefundsByOrder($todayOrders->pluck('id')->map(fn ($id): int => (int) $id)->all());
            foreach ($todayOrders as $order) {
                $gross = max(0.0, (float) ($order->tong_tien ?? 0));
                $refund = min($gross, (float) ($todayRefunds[(int) $order->id] ?? 0));
                $todayRevenue += max(0.0, $gross - $refund);
            }
        }
        $ordersToday = $ordersAvailable
            ? DB::table('don_hangs')->whereDate('ngay_dat', $today)->count()
            : 0;

        $revenueTotal = 0.0;
        $refundedTotal = 0.0;
        $revenueByBucket = [];
        if ($ordersAvailable) {
            $eligibleOrders = $periodOrders()
                ->tap($eligibleRevenueFilter)
                ->get(['id', 'ngay_dat', 'tong_tien']);
            $periodRefunds = $computeRefundsByOrder(
                $eligibleOrders->pluck('id')->map(fn ($id): int => (int) $id)->all()
            );

            foreach ($eligibleOrders as $order) {
                $gross = max(0.0, (float) ($order->tong_tien ?? 0));
                $refund = min($gross, (float) ($periodRefunds[(int) $order->id] ?? 0));
                $net = max(0.0, $gross - $refund);

                $revenueTotal += $gross;
                $refundedTotal += $refund;

                $bucket = $period === '12m'
                    ? Carbon::parse($order->ngay_dat)->format('Y-m')
                    : Carbon::parse($order->ngay_dat)->toDateString();
                $revenueByBucket[$bucket] = ($revenueByBucket[$bucket] ?? 0.0) + $net;
            }
        }
        $netRevenue = max(0.0, $revenueTotal - $refundedTotal);
        $ordersInPeriod = $ordersAvailable ? $periodOrders()->count() : 0;
        $pendingOrders = $ordersAvailable
            ? DB::table('don_hangs')->where('trang_thai', Order::STATUS_PENDING)->count()
            : 0;

        $customersInPeriod = $ordersAvailable && Schema::hasColumn('don_hangs', 'tai_khoan_id')
            ? $periodOrders()
                ->whereNotNull('tai_khoan_id')
                ->where(fn (Builder $query) => $query->whereNull('trang_thai')->orWhere('trang_thai', '!=', Order::STATUS_CANCELLED))
                ->distinct()
                ->count('tai_khoan_id')
            : 0;
        $newCustomersQuery = $accountsAvailable
            ? DB::table('tai_khoans')->whereBetween('ngay_tao', [$start, $periodEnd])
            : null;
        $newCustomers = $newCustomersQuery?->count() ?? 0;
        $newCustomerList = $newCustomersQuery
            ? (clone $newCustomersQuery)->select(['id', 'ho_ten', 'email', 'ngay_tao'])->orderByDesc('ngay_tao')->limit(5)->get()
            : collect();

        $chartLabels = [];
        $chartValues = [];
        $cursor = $start->copy();
        $chartEnd = $periodEnd->copy()->startOfDay();
        $bucketCount = $period === '12m' ? 12 : (int) $start->diffInDays($chartEnd) + 1;
        for ($index = 0; $index < $bucketCount; $index++) {
            $bucket = $period === '12m' ? $cursor->copy()->startOfMonth() : $cursor->copy();
            $key = $period === '12m' ? $bucket->format('Y-m') : $bucket->toDateString();
            $chartLabels[] = $period === '12m' ? $bucket->format('m/Y') : $bucket->format('d/m');
            $chartValues[] = $revenueByBucket[$key] ?? 0;

            if ($period === '12m') {
                $cursor->addMonth();
            } else {
                $cursor->addDay();
            }
        }

        $statusCounts = [];
        if ($ordersAvailable) {
            foreach (Order::statuses() as $status => $label) {
                $statusCounts[] = [
                    'status' => $status,
                    'label' => $label,
                    'badge' => Order::statusBadges()[$status] ?? 'secondary',
                    'count' => $periodOrders()->where('trang_thai', $status)->count(),
                ];
            }
        }

        $latestOrders = $ordersAvailable
            ? (clone $periodOrders())
                ->select(['ma_don_hang', 'ten_nguoi_nhan', 'ngay_dat', 'tong_tien', 'trang_thai'])
                ->orderByDesc('ngay_dat')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();
        $pendingOrderList = $ordersAvailable
            ? DB::table('don_hangs')
                ->select(['id', 'ma_don_hang', 'ten_nguoi_nhan', 'ngay_dat', 'tong_tien'])
                ->where('trang_thai', Order::STATUS_PENDING)
                ->orderBy('ngay_dat')
                ->limit(5)
                ->get()
            : collect();

        $soldOrderFilter = function (Builder $query): void {
            $query->where(function (Builder $paidOrDone): void {
                $paidOrDone->whereIn('orders.trang_thai_thanh_toan', [
                    Order::PAYMENT_PAID,
                    Order::PAYMENT_PARTIALLY_REFUNDED,
                ])->orWhereIn('orders.trang_thai', [
                    Order::STATUS_COMPLETED,
                    Order::STATUS_PARTIAL_RETURN,
                ]);
            })->where(function (Builder $notCancelledOrReturned): void {
                $notCancelledOrReturned->whereNull('orders.trang_thai')
                    ->orWhereNotIn('orders.trang_thai', [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_RETURNED,
                    ]);
            });
        };

        $approvedReturnStatuses = [
            ReturnRequest::STATUS_APPROVED,
            ReturnRequest::STATUS_AWAITING_RETURN,
            ReturnRequest::STATUS_RETURN_RECEIVED,
            ReturnRequest::STATUS_INSPECTED,
            ReturnRequest::STATUS_REFUNDED,
            ReturnRequest::STATUS_COMPLETED,
        ];

        $grossProductsSold = $orderItemsAvailable && $ordersAvailable
            ? (int) DB::table('chi_tiet_don_hangs as items')
                ->join('don_hangs as orders', 'orders.id', '=', 'items.don_hang_id')
                ->whereBetween('orders.ngay_dat', [$start, $periodEnd])
                ->tap($soldOrderFilter)
                ->sum('items.so_luong')
            : 0;

        $returnedProductsInPeriod = ($orderItemsAvailable && $ordersAvailable && Schema::hasTable('yeu_cau_doi_tras'))
            ? (int) DB::table('yeu_cau_doi_tras as returns')
                ->join('don_hangs as orders', 'orders.id', '=', 'returns.don_hang_id')
                ->whereBetween('orders.ngay_dat', [$start, $periodEnd])
                ->where('returns.loai_yeu_cau', ReturnRequest::TYPE_RETURN)
                ->whereIn('returns.trang_thai', $approvedReturnStatuses)
                ->tap($soldOrderFilter)
                ->sum('returns.so_luong')
            : 0;

        $productsSold = max(0, $grossProductsSold - $returnedProductsInPeriod);

        $topSellers = collect();
        $slowProducts = collect();
        $orderLinesHaveProduct = $orderItemsAvailable && Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');
        if ($orderLinesHaveProduct && $ordersAvailable && $productsAvailable) {
            $grossSalesByProduct = DB::table('chi_tiet_don_hangs as items')
                ->join('don_hangs as orders', 'orders.id', '=', 'items.don_hang_id')
                ->whereNotNull('items.san_pham_id')
                ->whereBetween('orders.ngay_dat', [$start, $periodEnd])
                ->tap($soldOrderFilter)
                ->groupBy('items.san_pham_id')
                ->selectRaw('items.san_pham_id, SUM(COALESCE(items.so_luong, 0)) as gross_sold')
                ->pluck('gross_sold', 'items.san_pham_id')
                ->map(fn ($qty): int => max(0, (int) $qty))
                ->all();

            $returnedByProduct = Schema::hasTable('yeu_cau_doi_tras')
                ? DB::table('yeu_cau_doi_tras as returns')
                    ->join('chi_tiet_don_hangs as items', 'items.id', '=', 'returns.chi_tiet_don_hang_id')
                    ->join('don_hangs as orders', 'orders.id', '=', 'returns.don_hang_id')
                    ->whereNotNull('items.san_pham_id')
                    ->whereBetween('orders.ngay_dat', [$start, $periodEnd])
                    ->where('returns.loai_yeu_cau', ReturnRequest::TYPE_RETURN)
                    ->whereIn('returns.trang_thai', $approvedReturnStatuses)
                    ->tap($soldOrderFilter)
                    ->groupBy('items.san_pham_id')
                    ->selectRaw('items.san_pham_id, SUM(COALESCE(returns.so_luong, 0)) as returned_qty')
                    ->pluck('returned_qty', 'items.san_pham_id')
                    ->map(fn ($qty): int => max(0, (int) $qty))
                    ->all()
                : [];

            $netSoldByProduct = [];
            foreach ($grossSalesByProduct as $productId => $grossQty) {
                $netSold = max(0, $grossQty - ($returnedByProduct[$productId] ?? 0));
                if ($netSold > 0) {
                    $netSoldByProduct[$productId] = $netSold;
                }
            }

            if ($netSoldByProduct !== []) {
                arsort($netSoldByProduct);
                $topIds = array_slice(array_keys($netSoldByProduct), 0, 5);
                $topProducts = DB::table('san_phams')
                    ->whereIn('id', $topIds)
                    ->get([
                        'id',
                        'ten_san_pham',
                        'hinh_anh',
                        'gia_san_pham',
                        'gia_khuyen_mai',
                        'so_luong_ton as stock',
                    ])
                    ->keyBy('id');

                $topSellers = collect($topIds)
                    ->map(function (int $productId) use ($topProducts, $netSoldByProduct): ?object {
                        $product = $topProducts->get($productId);
                        if ($product === null) {
                            return null;
                        }
                        $product->quantity_sold = $netSoldByProduct[$productId];

                        return $product;
                    })
                    ->filter()
                    ->values();
            }

            $allProducts = DB::table('san_phams')
                ->orderBy('ten_san_pham')
                ->get(['id', 'ten_san_pham']);

            $slowProducts = $allProducts
                ->map(function (object $product) use ($netSoldByProduct): object {
                    $product->quantity_sold = $netSoldByProduct[(int) $product->id] ?? 0;

                    return $product;
                })
                ->sort(function (object $a, object $b): int {
                    return ($a->quantity_sold <=> $b->quantity_sold)
                        ?: strcmp((string) $a->ten_san_pham, (string) $b->ten_san_pham);
                })
                ->take(5)
                ->values();
        }

        $productCount = $productsAvailable
            ? DB::table('san_phams')->where('trang_thai', true)->count()
            : 0;

        $categoryRevenue = collect();
        if (
            $orderLinesHaveProduct
            && $ordersAvailable
            && $productsAvailable
            && Schema::hasTable('danh_mucs')
            && Schema::hasColumn('chi_tiet_don_hangs', 'don_gia')
        ) {
            $categoryRevenueExpression = Schema::hasColumn('chi_tiet_don_hangs', 'thanh_tien')
                ? 'COALESCE(items.thanh_tien, COALESCE(items.so_luong, 0) * COALESCE(items.don_gia, 0))'
                : 'COALESCE(items.so_luong, 0) * COALESCE(items.don_gia, 0)';
            $categoryRevenue = DB::table('chi_tiet_don_hangs as items')
                ->join('don_hangs as orders', 'orders.id', '=', 'items.don_hang_id')
                ->join('san_phams as products', 'products.id', '=', 'items.san_pham_id')
                ->leftJoin('danh_mucs as categories', 'categories.id', '=', 'products.danh_muc_id')
                ->selectRaw("COALESCE(categories.ten_danh_muc, 'Chưa phân loại') as category_name")
                ->selectRaw("SUM({$categoryRevenueExpression}) as revenue")
                ->whereIn('orders.trang_thai_thanh_toan', [
                    Order::PAYMENT_PAID,
                    Order::PAYMENT_PARTIALLY_REFUNDED,
                ])
                ->whereBetween('orders.ngay_dat', [$start, $periodEnd])
                ->where(function (Builder $query): void {
                    $query->whereNull('orders.trang_thai')
                        ->orWhereNotIn('orders.trang_thai', [
                            Order::STATUS_CANCELLED,
                            Order::STATUS_RETURNED,
                        ]);
                })
                ->groupBy('categories.ten_danh_muc')
                ->orderByDesc('revenue')
                ->limit(5)
                ->get();
        }

        $returnStats = [
            'total' => 0,
            'pending' => 0,
            'exchanges' => 0,
            'returns' => 0,
        ];
        if (Schema::hasTable('yeu_cau_doi_tras')) {
            $returnsQuery = DB::table('yeu_cau_doi_tras')->whereBetween('ngay_tao', [$start, $periodEnd]);
            $returnStats = [
                'total' => (clone $returnsQuery)->count(),
                'pending' => (clone $returnsQuery)->where('trang_thai', ReturnRequest::STATUS_PENDING)->count(),
                'exchanges' => (clone $returnsQuery)->where('loai_yeu_cau', ReturnRequest::TYPE_EXCHANGE)->count(),
                'returns' => (clone $returnsQuery)->where('loai_yeu_cau', ReturnRequest::TYPE_RETURN)->count(),
            ];
        }
        $pendingReturns = Schema::hasTable('yeu_cau_doi_tras')
            ? DB::table('yeu_cau_doi_tras')->where('trang_thai', ReturnRequest::STATUS_PENDING)->count()
            : 0;

        return view('admin.dashboard', [
            'period' => $period,
            'startDate' => $start->toDateString(),
            'endDate' => $periodEnd->toDateString(),
            'periodStart' => $start,
            'periodEnd' => $periodEnd,
            'todayRevenue' => $todayRevenue,
            'ordersToday' => $ordersToday,
            'revenueTotal' => $revenueTotal,
            'refundedTotal' => $refundedTotal,
            'netRevenue' => $netRevenue,
            'ordersInPeriod' => $ordersInPeriod,
            'customersInPeriod' => $customersInPeriod,
            'productsSold' => $productsSold,
            'productCount' => $productCount,
            'newCustomers' => $newCustomers,
            'newCustomerList' => $newCustomerList,
            'pendingOrders' => $pendingOrders,
            'pendingOrderList' => $pendingOrderList,
            'statusCounts' => $statusCounts,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'latestOrders' => $latestOrders,
            'topSellers' => $topSellers,
            'slowProducts' => $slowProducts,
            'categoryRevenue' => $categoryRevenue,
            'returnStats' => $returnStats,
            'pendingReturns' => $pendingReturns,
        ]);
    }
}
