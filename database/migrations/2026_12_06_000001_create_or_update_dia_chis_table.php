<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $accountIdIsUnsigned = $this->columnIsUnsigned('tai_khoans', 'id');

        if (! Schema::hasTable('dia_chis')) {
            Schema::create('dia_chis', function (Blueprint $table) use ($accountIdIsUnsigned): void {
                $table->increments('id');
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned)->nullable()->index();
                $table->string('ten_nguoi_nhan', 100)->nullable();
                $table->string('sdt_nguoi_nhan', 15)->nullable();
                $table->string('tinh_thanh', 100)->nullable();
                $table->string('quan_huyen', 100)->nullable();
                $table->string('phuong_xa', 100)->nullable();
                $table->string('dia_chi_chi_tiet', 255)->nullable();
                $table->unsignedInteger('to_province_id')->nullable();
                $table->unsignedInteger('to_district_id')->nullable();
                $table->string('to_ward_code', 30)->nullable();
                $table->boolean('is_default')->default(false)->index();
                $table->boolean('mac_dinh')->default(false)->index();
                $table->timestamps();

                if (Schema::hasTable('tai_khoans')) {
                    $table->foreign('tai_khoan_id')
                        ->references('id')
                        ->on('tai_khoans')
                        ->cascadeOnDelete();
                }
            });

            return;
        }

        Schema::table('dia_chis', function (Blueprint $table) use ($accountIdIsUnsigned): void {
            if (! Schema::hasColumn('dia_chis', 'tai_khoan_id')) {
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned)->nullable()->index();
            }
            if (! Schema::hasColumn('dia_chis', 'ten_nguoi_nhan')) {
                $table->string('ten_nguoi_nhan', 100)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'sdt_nguoi_nhan')) {
                $table->string('sdt_nguoi_nhan', 15)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'tinh_thanh')) {
                $table->string('tinh_thanh', 100)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'quan_huyen')) {
                $table->string('quan_huyen', 100)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'phuong_xa')) {
                $table->string('phuong_xa', 100)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'dia_chi_chi_tiet')) {
                $table->string('dia_chi_chi_tiet', 255)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'to_province_id')) {
                $table->unsignedInteger('to_province_id')->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'to_district_id')) {
                $table->unsignedInteger('to_district_id')->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'to_ward_code')) {
                $table->string('to_ward_code', 30)->nullable();
            }
            if (! Schema::hasColumn('dia_chis', 'is_default')) {
                $table->boolean('is_default')->default(false)->index();
            }
            if (! Schema::hasColumn('dia_chis', 'mac_dinh')) {
                $table->boolean('mac_dinh')->default(false)->index();
            }
            if (! Schema::hasColumn('dia_chis', 'created_at')) {
                $table->timestamps();
            }
        });

        if (Schema::hasColumn('dia_chis', 'mac_dinh') && Schema::hasColumn('dia_chis', 'is_default')) {
            DB::table('dia_chis')
                ->where('mac_dinh', true)
                ->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('dia_chis')) {
            return;
        }

        $addedColumns = array_values(array_filter([
            'to_province_id',
            'to_district_id',
            'to_ward_code',
            'is_default',
        ], fn (string $column): bool => Schema::hasColumn('dia_chis', $column)));

        if ($addedColumns !== []) {
            Schema::table('dia_chis', function (Blueprint $table) use ($addedColumns): void {
                $table->dropColumn($addedColumns);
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
