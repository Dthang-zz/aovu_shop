<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    public const STATUS_VISIBLE = 1;

    protected $table = 'danh_gias';

    public $timestamps = false;

    protected $fillable = [
        'san_pham_id',
        'tai_khoan_id',
        'chi_tiet_don_hang_id',
        'so_sao',
        'noi_dung',
        'ngay_dang',
        'trang_thai',
        'hinh_anh',
        'phan_hoi',
    ];

    protected function casts(): array
    {
        return [
            'san_pham_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'chi_tiet_don_hang_id' => 'integer',
            'so_sao' => 'integer',
            'trang_thai' => 'integer',
            'ngay_dang' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'san_pham_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }
}
