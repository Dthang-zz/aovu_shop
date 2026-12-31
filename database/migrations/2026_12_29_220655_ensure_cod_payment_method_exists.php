<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('phuong_thuc_thanh_toans')) {
            return;
        }

        $hasCode = Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc');
        $exists = DB::table('phuong_thuc_thanh_toans')
            ->where(function ($query) use ($hasCode): void {
                $query->where('ten_phuong_thuc', 'like', '%COD%')
                    ->orWhere('ten_phuong_thuc', 'like', '%nhận hàng%');

                if ($hasCode) {
                    $query->orWhere('ma_phuong_thuc', 'COD');
                }
            })
            ->exists();

        if ($exists) {
            return;
        }

        $row = [
            'ten_phuong_thuc' => 'Thanh toán khi nhận hàng (COD)',
            'trang_thai' => true,
        ];

        if ($hasCode) {
            $row['ma_phuong_thuc'] = 'COD';
        }
        if (Schema::hasColumn('phuong_thuc_thanh_toans', 'mo_ta')) {
            $row['mo_ta'] = 'Thanh toán tiền mặt cho nhân viên giao hàng khi nhận sản phẩm.';
        }
        if (Schema::hasColumn('phuong_thuc_thanh_toans', 'created_at')) {
            $row['created_at'] = now();
        }
        if (Schema::hasColumn('phuong_thuc_thanh_toans', 'updated_at')) {
            $row['updated_at'] = now();
        }

        DB::table('phuong_thuc_thanh_toans')->insert($row);
    }

    public function down(): void
    {
        // Keep payment methods that may already be referenced by persisted orders.
    }
};
