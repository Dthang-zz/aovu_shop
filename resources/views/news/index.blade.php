@extends('layouts.client')
@section('title', 'Tin tức')
@section('eyebrow', 'AOVU / GÓC THỜI TRANG')
@section('page_heading', 'Xu hướng & cảm hứng')
@section('page_subtitle', 'Cập nhật xu hướng mới, bí quyết phối đồ và những câu chuyện phong cách từ AOVU.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    <div class="d-flex flex-wrap align-items-center mb-4" style="gap: 8px;">
        <a href="{{ route('news.index') }}" class="btn btn-sm {{ empty($selectedCategory) ? 'btn-dark' : 'btn-outline-secondary' }}">
            Tất cả
        </a>
        @foreach ($categories as $category)
            <a href="{{ route('news.index', ['category' => $category->slug]) }}"
                class="btn btn-sm {{ $selectedCategory === $category->slug ? 'btn-dark' : 'btn-outline-secondary' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    @if ($articles->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                Chưa có bài viết nào được xuất bản.
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($articles as $article)
                <div class="col-md-6 col-lg-4 mb-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <a href="{{ route('news.show', $article->slug) }}" class="d-block bg-light">
                            @if ($article->featured_image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image) }}" class="card-img-top" alt="{{ $article->title }}" style="height: 200px; object-fit: cover;">
                            @else
                                <div class="d-flex justify-content-center align-items-center text-muted" style="height: 200px;">
                                    <i class="far fa-newspaper fa-3x"></i>
                                </div>
                            @endif
                        </a>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                                <span>{{ $article->category?->name ?: 'Tin tức' }}</span>
                                <span>{{ $article->published_at?->format('d/m/Y') }}</span>
                            </div>
                            <h2 class="h6 font-weight-bold mb-2">
                                <a href="{{ route('news.show', $article->slug) }}" class="text-dark">{{ $article->title }}</a>
                            </h2>
                            @if ($article->excerpt)
                                <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit($article->excerpt, 120) }}</p>
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="mt-3">
            {{ $articles->links() }}
        </div>
    @endif
@endsection
