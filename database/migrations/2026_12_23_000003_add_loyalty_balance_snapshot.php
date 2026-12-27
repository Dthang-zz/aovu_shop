<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('doi_diem_lich_sus') && ! Schema::hasColumn('doi_diem_lich_sus', 'diem_sau_giao_dich')) {
            Schema::table('doi_diem_lich_sus', function (Blueprint $table): void {
                $table->unsignedInteger('diem_sau_giao_dich')->default(0)->after('diem_thay_doi');
            });
            $balances = [];
            DB::table('doi_diem_lich_sus')->orderBy('tai_khoan_id')->orderBy('created_at')->orderBy('id')->get()->each(function ($row) use (&$balances): void {
                $balances[$row->tai_khoan_id] = (int) ($balances[$row->tai_khoan_id] ?? 0) + (int) $row->diem_thay_doi;
                DB::table('doi_diem_lich_sus')->where('id', $row->id)->update(['diem_sau_giao_dich' => max(0, $balances[$row->tai_khoan_id])]);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('doi_diem_lich_sus') && Schema::hasColumn('doi_diem_lich_sus', 'diem_sau_giao_dich')) {
            Schema::table('doi_diem_lich_sus', function (Blueprint $table): void {
                $table->dropColumn('diem_sau_giao_dich');
            });
        }
    }
};
