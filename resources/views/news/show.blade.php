@extends('layouts.client')
@section('title', $article->seo_title ?: $article->title)
@section('eyebrow', 'AOVU / GÓC THỜI TRANG')
@section('page_heading', $article->title)
@section('page_subtitle', $article->excerpt ?: 'Khám phá thêm những chia sẻ và cảm hứng thời trang từ AOVU.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    <a href="{{ route('news.index') }}" class="btn btn-link px-0 mb-3 text-dark">
        <i class="fas fa-arrow-left mr-1"></i>Quay lại danh sách tin tức
    </a>

    @if (!empty($preview))
        <div class="alert alert-warning">
            <i class="fas fa-eye mr-1"></i><strong>Bản xem trước</strong> — Bài viết này chưa được xuất bản công khai.
        </div>
    @endif

    <article class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center small text-muted mb-3" style="gap: 12px;">
                @if ($article->category)
                    <span class="badge badge-light border">{{ $article->category->name }}</span>
                @endif
                @if ($article->published_at)
                    <span><i class="far fa-calendar-alt mr-1"></i>{{ $article->published_at->format('d/m/Y H:i') }}</span>
                @endif
            </div>

            @if ($article->featured_image)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image) }}" class="img-fluid rounded mb-4 w-100" alt="{{ $article->title }}" style="max-height: 440px; object-fit: cover;">
            @endif

            @if ($article->excerpt)
                <p class="lead text-muted">{{ $article->excerpt }}</p>
            @endif

            <div class="text-dark" style="line-height: 1.75;">
                {!! nl2br(e($article->content)) !!}
            </div>
        </div>
    </article>
@endsection
