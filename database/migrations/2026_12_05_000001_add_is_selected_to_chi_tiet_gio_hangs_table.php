<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chi_tiet_gio_hangs') && ! Schema::hasColumn('chi_tiet_gio_hangs', 'is_selected')) {
            Schema::table('chi_tiet_gio_hangs', function (Blueprint $table): void {
                $table->boolean('is_selected')->default(true)->after('so_luong');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chi_tiet_gio_hangs') && Schema::hasColumn('chi_tiet_gio_hangs', 'is_selected')) {
            Schema::table('chi_tiet_gio_hangs', function (Blueprint $table): void {
                $table->dropColumn('is_selected');
            });
        }
    }
};
