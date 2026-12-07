<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $accountIdIsUnsigned = $this->columnIsUnsigned('tai_khoans', 'id');
        $productIdIsUnsigned = $this->columnIsUnsigned('san_phams', 'id');

        if (! Schema::hasTable('gio_hangs')) {
            Schema::create('gio_hangs', function (Blueprint $table) use ($accountIdIsUnsigned): void {
                $table->id();
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned)->unique();
                $table->timestamps();

                $table->foreign('tai_khoan_id')
                    ->references('id')
                    ->on('tai_khoans')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('chi_tiet_gio_hangs')) {
            $cartIdDef = collect(Schema::getColumns('gio_hangs'))->firstWhere('name', 'id');
            $cartIdType = strtolower((string) ($cartIdDef['type'] ?? 'bigint'));
            $cartIdIsBigInt = str_contains($cartIdType, 'bigint');
            $cartIdIsUnsigned = str_contains($cartIdType, 'unsigned');

            Schema::create('chi_tiet_gio_hangs', function (Blueprint $table) use ($productIdIsUnsigned, $cartIdIsBigInt, $cartIdIsUnsigned): void {
                $table->id();
                if ($cartIdIsBigInt) {
                    $table->foreignId('gio_hang_id')
                        ->constrained('gio_hangs')
                        ->cascadeOnDelete();
                } else {
                    $table->integer('gio_hang_id', unsigned: $cartIdIsUnsigned);
                    $table->foreign('gio_hang_id')
                        ->references('id')
                        ->on('gio_hangs')
                        ->cascadeOnDelete();
                }
                $table->integer('san_pham_id', unsigned: $productIdIsUnsigned)->nullable();
                $table->foreignId('product_variant_id')
                    ->nullable()
                    ->constrained('product_variants')
                    ->cascadeOnDelete();
                $table->unsignedInteger('so_luong')->default(1);
                $table->timestamps();

                $table->index(['gio_hang_id', 'san_pham_id']);
                $table->index(['gio_hang_id', 'product_variant_id']);

                $table->foreign('san_pham_id')
                    ->references('id')
                    ->on('san_phams')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tiet_gio_hangs');
        Schema::dropIfExists('gio_hangs');
    }

    /**
     * Match legacy integer primary keys when the base schema came from aovu_shop.sql.
     */
    private function columnIsUnsigned(string $table, string $column = 'id'): bool
    {
        if (! Schema::hasTable($table)) {
            return true;
        }

        $columnDef = collect(Schema::getColumns($table))->firstWhere('name', $column);

        return $columnDef === null || str_contains(strtolower((string) $columnDef['type']), 'unsigned');
    }
};
