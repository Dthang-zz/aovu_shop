<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULTS = [
        'ai_size_guide' => '',
        'ai_return_policy' => 'Hỗ trợ đổi kích cỡ, màu sắc hoặc hoàn trả sản phẩm lỗi từ nhà sản xuất trong vòng 07 ngày kể từ khi đơn hàng chuyển sang trạng thái Hoàn thành. Sản phẩm đổi trả cần chưa qua giặt ủi và còn nguyên nhãn mác AOVU.',
        'ai_delivery_time' => 'Đơn hàng được xử lý và bàn giao cho đơn vị vận chuyển trong vòng 24 giờ. Thời gian giao hàng tiêu chuẩn từ 1–2 ngày tại nội thành và 2–4 ngày đối với các tỉnh thành khác. Khách hàng được đồng kiểm ngoại quan gói hàng trước khi nhận.',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            throw new RuntimeException('Bảng settings phải được tạo trước khi thêm chính sách AI CSKH.');
        }

        $now = now();

        foreach (self::DEFAULTS as $key => $value) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'group' => 'ai_support',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', $value)
                ->delete();
        }
    }
};
