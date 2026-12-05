<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GhnShippingService
{
    public const FREE_SHIPPING_THRESHOLD = 499_000;

    public const STANDARD_SHIPPING_FEE = 30_000;

    /**
     * Kiểm tra đã cấu hình tối thiểu thông tin kết nối API Giao Hàng Nhanh hay chưa.
     */
    public function isConfigured(): bool
    {
        $token = trim((string) config('services.ghn.token', ''));
        $shopId = trim((string) config('services.ghn.shop_id', ''));

        return $token !== '' && $shopId !== '' && (int) $shopId > 0;
    }

    /**
     * Tính phí vận chuyển cho đơn hàng qua GHN API, có fallback an toàn về chính sách nội bộ.
     *
     * @param  array{to_district_id?: int|string|null, to_ward_code?: string|null, weight?: int|null, length?: int|null, width?: int|null, height?: int|null}  $destination
     * @return array{
     *     fee: int,
     *     source: string,
     *     is_fallback: bool,
     *     provider: string,
     *     note: string,
     *     free_shipping_threshold: int
     * }
     */
    public function calculateShipping(int $subtotal, int $totalQuantity = 1, array $destination = []): array
    {
        if ($subtotal <= 0) {
            return [
                'fee' => 0,
                'source' => 'empty',
                'is_fallback' => false,
                'provider' => 'AOVU Standard',
                'note' => 'Chưa có sản phẩm tính phí vận chuyển.',
                'free_shipping_threshold' => self::FREE_SHIPPING_THRESHOLD,
            ];
        }

        if ($subtotal >= self::FREE_SHIPPING_THRESHOLD) {
            return [
                'fee' => 0,
                'source' => 'free_threshold',
                'is_fallback' => false,
                'provider' => 'AOVU Free Shipping',
                'note' => 'Đơn hàng đủ điều kiện miễn phí vận chuyển (từ '.number_format(self::FREE_SHIPPING_THRESHOLD, 0, ',', '.').'₫).',
                'free_shipping_threshold' => self::FREE_SHIPPING_THRESHOLD,
            ];
        }

        $toDistrictId = filter_var($destination['to_district_id'] ?? null, FILTER_VALIDATE_INT);
        $toWardCode = trim((string) ($destination['to_ward_code'] ?? ''));

        if ($toDistrictId === false || $toDistrictId < 1 || $toWardCode === '') {
            return $this->fallbackResult(
                'fallback_no_address',
                $subtotal,
                'Tạm tính theo biểu phí tiêu chuẩn (chọn Quận/Huyện & Phường/Xã để tính chính xác qua GHN).'
            );
        }

        if (! $this->isConfigured()) {
            return $this->fallbackResult(
                'fallback_unconfigured',
                $subtotal,
                'Tạm tính theo biểu phí tiêu chuẩn (chưa cấu hình kết nối Giao Hàng Nhanh).'
            );
        }

        $defaultWeight = max(100, (int) config('services.ghn.default_weight', 500));
        $weight = (int) ($destination['weight'] ?? (max(1, $totalQuantity) * $defaultWeight));
        $length = max(1, (int) ($destination['length'] ?? config('services.ghn.default_length', 25)));
        $width = max(1, (int) ($destination['width'] ?? config('services.ghn.default_width', 20)));
        $height = max(1, (int) ($destination['height'] ?? config('services.ghn.default_height', 10)));

        $payload = [
            'service_type_id' => max(1, (int) config('services.ghn.service_type_id', 2)),
            'to_district_id' => (int) $toDistrictId,
            'to_ward_code' => $toWardCode,
            'weight' => max(1, $weight),
            'length' => $length,
            'width' => $width,
            'height' => $height,
            'insurance_value' => min(5_000_000, max(0, $subtotal)),
        ];

        $fromDistrictId = filter_var(config('services.ghn.from_district_id'), FILTER_VALIDATE_INT);
        if ($fromDistrictId !== false && $fromDistrictId > 0) {
            $payload['from_district_id'] = (int) $fromDistrictId;
        }

        $fromWardCode = trim((string) config('services.ghn.from_ward_code', ''));
        if ($fromWardCode !== '') {
            $payload['from_ward_code'] = $fromWardCode;
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->connectTimeout(min(3, $this->timeoutSeconds()))
                ->acceptJson()
                ->withHeaders([
                    'Token' => (string) config('services.ghn.token'),
                    'ShopId' => (string) ((int) config('services.ghn.shop_id')),
                ])
                ->post($this->baseUrl().'/v2/shipping-order/fee', $payload);

            if (! $response->successful()) {
                Log::warning('GHN shipping fee request failed with HTTP error.', [
                    'status' => $response->status(),
                    'to_district_id' => $toDistrictId,
                    'to_ward_code' => $toWardCode,
                ]);

                return $this->fallbackResult(
                    'fallback_ghn_error',
                    $subtotal,
                    'Không kết nối được Giao Hàng Nhanh, tạm tính theo biểu phí tiêu chuẩn.'
                );
            }

            $body = $response->json();
            $code = (int) ($body['code'] ?? 0);
            $fee = $body['data']['total'] ?? null;

            if ($code !== 200 || ! is_numeric($fee) || (int) $fee < 0) {
                Log::warning('GHN shipping fee response payload invalid.', [
                    'code' => $code,
                    'message' => $body['message'] ?? null,
                    'to_district_id' => $toDistrictId,
                    'to_ward_code' => $toWardCode,
                ]);

                return $this->fallbackResult(
                    'fallback_ghn_error',
                    $subtotal,
                    'Dữ liệu cước Giao Hàng Nhanh không hợp lệ, tạm tính theo biểu phí tiêu chuẩn.'
                );
            }

            $remaining = max(0, self::FREE_SHIPPING_THRESHOLD - $subtotal);

            return [
                'fee' => (int) round((float) $fee),
                'source' => 'ghn',
                'is_fallback' => false,
                'provider' => 'Giao Hàng Nhanh (GHN)',
                'note' => 'Phí vận chuyển tính qua Giao Hàng Nhanh (GHN). Miễn phí vận chuyển cho đơn từ '
                    .number_format(self::FREE_SHIPPING_THRESHOLD, 0, ',', '.')
                    .'₫ (còn thiếu '.number_format($remaining, 0, ',', '.').'₫).',
                'free_shipping_threshold' => self::FREE_SHIPPING_THRESHOLD,
            ];
        } catch (Throwable $exception) {
            Log::warning('GHN shipping fee request threw exception.', [
                'error' => $exception->getMessage(),
                'to_district_id' => $toDistrictId,
                'to_ward_code' => $toWardCode,
            ]);

            return $this->fallbackResult(
                'fallback_ghn_error',
                $subtotal,
                'Kết nối Giao Hàng Nhanh gián đoạn, tạm tính theo biểu phí tiêu chuẩn.'
            );
        }
    }

    /**
     * Lấy danh sách Tỉnh/Thành phố từ GHN Master Data (trả về mảng rỗng nếu lỗi hoặc chưa cấu hình).
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getProvinces(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders(['Token' => (string) config('services.ghn.token')])
                ->get($this->baseUrl().'/master-data/province');

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                return [];
            }

            return collect($data)
                ->filter(fn ($row): bool => is_array($row) && isset($row['ProvinceID'], $row['ProvinceName']))
                ->map(fn (array $row): array => [
                    'id' => (int) $row['ProvinceID'],
                    'name' => (string) $row['ProvinceName'],
                ])
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Lấy danh sách Quận/Huyện theo Tỉnh/Thành từ GHN Master Data.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getDistricts(int $provinceId): array
    {
        if (! $this->isConfigured() || $provinceId < 1) {
            return [];
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders(['Token' => (string) config('services.ghn.token')])
                ->get($this->baseUrl().'/master-data/district', [
                    'province_id' => $provinceId,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                return [];
            }

            return collect($data)
                ->filter(fn ($row): bool => is_array($row) && isset($row['DistrictID'], $row['DistrictName']))
                ->map(fn (array $row): array => [
                    'id' => (int) $row['DistrictID'],
                    'name' => (string) $row['DistrictName'],
                ])
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Lấy danh sách Phường/Xã theo Quận/Huyện từ GHN Master Data.
     *
     * @return array<int, array{code: string, name: string}>
     */
    public function getWards(int $districtId): array
    {
        if (! $this->isConfigured() || $districtId < 1) {
            return [];
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders(['Token' => (string) config('services.ghn.token')])
                ->get($this->baseUrl().'/master-data/ward', [
                    'district_id' => $districtId,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                return [];
            }

            return collect($data)
                ->filter(fn ($row): bool => is_array($row) && isset($row['WardCode'], $row['WardName']))
                ->map(fn (array $row): array => [
                    'code' => (string) $row['WardCode'],
                    'name' => (string) $row['WardName'],
                ])
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{
     *     fee: int,
     *     source: string,
     *     is_fallback: bool,
     *     provider: string,
     *     note: string,
     *     free_shipping_threshold: int
     * }
     */
    private function fallbackResult(string $source, int $subtotal, string $reason): array
    {
        $remaining = max(0, self::FREE_SHIPPING_THRESHOLD - $subtotal);

        return [
            'fee' => self::STANDARD_SHIPPING_FEE,
            'source' => $source,
            'is_fallback' => true,
            'provider' => 'Biểu phí tiêu chuẩn',
            'note' => $reason.' Miễn phí vận chuyển cho đơn từ '
                .number_format(self::FREE_SHIPPING_THRESHOLD, 0, ',', '.')
                .'₫ (còn thiếu '.number_format($remaining, 0, ',', '.').'₫).',
            'free_shipping_threshold' => self::FREE_SHIPPING_THRESHOLD,
        ];
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.ghn.base_url', 'https://online-gateway.ghn.vn/shiip/public-api'), '/');
    }

    private function timeoutSeconds(): int
    {
        return max(1, min(10, (int) config('services.ghn.timeout', 4)));
    }
}
