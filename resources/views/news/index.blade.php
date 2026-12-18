@extends('layouts.client')

@section('title', 'Tin tức')
@section('eyebrow', 'AOVU / GÓC THỜI TRANG')
@section('page_heading', 'Tin tức & cảm hứng')
@section('page_subtitle', 'Cập nhật xu hướng mới, mẹo phối đồ hằng ngày và những câu chuyện phong cách từ AOVU Shop.')

@push('styles')
<style>
.news-wrap{max-width:1440px;margin:0 auto;padding:8px var(--gutter) 84px}
.news-toolbar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;margin-bottom:26px;padding-bottom:16px;border-bottom:1px solid #e9edf4}
.news-cats{display:flex;flex-wrap:wrap;gap:8px}
.news-cat{display:inline-flex;align-items:center;padding:8px 15px;border:1px solid #e0e5ee;border-radius:999px;background:#fff;color:#303a4f;font-size:12px;font-weight:600;transition:.18s}
.news-cat:hover{border-color:#17326e;color:#17326e}
.news-cat.active{background:#164de0;border-color:#164de0;color:#fff}
.news-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
.news-card{display:flex;flex-direction:column;background:#fff;border:1px solid #e8edf5;border-radius:16px;overflow:hidden;transition:transform .22s,box-shadow .22s}
.news-card:hover{transform:translateY(-4px);box-shadow:0 16px 34px #1d355912}
.news-thumb{display:block;height:220px;background:#f3f5fa;overflow:hidden}
.news-thumb img{width:100%;height:100%;object-fit:cover;transition:transform .35s}
.news-card:hover .news-thumb img{transform:scale(1.04)}
.news-thumb-empty{width:100%;height:100%;display:grid;place-items:center;color:#939dad;font:600 12px Archivo,sans-serif;letter-spacing:.14em}
.news-body{padding:20px;display:flex;flex-direction:column;flex:1}
.news-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:11px;margin-bottom:10px}
.news-tag{color:#164de0;font-weight:700;letter-spacing:.04em}
.news-date{color:#8a94a6}
.news-title{margin:0 0 10px;font:500 20px/1.35 'Playfair Display',serif;color:#172033}
.news-title a:hover{color:#164de0}
.news-excerpt{margin:0 0 16px;color:#667085;font-size:13px;line-height:1.65}
.news-more{margin-top:auto;font-size:11px;font-weight:700;letter-spacing:.08em;color:#172033}
.news-more:hover{color:#164de0}
.news-empty{padding:52px 24px;text-align:center;border:1px dashed #d7dfec;border-radius:16px;background:#fff;color:#6c7689;font-size:14px}
.news-pagination{margin-top:32px;display:flex;justify-content:center}
@media(max-width:980px){.news-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.news-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="news-wrap">
    <div class="news-toolbar">
        <div class="news-cats">
            <a href="{{ route('news.index') }}" class="news-cat {{ empty($selectedCategory) ? 'active' : '' }}">Tất cả chủ đề</a>
            @foreach ($categories as $category)
                <a href="{{ route('news.index', ['category' => $category->slug]) }}" class="news-cat {{ $selectedCategory === $category->slug ? 'active' : '' }}">{{ $category->name }}</a>
            @endforeach
        </div>
        <span style="font-size:12px;color:#7a8599">{{ $articles->total() }} bài viết</span>
    </div>

    @if ($articles->isEmpty())
        <div class="news-empty">Chưa có bài viết được xuất bản trong chủ đề này.</div>
    @else
        <div class="news-grid">
            @foreach ($articles as $article)
                <article class="news-card">
                    <a href="{{ route('news.show', $article->slug) }}" class="news-thumb">
                        @if ($article->featured_image && Storage::disk('public')->exists($article->featured_image))
                            <img src="{{ Storage::disk('public')->url($article->featured_image) }}" alt="{{ $article->title }}" loading="lazy">
                        @else
                            <div class="news-thumb-empty">AOVU JOURNAL</div>
                        @endif
                    </a>
                    <div class="news-body">
                        <div class="news-meta">
                            @if ($article->category)
                                <a href="{{ route('news.index', ['category' => $article->category->slug]) }}" class="news-tag">{{ $article->category->name }}</a>
                            @else
                                <span class="news-tag">Tin tức</span>
                            @endif
                            <span class="news-date">{{ $article->published_at?->format('d/m/Y') }}</span>
                        </div>
                        <h2 class="news-title">
                            <a href="{{ route('news.show', $article->slug) }}">{{ $article->title }}</a>
                        </h2>
                        @if ($article->excerpt)
                            <p class="news-excerpt">{{ \Illuminate\Support\Str::limit($article->excerpt, 130) }}</p>
                        @endif
                        <a href="{{ route('news.show', $article->slug) }}" class="news-more">ĐỌC TIẾP →</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($articles->hasPages())
            <div class="news-pagination">{{ $articles->links() }}</div>
        @endif
    @endif
</div>
@endsection
