<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_PENDING = 0;

    public const STATUS_PROCESSING = 1;

    public const STATUS_SHIPPING = 2;

    public const STATUS_COMPLETED = 3;

    public const STATUS_CANCELLED = 4;

    public const STATUS_PARTIAL_RETURN = 5;

    public const STATUS_RETURNED = 6;

    public const PAYMENT_UNPAID = 0;

    public const PAYMENT_PAID = 1;

    public const PAYMENT_REFUNDED = 2;

    public const PAYMENT_PARTIALLY_REFUNDED = 3;

    protected $table = 'don_hangs';

    public $timestamps = false;

    protected $fillable = [
        'trang_thai',
        'trang_thai_thanh_toan',
        'ngay_hoan_thanh',
        'ngay_thanh_toan',
    ];

    protected function casts(): array
    {
        return [
            'tai_khoan_id' => 'integer',
            'ngay_dat' => 'datetime',
            'ngay_hoan_thanh' => 'datetime',
            'ngay_thanh_toan' => 'datetime',
            'tien_hang' => 'float',
            'phi_van_chuyen' => 'float',
            'tien_giam' => 'float',
            'tong_tien' => 'float',
            'trang_thai_thanh_toan' => 'integer',
            'trang_thai' => 'integer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_PROCESSING => 'Đang xử lý',
            self::STATUS_SHIPPING => 'Đang giao',
            self::STATUS_COMPLETED => 'Hoàn thành',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_PARTIAL_RETURN => 'Trả hàng một phần',
            self::STATUS_RETURNED => 'Đã trả hàng / Hoàn tiền',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function statusBadges(): array
    {
        return [
            self::STATUS_PENDING => 'warning',
            self::STATUS_PROCESSING => 'primary',
            self::STATUS_SHIPPING => 'info',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'secondary',
            self::STATUS_PARTIAL_RETURN => 'warning',
            self::STATUS_RETURNED => 'dark',
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function allowedNextStatuses(int $status): array
    {
        return match ($status) {
            self::STATUS_PENDING => [
                self::STATUS_PROCESSING,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_PROCESSING => [
                self::STATUS_SHIPPING,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_SHIPPING => [
                self::STATUS_COMPLETED,
                self::STATUS_CANCELLED,
            ],
            default => [],
        };
    }

    public static function paymentStatusLabel(?int $status): string
    {
        return match ($status) {
            self::PAYMENT_UNPAID => 'Chưa thanh toán',
            self::PAYMENT_PAID => 'Đã thanh toán',
            self::PAYMENT_REFUNDED => 'Đã hoàn tiền',
            self::PAYMENT_PARTIALLY_REFUNDED => 'Hoàn tiền một phần',
            default => 'Không xác định',
        };
    }

    public static function paymentStatusBadge(?int $status): string
    {
        return match ($status) {
            self::PAYMENT_PAID => 'success',
            self::PAYMENT_PARTIALLY_REFUNDED => 'info',
            self::PAYMENT_REFUNDED => 'secondary',
            default => 'warning',
        };
    }

    public static function resolvePaymentMethodCode(?object $method): string
    {
        if ($method === null) {
            return '';
        }

        $rawCode = \Illuminate\Support\Str::upper(trim((string) (
            $method->ma_phuong_thuc
            ?? $method->code
            ?? $method->slug
            ?? ''
        )));

        if (in_array($rawCode, ['COD', 'WALLET', 'SEPAY', 'VNPAY', 'MOMO', 'ZALOPAY', 'BANK_TRANSFER'], true)) {
            return $rawCode;
        }

        $name = \Illuminate\Support\Str::lower(trim((string) ($method->ten_phuong_thuc ?? '')));
        if ($name === '') {
            return $rawCode;
        }

        return match (true) {
            \Illuminate\Support\Str::contains($name, ['cod', 'nhận hàng']) => 'COD',
            \Illuminate\Support\Str::contains($name, ['ví aovu', 'vi aovu', 'ví điện tử']) => 'WALLET',
            \Illuminate\Support\Str::contains($name, 'sepay') => 'SEPAY',
            \Illuminate\Support\Str::contains($name, 'vnpay') => 'VNPAY',
            \Illuminate\Support\Str::contains($name, 'momo') => 'MOMO',
            \Illuminate\Support\Str::contains($name, 'zalopay') => 'ZALOPAY',
            \Illuminate\Support\Str::contains($name, ['chuyển khoản', 'ngân hàng', 'vietqr']) => 'BANK_TRANSFER',
            default => $rawCode,
        };
    }

    public static function isOnlinePrepaidMethod(?int $paymentMethodId): bool
    {
        if ($paymentMethodId === null || ! \Illuminate\Support\Facades\Schema::hasTable('phuong_thuc_thanh_toans')) {
            return false;
        }

        $columns = ['ten_phuong_thuc'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
            $columns[] = 'ma_phuong_thuc';
        }

        $method = \Illuminate\Support\Facades\DB::table('phuong_thuc_thanh_toans')
            ->where('id', $paymentMethodId)
            ->first($columns);

        if ($method === null) {
            return false;
        }

        $code = \Illuminate\Support\Str::upper(trim((string) ($method->ma_phuong_thuc ?? '')));
        $name = \Illuminate\Support\Str::lower(trim((string) ($method->ten_phuong_thuc ?? '')));

        if ($code === 'COD' || \Illuminate\Support\Str::contains($name, ['cod', 'khi nhận hàng'])) {
            return false;
        }

        if (in_array($code, ['SEPAY', 'VNPAY', 'MOMO', 'ZALOPAY', 'WALLET', 'BANK_TRANSFER'], true)) {
            return true;
        }

        return \Illuminate\Support\Str::contains($name, [
            'sepay',
            'vnpay',
            'momo',
            'zalopay',
            'ví aovu',
            'vi aovu',
            'chuyển khoản',
            'ngân hàng',
            'trực tuyến',
        ]);
    }
}
