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

        // 1. Bình luận bài viết / cẩm nang
        if (! Schema::hasTable('news_comments')) {
            Schema::create('news_comments', function (Blueprint $table) use ($accountIdIsUnsigned): void {
                $table->id();
                $table->foreignId('news_article_id')->constrained('news_articles')->cascadeOnDelete();
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned)->nullable();
                $table->string('author_name', 100);
                $table->text('content');
                $table->boolean('is_visible')->default(true);
                $table->timestamps();

                $table->index(['news_article_id', 'is_visible', 'created_at']);
            });
        }

        // 2. Hình ảnh & thông tin phân loại biến thể cho đánh giá sản phẩm
        if (Schema::hasTable('danh_gias')) {
            $addImage = ! Schema::hasColumn('danh_gias', 'hinh_anh');
            $addVariant = ! Schema::hasColumn('danh_gias', 'phan_loai');

            if ($addImage || $addVariant) {
                Schema::table('danh_gias', function (Blueprint $table) use ($addImage, $addVariant): void {
                    if ($addVariant) {
                        $table->string('phan_loai', 255)->nullable();
                    }
                    if ($addImage) {
                        $table->text('hinh_anh')->nullable();
                    }
                });
            }
        }

        // 3. Ví lưu mã giảm giá của khách hàng
        if (! Schema::hasTable('tai_khoan_vouchers')) {
            $voucherIdIsUnsigned = $this->columnIsUnsigned('vouchers', 'id');
            $voucherIdIsBigInt = $this->columnIsBigInt('vouchers', 'id');

            Schema::create('tai_khoan_vouchers', function (Blueprint $table) use ($accountIdIsUnsigned, $voucherIdIsUnsigned, $voucherIdIsBigInt): void {
                $table->id();
                $table->integer('tai_khoan_id', unsigned: $accountIdIsUnsigned);
                if ($voucherIdIsBigInt) {
                    $table->unsignedBigInteger('voucher_id');
                } else {
                    $table->integer('voucher_id', unsigned: $voucherIdIsUnsigned);
                }
                $table->timestamps();

                $table->unique(['tai_khoan_id', 'voucher_id']);
            });
        }

        // 4. Mở rộng đổi điểm lấy cả Mã giảm giá ('voucher') và Quà tặng ('gift')
        if (Schema::hasTable('phan_quas') && ! Schema::hasColumn('phan_quas', 'loai_qua')) {
            Schema::table('phan_quas', function (Blueprint $table): void {
                $table->string('loai_qua', 20)->default('voucher')->after('mo_ta');
            });

            DB::table('phan_quas')->insert([
                [
                    'ten_qua' => 'Quà tặng: Set 2 đôi tất Cotton AOVU',
                    'mo_ta' => 'Quà tặng hiện vật chính hãng AOVU (nhận mã đổi quà đính kèm đơn hàng).',
                    'loai_qua' => 'gift',
                    'diem_can' => 60,
                    'loai_giam' => 2,
                    'gia_tri_giam' => 0,
                    'don_toi_thieu' => 0,
                    'so_luong' => 50,
                    'da_doi' => 0,
                    'trang_thai' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'ten_qua' => 'Quà tặng: Túi Tote Canvas AOVU phiên bản giới hạn',
                    'mo_ta' => 'Túi vải canvas dày dặn in logo AOVU, tiện lợi đi học và dạo phố.',
                    'loai_qua' => 'gift',
                    'diem_can' => 90,
                    'loai_giam' => 2,
                    'gia_tri_giam' => 0,
                    'don_toi_thieu' => 0,
                    'so_luong' => 30,
                    'da_doi' => 0,
                    'trang_thai' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tai_khoan_vouchers');
        Schema::dropIfExists('news_comments');

        if (Schema::hasTable('phan_quas') && Schema::hasColumn('phan_quas', 'loai_qua')) {
            Schema::table('phan_quas', function (Blueprint $table): void {
                $table->dropColumn('loai_qua');
            });
        }

        if (Schema::hasTable('danh_gias')) {
            $dropCols = array_values(array_filter(
                ['phan_loai', 'hinh_anh'],
                fn (string $col): bool => Schema::hasColumn('danh_gias', $col)
            ));
            if ($dropCols !== []) {
                Schema::table('danh_gias', function (Blueprint $table) use ($dropCols): void {
                    $table->dropColumn($dropCols);
                });
            }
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

    private function columnIsBigInt(string $table, string $column = 'id'): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $columnDef = collect(Schema::getColumns($table))->firstWhere('name', $column);

        return $columnDef !== null && str_contains(strtolower((string) $columnDef['type']), 'bigint');
    }
};
