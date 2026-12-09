<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsComment extends Model
{
    protected $fillable = [
        'news_article_id',
        'tai_khoan_id',
        'author_name',
        'content',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'news_article_id' => 'integer',
            'tai_khoan_id' => 'integer',
            'is_visible' => 'boolean',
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
}
