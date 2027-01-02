<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReturnRequest extends Model
{
    public const STATUS_PENDING = 0;

    public const STATUS_PROCESSING = 1;

    public const STATUS_APPROVED = 2;

    public const STATUS_REJECTED = 3;

    public const STATUS_COMPLETED = 4;

    public const STATUS_REFUNDED = 5;

    public const STATUS_AWAITING_RETURN = 6;

    public const STATUS_RETURN_RECEIVED = 7;

    public const STATUS_INSPECTED = 8;

    public const STATUS_EXCHANGE_SHIPPED = 9;

    public const TYPE_EXCHANGE = 1;

    public const TYPE_RETURN = 2;

    public const RETURN_WINDOW_DAYS = 7;

    protected $table = 'yeu_cau_doi_tras';

    public $timestamps = false;

    protected $fillable = [
        'don_hang_id',
        'chi_tiet_don_hang_id',
        'tai_khoan_id',
        'loai_yeu_cau',
        'so_luong',
        'ly_do',
        'hinh_anh',
        'phan_hoi',
        'ngay_tao',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'don_hang_id' => 'integer',
            'chi_tiet_don_hang_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'loai_yeu_cau' => 'integer',
            'so_luong' => 'integer',
            'ngay_tao' => 'datetime',
            'trang_thai' => 'integer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Chờ tiếp nhận',
            self::STATUS_PROCESSING => 'Đang xử lý',
            self::STATUS_APPROVED => 'Đã chấp nhận',
            self::STATUS_REJECTED => 'Đã từ chối',
            self::STATUS_COMPLETED => 'Đã hoàn tất',
            self::STATUS_REFUNDED => 'Đã ghi nhận hoàn tiền',
            self::STATUS_AWAITING_RETURN => 'Chờ nhận hàng hoàn',
            self::STATUS_RETURN_RECEIVED => 'Đã nhận hàng hoàn',
            self::STATUS_INSPECTED => 'Đã kiểm tra hàng',
            self::STATUS_EXCHANGE_SHIPPED => 'Đã gửi hàng đổi',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function statusBadges(): array
    {
        return [
            self::STATUS_PENDING => 'warning',
            self::STATUS_PROCESSING => 'info',
            self::STATUS_APPROVED => 'primary',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REFUNDED => 'success',
            self::STATUS_AWAITING_RETURN => 'warning',
            self::STATUS_RETURN_RECEIVED => 'info',
            self::STATUS_INSPECTED => 'primary',
            self::STATUS_EXCHANGE_SHIPPED => 'info',
        ];
    }

    public function statusBadge(): string
    {
        return self::statusBadges()[$this->trang_thai] ?? 'secondary';
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->trang_thai] ?? 'Không xác định';
    }

    public function typeLabel(): string
    {
        return match ($this->loai_yeu_cau) {
            self::TYPE_EXCHANGE => 'Đổi hàng',
            self::TYPE_RETURN => 'Trả hàng',
            default => 'Yêu cầu khác',
        };
    }

    public function workflow(): HasOne
    {
        return $this->hasOne(ReturnRequestWorkflow::class, 'return_request_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(ReturnRequestHistory::class, 'return_request_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return array<int, int>
     */
    public static function allowedStatuses(int $currentStatus, int $requestType, bool $collectionWaived = false): array
    {
        return match ($currentStatus) {
            self::STATUS_PENDING => [self::STATUS_PROCESSING, self::STATUS_REJECTED],
            self::STATUS_PROCESSING => [self::STATUS_APPROVED, self::STATUS_REJECTED],
            self::STATUS_APPROVED => $collectionWaived
                ? [self::STATUS_AWAITING_RETURN, self::STATUS_INSPECTED]
                : [self::STATUS_AWAITING_RETURN],
            self::STATUS_AWAITING_RETURN => [self::STATUS_RETURN_RECEIVED],
            self::STATUS_RETURN_RECEIVED => [self::STATUS_INSPECTED, self::STATUS_REJECTED],
            self::STATUS_INSPECTED => $requestType === self::TYPE_RETURN
                ? []
                : [self::STATUS_EXCHANGE_SHIPPED],
            self::STATUS_REFUNDED, self::STATUS_EXCHANGE_SHIPPED => [self::STATUS_COMPLETED],
            default => [],
        };
    }

    /**
     * Resolve when an order was completed, falling back to the status history and order date for legacy orders.
     */
    public static function orderCompletedAt(object $order): ?Carbon
    {
        if (filled($order->ngay_hoan_thanh ?? null)) {
            return Carbon::parse($order->ngay_hoan_thanh);
        }

        if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
            $completedAt = DB::table('lich_su_trang_thai_don_hangs')
                ->where('don_hang_id', $order->id)
                ->where('trang_thai', Order::STATUS_COMPLETED)
                ->max('ngay_cap_nhat');

            if ($completedAt !== null) {
                return Carbon::parse($completedAt);
            }
        }

        return filled($order->ngay_dat ?? null) ? Carbon::parse($order->ngay_dat) : null;
    }

    public static function isWithinReturnWindow(object $order): bool
    {
        $completedAt = self::orderCompletedAt($order);

        if ($completedAt === null) {
            return false;
        }

        return now()->lte($completedAt->copy()->addDays(self::RETURN_WINDOW_DAYS)->endOfDay());
    }

    /**
     * @return array<int, int>
     */
    public static function pendingQueueStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
            self::STATUS_APPROVED,
            self::STATUS_AWAITING_RETURN,
            self::STATUS_RETURN_RECEIVED,
            self::STATUS_INSPECTED,
        ];
    }

    /**
     * Amount the customer actually paid for the returned units: the sale price minus their share of the order voucher.
     */
    public static function refundableAmount(int $unitPrice, int $quantity, int $orderVoucherDiscount, int $orderSubtotal): int
    {
        $itemsValue = max(0, $unitPrice * $quantity);
        $voucherShare = $orderSubtotal > 0
            ? (int) round($orderVoucherDiscount * $itemsValue / $orderSubtotal)
            : 0;

        return max(0, $itemsValue - min($itemsValue, $voucherShare));
    }

    /**
     * Synchronize the parent order status after a return request is refunded/completed.
     */
    public static function syncOrderReturnStatus(int $orderId, ?int $actorId = null): void
    {
        if (! Schema::hasTable('don_hangs') || ! Schema::hasTable('chi_tiet_don_hangs')) {
            return;
        }

        $order = DB::table('don_hangs')->where('id', $orderId)->first(['id', 'trang_thai', 'trang_thai_thanh_toan', 'tong_tien']);
        if ($order === null) {
            return;
        }

        $totalPurchasedQty = (int) DB::table('chi_tiet_don_hangs')
            ->where('don_hang_id', $orderId)
            ->sum('so_luong');

        if ($totalPurchasedQty <= 0) {
            return;
        }

        $totalReturnedQty = (int) DB::table('yeu_cau_doi_tras')
            ->where('don_hang_id', $orderId)
            ->where('loai_yeu_cau', self::TYPE_RETURN)
            ->whereIn('trang_thai', [self::STATUS_REFUNDED, self::STATUS_COMPLETED])
            ->sum('so_luong');

        if ($totalReturnedQty <= 0) {
            return;
        }

        $targetStatus = $totalReturnedQty >= $totalPurchasedQty
            ? Order::STATUS_RETURNED
            : Order::STATUS_PARTIAL_RETURN;

        $paidAmount = (int) round((float) ($order->tong_tien ?? 0));
        $refundedAmount = Schema::hasTable('support_return_workflows')
            ? (int) DB::table('support_return_workflows as workflow')
                ->join('yeu_cau_doi_tras as returns', 'returns.id', '=', 'workflow.return_request_id')
                ->where('returns.don_hang_id', $orderId)
                ->where('returns.loai_yeu_cau', self::TYPE_RETURN)
                ->whereNotNull('workflow.refunded_at')
                ->sum('workflow.refund_amount')
            : 0;

        $targetPaymentStatus = (int) $order->trang_thai_thanh_toan;
        if ($refundedAmount > 0 && $paidAmount > 0) {
            $targetPaymentStatus = $refundedAmount >= $paidAmount
                ? Order::PAYMENT_REFUNDED
                : Order::PAYMENT_PARTIALLY_REFUNDED;
        } elseif ($refundedAmount > 0 && $paidAmount === 0) {
            $targetPaymentStatus = Order::PAYMENT_REFUNDED;
        }

        $updates = [];
        if ((int) $order->trang_thai !== $targetStatus) {
            $updates['trang_thai'] = $targetStatus;
        }

        if (Schema::hasColumn('don_hangs', 'trang_thai_thanh_toan')
            && (int) $order->trang_thai_thanh_toan !== $targetPaymentStatus) {
            $updates['trang_thai_thanh_toan'] = $targetPaymentStatus;
        }

        if ($updates !== []) {
            DB::table('don_hangs')->where('id', $orderId)->update($updates);
            Product::syncSoldCountsForOrder($orderId);

            if (isset($updates['trang_thai']) && Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                DB::table('lich_su_trang_thai_don_hangs')->insert([
                    'don_hang_id' => $orderId,
                    'trang_thai' => $targetStatus,
                    'ghi_chu' => $targetStatus === Order::STATUS_RETURNED
                        ? 'Đã hoàn tất trả toàn bộ sản phẩm trong đơn hàng.'
                        : 'Đã hoàn tiền trả hàng một phần ('.$totalReturnedQty.'/'.$totalPurchasedQty.' sản phẩm).',
                    'nguoi_cap_nhat_id' => $actorId,
                    'ngay_cap_nhat' => now(),
                ]);
            }
        }
    }
}
