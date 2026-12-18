<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'key')->all()
            : [];

        return view('admin.settings.index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_hotline' => ['required', 'string', 'max:40'],
            'store_email' => ['required', 'email', 'max:120'],
            'store_address' => ['required', 'string', 'max:255'],
            'shipping_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'free_shipping_threshold' => ['required', 'integer', 'min:0', 'max:100000000'],
            'loyalty_vnd_per_point' => ['required', 'integer', 'min:1000', 'max:1000000'],
        ]);

        if (Schema::hasTable('settings')) {
            $groups = [
                'store_name' => 'general',
                'store_hotline' => 'general',
                'store_email' => 'general',
                'store_address' => 'general',
                'shipping_fee' => 'shipping',
                'free_shipping_threshold' => 'shipping',
                'loyalty_vnd_per_point' => 'loyalty',
            ];

            foreach ($validated as $key => $value) {
                DB::table('settings')->updateOrInsert(
                    ['key' => $key],
                    [
                        'value' => (string) $value,
                        'group' => $groups[$key] ?? 'general',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Đã lưu cấu hình hệ thống thành công.');
    }
}
