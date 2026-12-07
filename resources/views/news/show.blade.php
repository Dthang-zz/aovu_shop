@extends('layouts.client')

@section('title', $article->seo_title ?: $article->title)
@section('meta_description', $article->seo_description ?: ($article->excerpt ?: $article->title))
@section('eyebrow', $article->category?->name ? 'AOVU / ' . mb_strtoupper($article->category->name) : 'AOVU / TIN TỨC')
@section('page_heading', $article->title)
@section('page_subtitle', $article->excerpt ?: '')

@push('styles')
<style>
.article-wrap{max-width:960px;margin:0 auto;padding:8px var(--gutter) 84px}
.article-back{display:inline-flex;align-items:center;gap:6px;margin-bottom:20px;font-size:12px;font-weight:700;color:#164de0}
.article-preview-badge{display:inline-block;margin-bottom:16px;padding:6px 12px;border-radius:999px;background:#fff4db;color:#995c00;font-size:11px;font-weight:700}
.article-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;padding:28px}
.article-meta{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-bottom:18px;font-size:12px;color:#7a8599}
.article-cat{padding:4px 11px;border-radius:999px;background:#edf2ff;color:#164de0;font-weight:700}
.article-cover{width:100%;max-height:460px;object-fit:cover;border-radius:12px;margin-bottom:24px}
.article-content{color:#2c3547;font-size:15px;line-height:1.85;word-break:break-word}
</style>
@endpush

@section('content')
<div class="article-wrap">
    <a href="{{ route('news.index') }}" class="article-back">← Quay lại danh sách tin tức</a>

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

        @if ($article->featured_image)
            <img src="{{ Storage::disk('public')->url($article->featured_image) }}" alt="{{ $article->title }}" class="article-cover">
        @endif

        <div class="article-content">{!! nl2br(e($article->content)) !!}</div>
    </article>
</div>
@endsection
