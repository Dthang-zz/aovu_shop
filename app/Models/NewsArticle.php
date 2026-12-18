<?php

namespace App\Models;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsArticle extends Model
{
    use HasFactory;

    private const ALLOWED_CONTENT_TAGS = [
        'a',
        'b',
        'blockquote',
        'br',
        'code',
        'em',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'hr',
        'i',
        'li',
        'ol',
        'p',
        'pre',
        's',
        'strong',
        'sub',
        'sup',
        'table',
        'tbody',
        'td',
        'th',
        'thead',
        'tr',
        'u',
        'ul',
    ];

    private const DISCARDED_CONTENT_TAGS = [
        'iframe',
        'math',
        'noscript',
        'object',
        'script',
        'style',
        'svg',
        'template',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Bản nháp',
        self::STATUS_PUBLISHED => 'Đã xuất bản',
        self::STATUS_HIDDEN => 'Đang ẩn',
    ];

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'seo_title',
        'seo_description',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function getSanitizedContentAttribute(): string
    {
        $content = (string) $this->content;

        if (! preg_match('/<\s*\/?\s*[a-z][^>]*>/i', $content)) {
            return nl2br(e($content));
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorState = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="news-content-root">'.$content.'</div>',
                LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }

        if (! $loaded) {
            return nl2br(e($content));
        }

        $root = (new DOMXPath($document))->query('//*[@id="news-content-root"]')->item(0);

        if (! $root instanceof DOMNode) {
            return nl2br(e($content));
        }

        $this->sanitizeContentNode($root);

        $renderedContent = '';
        foreach ($root->childNodes as $child) {
            $renderedContent .= $document->saveHTML($child);
        }

        return $renderedContent;
    }

    protected static function booted(): void
    {
        static::creating(function (NewsArticle $article): void {
            if ($article->status === self::STATUS_PUBLISHED && $article->published_at === null) {
                $article->published_at = now();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(NewsComment::class, 'news_article_id');
    }

    public function topLevelComments(): HasMany
    {
        return $this->comments()->whereNull('parent_id');
    }

    private function sanitizeContentNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tagName = strtolower($child->tagName);

            if (in_array($tagName, self::DISCARDED_CONTENT_TAGS, true)) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            $this->sanitizeContentNode($child);

            if (! in_array($tagName, self::ALLOWED_CONTENT_TAGS, true)) {
                $parent = $child->parentNode;

                if ($parent === null) {
                    continue;
                }

                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }

                $parent->removeChild($child);

                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attribute) {
                if ($tagName === 'a'
                    && $attribute->name === 'href'
                    && $this->isSafeContentLink($attribute->value)) {
                    continue;
                }

                $child->removeAttributeNode($attribute);
            }
        }
    }

    private function isSafeContentLink(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x20]/', $url)) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return $scheme === null || in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
