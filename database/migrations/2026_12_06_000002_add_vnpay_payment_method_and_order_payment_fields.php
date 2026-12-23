<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('phuong_thuc_thanh_toans')) {
            $hasCode = Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc');

            $exists = DB::table('phuong_thuc_thanh_toans')
                ->where(function ($query) use ($hasCode): void {
                    if ($hasCode) {
                        $query->where('ma_phuong_thuc', 'VNPAY');
                    }
                    $query->orWhere('ten_phuong_thuc', 'like', '%VNPay%');
                })
                ->exists();

            if (! $exists) {
                $row = [
                    'ten_phuong_thuc' => 'Thanh toán trực tuyến qua VNPay',
                    'trang_thai' => true,
                ];

                if ($hasCode) {
                    $row['ma_phuong_thuc'] = 'VNPAY';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'mo_ta')) {
                    $row['mo_ta'] = 'Thanh toán online an toàn qua cổng VNPay (ATM nội địa / Thẻ quốc tế / VNPay-QR).';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'created_at')) {
                    $row['created_at'] = now();
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'updated_at')) {
                    $row['updated_at'] = now();
                }

                DB::table('phuong_thuc_thanh_toans')->insert($row);
            }
        }

        if (Schema::hasTable('don_hangs')) {
            Schema::table('don_hangs', function (Blueprint $table): void {
                if (! Schema::hasColumn('don_hangs', 'cong_thanh_toan')) {
                    $table->string('cong_thanh_toan', 50)->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'ma_giao_dich_thanh_toan')) {
                    $table->string('ma_giao_dich_thanh_toan', 100)->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'ngay_thanh_toan')) {
                    $table->dateTime('ngay_thanh_toan')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('phuong_thuc_thanh_toans') && Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
            DB::table('phuong_thuc_thanh_toans')
                ->where('ma_phuong_thuc', 'VNPAY')
                ->delete();
        }

        if (Schema::hasTable('don_hangs')) {
            $columns = array_values(array_filter([
                'cong_thanh_toan',
                'ma_giao_dich_thanh_toan',
                'ngay_thanh_toan',
            ], fn (string $column): bool => Schema::hasColumn('don_hangs', $column)));

            if ($columns !== []) {
                Schema::table('don_hangs', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
