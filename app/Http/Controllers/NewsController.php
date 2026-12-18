<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\NewsComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);
        $categorySlug = $filters['category'] ?? null;
        $searchQuery = trim($filters['q'] ?? '');
        $sortOrder = $filters['sort'] ?? 'newest';

        $articles = NewsArticle::query()
            ->with('category')
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->when($searchQuery, function (Builder $query, string $search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug, function (Builder $query, string $slug): void {
                $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('slug', $slug)
                    ->where('is_active', true));
            })
            ->orderBy('published_at', $sortOrder === 'oldest' ? 'asc' : 'desc')
            ->paginate(12)
            ->withQueryString();

        return view('news.index', [
            'articles' => $articles,
            'categories' => NewsCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedCategory' => $categorySlug,
            'searchQuery' => $searchQuery,
            'sortOrder' => $sortOrder,
        ]);
    }

    public function show(string $slug): View
    {
        $article = NewsArticle::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();

        $comments = Schema::hasTable('news_comments')
            ? NewsComment::query()
                ->where('news_article_id', $article->id)
                ->where('is_visible', true)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : collect();

        $relatedArticles = NewsArticle::query()
            ->with('category')
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn (Builder $q) => $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$article->category_id]))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('news.show', [
            'article' => $article,
            'comments' => $comments,
            'relatedArticles' => $relatedArticles,
            'preview' => false,
        ]);
    }

    public function storeComment(Request $request, string $slug): RedirectResponse
    {
        $article = NewsArticle::query()
            ->where('slug', $slug)
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();

        $rules = [
            'content' => ['required', 'string', 'max:1000'],
        ];
        if (! Auth::check()) {
            $rules['author_name'] = ['required', 'string', 'max:100'];
        }

        $validated = $request->validate($rules, [
            'author_name.required' => 'Vui lòng nhập tên của bạn.',
            'author_name.max' => 'Tên không vượt quá 100 ký tự.',
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
            'content.max' => 'Bình luận không vượt quá 1000 ký tự.',
        ]);

        $authorName = Auth::check()
            ? (trim((string) (Auth::user()->ho_ten ?? '')) ?: 'Thành viên AOVU')
            : trim((string) $validated['author_name']);

        NewsComment::create([
            'news_article_id' => $article->id,
            'tai_khoan_id' => Auth::id(),
            'author_name' => $authorName,
            'content' => trim((string) $validated['content']),
            'is_visible' => true,
        ]);

        return redirect()
            ->to(route('news.show', $article->slug).'#comments')
            ->with('success', 'Cảm ơn bạn đã gửi bình luận!');
    }
}
