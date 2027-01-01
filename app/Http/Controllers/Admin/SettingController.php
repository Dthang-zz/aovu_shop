<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function index(): View
    {
        $settingsAvailable = Schema::hasTable('settings');
        $settings = $settingsAvailable
            ? DB::table('settings')->pluck('value', 'key')->all()
            : [];

        return view('admin.settings.index', [
            'settings' => $settings,
            'settingsAvailable' => $settingsAvailable,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(
            Schema::hasTable('settings'),
            503,
            'Bảng cấu hình cửa hàng chưa được tạo. Vui lòng chạy php artisan migrate trước khi lưu.'
        );

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_hotline' => ['required', 'string', 'max:40'],
            'store_email' => ['required', 'email', 'max:120'],
            'store_address' => ['required', 'string', 'max:255'],
            'store_hours' => ['nullable', 'string', 'max:120'],
            'social_facebook' => ['nullable', 'string', 'max:255'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_tiktok' => ['nullable', 'string', 'max:255'],
            'shipping_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'free_shipping_threshold' => ['required', 'integer', 'min:0', 'max:100000000'],
            'loyalty_vnd_per_point' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'ai_size_guide' => ['nullable', 'string', 'max:5000'],
            'ai_return_policy' => ['nullable', 'string', 'max:5000'],
            'ai_delivery_time' => ['nullable', 'string', 'max:3000'],
        ]);

        $groups = [
            'store_name' => 'general',
            'store_hotline' => 'general',
            'store_email' => 'general',
            'store_address' => 'general',
            'store_hours' => 'general',
            'social_facebook' => 'social',
            'social_instagram' => 'social',
            'social_tiktok' => 'social',
            'shipping_fee' => 'shipping',
            'free_shipping_threshold' => 'shipping',
            'loyalty_vnd_per_point' => 'loyalty',
            'ai_size_guide' => 'ai_support',
            'ai_return_policy' => 'ai_support',
            'ai_delivery_time' => 'ai_support',
        ];

        foreach ($validated as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => (string) ($value ?? ''),
                    'group' => $groups[$key],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        SettingService::clearCache();

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Đã lưu cấu hình hệ thống thành công.');
    }
}
