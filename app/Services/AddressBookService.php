<?php

namespace App\Services;

use App\Models\DiaChi;
use App\Models\TaiKhoan;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddressBookService
{
    /**
     * Lấy danh sách sổ địa chỉ của tài khoản (ưu tiên địa chỉ mặc định lên đầu).
     *
     * @return EloquentCollection<int, DiaChi>
     */
    public function listForAccount(int $accountId): EloquentCollection
    {
        if (! Schema::hasTable('dia_chis')) {
            return new EloquentCollection();
        }

        $query = DiaChi::query()->where('tai_khoan_id', $accountId);

        if (Schema::hasColumn('dia_chis', 'is_default')) {
            $query->orderByDesc('is_default');
        }
        if (Schema::hasColumn('dia_chis', 'mac_dinh')) {
            $query->orderByDesc('mac_dinh');
        }

        return $query->orderByDesc('id')->get();
    }

    public function findForAccount(int $accountId, int $addressId): ?DiaChi
    {
        if (! Schema::hasTable('dia_chis')) {
            return null;
        }

        return DiaChi::query()
            ->where('tai_khoan_id', $accountId)
            ->whereKey($addressId)
            ->first();
    }

    public function getDefaultOrLatestForAccount(int $accountId): ?DiaChi
    {
        if (! Schema::hasTable('dia_chis')) {
            return null;
        }

        $defaultQuery = DiaChi::query()->where('tai_khoan_id', $accountId);

        $hasIsDefault = Schema::hasColumn('dia_chis', 'is_default');
        $hasMacDinh = Schema::hasColumn('dia_chis', 'mac_dinh');

        if ($hasIsDefault || $hasMacDinh) {
            $defaultAddress = (clone $defaultQuery)
                ->where(function ($query) use ($hasIsDefault, $hasMacDinh): void {
                    if ($hasIsDefault && $hasMacDinh) {
                        $query->where('is_default', true)->orWhere('mac_dinh', true);
                    } elseif ($hasIsDefault) {
                        $query->where('is_default', true);
                    } else {
                        $query->where('mac_dinh', true);
                    }
                })
                ->orderByDesc('id')
                ->first();

            if ($defaultAddress !== null) {
                return $defaultAddress;
            }
        }

        return $defaultQuery->orderByDesc('id')->first();
    }

    /**
     * Tạo địa chỉ mới trong DB::transaction(), đảm bảo mỗi tài khoản chỉ có tối đa 1 địa chỉ mặc định.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAddress(int $accountId, array $data): DiaChi
    {
        return DB::transaction(function () use ($accountId, $data): DiaChi {
            $this->lockAccount($accountId);

            $existingCount = DiaChi::query()
                ->where('tai_khoan_id', $accountId)
                ->lockForUpdate()
                ->count();

            $requestedDefault = (bool) ($data['is_default'] ?? $data['mac_dinh'] ?? false);
            $shouldBeDefault = $requestedDefault || $existingCount === 0;

            if ($shouldBeDefault) {
                $this->clearDefaultFlags($accountId);
            }

            $payload = array_merge(
                ['tai_khoan_id' => $accountId],
                $this->normalizeAddressColumns($data),
                $this->defaultColumnsPayload($shouldBeDefault)
            );

            return DiaChi::query()->create($this->filterExistingColumns($payload));
        });
    }

    /**
     * Cập nhật địa chỉ trong DB::transaction(), đảm bảo tối đa 1 địa chỉ mặc định.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAddress(int $accountId, DiaChi $address, array $data): DiaChi
    {
        abort_unless((int) $address->tai_khoan_id === $accountId, 403);

        return DB::transaction(function () use ($accountId, $address, $data): DiaChi {
            $this->lockAccount($accountId);

            $lockedAddress = DiaChi::query()
                ->where('tai_khoan_id', $accountId)
                ->whereKey($address->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $hasExplicitDefault = array_key_exists('is_default', $data) || array_key_exists('mac_dinh', $data);
            $shouldBeDefault = $hasExplicitDefault
                ? (bool) ($data['is_default'] ?? $data['mac_dinh'] ?? false)
                : $lockedAddress->isDefaultAddress();

            if ($shouldBeDefault) {
                $this->clearDefaultFlags($accountId, (int) $lockedAddress->getKey());
            }

            $payload = array_merge(
                $this->normalizeAddressColumns($data),
                $this->defaultColumnsPayload($shouldBeDefault)
            );

            $lockedAddress->fill($this->filterExistingColumns($payload));
            $lockedAddress->save();

            return $lockedAddress->fresh() ?? $lockedAddress;
        });
    }

    /**
     * Đặt 1 địa chỉ làm mặc định và hạ cờ mặc định của mọi địa chỉ còn lại trong DB::transaction().
     */
    public function setDefault(int $accountId, DiaChi $address): DiaChi
    {
        abort_unless((int) $address->tai_khoan_id === $accountId, 403);

        return DB::transaction(function () use ($accountId, $address): DiaChi {
            $this->lockAccount($accountId);

            $lockedAddress = DiaChi::query()
                ->where('tai_khoan_id', $accountId)
                ->whereKey($address->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->clearDefaultFlags($accountId);

            $lockedAddress->fill($this->defaultColumnsPayload(true));
            $lockedAddress->save();

            return $lockedAddress->fresh() ?? $lockedAddress;
        });
    }

    /**
     * Xóa địa chỉ; nếu địa chỉ bị xóa là mặc định thì tự chuyển mặc định cho địa chỉ gần nhất còn lại.
     */
    public function deleteAddress(int $accountId, DiaChi $address): void
    {
        abort_unless((int) $address->tai_khoan_id === $accountId, 403);

        DB::transaction(function () use ($accountId, $address): void {
            $this->lockAccount($accountId);

            $lockedAddress = DiaChi::query()
                ->where('tai_khoan_id', $accountId)
                ->whereKey($address->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $wasDefault = $lockedAddress->isDefaultAddress();
            $lockedAddress->delete();

            if ($wasDefault) {
                $fallback = DiaChi::query()
                    ->where('tai_khoan_id', $accountId)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($fallback !== null) {
                    $this->clearDefaultFlags($accountId);
                    $fallback->fill($this->defaultColumnsPayload(true));
                    $fallback->save();
                }
            }
        });
    }

    private function lockAccount(int $accountId): void
    {
        if (Schema::hasTable('tai_khoans')) {
            TaiKhoan::query()->whereKey($accountId)->lockForUpdate()->first();
        }
    }

    private function clearDefaultFlags(int $accountId, ?int $exceptAddressId = null): void
    {
        $payload = $this->defaultColumnsPayload(false);
        if ($payload === []) {
            return;
        }

        $query = DiaChi::query()->where('tai_khoan_id', $accountId);
        if ($exceptAddressId !== null) {
            $query->where('id', '!=', $exceptAddressId);
        }

        $query->update($payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeAddressColumns(array $data): array
    {
        $provinceId = filter_var($data['to_province_id'] ?? null, FILTER_VALIDATE_INT);
        $districtId = filter_var($data['to_district_id'] ?? null, FILTER_VALIDATE_INT);
        $wardCode = trim((string) ($data['to_ward_code'] ?? ''));
        $wardIdV2 = filter_var($data['to_ward_id_v2'] ?? null, FILTER_VALIDATE_INT);

        $detail = trim((string) ($data['dia_chi_chi_tiet'] ?? ''));
        if ($detail === '' && isset($data['dia_chi_nguoi_nhan'])) {
            $detail = trim((string) $data['dia_chi_nguoi_nhan']);
        }

        return [
            'ten_nguoi_nhan' => trim((string) ($data['ten_nguoi_nhan'] ?? '')),
            'sdt_nguoi_nhan' => trim((string) ($data['sdt_nguoi_nhan'] ?? '')),
            'dia_chi_chi_tiet' => mb_substr($detail, 0, 255),
            'tinh_thanh' => isset($data['tinh_thanh']) && trim((string) $data['tinh_thanh']) !== ''
                ? trim((string) $data['tinh_thanh'])
                : null,
            'quan_huyen' => isset($data['quan_huyen']) && trim((string) $data['quan_huyen']) !== ''
                ? trim((string) $data['quan_huyen'])
                : null,
            'phuong_xa' => isset($data['phuong_xa']) && trim((string) $data['phuong_xa']) !== ''
                ? trim((string) $data['phuong_xa'])
                : null,
            'to_province_id' => ($provinceId !== false && $provinceId > 0) ? (int) $provinceId : null,
            'to_district_id' => ($districtId !== false && $districtId > 0) ? (int) $districtId : null,
            'to_ward_code' => $wardCode !== '' ? $wardCode : null,
            'to_ward_id_v2' => ($wardIdV2 !== false && $wardIdV2 > 0) ? (int)$wardIdV2 : null,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function defaultColumnsPayload(bool $isDefault): array
    {
        $payload = [];
        if (Schema::hasColumn('dia_chis', 'is_default')) {
            $payload['is_default'] = $isDefault;
        }
        if (Schema::hasColumn('dia_chis', 'mac_dinh')) {
            $payload['mac_dinh'] = $isDefault;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function filterExistingColumns(array $payload): array
    {
        return array_filter(
            $payload,
            fn (string $column): bool => Schema::hasColumn('dia_chis', $column),
            ARRAY_FILTER_USE_KEY
        );
    }
}
