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
        $hasDesc = Schema::hasColumn('phuong_thuc_thanh_toans', 'mo_ta');
        $hasCreated = Schema::hasColumn('phuong_thuc_thanh_toans', 'created_at');
        $hasUpdated = Schema::hasColumn('phuong_thuc_thanh_toans', 'updated_at');

        $methods = [
            [
                'code' => 'MOMO',
                'name' => 'Thanh toán trực tuyến qua MoMo',
                'like' => '%MoMo%',
                'desc' => 'Thanh toán qua ví điện tử MoMo (Sandbox / QR / ATM).',
            ],
            [
                'code' => 'ZALOPAY',
                'name' => 'Thanh toán trực tuyến qua ZaloPay',
                'like' => '%ZaloPay%',
                'desc' => 'Thanh toán qua cổng ZaloPay (Sandbox / QR / Thẻ).',
            ],
        ];

        foreach ($methods as $method) {
            $exists = DB::table('phuong_thuc_thanh_toans')
                ->where(function ($query) use ($hasCode, $method): void {
                    if ($hasCode) {
                        $query->where('ma_phuong_thuc', $method['code']);
                    }
                    $query->orWhere('ten_phuong_thuc', 'like', $method['like']);
                })
                ->exists();

            if (! $exists) {
                $row = [
                    'ten_phuong_thuc' => $method['name'],
                    'trang_thai' => true,
                ];
                if ($hasCode) {
                    $row['ma_phuong_thuc'] = $method['code'];
                }
                if ($hasDesc) {
                    $row['mo_ta'] = $method['desc'];
                }
                if ($hasCreated) {
                    $row['created_at'] = now();
                }
                if ($hasUpdated) {
                    $row['updated_at'] = now();
                }

                DB::table('phuong_thuc_thanh_toans')->insert($row);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('phuong_thuc_thanh_toans')) {
            return;
        }

        if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
            DB::table('phuong_thuc_thanh_toans')
                ->whereIn('ma_phuong_thuc', ['MOMO', 'ZALOPAY'])
                ->delete();
        }
    }
};
