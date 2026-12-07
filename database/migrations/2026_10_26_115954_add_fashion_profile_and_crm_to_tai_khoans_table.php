<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tai_khoans')) {
            return;
        }

        Schema::table('tai_khoans', function (Blueprint $table) {
            if (! Schema::hasColumn('tai_khoans', 'size_thuong_mac')) {
                $table->string('size_thuong_mac', 20)->nullable()->after('gioi_tinh');
            }
            if (! Schema::hasColumn('tai_khoans', 'chieu_cao')) {
                $table->unsignedSmallInteger('chieu_cao')->nullable()->after('size_thuong_mac')->comment('cm');
            }
            if (! Schema::hasColumn('tai_khoans', 'can_nang')) {
                $table->unsignedSmallInteger('can_nang')->nullable()->after('chieu_cao')->comment('kg');
            }
            if (! Schema::hasColumn('tai_khoans', 'phong_cach')) {
                $table->string('phong_cach', 100)->nullable()->after('can_nang');
            }
            if (! Schema::hasColumn('tai_khoans', 'nhan_khach_hang')) {
                $table->string('nhan_khach_hang', 50)->nullable()->after('chuc_vu_id');
            }
            if (! Schema::hasColumn('tai_khoans', 'ghi_chu_admin')) {
                $table->text('ghi_chu_admin')->nullable()->after('nhan_khach_hang');
            }
            if (! Schema::hasColumn('tai_khoans', 'dang_nhap_cuoi')) {
                $table->dateTime('dang_nhap_cuoi')->nullable()->after('ngay_tao');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('tai_khoans')) {
            return;
        }

        $columns = array_values(array_filter([
            'size_thuong_mac',
            'chieu_cao',
            'can_nang',
            'phong_cach',
            'nhan_khach_hang',
            'ghi_chu_admin',
            'dang_nhap_cuoi',
        ], fn (string $column): bool => Schema::hasColumn('tai_khoans', $column)));

        if ($columns === []) {
            return;
        }

        Schema::table('tai_khoans', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
