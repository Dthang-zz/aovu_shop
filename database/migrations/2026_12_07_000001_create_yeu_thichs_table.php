<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('yeu_thichs')) {
            return;
        }

        $accountIdIsUnsigned = $this->columnIsUnsigned('tai_khoans', 'id');
        $productIdIsUnsigned = $this->columnIsUnsigned('san_phams', 'id');

        Schema::create('yeu_thichs', function (Blueprint $table) use ($accountIdIsUnsigned, $productIdIsUnsigned): void {
            $table->increments('id');
            $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned);
            $table->integer('san_pham_id', unsigned: $productIdIsUnsigned);
            $table->dateTime('ngay_them')->nullable();

            $table->unique(['tai_khoan_id', 'san_pham_id']);
            $table->foreign('tai_khoan_id')->references('id')->on('tai_khoans')->cascadeOnDelete();
            $table->foreign('san_pham_id')->references('id')->on('san_phams')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yeu_thichs');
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
