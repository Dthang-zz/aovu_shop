@extends('layouts.client')

@section('title', $article->seo_title ?: $article->title)
@section('meta_description', $article->seo_description ?: ($article->excerpt ?: $article->title))
@section('eyebrow', $article->category?->name ? 'AOVU / ' . mb_strtoupper($article->category->name) : 'AOVU / CẨM NANG MUA SẮM')
@section('page_heading', $article->title)
@section('page_subtitle', $article->excerpt ?: '')

@push('styles')
<style>
.article-wrap{max-width:960px;margin:0 auto;padding:8px var(--gutter) 84px;display:grid;gap:26px}
.article-back{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#164de0}
.article-preview-badge{display:inline-block;padding:6px 12px;border-radius:999px;background:#fff4db;color:#995c00;font-size:11px;font-weight:700}
.article-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;padding:28px}
.article-meta{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-bottom:18px;font-size:12px;color:#7a8599}
.article-cat{padding:4px 11px;border-radius:999px;background:#edf2ff;color:#164de0;font-weight:700}
.article-cover{width:100%;max-height:460px;object-fit:cover;border-radius:12px;margin-bottom:24px}
.article-content{color:#2c3547;font-size:15px;line-height:1.85;word-break:break-word}
.article-content p{margin:0 0 16px}
.article-content h1,.article-content h2,.article-content h3,.article-content h4,.article-content h5,.article-content h6{margin:24px 0 10px;color:#172033;line-height:1.35}
.article-content ul,.article-content ol{margin:0 0 16px;padding-left:24px}
.article-content li{margin-bottom:6px}
.article-content a{color:#164de0;text-decoration:underline}
.article-content>:last-child{margin-bottom:0}
.article-related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.article-rel-item{padding:16px;border:1px solid #e8edf5;border-radius:14px;background:#fff;display:flex;flex-direction:column;gap:6px}
.article-rel-item:hover{border-color:#164de0}
.comment-alert{padding:11px 15px;border-radius:10px;background:#eaf8f0;color:#187747;font-size:13px;margin-bottom:14px}
.comment-alert.error{background:#fff0f1;color:#b42332}
.comment-input{width:100%;padding:11px 13px;border:1px solid #dfe5ef;border-radius:10px;font-size:13px;outline:none}
.comment-input:focus{border-color:#164de0}
.comment-btn{padding:10px 20px;border:0;border-radius:999px;background:#164de0;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.comment-item{padding:15px 0;border-top:1px solid #eef2f7}
@media(max-width:760px){.article-related{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $comments = $comments ?? collect();
    $relatedArticles = $relatedArticles ?? collect();
@endphp
<div class="article-wrap">
    <div>
        <a href="{{ route('news.index') }}" class="article-back">← Quay lại danh sách bài viết &amp; cẩm nang</a>
    </div>

    @if (!empty($preview))
        <div><span class="article-preview-badge">Bản xem trước (chưa xuất bản công khai)</span></div>
    @endif

    <article class="article-card">
        <div class="article-meta">
            @if ($article->category)
                <a href="{{ route('news.index', ['category' => $article->category->slug]) }}" class="article-cat">{{ $article->category->name }}</a>
            @endif
            @if ($article->published_at)
                <span>Đăng ngày {{ $article->published_at->format('d/m/Y H:i') }}</span>
            @endif
        </div>

        @if ($article->featured_image && Storage::disk('public')->exists($article->featured_image))
            <img src="{{ Storage::disk('public')->url($article->featured_image) }}" alt="{{ $article->title }}" class="article-cover">
        @endif

        <div class="article-content">{!! $article->sanitized_content !!}</div>
    </article>

    @if ($relatedArticles->isNotEmpty())
        <section>
            <h2 style="margin:0 0 14px;font:500 22px 'Playfair Display',serif;color:#172033">Bài viết &amp; cẩm nang liên quan</h2>
            <div class="article-related">
                @foreach ($relatedArticles as $rel)
                    <a href="{{ route('news.show', $rel->slug) }}" class="article-rel-item">
                        @if ($rel->category)
                            <span style="font-size:11px;font-weight:700;color:#164de0">{{ $rel->category->name }}</span>
                        @endif
                        <strong style="font-size:14px;color:#172033">{{ $rel->title }}</strong>
                        <span style="font-size:11px;color:#8a94a6;margin-top:auto">{{ $rel->published_at?->format('d/m/Y') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (empty($preview))
        <section id="comments" class="article-card">
            <h2 style="margin:0 0 16px;font:500 22px 'Playfair Display',serif;color:#172033">
                Bình luận bài viết ({{ $comments->count() }})
            </h2>

            @if (session('success'))
                <div class="comment-alert">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="comment-alert error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('news.comments.store', $article->slug) }}" style="display:grid;gap:12px;margin-bottom:20px">
                @csrf
                @guest
                    <div>
                        <input type="text" name="author_name" value="{{ old('author_name') }}" maxlength="100" class="comment-input" placeholder="Tên của bạn *" required>
                    </div>
                @else
                    <div style="font-size:12px;color:#667085">Bình luận với tên: <strong style="color:#172033">{{ auth()->user()->ho_ten ?: 'Thành viên AOVU' }}</strong></div>
                @endguest
                <div>
                    <textarea name="content" rows="3" maxlength="1000" class="comment-input" placeholder="Chia sẻ ý kiến hoặc câu hỏi của bạn về bài viết..." required>{{ old('content') }}</textarea>
                </div>
                <div>
                    <button type="submit" class="comment-btn">Gửi bình luận</button>
                </div>
            </form>

            @forelse ($comments as $comment)
                <div class="comment-item">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:6px">
                        <strong style="font-size:13px;color:#172033">{{ $comment->author_name }}</strong>
                        <small style="color:#8a94a6;font-size:11px">{{ $comment->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                    <p style="margin:0;font-size:13.5px;color:#354054;line-height:1.65">{{ $comment->content }}</p>
                </div>
            @empty
                <p style="margin:0;color:#7a8599;font-size:13px">Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nhận!</p>
            @endforelse
        </section>
    @endif
</div>
@endsection
