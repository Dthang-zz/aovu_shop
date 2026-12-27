<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dia_chis')) {
            Schema::table('dia_chis', function (Blueprint $table): void {
                if (! Schema::hasColumn('dia_chis', 'to_ward_id_v2')) {
                    $table->unsignedBigInteger('to_ward_id_v2')->nullable()->after('to_ward_code');
                }
            });
        }
        if (Schema::hasTable('don_hangs')) {
            Schema::table('don_hangs', function (Blueprint $table): void {
                if (! Schema::hasColumn('don_hangs', 'tinh_thanh')) {
                    $table->string('tinh_thanh', 120)->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'phuong_xa')) {
                    $table->string('phuong_xa', 120)->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'dia_chi_chi_tiet')) {
                    $table->string('dia_chi_chi_tiet', 255)->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'to_province_id')) {
                    $table->unsignedBigInteger('to_province_id')->nullable();
                }
                if (! Schema::hasColumn('don_hangs', 'to_ward_id_v2')) {
                    $table->unsignedBigInteger('to_ward_id_v2')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Intentionally keep address snapshots to avoid deleting order history data.
    }
};
