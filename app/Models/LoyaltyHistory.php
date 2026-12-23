<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyHistory extends Model
{
    public const TYPE_EARN = 'earn';

    public const TYPE_REDEEM = 'redeem';

    protected $table = 'doi_diem_lich_sus';

    protected $fillable = [
        'tai_khoan_id',
        'diem_thay_doi',
        'diem_sau_giao_dich',
        'loai',
        'mo_ta',
        'don_hang_id',
        'phan_qua_id',
        'voucher_code',
    ];

    protected function casts(): array
    {
        return [
            'tai_khoan_id' => 'integer',
            'diem_thay_doi' => 'integer',
            'diem_sau_giao_dich' => 'integer',
            'don_hang_id' => 'integer',
            'phan_qua_id' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }
}
