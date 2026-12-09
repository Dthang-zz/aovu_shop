@extends('layouts.client')
@section('title', 'Sản phẩm')
@section('eyebrow', 'AOVU / CỬA HÀNG')
@section('page_heading', 'Bộ sưu tập thời trang')
@section('page_subtitle', 'Khám phá những thiết kế mới nhất của AOVU. Tìm kiếm phong cách phù hợp với bạn và lựa chọn sản phẩm yêu thích.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    @if ($banners->isNotEmpty())
        <section class="mb-4" aria-label="Banner nổi bật">
            <div id="storefrontBannerCarousel" class="carousel slide rounded overflow-hidden shadow-sm" data-ride="carousel">
                <div class="carousel-inner">
                    @foreach ($banners as $index => $banner)
                        @php
                            $bannerUrl = \Illuminate\Support\Str::startsWith($banner->image_path, ['http://', 'https://'])
                                ? $banner->image_path
                                : \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path);
                        @endphp
                        <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                            @if ($banner->link_url)
                                <a href="{{ $banner->link_url }}" class="d-block position-relative">
                            @endif
                            <img src="{{ $bannerUrl }}" class="d-block w-100" alt="{{ $banner->title }}" style="max-height: 360px; object-fit: cover;">
                            <div class="carousel-caption d-none d-md-block bg-dark px-3 py-2 rounded" style="opacity: 0.85;">
                                <h2 class="h5 mb-0 text-white">{{ $banner->title }}</h2>
                            </div>
                            @if ($banner->link_url)
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($banners->count() > 1)
                    <a class="carousel-control-prev" href="#storefrontBannerCarousel" role="button" data-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only">Trước</span>
                    </a>
                    <a class="carousel-control-next" href="#storefrontBannerCarousel" role="button" data-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only">Sau</span>
                    </a>
                @endif
            </div>
        </section>
    @endif

    <form method="GET" action="{{ route('shop.products.index') }}" class="card mb-4 border-0 shadow-sm">
        <div class="card-body py-3">
            <div class="form-row align-items-end">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label for="shop-search" class="small font-weight-bold text-muted mb-1">Tìm kiếm</label>
                    <input id="shop-search" type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Tên hoặc mã sản phẩm...">
                </div>
                @if (!empty($categories) && $categories->isNotEmpty())
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label for="shop-category" class="small font-weight-bold text-muted mb-1">Danh mục</label>
                        <select id="shop-category" name="category" class="form-control form-control-sm">
                            <option value="">Tất cả danh mục</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) ($filters['category'] ?? 0) === (int) $category->id)>{{ $category->ten_danh_muc }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3 mb-2 mb-md-0">
                    <label for="shop-sort" class="small font-weight-bold text-muted mb-1">Sắp xếp</label>
                    <select id="shop-sort" name="sort" class="form-control form-control-sm">
                        <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>Nổi bật</option>
                        <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Mới nhất</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá tăng dần</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá giảm dần</option>
                    </select>
                </div>
                <div class="col-md-2 text-md-right">
                    <button type="submit" class="btn btn-dark btn-sm btn-block font-weight-bold">Lọc</button>
                </div>
            </div>
        </div>
    </form>

    @if ($products->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                Chưa có sản phẩm phù hợp.
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($products as $product)
                @php
                    $quote = $quotes[$product->id] ?? null;
                    $finalPrice = $quote['final_price'] ?? (int) $product->gia_san_pham;
                    $originalPrice = $quote['original_price'] ?? (int) $product->gia_san_pham;
                    $hasDiscount = $quote && ($quote['promotion'] ?? null) !== null && $finalPrice < $originalPrice;
                @endphp
                <div class="col-6 col-md-4 col-lg-3 mb-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <a href="{{ route('shop.products.show', $product) }}" class="d-block position-relative bg-light">
                            @if ($product->hinh_anh)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->hinh_anh) }}" class="card-img-top" alt="{{ $product->ten_san_pham }}" style="height: 240px; object-fit: cover;">
                            @else
                                <div class="d-flex justify-content-center align-items-center text-muted" style="height: 240px;">
                                    <i class="far fa-image fa-3x"></i>
                                </div>
                            @endif
                            @if ($hasDiscount)
                                <span class="badge badge-danger position-absolute" style="top: 10px; left: 10px;">
                                    -{{ rtrim(rtrim(number_format((float) $quote['discount_percent'], 2, ',', '.'), '0'), ',') }}%
                                </span>
                            @endif
                        </a>
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 font-weight-bold mb-1">
                                <a href="{{ route('shop.products.show', $product) }}" class="text-dark">{{ $product->ten_san_pham }}</a>
                            </h2>
                            <div class="small text-muted mb-2">{{ $product->ma_san_pham }}</div>
                            <div class="mt-auto">
                                <span class="font-weight-bold text-danger">{{ number_format($finalPrice, 0, ',', '.') }} ₫</span>
                                @if ($hasDiscount)
                                    <small class="text-muted ml-1"><del>{{ number_format($originalPrice, 0, ',', '.') }} ₫</del></small>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
@endsection
