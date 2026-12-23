<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsComment extends Model
{
    public const STATUS_HIDDEN = 0;

    public const STATUS_VISIBLE = 1;

    protected $fillable = [
        'news_article_id',
        'tai_khoan_id',
        'parent_id',
        'author_name',
        'content',
        'status',
        'is_admin',
    ];

    protected function casts(): array
    {
        return [
            'news_article_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'parent_id' => 'integer',
            'status' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(NewsArticle::class, 'news_article_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'tai_khoan_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->with(['account', 'replies']);
    }
}
