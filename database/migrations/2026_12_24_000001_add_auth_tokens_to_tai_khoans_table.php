<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tai_khoans')) {
            return;
        }

        Schema::table('tai_khoans', function (Blueprint $table): void {
            if (! Schema::hasColumn('tai_khoans', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }

            if (! Schema::hasColumn('tai_khoans', 'remember_token')) {
                $table->rememberToken();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tai_khoans')) {
            return;
        }

        Schema::table('tai_khoans', function (Blueprint $table): void {
            $columns = [];
            if (Schema::hasColumn('tai_khoans', 'email_verified_at')) {
                $columns[] = 'email_verified_at';
            }
            if (Schema::hasColumn('tai_khoans', 'remember_token')) {
                $columns[] = 'remember_token';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
