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
        if (Schema::hasTable('gio_hangs')) {
            Schema::table('gio_hangs', function (Blueprint $table): void {
                if (! Schema::hasColumn('gio_hangs', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }

                if (! Schema::hasColumn('gio_hangs', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('chi_tiet_gio_hangs')) {
            Schema::table('chi_tiet_gio_hangs', function (Blueprint $table): void {
                if (! Schema::hasColumn('chi_tiet_gio_hangs', 'is_selected')) {
                    $table->boolean('is_selected')->default(true);
                }

                if (! Schema::hasColumn('chi_tiet_gio_hangs', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }

                if (! Schema::hasColumn('chi_tiet_gio_hangs', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserve timestamp columns for existing cart records.
    }
};
