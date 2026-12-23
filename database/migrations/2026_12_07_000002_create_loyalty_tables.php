<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tai_khoans') && ! Schema::hasColumn('tai_khoans', 'diem_tich_luy')) {
            Schema::table('tai_khoans', function (Blueprint $table): void {
                $table->unsignedInteger('diem_tich_luy')->default(0)->after('trang_thai');
            });
        }

        if (! Schema::hasTable('phan_quas')) {
            Schema::create('phan_quas', function (Blueprint $table): void {
                $table->id();
                $table->string('ten_qua');
                $table->string('mo_ta', 500)->nullable();
                $table->unsignedInteger('diem_can');
                $table->unsignedTinyInteger('loai_giam')->default(2);
                $table->decimal('gia_tri_giam', 12, 0);
                $table->decimal('don_toi_thieu', 12, 0)->default(0);
                $table->unsignedInteger('so_luong')->nullable();
                $table->unsignedInteger('da_doi')->default(0);
                $table->boolean('trang_thai')->default(true);
                $table->timestamps();
            });

            DB::table('phan_quas')->insert([
                [
                    'ten_qua' => 'Voucher giảm 20.000₫',
                    'mo_ta' => 'Áp dụng cho đơn hàng từ 150.000₫ trở lên.',
                    'diem_can' => 50,
                    'loai_giam' => 2,
                    'gia_tri_giam' => 20000,
                    'don_toi_thieu' => 150000,
                    'so_luong' => null,
                    'da_doi' => 0,
                    'trang_thai' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ten_qua' => 'Voucher giảm 50.000₫',
                    'mo_ta' => 'Áp dụng cho đơn hàng từ 350.000₫ trở lên.',
                    'diem_can' => 120,
                    'loai_giam' => 2,
                    'gia_tri_giam' => 50000,
                    'don_toi_thieu' => 350000,
                    'so_luong' => null,
                    'da_doi' => 0,
                    'trang_thai' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ten_qua' => 'Voucher giảm 15% tối đa 100.000₫',
                    'mo_ta' => 'Áp dụng cho đơn hàng từ 500.000₫ trở lên.',
                    'diem_can' => 200,
                    'loai_giam' => 1,
                    'gia_tri_giam' => 15,
                    'don_toi_thieu' => 500000,
                    'so_luong' => null,
                    'da_doi' => 0,
                    'trang_thai' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (! Schema::hasTable('doi_diem_lich_sus')) {
            $accountIdIsUnsigned = $this->columnIsUnsigned('tai_khoans', 'id');

            Schema::create('doi_diem_lich_sus', function (Blueprint $table) use ($accountIdIsUnsigned): void {
                $table->id();
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned);
                $table->integer('diem_thay_doi');
                $table->string('loai', 20);
                $table->string('mo_ta', 255);
                $table->unsignedInteger('don_hang_id')->nullable();
                $table->unsignedBigInteger('phan_qua_id')->nullable();
                $table->string('voucher_code', 50)->nullable();
                $table->timestamps();

                $table->index(['tai_khoan_id', 'created_at']);
                $table->index(['tai_khoan_id', 'don_hang_id', 'loai']);
                $table->foreign('tai_khoan_id')->references('id')->on('tai_khoans')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doi_diem_lich_sus');
        Schema::dropIfExists('phan_quas');

        if (Schema::hasTable('tai_khoans') && Schema::hasColumn('tai_khoans', 'diem_tich_luy')) {
            Schema::table('tai_khoans', function (Blueprint $table): void {
                $table->dropColumn('diem_tich_luy');
            });
        }
    }

    private function columnIsUnsigned(string $table, string $column = 'id'): bool
    {
        if (! Schema::hasTable($table)) {
            return true;
        }

        $columnDef = collect(Schema::getColumns($table))->firstWhere('name', $column);

        return $columnDef === null || str_contains(strtolower((string) $columnDef['type']), 'unsigned');
    }
};
