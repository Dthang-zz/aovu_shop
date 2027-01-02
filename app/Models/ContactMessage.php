<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    protected $fillable = [
        'tai_khoan_id',
        'full_name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
        'reply_message',
        'replied_at',
        'replied_by',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
        ];
    }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'replied_by');
    }
}
