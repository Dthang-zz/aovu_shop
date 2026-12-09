<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('danh_gias') && ! Schema::hasColumn('danh_gias', 'hinh_anhs')) {
            Schema::table('danh_gias', function (Blueprint $table): void {
                $table->json('hinh_anhs')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Deliberately non-destructive: this table may contain customer review data.
    }
};
