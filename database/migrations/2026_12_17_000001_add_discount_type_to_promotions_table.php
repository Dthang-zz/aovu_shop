<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (! Schema::hasColumn('promotions', 'loai_giam')) {
                    $table->string('loai_giam', 20)->default('percent')->after('ten_chuong_trinh');
                }
                if (! Schema::hasColumn('promotions', 'so_tien_giam')) {
                    $table->decimal('so_tien_giam', 12, 0)->default(0)->after('phan_tram_giam');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promotions')) {
            Schema::table('promotions', function (Blueprint $table) {
                if (Schema::hasColumn('promotions', 'so_tien_giam')) {
                    $table->dropColumn('so_tien_giam');
                }
                if (Schema::hasColumn('promotions', 'loai_giam')) {
                    $table->dropColumn('loai_giam');
                }
            });
        }
    }
};
