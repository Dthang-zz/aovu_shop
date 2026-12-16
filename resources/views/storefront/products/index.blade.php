@extends('layouts.client')

@section('title', 'Sản phẩm thời trang')
@section('eyebrow', 'AOVU / CỬA HÀNG')
@section('page_heading', 'Khám phá phong cách của bạn')
@section('page_subtitle', 'Tìm kiếm những thiết kế phù hợp với cá tính riêng. Lọc theo danh mục, bộ sưu tập, khoảng giá
    và đánh giá để chọn món đồ yêu thích.')

    @push('styles')
        <style>
            .shop-page {
                padding: 10px var(--gutter) 88px;
                max-width: 1600px;
                margin: 0 auto
            }

            .shop-toolbar {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 18px;
                margin: 0 0 22px;
                padding: 18px 0;
                border-bottom: 1px solid #e9edf4
            }

            .shop-count {
                color: #727b8c;
                font-size: 13px
            }

            .shop-count strong {
                color: #171d2a;
                font-weight: 700
            }

            .shop-sort {
                display: flex;
                align-items: center;
                gap: 10px;
                color: #687184;
                font-size: 12px
            }

            .shop-sort select,
            .shop-filter select,
            .shop-filter input {
                width: 100%;
                min-height: 44px;
                padding: 0 13px;
                border: 1px solid #e0e5ee;
                border-radius: 10px;
                background: #fff;
                color: #202738;
                outline: none;
                transition: border-color .2s, box-shadow .2s
            }

            .shop-sort select {
                min-width: 190px
            }

            .shop-filter select:focus,
            .shop-filter input:focus,
            .shop-sort select:focus {
                border-color: #2559e9;
                box-shadow: 0 0 0 3px #2559e91a
            }

            .shop-layout {
                display: grid;
                grid-template-columns: 265px minmax(0, 1fr);
                gap: 30px;
                align-items: start
            }

            .shop-filter {
                position: sticky;
                top: 94px;
                padding: 22px;
                border: 1px solid #e8ecf3;
                border-radius: 18px;
                background: #fff;
                box-shadow: 0 12px 34px rgba(24, 39, 75, .045)
            }

            .shop-filter-head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px
            }

            .shop-filter-head h2 {
                margin: 0;
                font: 600 17px Manrope, sans-serif
            }

            .shop-reset {
                font-size: 11px;
                color: #2456d9;
                text-decoration: underline;
                text-underline-offset: 3px
            }

            .shop-field {
                padding: 17px 0;
                border-top: 1px solid #edf0f5
            }

            .shop-field:first-of-type {
                border-top: 0;
                padding-top: 0
            }

            .shop-field label,
            .shop-field-title {
                display: block;
                margin: 0 0 10px;
                color: #202738;
                font-size: 12px;
                font-weight: 700
            }

            .shop-search {
                position: relative
            }

            .shop-search input {
                padding-left: 40px
            }

            .shop-search svg {
                position: absolute;
                left: 13px;
                top: 13px;
                color: #8992a2
            }

            .shop-price-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 8px
            }

            .shop-price-row input {
                min-width: 0;
                padding: 0 9px;
                font-size: 12px
            }

            .shop-check-list {
                display: grid;
                gap: 8px;
                max-height: 290px;
                overflow: auto;
                padding-right: 4px
            }

            .shop-category-node { display: grid; gap: 7px; }
            .shop-category-row { display: flex; align-items: center; gap: 7px; min-height: 25px; }
            .shop-category-toggle { width: 22px; height: 22px; border: 0; border-radius: 6px; background: #f2f5fa; color: #657087; cursor: pointer; flex: 0 0 22px; }
            .shop-category-toggle:disabled { visibility: hidden; }
            .shop-category-row .shop-check { flex: 1; min-width: 0; }
            .shop-category-children { margin-left: 16px; padding-left: 11px; border-left: 1px solid #e7ebf2; display: grid; gap: 7px; }
            .shop-category-children[hidden] { display: none; }

            .shop-check {
                display: flex;
                align-items: center;
                gap: 9px;
                color: #626c7e;
                font-size: 12px;
                cursor: pointer
            }

            .shop-check input {
                width: 15px;
                height: 15px;
                min-height: 0;
                margin: 0;
                accent-color: #1552ed
            }

            .shop-rating-list {
                display: flex;
                align-items: center;
                gap: 5px;
            }

            .shop-rating-star {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 31px;
                height: 34px;
                padding: 0;
                border: 0;
                background: transparent;
                color: #cbd2df;
                font-size: 27px;
                line-height: 1;
                cursor: pointer;
                transition: color .15s, transform .15s;
            }

            .shop-rating-star:hover {
                transform: scale(1.14);
            }

            .shop-rating-star.is-active,
            .shop-rating-star.is-hovered {
                color: #f3a928;
            }

            .shop-rating-caption {
                min-height: 18px;
                margin: 5px 0 0;
                color: #687184;
                font-size: 11px;
            }

            .shop-stars {
                color: #f3a928;
                letter-spacing: 1px
            }

            .shop-filter-actions {
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 9px;
                padding-top: 18px
            }

            .shop-apply {
                min-height: 45px;
                border: 0;
                border-radius: 999px;
                background: #1552ed;
                color: #fff;
                font-size: 12px;
                font-weight: 700;
                transition: transform .2s, background .2s
            }

            .shop-apply:hover {
                background: #0d3fca;
                transform: translateY(-2px)
            }

            .shop-clear {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0 13px;
                border: 1px solid #e0e5ee;
                border-radius: 999px;
                color: #5d6677;
                font-size: 12px
            }

            .shop-active-filters {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin: 0 0 20px
            }

            .shop-chip {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 7px 11px;
                border-radius: 999px;
                background: #eff4ff;
                color: #2452c7;
                font-size: 11px
            }

            .shop-chip a {
                font-weight: 700
            }

            .shop-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 34px 20px
            }

            .shop-card {
                min-width: 0;
                position: relative
            }

            .shop-card-image {
                position: relative;
                display: block;
                overflow: hidden;
                aspect-ratio: 4/5;
                border-radius: 14px;
                background: linear-gradient(145deg, #eef2f8, #dfe6f2)
            }

            .shop-card-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform .7s cubic-bezier(.2, .7, .2, 1)
            }

            .shop-card:hover .shop-card-image img {
                transform: scale(1.055)
            }

            .shop-image-fallback {
                display: flex;
                width: 100%;
                height: 100%;
                align-items: center;
                justify-content: center;
                color: #aab4c5
            }

            .shop-badge {
                position: absolute;
                top: 13px;
                left: 13px;
                padding: 7px 10px;
                border-radius: 999px;
                background: #fff;
                color: #1c2a45;
                font-size: 9px;
                font-weight: 700;
                letter-spacing: .08em
            }

            .shop-card-body {
                padding: 14px 2px 0
            }

            .shop-card-category {
                margin: 0 0 7px;
                color: #8992a2;
                font-size: 10px;
                letter-spacing: .1em;
                text-transform: uppercase
            }

            .shop-card-title {
                display: block;
                margin: 0;
                color: #171d2a;
                font: 600 14px/1.5 Manrope, sans-serif;
                transition: color .2s
            }

            .shop-card-title:hover {
                color: #1552ed
            }

            .shop-card-rating {
                display: flex;
                align-items: center;
                gap: 7px;
                margin-top: 8px;
                color: #7c8594;
                font-size: 10px
            }

            .shop-card-rating .shop-stars {
                font-size: 11px
            }

            .shop-card-price {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
                margin-top: 10px;
                color: #171d2a;
                font: 700 14px Manrope, sans-serif
            }

            .shop-old-price {
                color: #9aa2af;
                font-size: 11px;
                font-weight: 400;
                text-decoration: line-through
            }

            .shop-sale {
                color: #d94a4a;
                font-size: 10px;
                font-weight: 700
            }

            .shop-card-bottom {
                display: flex;
                justify-content: space-between;
                gap: 10px;
                margin-top: 10px;
                color: #8a93a2;
                font-size: 10px
            }

            .shop-empty {
                grid-column: 1/-1;
                padding: 65px 25px;
                border: 1px dashed #d9e0eb;
                border-radius: 18px;
                text-align: center;
                background: #fafbfe
            }

            .shop-empty h3 {
                margin: 0 0 8px;
                font: 500 24px 'Playfair Display', serif;
                color: #202738
            }

            .shop-empty p {
                margin: 0 0 20px;
                color: #7c8594;
                font-size: 13px
            }

            .shop-empty a {
                display: inline-flex;
                padding: 12px 20px;
                border-radius: 999px;
                background: #1552ed;
                color: #fff;
                font-size: 12px
            }

            .shop-pagination {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 7px;
                margin-top: 48px
            }

            .shop-pagination a,
            .shop-pagination span {
                display: inline-flex;
                min-width: 38px;
                height: 38px;
                align-items: center;
                justify-content: center;
                padding: 0 11px;
                border: 1px solid #e5e9f0;
                border-radius: 10px;
                color: #4d586a;
                font-size: 12px
            }

            .shop-pagination .current {
                border-color: #1552ed;
                background: #1552ed;
                color: #fff
            }

            .shop-pagination .disabled {
                opacity: .35
            }

            .shop-pagination a:hover {
                border-color: #1552ed;
                color: #1552ed
            }

            .shop-filter-mobile-title {
                display: none
            }

            @media(max-width:1100px) {
                .shop-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr))
                }

                .shop-layout {
                    grid-template-columns: 240px minmax(0, 1fr);
                    gap: 20px
                }
            }

            @media(max-width:760px) {
                .shop-page {
                    padding-top: 0
                }

                .shop-layout {
                    grid-template-columns: 1fr
                }

                .shop-filter {
                    position: static
                }

                .shop-filter-mobile-title {
                    display: block
                }

                .shop-toolbar {
                    align-items: flex-start;
                    flex-direction: column
                }

                .shop-sort {
                    width: 100%;
                    justify-content: space-between
                }

                .shop-sort select {
                    flex: 1;
                    max-width: 240px
                }

                .shop-grid {
                    gap: 27px 13px
                }

                .shop-filter {
                    padding: 18px
                }
            }

            @media(max-width:420px) {
                .shop-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr))
                }

                .shop-card-title {
                    font-size: 12px
                }

                .shop-card-price {
                    font-size: 12px
                }

                .shop-card-bottom {
                    font-size: 9px
                }
            }
        </style>
    @endpush

@section('content')
    @php
        $activeCount = collect($filters ?? [])
            ->except('sort')
            ->filter(fn($value) => $value !== null && $value !== '')
            ->count();
    @endphp

    <div class="shop-page">
        <div class="shop-toolbar">
            <div class="shop-count">
                Hiển thị <strong>{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</strong>
                trong tổng số <strong>{{ number_format($products->total()) }}</strong> sản phẩm
            </div>
            <label class="shop-sort">
                <span>Sắp xếp theo</span>
                <select form="shopFilterForm" name="sort" onchange="this.form.submit()">
                    <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Mới nhất</option>
                    <option value="popular" @selected(($sort ?? '') === 'popular')>Phổ biến nhất</option>
                    <option value="price_asc" @selected(($sort ?? '') === 'price_asc')>Giá: thấp đến cao</option>
                    <option value="price_desc" @selected(($sort ?? '') === 'price_desc')>Giá: cao đến thấp</option>
                </select>
            </label>
        </div>

        <div class="shop-layout">
            <form class="shop-filter" id="shopFilterForm" method="GET" action="{{ route('shop.products.index') }}">
                <div class="shop-filter-head">
                    <h2>Bộ lọc sản phẩm</h2>
                    <a class="shop-reset" href="{{ route('shop.products.index') }}">Đặt lại</a>
                </div>

                <div class="shop-field">
                    <label for="shopSearch">Tìm kiếm</label>
                    <div class="shop-search">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        <input id="shopSearch" type="search" name="q" value="{{ request('q') }}"
                            placeholder="Tên hoặc mã sản phẩm...">
                    </div>
                    @if (!empty($recentSearches))
                        <div style="margin-top:10px">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;font-size:11px;color:#7a8599">
                                <span>Tìm kiếm gần đây</span>
                                <button type="submit" form="clear-search-history-form" style="border:0;background:transparent;color:#dc2626;font-size:11px;font-weight:600;padding:0;cursor:pointer">Xóa</button>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px">
                                @foreach ($recentSearches as $term)
                                    <a href="{{ route('shop.products.index', ['q' => $term]) }}"
                                        style="display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;background:#f1f5f9;color:#334155;font-size:11px;font-weight:600">
                                        {{ $term }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="shop-field">
                    <span class="shop-field-title">Danh mục</span>
                    <div class="shop-check-list" id="shopCategoryTree">
                        <label class="shop-check">
                            <input type="checkbox" id="shopAllCategories" @checked(empty($selectedCategories))>
                            <span>Tất cả danh mục</span>
                        </label>
                        @foreach ($categories as $category)
                            @include('storefront.products.partials.category-node', ['category' => $category, 'selectedCategories' => $selectedCategories])
                        @endforeach
                    </div>
                </div>

                @if ($collections->isNotEmpty())
                    <div class="shop-field">
                        <label for="shopCollection">Bộ sưu tập</label>
                        <select id="shopCollection" name="collection">
                            <option value="">Tất cả bộ sưu tập</option>
                            @foreach ($collections as $collection)
                                <option value="{{ $collection->id }}" @selected((string) request('collection') === (string) $collection->id)>
                                    {{ $collection->ten_bo_suu_tap }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="shop-field">
                    <span class="shop-field-title">Khoảng giá (VNĐ)</span>
                    <div class="shop-price-row">
                        <input type="number" name="min_price" min="0" value="{{ request('min_price') }}"
                            placeholder="Từ">
                        <input type="number" name="max_price" min="0" value="{{ request('max_price') }}"
                            placeholder="Đến">
                    </div>
                    @error('max_price')
                        <p style="margin:8px 0 0;color:#c43d48;font-size:11px">{{ $message }}</p>
                    @enderror
                </div>

                <div class="shop-field">
                    <span class="shop-field-title">Đánh giá khách hàng</span>
                    <input type="hidden" name="rating" id="shopRatingValue" value="{{ request('rating') }}">
                    <div class="shop-rating-list" id="shopRatingStars" role="group" aria-label="Lọc theo số sao">
                        @for ($star = 1; $star <= 5; $star++)
                            <button class="shop-rating-star {{ (int) request('rating') >= $star ? 'is-active' : '' }}"
                                type="button" data-rating="{{ $star }}" aria-label="{{ $star }} sao"
                                aria-pressed="{{ (int) request('rating') === $star ? 'true' : 'false' }}">★</button>
                        @endfor
                    </div>
                    <p class="shop-rating-caption" id="shopRatingCaption">
                        {{ request('rating') ? 'Đang chọn từ ' . request('rating') . ' sao' : 'Di chuột hoặc nhấn vào số sao muốn lọc' }}
                    </p>
                </div>

                <div class="shop-filter-actions">
                    <button class="shop-apply" type="submit">Áp dụng bộ lọc</button>
                    <a class="shop-clear" href="{{ route('shop.products.index') }}">Xóa lọc</a>
                </div>
            </form>
            <form id="clear-search-history-form" method="POST" action="{{ route('shop.search-history.clear') }}" style="display:none">
                @csrf
                @method('DELETE')
            </form>

            <div class="shop-results">
                @if (($searchRecommendations ?? collect())->isNotEmpty())
                    <div style="margin-bottom:22px;padding:16px 18px;border-radius:14px;background:#f8fafd;border:1px solid #e6ebf4">
                        <div style="font-size:12px;font-weight:700;color:#164de0;margin-bottom:10px">GỢI Ý THEO TÌM KIẾM GẦN ĐÂY</div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:12px">
                            @foreach ($searchRecommendations as $rec)
                                @php
                                    $recImg = $rec->images->first()?->link_hinh_anh ?: $rec->hinh_anh;
                                    $recImgUrl = $recImg ? (\Illuminate\Support\Str::startsWith($recImg, ['http://', 'https://']) ? $recImg : \Illuminate\Support\Facades\Storage::url($recImg)) : null;
                                    $recQuote = $searchRecommendationQuotes[$rec->id] ?? ['sale_price' => (int) $rec->gia_san_pham];
                                @endphp
                                <a href="{{ route('shop.products.show', $rec) }}" style="display:flex;gap:10px;align-items:center;padding:8px;border-radius:10px;background:#fff;border:1px solid #e8edf5">
                                    @if ($recImgUrl)
                                        <img src="{{ $recImgUrl }}" alt="{{ $rec->ten_san_pham }}" style="width:46px;height:54px;object-fit:cover;border-radius:7px;flex-shrink:0">
                                    @endif
                                    <div style="min-width:0">
                                        <div style="font-size:12px;font-weight:600;color:#172033;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $rec->ten_san_pham }}</div>
                                        <div style="font-size:12px;font-weight:700;color:#164de0;margin-top:2px">{{ number_format((int) $recQuote['sale_price'], 0, ',', '.') }}₫</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($activeCount > 0)
                    <div class="shop-active-filters">
                        @if (request('q'))
                            <span class="shop-chip">Từ khóa: {{ request('q') }} <a
                                    href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}">×</a></span>
                        @endif
                        @if (!empty($selectedCategories))
                            <span class="shop-chip">{{ count($selectedCategories) }} danh mục đã chọn <a
                                    href="{{ request()->fullUrlWithQuery(['category' => null, 'categories' => null, 'page' => null]) }}">×</a></span>
                        @endif
                        @if (request('collection'))
                            <span class="shop-chip">Bộ sưu tập đã chọn <a
                                    href="{{ request()->fullUrlWithQuery(['collection' => null, 'page' => null]) }}">×</a></span>
                        @endif
                        @if (request('min_price') || request('max_price'))
                            <span class="shop-chip">Khoảng giá <a
                                    href="{{ request()->fullUrlWithQuery(['min_price' => null, 'max_price' => null, 'page' => null]) }}">×</a></span>
                        @endif
                        @if (request('rating'))
                            <span class="shop-chip">Từ {{ request('rating') }} sao <a
                                    href="{{ request()->fullUrlWithQuery(['rating' => null, 'page' => null]) }}">×</a></span>
                        @endif
                    </div>
                @endif

                <div class="shop-grid">
                    @forelse($products as $product)
                        @php
                            $quote = $quotes[$product->id] ?? [
                                'original_price' => (int) $product->gia_san_pham,
                                'sale_price' => (int) $product->gia_san_pham,
                                'discount_percent' => 0,
                            ];
                            $imagePath = $product->images->first()?->link_hinh_anh ?: $product->hinh_anh;
                            $imageUrl = $imagePath
                                ? (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])
                                    ? $imagePath
                                    : \Illuminate\Support\Facades\Storage::url($imagePath))
                                : null;
                            $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                        @endphp
                        <article class="shop-card" style="position:relative">
                            <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="position:absolute;top:10px;right:10px;z-index:3;margin:0">
                                @csrf
                                <button type="submit"
                                    title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                                    aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                                    style="width:34px;height:34px;border-radius:50%;border:1px solid {{ $isWishlisted ? '#fda4af' : '#e2e8f0' }};background:{{ $isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.92)' }};color:{{ $isWishlisted ? '#e11d48' : '#64748b' }};font-size:16px;line-height:1;cursor:pointer;display:grid;place-items:center;box-shadow:0 4px 10px rgba(15,23,42,.08)">
                                    {{ $isWishlisted ? '♥' : '♡' }}
                                </button>
                            </form>
                            <a class="shop-card-image" href="{{ route('shop.products.show', $product) }}">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy"
                                        onerror="this.style.display='none'">
                                @else
                                    <span class="shop-image-fallback">
                                        <svg width="54" height="54" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1">
                                            <path
                                                d="M16 3.5 20.5 6l-2 4-2-1v12h-9V9l-2 1-2-4 4.5-2.5A4 4 0 0 0 12 6a4 4 0 0 0 4-2.5Z" />
                                        </svg>
                                    </span>
                                @endif
                                @if ((float) ($quote['discount_percent'] ?? 0) > 0)
                                    <span
                                        class="shop-badge">-{{ rtrim(rtrim(number_format($quote['discount_percent'], 1), '0'), '.') }}%</span>
                                @elseif($product->noi_bat)
                                    <span class="shop-badge">NỔI BẬT</span>
                                @endif
                                <button type="button" class="aovu-qv-trigger" data-quick-view="{{ $product->id }}">
                                    + Xem nhanh / Thêm vào giỏ
                                </button>
                            </a>
                            <div class="shop-card-body">
                                <p class="shop-card-category">{{ $product->category?->ten_danh_muc ?? 'Thời trang AOVU' }}
                                </p>
                                <a class="shop-card-title"
                                    href="{{ route('shop.products.show', $product) }}">{{ $product->ten_san_pham }}</a>
                                <div class="shop-card-rating">
                                    <span class="shop-stars">★</span>
                                    @if ($product->average_rating)
                                        <span>{{ number_format((float) $product->average_rating, 1) }} ·
                                            {{ number_format((int) $product->review_count) }} đánh giá</span>
                                    @else
                                        <span>Chưa có đánh giá</span>
                                    @endif
                                </div>
                                <div class="shop-card-price">
                                    <span>{{ number_format((int) $quote['sale_price'], 0, ',', '.') }}₫</span>
                                    @if ((int) $quote['sale_price'] < (int) $quote['original_price'])
                                        <span
                                            class="shop-old-price">{{ number_format((int) $quote['original_price'], 0, ',', '.') }}₫</span>
                                    @endif
                                </div>
                                <div class="shop-card-bottom">
                                    <span>Đã bán {{ number_format((int) ($product->da_ban ?? 0)) }}</span>
                                    <span>{{ $product->ma_san_pham }}</span>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="shop-empty">
                            <h3>Chưa tìm thấy sản phẩm phù hợp</h3>
                            <p>Hãy thử thay đổi danh mục, khoảng giá hoặc mức đánh giá để xem thêm sản phẩm.</p>
                            <a href="{{ route('shop.products.index') }}">Xem tất cả sản phẩm</a>
                        </div>
                    @endforelse
                </div>

                @if ($products->hasPages())
                    <nav class="shop-pagination" aria-label="Phân trang sản phẩm">
                        @if ($products->onFirstPage())
                            <span class="disabled" aria-disabled="true">←</span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}" rel="prev" aria-label="Trang trước">←</a>
                        @endif

                        @foreach ($products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)) as $page => $url)
                            @if ($page === $products->currentPage())
                                <span class="current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" rel="next" aria-label="Trang sau">→</a>
                        @else
                            <span class="disabled" aria-disabled="true">→</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const categoryTree = document.getElementById('shopCategoryTree');
        if (categoryTree) {
            const allToggle = document.getElementById('shopAllCategories');
            const updateAllToggle = () => {
                const checks = [...categoryTree.querySelectorAll('input[name="categories[]"]')];
                allToggle.checked = checks.length === 0 || checks.every(input => !input.checked);
            };
            categoryTree.querySelectorAll('[data-category-toggle]').forEach(button => {
                button.addEventListener('click', () => {
                    const children = document.getElementById(button.dataset.categoryToggle);
                    const expanded = button.getAttribute('aria-expanded') === 'true';
                    button.setAttribute('aria-expanded', String(!expanded));
                    button.textContent = expanded ? '+' : '−';
                    if (children) children.hidden = expanded;
                });
            });
            categoryTree.querySelectorAll('input[name="categories[]"]').forEach(input => {
                input.addEventListener('change', updateAllToggle);
            });
            allToggle?.addEventListener('change', () => {
                if (allToggle.checked) categoryTree.querySelectorAll('input[name="categories[]"]').forEach(input => input.checked = false);
            });
            updateAllToggle();
        }

        const container = document.getElementById('shopRatingStars');
                const valueInput = document.getElementById('shopRatingValue');
                const caption = document.getElementById('shopRatingCaption');
                if (!container || !valueInput || !caption) return;

                const stars = [...container.querySelectorAll('[data-rating]')];
                const selected = Number(valueInput.value || 0);
                let hovered = 0;

                const render = () => {
                    const active = hovered || selected;
                    stars.forEach((star) => {
                        const rating = Number(star.dataset.rating);
                        star.classList.toggle('is-active', !hovered && rating <= selected);
                        star.classList.toggle('is-hovered', !!hovered && rating <= hovered);
                        star.setAttribute('aria-pressed', String(selected === rating));
                    });
                    if (hovered) caption.textContent = `Lọc sản phẩm từ ${hovered} sao`;
                    else caption.textContent = selected ? `Đang chọn từ ${selected} sao` : 'Di chuột hoặc nhấn vào số sao muốn lọc';
                };

                stars.forEach((star) => {
                    const rating = Number(star.dataset.rating);
                    star.addEventListener('mouseenter', () => { hovered = rating; render(); });
                    star.addEventListener('focus', () => { hovered = rating; render(); });
                    star.addEventListener('click', () => {
                        valueInput.value = String(rating);
                        hovered = 0;
                        stars.forEach((item) => item.classList.remove('is-hovered'));
                        render();
                    });
                    star.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape') {
                            hovered = 0;
                            render();
                        }
                    });
                });
                container.addEventListener('mouseleave', () => { hovered = 0; render(); });
                container.addEventListener('focusout', (event) => {
                    if (!container.contains(event.relatedTarget)) { hovered = 0; render(); }
                });
                render();
            })();
        </script>
    @endpush
@endsection
