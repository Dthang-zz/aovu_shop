<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 40)->default('general')->index();
                $table->timestamps();
            });

            $now = now();
            DB::table('settings')->insert([
                ['key' => 'store_name', 'value' => 'AOVU Shop', 'group' => 'general', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'store_hotline', 'value' => '1900 6868', 'group' => 'general', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'store_email', 'value' => 'support@aovushop.vn', 'group' => 'general', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'store_address', 'value' => '123 Đường Cầu Giấy, Quận Cầu Giấy, Hà Nội', 'group' => 'general', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'shipping_fee', 'value' => '30000', 'group' => 'shipping', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'free_shipping_threshold', 'value' => '499000', 'group' => 'shipping', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'loyalty_vnd_per_point', 'value' => '10000', 'group' => 'loyalty', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
