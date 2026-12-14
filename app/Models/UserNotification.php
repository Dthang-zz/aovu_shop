<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'tai_khoan_id',
        'type',
        'title',
        'message',
        'url',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'tai_khoan_id' => 'integer',
            'is_read' => 'boolean',
        ];
    }

    public static function notifyAccount(
        int $accountId,
        string $type,
        string $title,
        string $message,
        ?string $url = null
    ): ?self {
        if ($accountId <= 0 || ! Schema::hasTable('user_notifications')) {
            return null;
        }

        return self::query()->create([
            'tai_khoan_id' => $accountId,
            'type' => Str::limit($type, 40, ''),
            'title' => Str::limit($title, 160, ''),
            'message' => Str::limit($message, 500, ''),
            'url' => $url ? Str::limit($url, 255, '') : null,
            'is_read' => false,
        ]);
    }
}
