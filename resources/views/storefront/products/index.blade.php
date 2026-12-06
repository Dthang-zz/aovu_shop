@extends('layouts.storefront')

@section('title', $activeCategory ? $activeCategory->ten_danh_muc : 'Trang chủ')

@section('styles')
<style>
    .hero-carousel-wrap {
        position: relative;
        overflow: hidden;
        background: #17212b;
    }
    .banner-slide-link {
        display: block;
        position: relative;
        color: #fff;
        text-decoration: none !important;
    }
    .banner-caption-overlay {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        padding: 48px 36px 30px;
        background: linear-gradient(to top, rgba(16, 24, 32, .76), rgba(16, 24, 32, 0));
        color: #fff;
        pointer-events: none;
    }
    .banner-caption-overlay .btn {
        pointer-events: auto;
    }
    .category-card {
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid #e7e9ec;
        text-decoration: none !important;
        color: inherit;
        height: 100%;
        transition: transform .22s, box-shadow .22s, border-color .22s;
        overflow: hidden;
    }
    .category-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 30px rgba(23, 33, 43, .08);
        border-color: var(--aovu-accent);
    }
    .category-card.is-selected {
        border-color: var(--aovu-ink);
        box-shadow: 0 10px 24px rgba(23, 33, 43, .10);
    }
    .category-thumb {
        height: 170px;
        background: linear-gradient(135deg, #edeae2, #dfdad0);
        position: relative;
        overflow: hidden;
    }
    .category-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .4s;
    }
    .category-card:hover .category-thumb img {
        transform: scale(1.05);
    }
    .category-monogram {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: var(--aovu-ink);
        background: linear-gradient(135deg, #efece5, #e2ddd2);
    }
    .category-monogram i {
        font-size: 28px;
        color: var(--aovu-accent-dark);
        margin-bottom: 8px;
    }
    .category-monogram span {
        font-size: 11px;
        letter-spacing: .24em;
        font-weight: 700;
        text-transform: uppercase;
        color: #54606d;
    }
    .category-count-pill {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(23, 33, 43, .82);
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .category-child-chip {
        display: inline-block;
        font-size: 11px;
        background: #f4f3ef;
        color: #465362;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .filter-toolbar {
        background: #fff;
        border: 1px solid #e7e9ec;
        padding: 14px 18px;
    }
    .filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid #dde1e6;
        color: #313d49;
        background: #fff;
        border-radius: 999px;
        text-decoration: none !important;
        transition: .18s;
    }
    .filter-chip:hover {
        border-color: var(--aovu-ink);
        color: var(--aovu-ink);
    }
    .filter-chip.is-active {
        background: var(--aovu-ink);
        border-color: var(--aovu-ink);
        color: #fff;
    }
    .product-category-tag {
        font-size: 11px;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #8a949e;
        font-weight: 600;
        margin-bottom: 4px;
    }
    @media (max-width: 767.98px) {
        .banner-caption-overlay {
            padding: 28px 18px 18px;
        }
        .category-thumb {
            height: 130px;
        }
    }
</style>
@endsection

@section('content')
    {{-- 1. Banner trang chủ --}}
    @if ($banners->isNotEmpty())
        <section aria-label="Banner nổi bật" class="mb-4 hero-carousel-wrap">
            <div id="storefront-banners" class="carousel slide" data-ride="carousel" data-interval="5500">
                @if ($banners->count() > 1)
                    <ol class="carousel-indicators">
                        @foreach ($banners as $banner)
                            <li data-target="#storefront-banners" data-slide-to="{{ $loop->index }}" @class(['active' => $loop->first])></li>
                        @endforeach
                    </ol>
                @endif
                <div class="carousel-inner">
                    @foreach ($banners as $banner)
                        <div @class(['carousel-item', 'active' => $loop->first])>
                            @if ($banner->link_url)
                                <a href="{{ $banner->link_url }}" class="banner-slide-link">
                            @else
                                <div class="banner-slide-link">
                            @endif
                                <img src="{{ Storage::disk('public')->url($banner->image_path) }}" class="d-block w-100 storefront-banner" alt="{{ $banner->title }}">
                                <div class="banner-caption-overlay">
                                    <div class="section-eyebrow mb-1" style="color: var(--aovu-accent);">AOVU · COLLECTION</div>
                                    <div class="h4 font-weight-bold mb-2 text-white">{{ $banner->title }}</div>
                                    @if ($banner->link_url)
                                        <span class="btn btn-sm btn-light rounded-0 font-weight-bold px-3">Khám phá ngay <i class="fas fa-arrow-right ml-1"></i></span>
                                    @endif
                                </div>
                            @if ($banner->link_url)
                                </a>
                            @else
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($banners->count() > 1)
                    <a class="carousel-control-prev" href="#storefront-banners" role="button" data-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only">Trước</span>
                    </a>
                    <a class="carousel-control-next" href="#storefront-banners" role="button" data-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only">Tiếp</span>
                    </a>
                @endif
            </div>
        </section>
    @else
        <section class="mb-4 p-4 p-md-5" style="background:linear-gradient(120deg,#ebe9e3,#dad6cc);min-height:340px;display:flex;align-items:center;border:1px solid #e2dfd6;">
            <div class="row align-items-center w-100">
                <div class="col-md-7 py-3 py-md-4">
                    <div class="section-eyebrow mb-3">AOVU · NEW SEASON {{ date('Y') }}</div>
                    <h1 class="display-4 font-weight-bold mb-3" style="font-size:clamp(2rem,5vw,3.8rem);line-height:1.06;color:#17212b;">Mặc chất riêng.<br>Sống theo cách bạn.</h1>
                    <p class="section-subtitle mb-4" style="max-width:460px;">Khám phá những thiết kế thời trang tinh giản, chất liệu thoáng nhẹ và dễ phối cho mọi khoảnh khắc trong ngày.</p>
                    <div class="d-flex flex-wrap" style="gap: 10px;">
                        <a href="#collection" class="btn btn-dark rounded-0 px-4 py-3 font-weight-bold">KHÁM PHÁ BỘ SƯU TẬP <i class="fas fa-arrow-right ml-2"></i></a>
                        <a href="{{ route('shop.products.index', ['sale' => 1]) }}#collection" class="btn btn-outline-dark rounded-0 px-4 py-3 font-weight-bold">ƯU ĐÃI ĐANG DIỄN RA</a>
                    </div>
                </div>
                <div class="col-md-5 text-center d-none d-md-block">
                    <div style="font-size:clamp(5rem,13vw,10.5rem);font-weight:900;letter-spacing:.14em;color:rgba(23,33,43,.10);user-select:none;">AOVU</div>
                    <div class="small text-uppercase font-weight-bold" style="letter-spacing:.36em;color:#7b6850;">Made for your everyday</div>
                </div>
            </div>
        </section>
    @endif

    {{-- 2. Giá trị & Cam kết thương hiệu --}}
    <div class="shop-benefits">
        <div class="benefit-item">
            <i class="fas fa-shipping-fast d-block"></i>
            <strong>Giao hàng toàn quốc</strong>
            <span>Miễn phí đơn từ 499.000₫</span>
        </div>
        <div class="benefit-item">
            <i class="fas fa-sync-alt d-block"></i>
            <strong>Đổi trả trong 7 ngày</strong>
            <span>Hỗ trợ đổi size nhanh chóng</span>
        </div>
        <div class="benefit-item">
            <i class="fas fa-tshirt d-block"></i>
            <strong>Thiết kế tuyển chọn</strong>
            <span>Chất liệu bền đẹp, dễ phối</span>
        </div>
        <div class="benefit-item">
            <i class="fas fa-headset d-block"></i>
            <strong>Tư vấn tận tâm</strong>
            <span>CSKH hỗ trợ trực tuyến 24/7</span>
        </div>
    </div>

    {{-- 3. Danh mục sản phẩm --}}
    <section id="categories" class="mb-5">
        <div class="d-flex align-items-end justify-content-between flex-wrap mb-4">
            <div>
                <div class="section-eyebrow mb-2">Danh mục sản phẩm</div>
                <h2 class="section-heading h3 mb-1">Khám phá theo phong cách</h2>
                <p class="section-subtitle mb-0">Chọn nhanh dòng trang phục phù hợp với nhu cầu của bạn.</p>
            </div>
            <a href="{{ route('shop.products.index') }}#collection" class="small font-weight-bold text-dark mt-2">
                Xem tất cả sản phẩm <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>

        @if ($categories->isNotEmpty())
            <div class="row">
                @foreach ($categories as $category)
                    @php
                        $isCatActive = $activeCategory && (
                            $activeCategory->id === $category->id
                            || $category->children->contains('id', $activeCategory->id)
                        );
                    @endphp
                    <div class="col-6 col-md-4 col-lg-3 mb-4">
                        <a href="{{ route('shop.products.index', ['category' => $category->id]) }}#collection" @class(['category-card', 'is-selected' => $isCatActive])>
                            <div class="category-thumb">
                                @if (! empty($category->cover_image))
                                    <img src="{{ Storage::disk('public')->url($category->cover_image) }}" alt="{{ $category->ten_danh_muc }}" loading="lazy">
                                @else
                                    <div class="category-monogram">
                                        <i class="fas fa-layer-group"></i>
                                        <span>AOVU</span>
                                    </div>
                                @endif
                                <span class="category-count-pill">{{ number_format($category->total_products_count ?? 0) }} sp</span>
                            </div>
                            <div class="p-3 d-flex flex-column flex-fill">
                                <div class="font-weight-bold text-dark mb-1">{{ $category->ten_danh_muc }}</div>
                                @if ($category->children->isNotEmpty())
                                    <div class="d-flex flex-wrap mt-1 mb-2" style="gap: 4px;">
                                        @foreach ($category->children->take(3) as $child)
                                            <span class="category-child-chip">{{ $child->ten_danh_muc }}</span>
                                        @endforeach
                                    </div>
                                @elseif ($category->mo_ta)
                                    <p class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($category->mo_ta, 64) }}</p>
                                @endif
                                <span class="small font-weight-bold mt-auto" style="color: var(--aovu-accent-dark);">
                                    Xem bộ sưu tập <i class="fas fa-arrow-right ml-1"></i>
                                </span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white border p-4 text-center text-muted">
                <i class="fas fa-tags mr-2"></i>Danh mục sản phẩm đang được cập nhật.
            </div>
        @endif
    </section>

    {{-- 4. Bộ sưu tập & Bộ lọc sản phẩm --}}
    <section id="collection">
        @if ($activeCategory && $activeCategory->parent)
            <nav aria-label="Breadcrumb danh mục" class="small text-muted mb-2">
                <a href="{{ route('shop.products.index') }}#collection" class="text-muted">Tất cả</a>
                <span class="mx-1">/</span>
                <a href="{{ route('shop.products.index', ['category' => $activeCategory->parent->id]) }}#collection" class="text-muted">{{ $activeCategory->parent->ten_danh_muc }}</a>
                <span class="mx-1">/</span>
                <span class="text-dark font-weight-bold">{{ $activeCategory->ten_danh_muc }}</span>
            </nav>
        @endif
        <div class="d-flex align-items-end justify-content-between flex-wrap mb-3">
            <div>
                <div class="section-eyebrow mb-2">Shop the collection</div>
                <h2 class="section-heading h3 mb-1">
                    @if ($activeCategory)
                        Danh mục: {{ $activeCategory->ten_danh_muc }}
                    @elseif ($filters['sale'])
                        Sản phẩm đang khuyến mãi
                    @elseif ($filters['q'] !== '')
                        Kết quả cho "{{ $filters['q'] }}"
                    @else
                        Sản phẩm nổi bật
                    @endif
                </h2>
                <p class="section-subtitle mb-0">
                    @if ($activeCategory && $activeCategory->mo_ta)
                        {{ $activeCategory->mo_ta }}
                    @else
                        Cập nhật những thiết kế được yêu thích nhất tại AOVU Fashion Store.
                    @endif
                </p>
            </div>
            <span class="text-muted small mt-2">{{ number_format($products->count()) }} sản phẩm</span>
        </div>

        <div class="filter-toolbar mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <a href="{{ route('shop.products.index', array_filter(['q' => $filters['q'] ?: null, 'sort' => $filters['sort'] !== 'featured' ? $filters['sort'] : null])) }}#collection"
                       @class(['filter-chip', 'is-active' => ! $activeCategory && ! $filters['sale']])>
                        Tất cả
                    </a>
                    @foreach ($categories->take(6) as $cat)
                        <a href="{{ route('shop.products.index', array_filter(['category' => $cat->id, 'q' => $filters['q'] ?: null, 'sort' => $filters['sort'] !== 'featured' ? $filters['sort'] : null])) }}#collection"
                           @class(['filter-chip', 'is-active' => $activeCategory && $activeCategory->id === $cat->id])>
                            {{ $cat->ten_danh_muc }}
                        </a>
                    @endforeach
                    <a href="{{ route('shop.products.index', array_filter(['sale' => 1, 'category' => $activeCategory?->id, 'q' => $filters['q'] ?: null, 'sort' => $filters['sort'] !== 'featured' ? $filters['sort'] : null])) }}#collection"
                       @class(['filter-chip', 'is-active' => $filters['sale']])>
                        <i class="fas fa-tag text-danger"></i>Đang giảm giá
                    </a>
                    @if ($hasActiveFilters)
                        <a href="{{ route('shop.products.index') }}#collection" class="small text-danger font-weight-bold ml-1">
                            <i class="fas fa-times-circle mr-1"></i>Xóa bộ lọc
                        </a>
                    @endif
                </div>

                <form method="GET" action="{{ route('shop.products.index') }}#collection" class="d-flex align-items-center" style="gap: 8px;">
                    @if ($filters['q'] !== '')
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    @if ($activeCategory)
                        <input type="hidden" name="category" value="{{ $activeCategory->id }}">
                    @endif
                    @if ($filters['sale'])
                        <input type="hidden" name="sale" value="1">
                    @endif
                    <label for="sort-select" class="small text-muted mb-0 text-nowrap">Sắp xếp:</label>
                    <select id="sort-select" name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="featured" @selected($filters['sort'] === 'featured')>Nổi bật</option>
                        <option value="newest" @selected($filters['sort'] === 'newest')>Mới nhất</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Giá thấp đến cao</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Giá cao đến thấp</option>
                    </select>
                </form>
            </div>

            @if ($activeCategory && $activeCategory->children->isNotEmpty())
                <div class="pt-3 mt-3 border-top d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <span class="small text-muted font-weight-bold">Danh mục con:</span>
                    @foreach ($activeCategory->children as $child)
                        <a href="{{ route('shop.products.index', ['category' => $child->id]) }}#collection" class="filter-chip py-1">
                            {{ $child->ten_danh_muc }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="row">
            @forelse ($products as $product)
                @php($quote = $quotes[$product->id])
                <div class="col-6 col-md-4 col-lg-3 mb-4">
                    <div class="card storefront-card product-card h-100">
                        <a href="{{ route('shop.products.show', $product) }}" class="product-image-wrap">
                            @if ($product->hinh_anh)
                                <img class="card-img-top storefront-image" src="{{ Storage::disk('public')->url($product->hinh_anh) }}" alt="{{ $product->ten_san_pham }}" loading="lazy">
                            @else
                                <div class="storefront-image d-flex align-items-center justify-content-center text-muted"><i class="far fa-image fa-3x"></i></div>
                            @endif
                            @if ($quote['promotion'])
                                <span class="badge badge-danger position-absolute" style="top:12px;left:12px;padding:7px 10px;">
                                    -{{ rtrim(rtrim(number_format($quote['discount_percent'], 2, ',', '.'), '0'), ',') }}%
                                </span>
                            @elseif ($product->noi_bat)
                                <span class="badge badge-dark position-absolute" style="top:12px;left:12px;padding:7px 10px;">Nổi bật</span>
                            @endif
                        </a>
                        <div class="card-body d-flex flex-column">
                            @if ($product->category)
                                <div class="product-category-tag">{{ $product->category->ten_danh_muc }}</div>
                            @endif
                            <a href="{{ route('shop.products.show', $product) }}" class="product-name">{{ $product->ten_san_pham }}</a>
                            <div class="mt-2">
                                @if ($quote['promotion'])
                                    <span class="product-price text-danger">{{ number_format($quote['sale_price'], 0, ',', '.') }} ₫</span>
                                    <span class="price-old ml-1">{{ number_format($quote['original_price'], 0, ',', '.') }} ₫</span>
                                @else
                                    <span class="product-price">{{ number_format($quote['original_price'], 0, ',', '.') }} ₫</span>
                                @endif
                            </div>
                            <a href="{{ route('shop.products.show', $product) }}" class="product-quick-link mt-auto">
                                Xem chi tiết <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="bg-white border p-5 text-center">
                        <i class="fas fa-box-open fa-2x text-muted mb-3"></i>
                        <h5>Không tìm thấy sản phẩm phù hợp</h5>
                        <p class="text-muted mb-3">Hãy thử chọn danh mục khác hoặc xóa bộ lọc tìm kiếm hiện tại.</p>
                        @if ($hasActiveFilters)
                            <a href="{{ route('shop.products.index') }}#collection" class="btn btn-dark rounded-0 px-4">Xem tất cả sản phẩm</a>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    {{-- 5. Tin tức & Cảm hứng thời trang --}}
    @if ($latestArticles->isNotEmpty())
        <section class="mt-5">
            <div class="d-flex align-items-end justify-content-between flex-wrap mb-4">
                <div>
                    <div class="section-eyebrow mb-2">AOVU Journal</div>
                    <h2 class="section-heading h3 mb-1">Tin tức &amp; Gợi ý phối đồ</h2>
                    <p class="section-subtitle mb-0">Cập nhật xu hướng mới và bí quyết mặc đẹp mỗi ngày.</p>
                </div>
                <a href="{{ route('news.index') }}" class="small font-weight-bold text-dark mt-2">
                    Xem tất cả bài viết <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="row">
                @foreach ($latestArticles as $article)
                    <div class="col-md-4 mb-4">
                        <article class="card storefront-card product-card h-100">
                            <a href="{{ route('news.show', $article->slug) }}" class="product-image-wrap">
                                @if ($article->featured_image)
                                    <img src="{{ Storage::disk('public')->url($article->featured_image) }}" alt="{{ $article->title }}" class="storefront-image" style="height:220px;" loading="lazy">
                                @else
                                    <div class="storefront-image d-flex align-items-center justify-content-center text-muted" style="height:220px;"><i class="far fa-newspaper fa-2x"></i></div>
                                @endif
                            </a>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    @if ($article->category)
                                        <span class="small font-weight-bold" style="color: var(--aovu-accent-dark);">{{ $article->category->name }}</span>
                                    @endif
                                    <small class="text-muted">{{ $article->published_at?->format('d/m/Y') }}</small>
                                </div>
                                <h3 class="h6 font-weight-bold mb-2">
                                    <a href="{{ route('news.show', $article->slug) }}" class="text-dark text-decoration-none">{{ $article->title }}</a>
                                </h3>
                                @if ($article->excerpt)
                                    <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($article->excerpt, 100) }}</p>
                                @endif
                                <a href="{{ route('news.show', $article->slug) }}" class="small font-weight-bold text-dark mt-auto">
                                    Đọc tiếp <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-4 p-4 p-md-5 text-center" style="background:#e9eae7;">
        <div class="section-eyebrow mb-2">AOVU community</div>
        <h2 class="section-heading h3">Tìm cảm hứng. Tạo phong cách riêng.</h2>
        <p class="section-subtitle mb-4">Theo dõi AOVU để cập nhật sản phẩm mới, xu hướng thời trang và ưu đãi dành riêng cho bạn.</p>
        <a href="{{ route('news.index') }}" class="btn btn-outline-dark rounded-0 px-4 py-2">ĐỌC TIN &amp; BÀI VIẾT</a>
    </section>
@endsection
