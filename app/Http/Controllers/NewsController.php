<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\NewsComment;
use App\Models\TaiKhoan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ? $article->topLevelComments()
                ->with(['account', 'replies'])
                ->where('status', NewsComment::STATUS_VISIBLE)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10)
            : collect();
        $commentCount = Schema::hasTable('news_comments')
            ? $article->comments()
                ->where('status', NewsComment::STATUS_VISIBLE)
                ->count()
            : 0;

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
            'commentCount' => $commentCount,
            'relatedArticles' => $relatedArticles,
            'preview' => false,
        ]);
    }

    public function storeComment(Request $request, string $slug): RedirectResponse
    {
        $article = $this->publishedArticle($slug);
        $account = $request->user();
        abort_unless($account instanceof TaiKhoan, 403);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
            'content.max' => 'Bình luận không vượt quá 2000 ký tự.',
        ]);

        NewsComment::create([
            'news_article_id' => $article->id,
            'tai_khoan_id' => $account->id,
            'author_name' => trim($account->ho_ten) ?: 'Thành viên AOVU',
            'content' => trim((string) $validated['content']),
            'status' => NewsComment::STATUS_HIDDEN,
            'is_admin' => false,
        ]);

        return redirect()
            ->to(route('news.show', $article->slug).'#comments')
            ->with('success', 'Bình luận đã được gửi và đang chờ quản trị viên duyệt.');
    }

    public function replyComment(Request $request, string $slug, NewsComment $comment): RedirectResponse
    {
        $article = $this->publishedArticle($slug);
        $account = $request->user();
        abort_unless($account instanceof TaiKhoan, 403);
        abort_unless(
            $comment->news_article_id === $article->id && $comment->status,
            404
        );

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung trả lời.',
            'content.max' => 'Nội dung trả lời không vượt quá 2000 ký tự.',
        ]);

        NewsComment::query()->create([
            'news_article_id' => $article->id,
            'tai_khoan_id' => $account->id,
            'parent_id' => $comment->id,
            'author_name' => trim($account->ho_ten) ?: 'Thành viên AOVU',
            'content' => trim((string) $validated['content']),
            'status' => NewsComment::STATUS_HIDDEN,
            'is_admin' => false,
        ]);

        return redirect()
            ->to(route('news.show', $article->slug).'#comments')
            ->with('success', 'Trả lời đã được gửi và đang chờ quản trị viên duyệt.');
    }

    public function updateComment(Request $request, string $slug, NewsComment $comment): RedirectResponse
    {
        $article = $this->publishedArticle($slug);
        $this->authorizeCommentOwner($request, $article, $comment);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung bình luận.',
            'content.max' => 'Bình luận không vượt quá 2000 ký tự.',
        ]);

        $comment->update([
            'content' => trim((string) $validated['content']),
            'status' => NewsComment::STATUS_HIDDEN,
        ]);

        return redirect()
            ->to(route('news.show', $article->slug).'#comments')
            ->with('success', 'Bình luận đã được cập nhật và đang chờ quản trị viên duyệt lại.');
    }

    public function destroyComment(Request $request, string $slug, NewsComment $comment): RedirectResponse
    {
        $article = $this->publishedArticle($slug);
        $this->authorizeCommentOwner($request, $article, $comment);
        $comment->delete();

        return redirect()
            ->to(route('news.show', $article->slug).'#comments')
            ->with('success', 'Đã xóa bình luận.');
    }

    private function publishedArticle(string $slug): NewsArticle
    {
        return NewsArticle::query()
            ->where('slug', $slug)
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();
    }

    private function authorizeCommentOwner(Request $request, NewsArticle $article, NewsComment $comment): void
    {
        abort_unless(
            $comment->news_article_id === $article->id
                && $comment->tai_khoan_id === $request->user()?->getAuthIdentifier(),
            403
        );
    }
}
