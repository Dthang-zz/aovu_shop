<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\NewsComment;
use App\Models\TaiKhoan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NewsCommentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['0', '1'])],
            'article_id' => ['nullable', 'integer', 'exists:news_articles,id'],
        ]);

        $commentsQuery = NewsComment::query()
            ->with(['account', 'article'])
            ->withCount('replies');

        $searchTerm = trim((string) ($filters['q'] ?? ''));
        if ($searchTerm !== '') {
            $commentsQuery->where(function (Builder $query) use ($searchTerm): void {
                $query->where('content', 'like', "%{$searchTerm}%")
                    ->orWhere('author_name', 'like', "%{$searchTerm}%")
                    ->orWhereHas('account', fn (Builder $accountQuery) => $accountQuery
                        ->where('ho_ten', 'like', "%{$searchTerm}%"));
            });
        }

        if (isset($filters['status'])) {
            $commentsQuery->where('status', (int) $filters['status']);
        }

        if (isset($filters['article_id'])) {
            $commentsQuery->where('news_article_id', $filters['article_id']);
        }

        return view('admin.news-comments.index', [
            'comments' => $commentsQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'articles' => NewsArticle::query()
                ->orderByDesc('published_at')
                ->orderBy('title')
                ->get(['id', 'title', 'slug', 'status', 'published_at']),
            'filters' => $filters,
        ]);
    }

    public function updateStatus(Request $request, NewsComment $comment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['0', '1'])],
        ]);

        $comment->update([
            'status' => (int) $validated['status'],
        ]);

        return back()->with(
            'success',
            $comment->status
                ? 'Đã duyệt và hiển thị bình luận.'
                : 'Đã ẩn bình luận.'
        );
    }

    public function reply(Request $request, NewsComment $comment): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung phản hồi.',
            'content.max' => 'Phản hồi không vượt quá 5000 ký tự.',
        ]);

        $account = $request->user();
        abort_unless($account instanceof TaiKhoan, 403);

        NewsComment::query()->create([
            'news_article_id' => $comment->news_article_id,
            'tai_khoan_id' => $account->id,
            'parent_id' => $comment->id,
            'author_name' => trim($account->ho_ten) ?: 'Quản trị viên',
            'content' => trim((string) $validated['content']),
            'status' => NewsComment::STATUS_VISIBLE,
            'is_admin' => true,
        ]);

        return back()->with('success', 'Đã gửi phản hồi của quản trị viên.');
    }

    public function destroy(NewsComment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('success', 'Đã xóa bình luận và các trả lời liên quan.');
    }
}
