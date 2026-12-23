<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table): void {
                $table->id();
                $table->integer('tai_khoan_id')->unique();
                $table->decimal('balance', 14, 0)->default(0);
                $table->string('pin_hash')->nullable();
                $table->boolean('is_locked')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('wallet_transactions')) {
            Schema::create('wallet_transactions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('wallet_id')->index();
                $table->integer('tai_khoan_id')->index();
                $table->string('type', 30)->index();
                $table->decimal('amount', 14, 0);
                $table->decimal('balance_after', 14, 0)->default(0);
                $table->string('reference_code', 60)->nullable()->index();
                $table->integer('don_hang_id')->nullable()->index();
                $table->string('description', 255);
                $table->string('status', 30)->default('completed');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('phuong_thuc_thanh_toans')) {
            $exists = DB::table('phuong_thuc_thanh_toans')
                ->where(function ($query): void {
                    $query->where('ten_phuong_thuc', 'like', '%Ví AOVU%');
                    if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
                        $query->orWhere('ma_phuong_thuc', 'WALLET');
                    }
                })
                ->exists();

            if (! $exists) {
                $row = [
                    'ten_phuong_thuc' => 'Thanh toán bằng Ví AOVU',
                ];

                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'ma_phuong_thuc')) {
                    $row['ma_phuong_thuc'] = 'WALLET';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'mo_ta')) {
                    $row['mo_ta'] = 'Trừ tiền trực tiếp từ số dư Ví AOVU nhanh chóng, an toàn.';
                }
                if (Schema::hasColumn('phuong_thuc_thanh_toans', 'trang_thai')) {
                    $row['trang_thai'] = true;
                }

                DB::table('phuong_thuc_thanh_toans')->insert($row);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
