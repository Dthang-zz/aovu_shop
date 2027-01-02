<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CancelExpiredOnlineOrders extends Command
{
    protected $signature = 'orders:cancel-expired-online {--minutes= : Số phút quá hạn thanh toán online}';

    protected $description = 'Tự động hủy các đơn thanh toán online (VNPay / SePay / MoMo / ZaloPay) quá hạn chưa thanh toán và hoàn tồn kho/voucher.';

    public function handle(): int
    {
        if (! Schema::hasTable('don_hangs') || ! Schema::hasTable('phuong_thuc_thanh_toans')) {
            $this->info('Chưa có bảng dữ liệu đơn hàng.');

            return self::SUCCESS;
        }

        $minutes = (int) ($this->option('minutes') ?: config('services.vnpay.expire_minutes', 15));
        $minutes = max(1, $minutes);
        $cutoff = now()->subMinutes($minutes);

        $methodColumns = ['id', 'ten_phuong_thuc'];
        if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
            $methodColumns[] = 'ma_phuong_thuc';
        }

        $onlineMethodIds = DB::table('phuong_thuc_thanh_toans')
            ->get($methodColumns)
            ->filter(function (object $method): bool {
                return in_array(
                    Order::resolvePaymentMethodCode($method),
                    ['VNPAY', 'SEPAY', 'MOMO', 'ZALOPAY'],
                    true
                );
            })
            ->pluck('id')
            ->all();

        if ($onlineMethodIds === []) {
            $this->info('Không có phương thức thanh toán online nào được cấu hình.');

            return self::SUCCESS;
        }

        $candidateIds = DB::table('don_hangs')
            ->where('trang_thai', Order::STATUS_PENDING)
            ->where('trang_thai_thanh_toan', Order::PAYMENT_UNPAID)
            ->whereIn('phuong_thuc_thanh_toan_id', $onlineMethodIds)
            ->where('ngay_dat', '<=', $cutoff)
            ->pluck('id')
            ->all();

        $cancelledCount = 0;

        foreach ($candidateIds as $orderId) {
            $cancelled = DB::transaction(function () use ($orderId, $minutes): bool {
                $order = DB::table('don_hangs')
                    ->where('id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if (
                    $order === null
                    || (int) ($order->trang_thai ?? -1) !== Order::STATUS_PENDING
                    || (int) ($order->trang_thai_thanh_toan ?? -1) !== Order::PAYMENT_UNPAID
                ) {
                    return false;
                }

                if (Schema::hasTable('chi_tiet_don_hangs')) {
                    $items = DB::table('chi_tiet_don_hangs')
                        ->where('don_hang_id', $order->id)
                        ->get();

                    $hasVariantCol = Schema::hasColumn('chi_tiet_don_hangs', 'product_variant_id');
                    $hasProductCol = Schema::hasColumn('chi_tiet_don_hangs', 'san_pham_id');

                    foreach ($items as $item) {
                        $qty = max(0, (int) ($item->so_luong ?? 0));
                        if ($qty === 0) {
                            continue;
                        }

                        $variantId = $hasVariantCol ? ($item->product_variant_id ?? null) : null;
                        $productId = $hasProductCol ? ($item->san_pham_id ?? null) : null;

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

                if (! empty($order->voucher_id) && Schema::hasTable('vouchers')) {
                    DB::table('vouchers')
                        ->where('id', $order->voucher_id)
                        ->where('da_su_dung', '>', 0)
                        ->decrement('da_su_dung', 1);
                }

                DB::table('don_hangs')
                    ->where('id', $order->id)
                    ->update(['trang_thai' => Order::STATUS_CANCELLED]);

                if (Schema::hasTable('sepay_payment_intents') && ! empty($order->ma_don_hang)) {
                    DB::table('sepay_payment_intents')
                        ->where('order_code', $order->ma_don_hang)
                        ->where('status', 'pending')
                        ->update(['status' => 'expired', 'updated_at' => now()]);
                }

                if (Schema::hasTable('lich_su_trang_thai_don_hangs')) {
                    DB::table('lich_su_trang_thai_don_hangs')->insert([
                        'don_hang_id' => $order->id,
                        'trang_thai' => Order::STATUS_CANCELLED,
                        'ghi_chu' => 'Hệ thống tự động hủy đơn thanh toán online quá hạn ('.$minutes.' phút).',
                        'nguoi_cap_nhat_id' => $order->tai_khoan_id,
                        'ngay_cap_nhat' => now(),
                    ]);
                }

                return true;
            });

            if ($cancelled) {
                $cancelledCount++;
            }
        }

        $this->info("Đã hủy {$cancelledCount} đơn thanh toán online quá hạn.");

        return self::SUCCESS;
    }
}
