<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingService
{
    public const CACHE_KEY = 'aovu_system_settings';

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_KEY, static function (): array {
                return DB::table('settings')
                    ->pluck('value', 'key')
                    ->map(static fn ($value): string => (string) ($value ?? ''))
                    ->all();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = self::all();

        if (! array_key_exists($key, $settings) || trim((string) $settings[$key]) === '') {
            return $default;
        }

        return $settings[$key];
    }

    public static function int(string $key, int $default = 0, ?int $min = null): int
    {
        $raw = self::get($key);

        if ($raw === null || ! is_numeric($raw)) {
            $value = $default;
        } else {
            $value = (int) $raw;
        }

        if ($min !== null && $value < $min) {
            return $min;
        }

        return $value;
    }

    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Bỏ qua nếu cache driver không khả dụng trong ngữ cảnh CLI/test.
        }
    }

    /**
     * @return array<string, string>
     */
    public static function storeInfo(): array
    {
        return [
            'store_name' => (string) self::get('store_name', 'AOVU Shop'),
            'store_hotline' => (string) self::get('store_hotline', '1900 6868'),
            'store_email' => (string) self::get('store_email', 'support@aovu.vn'),
            'store_address' => (string) self::get('store_address', 'Số 68 Phố Chùa Bộc, Quận Đống Đa, Hà Nội'),
            'store_hours' => (string) self::get('store_hours', '08:30 – 22:00 (Thứ 2 – Chủ nhật)'),
            'social_facebook' => (string) self::get('social_facebook', ''),
            'social_instagram' => (string) self::get('social_instagram', ''),
            'social_tiktok' => (string) self::get('social_tiktok', ''),
        ];
    }
}
