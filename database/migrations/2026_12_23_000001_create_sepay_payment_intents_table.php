<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sepay_payment_intents')) {
            Schema::create('sepay_payment_intents', function (Blueprint $table): void {
                $table->id();
                $table->string('reference_code', 40)->unique();
                $table->string('purpose', 20)->index(); // wallet_topup | order
                $table->unsignedBigInteger('tai_khoan_id')->index();
                $table->string('order_code', 40)->nullable()->index();
                $table->unsignedBigInteger('amount');
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('sepay_transaction_id')->nullable()->unique();
                $table->string('bank_reference', 100)->nullable();
                $table->json('webhook_payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('phuong_thuc_thanh_toans')) {
            $exists = DB::table('phuong_thuc_thanh_toans')
                ->where(function ($query): void {
                    $query->where('ten_phuong_thuc', 'like', '%SePay%');
                    if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
                        $query->orWhere('ma_phuong_thuc', 'SEPAY');
                    }
                })
                ->exists();
            if (! $exists) {
                $row = ['ten_phuong_thuc' => 'Thanh toán online qua SePay'];
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
                    $row['ma_phuong_thuc'] = 'SEPAY';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'mo_ta')) {
                    $row['mo_ta'] = 'Quét VietQR và xác nhận tự động qua SePay.';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'trang_thai')) {
                    $row['trang_thai'] = true;
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'created_at')) {
                    $row['created_at'] = now();
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'updated_at')) {
                    $row['updated_at'] = now();
                }
                DB::table('phuong_thuc_thanh_toans')->insert($row);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sepay_payment_intents');
        if (Schema::hasTable('phuong_thuc_thanh_toans')) {
            DB::table('phuong_thuc_thanh_toans')->where('ma_phuong_thuc', 'SEPAY')->delete();
        }
    }
};
