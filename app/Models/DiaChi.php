<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class DiaChi extends Model
{
    protected $table = 'dia_chis';

    public $timestamps = false;

    protected $fillable = [
        'tai_khoan_id',
        'ten_nguoi_nhan',
        'sdt_nguoi_nhan',
        'tinh_thanh',
        'quan_huyen',
        'phuong_xa',
        'dia_chi_chi_tiet',
        'to_province_id',
        'to_district_id',
        'to_ward_code',
        'to_ward_id_v2',
        'is_default',
        'mac_dinh',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'mac_dinh' => 'boolean',
            'tai_khoan_id' => 'integer',
            'to_province_id' => 'integer',
            'to_district_id' => 'integer',
            'to_ward_id_v2' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $address): void {
            $hasIsDefault = Schema::hasColumn('dia_chis', 'is_default');
            $hasMacDinh = Schema::hasColumn('dia_chis', 'mac_dinh');

            if ($hasIsDefault && $hasMacDinh) {
                if ($address->isDirty('is_default') && ! $address->isDirty('mac_dinh')) {
                    $address->mac_dinh = (bool) $address->is_default;
                } elseif ($address->isDirty('mac_dinh') && ! $address->isDirty('is_default')) {
                    $address->is_default = (bool) $address->mac_dinh;
                }
            }
        });
    }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function isDefaultAddress(): bool
    {
        return (bool) ($this->attributes['is_default'] ?? false)
            || (bool) ($this->attributes['mac_dinh'] ?? false);
    }

    /**
     * Địa chỉ đầy đủ
     */
    public function getDiaChiDayDuAttribute(): string
    {
        $parts = array_filter([
            $this->dia_chi_chi_tiet,
            $this->phuong_xa,
            $this->quan_huyen,
            $this->tinh_thanh,
        ], fn ($part): bool => is_string($part) && trim($part) !== '');

        return implode(', ', $parts);
    }
}
