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
        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('don_hang_id')->index();
                $table->string('ma_don_hang', 50)->index();
                $table->string('vnp_txn_ref', 100)->unique();
                $table->string('vnp_transaction_no', 100)->nullable()->index();
                $table->unsignedBigInteger('amount');
                $table->unsignedBigInteger('vnp_amount')->nullable();
                $table->string('vnp_response_code', 10)->nullable();
                $table->string('vnp_transaction_status', 10)->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->dateTime('transaction_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
