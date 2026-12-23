@extends('layouts.admin')

@section('title', 'Quản lý bình luận bài viết')
@section('page-heading', 'Bình luận bài viết')
@section('page-subheading', 'Duyệt thảo luận, phản hồi khách hàng và quản lý bình luận theo bài viết.')
@section('breadcrumb', 'Bình luận bài viết')

@section('content')
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter text-primary mr-2"></i>Tìm kiếm và lọc</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.news-comments.index') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-lg-4 col-md-6">
                    <label for="q">Từ khóa</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Nội dung hoặc tên người gửi...">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label for="status">Trạng thái</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">Tất cả trạng thái</option>
                        <option value="1" @selected(($filters['status'] ?? '') === '1')>Hiển thị</option>
                        <option value="0" @selected(($filters['status'] ?? '') === '0')>Ẩn / Chờ duyệt</option>
                    </select>
                </div>
                <div class="form-group col-lg-3 col-md-8">
                    <label for="article_id">Bài viết</label>
                    <select id="article_id" name="article_id" class="form-control">
                        <option value="">Tất cả bài viết</option>
                        @foreach ($articles as $article)
                            <option value="{{ $article->id }}" @selected((string) ($filters['article_id'] ?? '') === (string) $article->id)>
                                {{ \Illuminate\Support\Str::limit($article->title, 70) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-lg-2 col-md-4 mb-0">
                    <button type="submit" class="btn btn-primary mr-1" aria-label="Áp dụng bộ lọc"><i class="fas fa-search"></i> Lọc</button>
                    <a href="{{ route('admin.news-comments.index') }}" class="btn btn-default" aria-label="Xóa bộ lọc"><i class="fas fa-redo"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title"><i class="far fa-comments text-primary mr-2"></i>Danh sách bình luận</h3>
        <span class="text-muted small">{{ number_format($comments->total()) }} kết quả</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th class="pl-3">ID</th>
                    <th>Người gửi</th>
                    <th>Bài viết</th>
                    <th>Nội dung</th>
                    <th>Ngày gửi</th>
                    <th>Trạng thái</th>
                    <th class="text-right pr-3">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($comments as $comment)
                    <tr>
                        <td class="pl-3">{{ $comment->id }}</td>
                        <td style="min-width:150px">
                            <div class="font-weight-bold">{{ $comment->author_name ?: ($comment->account?->ho_ten ?: 'Thành viên AOVU') }}</div>
                            @if ($comment->is_admin)
                                <span class="badge badge-primary">Quản trị viên</span>
                            @endif
                            @if ($comment->parent_id)
                                <div class="small text-muted">Trả lời #{{ $comment->parent_id }}</div>
                            @endif
                        </td>
                        <td style="min-width:190px">
                            @if ($comment->article)
                                @if ($comment->article->status === \App\Models\NewsArticle::STATUS_PUBLISHED && $comment->article->published_at?->isPast())
                                    <a href="{{ route('news.show', $comment->article->slug) }}" target="_blank" rel="noopener">{{ $comment->article->title }}</a>
                                @else
                                    <a href="{{ route('admin.news.preview', $comment->article) }}" target="_blank" rel="noopener">{{ $comment->article->title }}</a>
                                @endif
                            @else
                                <span class="text-muted">Bài viết đã xóa</span>
                            @endif
                        </td>
                        <td style="min-width:240px;white-space:pre-line">{{ \Illuminate\Support\Str::limit($comment->content, 220) }}</td>
                        <td class="text-nowrap">{{ $comment->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            @if ($comment->status)
                                <span class="badge badge-success">Hiển thị</span>
                            @else
                                <span class="badge badge-warning">Ẩn / Chờ duyệt</span>
                            @endif
                            @if ($comment->replies_count > 0)
                                <div class="small text-muted mt-1">{{ $comment->replies_count }} trả lời</div>
                            @endif
                        </td>
                        <td class="text-right pr-3" style="min-width:220px">
                            <div class="d-flex justify-content-end flex-wrap" style="gap:6px">
                                <form method="POST" action="{{ route('admin.news-comments.status', $comment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $comment->status ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-sm {{ $comment->status ? 'btn-outline-secondary' : 'btn-success' }}">
                                        {{ $comment->status ? 'Ẩn' : 'Duyệt / Hiện' }}
                                    </button>
                                </form>
                                <details>
                                    <summary class="btn btn-sm btn-primary">Trả lời</summary>
                                    <form method="POST" action="{{ route('admin.news-comments.reply', $comment) }}" class="text-left mt-2" style="min-width:240px">
                                        @csrf
                                        <textarea name="content" rows="3" maxlength="5000" required class="form-control mb-2" placeholder="Phản hồi với nhãn Quản trị viên..."></textarea>
                                        <button type="submit" class="btn btn-primary btn-sm">Gửi phản hồi</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.news-comments.destroy', $comment) }}" onsubmit="return confirm('Xóa bình luận này và toàn bộ trả lời bên dưới?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="far fa-comment-dots fa-2x d-block mb-2"></i>Không tìm thấy bình luận phù hợp.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($comments->hasPages())
        <div class="card-footer bg-white">{{ $comments->links() }}</div>
    @endif
</div>
@endsection
