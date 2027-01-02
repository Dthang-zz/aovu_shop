<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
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
        $freeThreshold = SettingService::int('free_shipping_threshold', self::FREE_SHIPPING_THRESHOLD, 0);

        if ($subtotal <= 0) {
            return [
                'fee' => 0,
                'source' => 'empty',
                'is_fallback' => false,
                'provider' => 'AOVU Standard',
                'note' => 'Chưa có sản phẩm tính phí vận chuyển.',
                'free_shipping_threshold' => $freeThreshold,
            ];
        }

        if ($subtotal >= $freeThreshold) {
            return [
                'fee' => 0,
                'source' => 'free_threshold',
                'is_fallback' => false,
                'provider' => 'AOVU Free Shipping',
                'note' => 'Đơn hàng đủ điều kiện miễn phí vận chuyển (từ '.number_format($freeThreshold, 0, ',', '.').'₫).',
                'free_shipping_threshold' => $freeThreshold,
            ];
        }

        $toDistrictId = filter_var($destination['to_district_id'] ?? null, FILTER_VALIDATE_INT);
        $toWardCode = trim((string) ($destination['to_ward_code'] ?? ''));
        $toWardIdV2 = filter_var($destination['to_ward_id_v2'] ?? null, FILTER_VALIDATE_INT);
        $toAddressV2 = trim((string) ($destination['to_address_v2'] ?? ''));
        $isNewAddress = $toWardIdV2 !== false && $toWardIdV2 > 0 && $toAddressV2 !== '';

        if (! $isNewAddress && ($toDistrictId === false || $toDistrictId < 1 || $toWardCode === '')) {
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
        if ($isNewAddress) {
            unset($payload['to_district_id'], $payload['to_ward_code']);
            $payload['is_new_to_address'] = true;
            $payload['to_ward_id_v2'] = (int) $toWardIdV2;
            $payload['to_address_v2'] = $toAddressV2;
        }

        $fromDistrictId = filter_var(config('services.ghn.from_district_id'), FILTER_VALIDATE_INT);
        if ($fromDistrictId !== false && $fromDistrictId > 0) {
            $payload['from_district_id'] = (int) $fromDistrictId;
        }

        $fromWardCode = trim((string) config('services.ghn.from_ward_code', ''));
        if ($fromWardCode !== '') {
            $payload['from_ward_code'] = $fromWardCode;
        }

        $fromWardIdV2 = filter_var(config('services.ghn.from_ward_id_v2'), FILTER_VALIDATE_INT);
        $fromAddressV2 = trim((string) config('services.ghn.from_address_v2', ''));
        if ($fromWardIdV2 !== false && $fromWardIdV2 > 0 && $fromAddressV2 !== '') {
            unset($payload['from_district_id'], $payload['from_ward_code']);
            $payload['is_new_from_address'] = true;
            $payload['from_ward_id_v2'] = (int) $fromWardIdV2;
            $payload['from_address_v2'] = $fromAddressV2;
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

            $remaining = max(0, $freeThreshold - $subtotal);

            return [
                'fee' => (int) round((float) $fee),
                'source' => 'ghn',
                'is_fallback' => false,
                'provider' => 'Giao Hàng Nhanh (GHN)',
                'note' => 'Phí vận chuyển tính qua Giao Hàng Nhanh (GHN). Miễn phí vận chuyển cho đơn từ '
                    .number_format($freeThreshold, 0, ',', '.')
                    .'₫ (còn thiếu '.number_format($remaining, 0, ',', '.').'₫).',
                'free_shipping_threshold' => $freeThreshold,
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
     * Lấy danh sách Tỉnh/Thành phố từ GHN Master Data (có fallback danh sách Việt Nam khi chưa cấu hình).
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getProvinces(): array
    {
        if (! $this->isConfigured()) {
            return $this->fallbackProvinces();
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
     * Lấy danh sách Quận/Huyện theo Tỉnh/Thành từ GHN Master Data (có fallback nội bộ).
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function getDistricts(int $provinceId): array
    {
        if ($provinceId < 1) {
            return [];
        }

        if (! $this->isConfigured()) {
            return $this->fallbackDistricts($provinceId);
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
     * Lấy danh sách Phường/Xã theo Quận/Huyện từ GHN Master Data (có fallback nội bộ).
     *
     * @return array<int, array{code: string, name: string}>
     */
    public function getWards(int $districtId): array
    {
        if ($districtId < 1) {
            return [];
        }

        if (! $this->isConfigured()) {
            return $this->fallbackWards($districtId);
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
     * @return array<int, array{id: int, name: string}>
     */
    /** Danh mục tỉnh/thành theo mô hình hành chính 2 cấp của GHN. */
    public function getProvincesNew(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $cacheKey = 'ghn.master.provinces.v2';
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->connectTimeout(min(5, $this->timeoutSeconds()))
                ->acceptJson()
                ->withHeaders([
                    'Token' => (string) config('services.ghn.token'),
                    'ShopId' => (string) config('services.ghn.shop_id'),
                ])
                ->get($this->baseUrl().'/v3/master-data/province/all', [
                    'offset' => 0,
                    'limit' => 200,
                ]);

            $data = $response->json('data');
            if (! $response->successful() || (int) $response->json('code', 0) !== 200 || ! is_array($data)) {
                Log::warning('GHN province catalogue unavailable.', [
                    'http_status' => $response->status(),
                    'code' => $response->json('code'),
                    'message' => $response->json('message'),
                ]);

                return [];
            }

            $items = collect($data)
                ->filter(fn ($row): bool => is_array($row)
                    && isset($row['_id'], $row['name'])
                    && (int) ($row['status'] ?? 1) === 1)
                ->map(fn (array $row): array => [
                    'id' => (int) $row['_id'],
                    'name' => trim((string) $row['name']),
                ])
                ->filter(fn (array $row): bool => $row['id'] > 0 && $row['name'] !== '')
                ->values()
                ->all();

            if ($items !== []) {
                Cache::put($cacheKey, $items, now()->addHours(12));
            }

            return $items;
        } catch (Throwable $exception) {
            Log::warning('GHN province catalogue request failed.', ['error' => $exception->getMessage()]);

            return [];
        }
    }

    /** Danh mục phường/xã theo tỉnh/thành, mô hình hành chính 2 cấp. */
    public function getWardsNew(int $provinceId): array
    {
        if (! $this->isConfigured() || $provinceId < 1) {
            return [];
        }

        $cacheKey = 'ghn.master.wards.'.$provinceId;
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout($this->timeoutSeconds())
                ->connectTimeout(min(5, $this->timeoutSeconds()))
                ->acceptJson()
                ->withHeaders([
                    'Token' => (string) config('services.ghn.token'),
                    'ShopId' => (string) config('services.ghn.shop_id'),
                ])
                ->get($this->baseUrl().'/v3/master-data/ward/all-by-province-id', [
                    'province_id' => $provinceId,
                    'offset' => 0,
                    'limit' => 200,
                ]);

            $data = $response->json('data');
            if (! $response->successful() || (int) $response->json('code', 0) !== 200 || ! is_array($data)) {
                Log::warning('GHN ward catalogue unavailable.', [
                    'province_id' => $provinceId,
                    'http_status' => $response->status(),
                    'code' => $response->json('code'),
                    'message' => $response->json('message'),
                ]);

                return [];
            }

            $items = collect($data)
                ->filter(fn ($row): bool => is_array($row)
                    && isset($row['_id'], $row['name'])
                    && (int) ($row['status'] ?? 1) === 1)
                ->map(fn (array $row): array => [
                    'id' => (int) $row['_id'],
                    'name' => trim((string) $row['name']),
                ])
                ->filter(fn (array $row): bool => $row['id'] > 0 && $row['name'] !== '')
                ->values()
                ->all();

            if ($items !== []) {
                Cache::put($cacheKey, $items, now()->addHours(12));
            }

            return $items;
        } catch (Throwable $exception) {
            Log::warning('GHN ward catalogue request failed.', [
                'province_id' => $provinceId,
                'error' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    private function fallbackProvinces(): array
    {
        return [
            ['id' => 201, 'name' => 'Hà Nội'],
            ['id' => 202, 'name' => 'TP. Hồ Chí Minh'],
            ['id' => 203, 'name' => 'Đà Nẵng'],
            ['id' => 224, 'name' => 'Hải Phòng'],
            ['id' => 220, 'name' => 'Cần Thơ'],
            ['id' => 205, 'name' => 'Bình Dương'],
            ['id' => 204, 'name' => 'Đồng Nai'],
            ['id' => 249, 'name' => 'Bắc Ninh'],
            ['id' => 230, 'name' => 'Quảng Ninh'],
            ['id' => 223, 'name' => 'Thừa Thiên Huế'],
            ['id' => 208, 'name' => 'Khánh Hòa'],
            ['id' => 235, 'name' => 'Nghệ An'],
            ['id' => 234, 'name' => 'Thanh Hóa'],
            ['id' => 268, 'name' => 'Hưng Yên'],
            ['id' => 225, 'name' => 'Hải Dương'],
            ['id' => 244, 'name' => 'Thái Nguyên'],
            ['id' => 231, 'name' => 'Nam Định'],
            ['id' => 232, 'name' => 'Ninh Bình'],
            ['id' => 206, 'name' => 'Bà Rịa - Vũng Tàu'],
            ['id' => 209, 'name' => 'Lâm Đồng'],
        ];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function fallbackDistricts(int $provinceId): array
    {
        $map = [
            201 => [
                ['id' => 1482, 'name' => 'Quận Ba Đình'],
                ['id' => 1484, 'name' => 'Quận Hoàn Kiếm'],
                ['id' => 1485, 'name' => 'Quận Đống Đa'],
                ['id' => 1486, 'name' => 'Quận Hai Bà Trưng'],
                ['id' => 1488, 'name' => 'Quận Cầu Giấy'],
                ['id' => 1489, 'name' => 'Quận Thanh Xuân'],
                ['id' => 1490, 'name' => 'Quận Hoàng Mai'],
                ['id' => 1491, 'name' => 'Quận Long Biên'],
                ['id' => 1492, 'name' => 'Quận Tây Hồ'],
                ['id' => 1493, 'name' => 'Quận Nam Từ Liêm'],
                ['id' => 3440, 'name' => 'Quận Bắc Từ Liêm'],
                ['id' => 1542, 'name' => 'Quận Hà Đông'],
            ],
            202 => [
                ['id' => 1442, 'name' => 'Quận 1'],
                ['id' => 1444, 'name' => 'Quận 3'],
                ['id' => 1446, 'name' => 'Quận 4'],
                ['id' => 1447, 'name' => 'Quận 5'],
                ['id' => 1449, 'name' => 'Quận 7'],
                ['id' => 1452, 'name' => 'Quận 10'],
                ['id' => 1454, 'name' => 'Quận Bình Thạnh'],
                ['id' => 1455, 'name' => 'Quận Gò Vấp'],
                ['id' => 1457, 'name' => 'Quận Phú Nhuận'],
                ['id' => 1458, 'name' => 'Quận Tân Bình'],
                ['id' => 1461, 'name' => 'TP. Thủ Đức'],
            ],
            203 => [
                ['id' => 1526, 'name' => 'Quận Hải Châu'],
                ['id' => 1527, 'name' => 'Quận Thanh Khê'],
                ['id' => 1528, 'name' => 'Quận Sơn Trà'],
                ['id' => 1529, 'name' => 'Quận Ngũ Hành Sơn'],
                ['id' => 1530, 'name' => 'Quận Liên Chiểu'],
                ['id' => 1531, 'name' => 'Quận Cẩm Lệ'],
            ],
            224 => [
                ['id' => 1612, 'name' => 'Quận Hồng Bàng'],
                ['id' => 1613, 'name' => 'Quận Ngô Quyền'],
                ['id' => 1614, 'name' => 'Quận Lê Chân'],
                ['id' => 1615, 'name' => 'Quận Hải An'],
            ],
            220 => [
                ['id' => 1572, 'name' => 'Quận Ninh Kiều'],
                ['id' => 1573, 'name' => 'Quận Bình Thủy'],
                ['id' => 1574, 'name' => 'Quận Cái Răng'],
            ],
        ];

        return $map[$provinceId] ?? [
            ['id' => $provinceId * 10 + 1, 'name' => 'Thành phố / Trung tâm tỉnh'],
            ['id' => $provinceId * 10 + 2, 'name' => 'Quận / Huyện lân cận'],
        ];
    }

    /**
     * @return array<int, array{code: string, name: string}>
     */
    private function fallbackWards(int $districtId): array
    {
        $map = [
            1485 => [
                ['code' => '1A0415', 'name' => 'Phường Quang Trung'],
                ['code' => '1A0417', 'name' => 'Phường Trung Liệt'],
                ['code' => '1A0410', 'name' => 'Phường Láng Hạ'],
                ['code' => '1A0411', 'name' => 'Phường Láng Thượng'],
                ['code' => '1A0414', 'name' => 'Phường Ô Chợ Dừa'],
            ],
            1488 => [
                ['code' => '1A0601', 'name' => 'Phường Dịch Vọng'],
                ['code' => '1A0602', 'name' => 'Phường Dịch Vọng Hậu'],
                ['code' => '1A0603', 'name' => 'Phường Mai Dịch'],
                ['code' => '1A0607', 'name' => 'Phường Trung Hòa'],
                ['code' => '1A0608', 'name' => 'Phường Yên Hòa'],
            ],
            1442 => [
                ['code' => '20101', 'name' => 'Phường Bến Nghé'],
                ['code' => '20102', 'name' => 'Phường Bến Thành'],
                ['code' => '20104', 'name' => 'Phường Đa Kao'],
                ['code' => '20109', 'name' => 'Phường Tân Định'],
            ],
            1526 => [
                ['code' => '40101', 'name' => 'Phường Hải Châu 1'],
                ['code' => '40104', 'name' => 'Phường Thạch Thang'],
                ['code' => '40108', 'name' => 'Phường Hòa Thuận Đông'],
            ],
        ];

        return $map[$districtId] ?? [
            ['code' => $districtId.'01', 'name' => 'Phường / Xã Trung tâm'],
            ['code' => $districtId.'02', 'name' => 'Phường / Xã Khu vực 1'],
            ['code' => $districtId.'03', 'name' => 'Phường / Xã Khu vực 2'],
        ];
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
        $freeThreshold = SettingService::int('free_shipping_threshold', self::FREE_SHIPPING_THRESHOLD, 0);
        $standardFee = SettingService::int('shipping_fee', self::STANDARD_SHIPPING_FEE, 0);
        $remaining = max(0, $freeThreshold - $subtotal);

        return [
            'fee' => $standardFee,
            'source' => $source,
            'is_fallback' => true,
            'provider' => 'Biểu phí tiêu chuẩn',
            'note' => $reason.' Miễn phí vận chuyển cho đơn từ '
                .number_format($freeThreshold, 0, ',', '.')
                .'₫ (còn thiếu '.number_format($remaining, 0, ',', '.').'₫).',
            'free_shipping_threshold' => $freeThreshold,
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
