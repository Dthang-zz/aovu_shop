<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GioHang extends Model
{
    protected $table = 'gio_hangs';

    protected $fillable = [
        'tai_khoan_id',
    ];

    protected function casts(): array
    {
        return [
            'tai_khoan_id' => 'integer',
        ];
    }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function chiTiets(): HasMany
    {
        return $this->hasMany(ChiTietGioHang::class, 'gio_hang_id');
    }

    public function items(): HasMany
    {
        return $this->chiTiets();
    }
}
