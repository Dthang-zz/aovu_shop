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
        if (! Schema::hasTable('search_histories')) {
            Schema::create('search_histories', function (Blueprint $table): void {
                $table->id();
                $table->integer('tai_khoan_id')->nullable()->index();
                $table->string('session_id', 100)->nullable()->index();
                $table->string('keyword', 120)->index();
                $table->unsignedInteger('results_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_views')) {
            Schema::create('product_views', function (Blueprint $table): void {
                $table->id();
                $table->integer('tai_khoan_id')->nullable()->index();
                $table->string('session_id', 100)->nullable()->index();
                $table->integer('san_pham_id')->index();
                $table->timestamp('viewed_at')->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_views');
        Schema::dropIfExists('search_histories');
    }
};
