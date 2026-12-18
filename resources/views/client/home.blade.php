@extends('layouts.client')
@section('title', 'Trang chủ')
@section('meta_description', 'AOVU Shop - Khám phá những thiết kế thời trang hiện đại, dễ phối đồ và thể hiện cá tính
    riêng.')

    @push('styles')
        <style>
            .aovu-fashion-hero {
                position: relative;
                isolation: isolate;
                overflow: hidden;
                min-height: min(790px, calc(100svh - 78px));
                display: flex;
                align-items: center;
                padding: clamp(58px, 8vw, 112px) var(--gutter);
                background: linear-gradient(110deg, #edf2ff 0%, #e7edfb 46%, #cbd8f5 100%);
                color: #111827
            }

            .aovu-fashion-hero:before {
                content: "";
                position: absolute;
                inset: 0;
                background: radial-gradient(ellipse at 15% 20%, rgba(255, 255, 255, .9), transparent 44%), linear-gradient(90deg, rgba(237, 242, 255, .98) 0%, rgba(237, 242, 255, .88) 35%, rgba(237, 242, 255, .08) 68%, rgba(237, 242, 255, 0) 100%);
                z-index: 1
            }

            .aovu-fashion-hero>img {
                position: absolute;
                inset: 0 0 0 auto;
                width: 78%;
                height: 100%;
                object-fit: cover;
                object-position: center 42%;
                z-index: 0;
                animation: aovuHeroImage 1.3s cubic-bezier(.2, .7, .2, 1) both
            }

            .aovu-hero-copy {
                position: relative;
                z-index: 2;
                width: min(650px, 58%)
            }

            .aovu-hero-kicker {
                display: flex;
                align-items: center;
                gap: 12px;
                color: #244fc2;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: .22em;
                text-transform: uppercase
            }

            .aovu-hero-kicker:before {
                content: "";
                width: 34px;
                height: 1px;
                background: #244fc2
            }

            .aovu-hero-title {
                margin: 25px 0 0;
                font: 400 clamp(58px, 9.5vw, 132px)/.87 'Playfair Display', serif;
                letter-spacing: -.055em;
                text-transform: uppercase;
                color: #101a35
            }

            .aovu-hero-title span {
                display: block;
                overflow: hidden
            }

            .aovu-hero-title em {
                display: block;
                font-style: normal;
                animation: aovuTextUp .95s cubic-bezier(.2, .7, .2, 1) both
            }

            .aovu-hero-title span:nth-child(2) em {
                animation-delay: .14s
            }

            .aovu-hero-title span:nth-child(3) em {
                animation-delay: .28s;
                color: #2456d9
            }

            .aovu-hero-desc {
                max-width: 380px;
                margin: 30px 0 0;
                color: #4b5874;
                font: 500 14px/1.8 Manrope, sans-serif;
                animation: aovuFadeIn 1s .55s both
            }

            .aovu-hero-actions {
                display: flex;
                align-items: center;
                gap: 24px;
                flex-wrap: wrap;
                margin-top: 34px;
                animation: aovuFadeIn 1s .72s both
            }

            .aovu-primary-cta {
                display: inline-flex;
                align-items: center;
                gap: 22px;
                padding: 16px 22px;
                border-radius: 999px;
                background: #164de0;
                color: #fff;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: .1em;
                transition: transform .3s, box-shadow .3s, background .3s
            }

            .aovu-primary-cta:hover {
                transform: translateY(-4px);
                background: #103db9;
                box-shadow: 0 15px 30px #164de044
            }

            .aovu-hero-note {
                font-size: 11px;
                color: #64708a;
                letter-spacing: .04em
            }

            .aovu-banner-carousel {
                position: relative;
                width: 100%;
                height: min(620px, calc(100svh - 78px));
                min-height: 360px;
                overflow: hidden;
                background: #0f1b38;
            }

            .aovu-banner-slide {
                position: absolute;
                inset: 0;
                opacity: 0;
                pointer-events: none;
                transition: opacity .55s ease;
            }

            .aovu-banner-slide.is-active {
                opacity: 1;
                pointer-events: auto;
                z-index: 2;
            }

            .aovu-banner-slide img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }

            .aovu-banner-overlay {
                position: absolute;
                inset: 0;
                background: linear-gradient(90deg, rgba(13, 27, 62, .80) 0%, rgba(13, 27, 62, .45) 48%, rgba(13, 27, 62, .08) 100%);
                display: flex;
                align-items: flex-end;
                padding: clamp(28px, 6vw, 68px) var(--gutter);
            }

            .aovu-banner-content {
                max-width: 560px;
                color: #fff;
            }

            .aovu-banner-kicker {
                font-size: 11px;
                font-weight: 700;
                letter-spacing: .22em;
                text-transform: uppercase;
                color: #9bb6ff;
                margin-bottom: 10px;
            }

            .aovu-banner-title {
                margin: 0 0 18px;
                font: 500 clamp(28px, 4vw, 52px)/1.12 'Playfair Display', serif;
                color: #fff;
            }

            .aovu-banner-nav {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                z-index: 4;
                width: 44px;
                height: 44px;
                border-radius: 50%;
                border: 1px solid rgba(255, 255, 255, .4);
                background: rgba(15, 27, 56, .45);
                color: #fff;
                font-size: 22px;
                display: grid;
                place-items: center;
                transition: background .2s;
            }

            .aovu-banner-nav:hover {
                background: rgba(15, 27, 56, .8);
            }

            .aovu-banner-nav.prev {
                left: 18px;
            }

            .aovu-banner-nav.next {
                right: 18px;
            }

            .aovu-banner-dots {
                position: absolute;
                right: var(--gutter);
                bottom: 24px;
                z-index: 4;
                display: flex;
                gap: 8px;
            }

            .aovu-banner-dot {
                width: 10px;
                height: 10px;
                border-radius: 999px;
                border: 0;
                padding: 0;
                background: rgba(255, 255, 255, .45);
                transition: width .25s, background .25s;
            }

            .aovu-banner-dot.is-active {
                width: 26px;
                background: #fff;
            }

            .aovu-hero-watermark {
                position: absolute;
                right: var(--gutter);
                top: 50%;
                transform: translateY(-50%);
                font: 700 clamp(88px, 16vw, 220px)/1 Manrope, sans-serif;
                letter-spacing: .08em;
                color: rgba(22, 77, 224, .09);
                user-select: none;
                pointer-events: none;
                z-index: 1;
            }

            .aovu-home-section {
                padding: clamp(68px, 8vw, 112px) var(--gutter)
            }

            .aovu-home-section.soft {
                background: #f6f8fc
            }

            .aovu-cat-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 18px;
            }

            .aovu-cat-card {
                display: flex;
                flex-direction: column;
                border: 1px solid #e6ebf4;
                border-radius: 16px;
                background: #fff;
                overflow: hidden;
                transition: transform .22s, box-shadow .22s, border-color .22s;
            }

            .aovu-cat-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 16px 32px rgba(22, 77, 224, .10);
                border-color: #164de0;
            }

            .aovu-cat-img {
                position: relative;
                height: 170px;
                background: linear-gradient(135deg, #edf2ff, #dbe4fa);
                overflow: hidden;
            }

            .aovu-cat-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform .35s;
            }

            .aovu-cat-card:hover .aovu-cat-img img {
                transform: scale(1.05);
            }

            .aovu-cat-count {
                position: absolute;
                top: 10px;
                right: 10px;
                padding: 4px 10px;
                border-radius: 999px;
                background: rgba(15, 27, 56, .8);
                color: #fff;
                font-size: 11px;
                font-weight: 700;
            }

            .aovu-cat-body {
                padding: 16px;
                display: flex;
                flex-direction: column;
                gap: 8px;
                flex: 1;
            }

            .aovu-cat-chips {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .aovu-cat-chip {
                font-size: 11px;
                padding: 3px 9px;
                border-radius: 999px;
                background: #f3f6fc;
                color: #4b5874;
            }

            @media(max-width:900px) {
                .aovu-cat-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            .aovu-product-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: clamp(12px, 2vw, 25px)
            }

            .aovu-product-placeholder {
                aspect-ratio: 4/5;
                border-radius: 14px;
                background: linear-gradient(145deg, #eef2fa, #dfe6f4);
                display: grid;
                place-items: center;
                color: #7d8799;
                text-align: center;
                padding: 18px;
                font-size: 12px
            }

            .aovu-empty-products {
                grid-column: 1/-1;
                padding: 40px 20px;
                border: 1px dashed #cbd4e5;
                border-radius: 16px;
                text-align: center;
                color: #737f95;
                background: #fbfcff;
                font-size: 13px
            }

            .aovu-brand-story {
                position: relative;
                overflow: hidden;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: clamp(24px, 6vw, 80px);
                align-items: center;
                padding: clamp(40px, 6vw, 76px);
                background: #101a35;
                color: #fff;
                border-radius: 22px
            }

            .aovu-brand-story:after {
                content: "A";
                position: absolute;
                right: 3%;
                bottom: -42%;
                font: 400 clamp(230px, 40vw, 530px)/1 'Playfair Display', serif;
                color: #ffffff08;
                pointer-events: none
            }

            .aovu-brand-story h2 {
                position: relative;
                z-index: 1;
                margin: 13px 0 0;
                font: 400 clamp(38px, 5vw, 68px)/1.05 'Playfair Display', serif
            }

            .aovu-brand-story p {
                position: relative;
                z-index: 1;
                max-width: 430px;
                color: #c5cde0;
                font: 400 14px/1.9 Manrope, sans-serif
            }

            .aovu-brand-story a {
                position: relative;
                z-index: 1;
                display: inline-flex;
                margin-top: 15px;
                padding-bottom: 7px;
                border-bottom: 1px solid #fff;
                font-size: 11px;
                letter-spacing: .1em
            }

            .aovu-benefits {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 16px;
                padding: 0 var(--gutter) clamp(70px, 8vw, 110px)
            }

            .aovu-benefit {
                padding: 25px 22px;
                border: 1px solid #e8ecf4;
                border-radius: 15px;
                background: #fff
            }

            .aovu-benefit b {
                display: block;
                margin-bottom: 9px;
                font: 600 13px Manrope, sans-serif
            }

            .aovu-benefit span {
                color: #747e91;
                font-size: 12px;
                line-height: 1.7
            }

            @keyframes aovuTextUp {
                from {
                    transform: translateY(115%);
                    opacity: 0;
                    filter: blur(8px)
                }

                to {
                    transform: translateY(0);
                    opacity: 1;
                    filter: blur(0)
                }
            }

            @keyframes aovuFadeIn {
                from {
                    opacity: 0;
                    transform: translateY(16px)
                }

                to {
                    opacity: 1;
                    transform: translateY(0)
                }
            }

            @keyframes aovuHeroImage {
                from {
                    opacity: 0;
                    transform: scale(1.045)
                }

                to {
                    opacity: 1;
                    transform: scale(1)
                }
            }

            @media(max-width:900px) {
                .aovu-fashion-hero {
                    min-height: 700px;
                    align-items: flex-start
                }

                .aovu-fashion-hero>img {
                    width: 100%;
                    object-position: 62% center;
                    opacity: .78
                }

                .aovu-fashion-hero:before {
                    background: linear-gradient(90deg, rgba(237, 242, 255, .97), rgba(237, 242, 255, .68) 55%, rgba(237, 242, 255, .08))
                }

                .aovu-hero-copy {
                    width: min(650px, 78%)
                }

                .aovu-product-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr))
                }

                .aovu-brand-story {
                    grid-template-columns: 1fr
                }
            }

            @media(max-width:560px) {
                .aovu-fashion-hero {
                    min-height: 690px;
                    padding-top: 62px
                }

                .aovu-fashion-hero>img {
                    width: 125%;
                    right: -28%;
                    object-position: 60% center;
                    opacity: .56
                }

                .aovu-fashion-hero:before {
                    background: linear-gradient(90deg, rgba(237, 242, 255, .97), rgba(237, 242, 255, .72) 72%, rgba(237, 242, 255, .3))
                }

                .aovu-hero-copy {
                    width: 100%
                }

                .aovu-hero-title {
                    font-size: clamp(54px, 16vw, 82px)
                }

                .aovu-hero-desc {
                    max-width: 300px;
                    font-size: 13px
                }

                .aovu-section-head {
                    align-items: flex-start;
                    flex-direction: column
                }

                .aovu-benefits {
                    grid-template-columns: 1fr;
                    padding-bottom: 60px
                }

                .aovu-product-grid {
                    gap: 12px
                }

                .aovu-product-meta h3 {
                    font-size: 12px
                }

                .aovu-product-price {
                    font-size: 12px
                }
            }

            @media(prefers-reduced-motion:reduce) {

                .aovu-fashion-hero>img,
                .aovu-hero-title em,
                .aovu-hero-desc,
                .aovu-hero-actions {
                    animation: none !important
                }
            }
        </style>
    @endpush

@section('hero')
    @if(($banners ?? collect())->isNotEmpty())
        <section class="aovu-banner-carousel" id="aovuBannerCarousel" aria-label="Banner trang chủ">
            @foreach($banners as $banner)
                @php
                    $bannerUrl = \Illuminate\Support\Str::startsWith($banner->image_path, ['http://', 'https://'])
                        ? $banner->image_path
                        : \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path);
                @endphp
                <div class="aovu-banner-slide {{ $loop->first ? 'is-active' : '' }}" data-banner-slide="{{ $loop->index }}">
                    <img src="{{ $bannerUrl }}" alt="{{ $banner->title }}">
                    <div class="aovu-banner-overlay">
                        <div class="aovu-banner-content">
                            <div class="aovu-banner-kicker">AOVU · BỘ SƯU TẬP NỔI BẬT</div>
                            <h1 class="aovu-banner-title">{{ $banner->title }}</h1>
                            <a class="aovu-primary-cta" href="{{ $banner->link_url ?: route('shop.products.index') }}">
                                KHÁM PHÁ NGAY <span>↗</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($banners->count() > 1)
                <button type="button" class="aovu-banner-nav prev" id="aovuBannerPrev" aria-label="Banner trước">‹</button>
                <button type="button" class="aovu-banner-nav next" id="aovuBannerNext" aria-label="Banner tiếp">›</button>
                <div class="aovu-banner-dots" id="aovuBannerDots">
                    @foreach($banners as $banner)
                        <button type="button" class="aovu-banner-dot {{ $loop->first ? 'is-active' : '' }}" data-banner-dot="{{ $loop->index }}" aria-label="Chuyển tới banner {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <section class="aovu-fashion-hero">
            @if(file_exists(public_path('images/aovu-fashion-hero.png')))
                <img src="{{ asset('images/aovu-fashion-hero.png') }}" alt="Bộ sưu tập thời trang AOVU với phong cách hiện đại">
            @else
                <div class="aovu-hero-watermark" aria-hidden="true">AOVU</div>
            @endif
            <div class="aovu-hero-copy">
                <div class="aovu-hero-kicker">AOVU · Bộ sưu tập mới</div>
                <h1 class="aovu-hero-title">
                    <span><em>Định hình</em></span>
                    <span><em>Phong cách</em></span>
                    <span><em>Của bạn</em></span>
                </h1>
                <p class="aovu-hero-desc">Khám phá những thiết kế hiện đại, dễ phối đồ và thoải mái trong từng khoảnh khắc. Mặc
                    điều bạn yêu thích, tự tin thể hiện chất riêng.</p>
                <div class="aovu-hero-actions">
                    <a class="aovu-primary-cta" href="{{ route('shop.products.index') }}">KHÁM PHÁ SẢN PHẨM <span>↗</span></a>
                    <span class="aovu-hero-note">Thời trang dành cho mỗi ngày</span>
                </div>
            </div>
        </section>
    @endif
@endsection

@section('content')
    @if(($homeCategories ?? collect())->isNotEmpty())
        <section class="aovu-home-section soft">
            <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
                <div>
                    <div class="aovu-section-kicker">Danh mục sản phẩm</div>
                    <h2 class="aovu-section-title">Khám phá theo phong cách</h2>
                </div>
                <a class="aovu-text-link" href="{{ route('shop.products.index') }}">TẤT CẢ SẢN PHẨM <span>↗</span></a>
            </div>
            <div class="aovu-cat-grid">
                @foreach($homeCategories as $cat)
                    @php
                        $catImg = !empty($cat->cover_image)
                            ? (\Illuminate\Support\Str::startsWith($cat->cover_image, ['http://', 'https://'])
                                ? $cat->cover_image
                                : \Illuminate\Support\Facades\Storage::disk('public')->url($cat->cover_image))
                            : null;
                    @endphp
                    <a class="aovu-cat-card" href="{{ route('shop.products.index', ['category' => $cat->id]) }}">
                        <div class="aovu-cat-img">
                            @if($catImg)
                                <img src="{{ $catImg }}" alt="{{ $cat->ten_danh_muc }}" loading="lazy">
                            @else
                                <div style="width:100%;height:100%;display:grid;place-items:center;font:700 18px Manrope,sans-serif;letter-spacing:.2em;color:#244fc2">AOVU</div>
                            @endif
                            <span class="aovu-cat-count">{{ number_format($cat->total_products_count ?? 0) }} sp</span>
                        </div>
                        <div class="aovu-cat-body">
                            <strong style="font-size:16px;color:#172033">{{ $cat->ten_danh_muc }}</strong>
                            @if($cat->children->isNotEmpty())
                                <div class="aovu-cat-chips">
                                    @foreach($cat->children->take(3) as $child)
                                        <span class="aovu-cat-chip">{{ $child->ten_danh_muc }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <span style="margin-top:auto;font-size:11px;font-weight:700;color:#164de0">XEM BỘ SƯU TẬP →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="aovu-home-section">
        <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
            <div>
                <div class="aovu-section-kicker">Vừa cập nhật tại AOVU</div>
                <h2 class="aovu-section-title">Sản phẩm mới nhất</h2>
            </div>
            <a class="aovu-text-link" href="{{ route('shop.products.index') }}">XEM TẤT CẢ <span>↗</span></a>
        </div>
        <div class="aovu-product-grid aovu-stagger">
            @forelse(($latestProducts ?? collect()) as $product)
                @php
                    $productImage = $product->hinh_anh ?? null;
                    $productImageUrl = $productImage
                        ? (\Illuminate\Support\Str::startsWith($productImage, ['http://', 'https://'])
                            ? $productImage
                            : asset('storage/' . ltrim($productImage, '/')))
                        : null;
                    $salePrice = (float) ($product->gia_khuyen_mai ?? 0);
                    $originalPrice = (float) ($product->gia_san_pham ?? 0);
                    $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                @endphp
                <div style="position:relative">
                    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="position:absolute;top:12px;right:12px;z-index:3;margin:0">
                        @csrf
                        <button type="submit"
                            title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                            aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                            style="width:34px;height:34px;border-radius:50%;border:1px solid {{ $isWishlisted ? '#fda4af' : '#e2e8f0' }};background:{{ $isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.92)' }};color:{{ $isWishlisted ? '#e11d48' : '#64748b' }};font-size:16px;line-height:1;cursor:pointer;display:grid;place-items:center">
                            {{ $isWishlisted ? '♥' : '♡' }}
                        </button>
                    </form>
                    <a class="aovu-product-card aovu-scroll-reveal" data-reveal
                        href="{{ route('shop.products.show', $product) }}">
                        <div class="aovu-product-image" style="position:relative">
                            @if ($productImageUrl)
                            <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">@else<div
                                    class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
                            @endif
                            <button type="button" class="aovu-qv-trigger" data-quick-view="{{ $product->id }}">+ Xem nhanh / Thêm vào giỏ</button>
                        </div>
                        <div class="aovu-product-meta">
                            <h3>{{ $product->ten_san_pham }}</h3>
                            <div class="aovu-product-price">
                                {{ number_format($salePrice > 0 && $salePrice < $originalPrice ? $salePrice : $originalPrice, 0, ',', '.') }}₫
                                @if ($salePrice > 0 && $salePrice < $originalPrice)
                                    <span class="aovu-product-old">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="aovu-empty-products">Chưa có sản phẩm để hiển thị. Khi nhóm thêm sản phẩm vào hệ thống, sản phẩm
                    mới nhất sẽ xuất hiện tại đây.</div>
            @endforelse
        </div>
    </section>

    <section class="aovu-home-section soft">
        <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
            <div>
                <div class="aovu-section-kicker">Được khách hàng lựa chọn</div>
                <h2 class="aovu-section-title">Sản phẩm bán chạy</h2>
            </div>
            <a class="aovu-text-link" href="{{ route('shop.products.index') }}">MUA SẮM NGAY <span>↗</span></a>
        </div>
        <div class="aovu-product-grid">
            @forelse(($bestSellingProducts ?? collect()) as $product)
                @php
                    $productImage = $product->hinh_anh ?? null;
                    $productImageUrl = $productImage
                        ? (\Illuminate\Support\Str::startsWith($productImage, ['http://', 'https://'])
                            ? $productImage
                            : asset('storage/' . ltrim($productImage, '/')))
                        : null;
                    $salePrice = (float) ($product->gia_khuyen_mai ?? 0);
                    $originalPrice = (float) ($product->gia_san_pham ?? 0);
                    $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                @endphp
                <div style="position:relative">
                    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="position:absolute;top:12px;right:12px;z-index:3;margin:0">
                        @csrf
                        <button type="submit"
                            title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                            aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                            style="width:34px;height:34px;border-radius:50%;border:1px solid {{ $isWishlisted ? '#fda4af' : '#e2e8f0' }};background:{{ $isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.92)' }};color:{{ $isWishlisted ? '#e11d48' : '#64748b' }};font-size:16px;line-height:1;cursor:pointer;display:grid;place-items:center">
                            {{ $isWishlisted ? '♥' : '♡' }}
                        </button>
                    </form>
                    <a class="aovu-product-card aovu-scroll-reveal" data-reveal
                        href="{{ route('shop.products.show', $product) }}">
                        <div class="aovu-product-image" style="position:relative">
                            @if ($productImage)
                            <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">@else<div
                                    class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
                            @endif
                            <button type="button" class="aovu-qv-trigger" data-quick-view="{{ $product->id }}">+ Xem nhanh / Thêm vào giỏ</button>
                        </div>
                        <div class="aovu-product-meta">
                            <h3>{{ $product->ten_san_pham }}</h3>
                            <div class="aovu-product-price">
                                {{ number_format($salePrice > 0 && $salePrice < $originalPrice ? $salePrice : $originalPrice, 0, ',', '.') }}₫
                                @if ($salePrice > 0 && $salePrice < $originalPrice)
                                    <span class="aovu-product-old">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="aovu-empty-products">Chưa có dữ liệu lượt bán. Sau khi có đơn hàng, các sản phẩm có lượt bán cao
                    sẽ được ưu tiên hiển thị tại đây.</div>
            @endforelse
        </div>
    </section>

    @if(($featuredProducts ?? collect())->isNotEmpty() || ($promoProducts ?? collect())->isNotEmpty())
        <section class="aovu-home-section">
            <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
                <div>
                    <div class="aovu-section-kicker">Nổi bật &amp; Ưu đãi hot</div>
                    <h2 class="aovu-section-title">Sản phẩm nổi bật &amp; Khuyến mãi</h2>
                </div>
                <a class="aovu-text-link" href="{{ route('promotions.index') }}">XEM KHUYẾN MÃI <span>↗</span></a>
            </div>
            <div class="aovu-product-grid">
                @foreach((($promoProducts ?? collect())->isNotEmpty() ? $promoProducts : $featuredProducts) as $product)
                    @php
                        $productImage = $product->hinh_anh ?? null;
                        $productImageUrl = $productImage
                            ? (\Illuminate\Support\Str::startsWith($productImage, ['http://', 'https://'])
                                ? $productImage
                                : asset('storage/' . ltrim($productImage, '/')))
                            : null;
                        $salePrice = (float) ($product->gia_khuyen_mai ?? 0);
                        $originalPrice = (float) ($product->gia_san_pham ?? 0);
                        $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                    @endphp
                    <div style="position:relative">
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="position:absolute;top:12px;right:12px;z-index:3;margin:0">
                            @csrf
                            <button type="submit" aria-label="Yêu thích" style="width:34px;height:34px;border-radius:50%;border:1px solid {{ $isWishlisted ? '#fda4af' : '#e2e8f0' }};background:{{ $isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.92)' }};color:{{ $isWishlisted ? '#e11d48' : '#64748b' }};font-size:16px;line-height:1;cursor:pointer;display:grid;place-items:center">
                                {{ $isWishlisted ? '♥' : '♡' }}
                            </button>
                        </form>
                        <a class="aovu-product-card aovu-scroll-reveal" data-reveal href="{{ route('shop.products.show', $product) }}">
                            <div class="aovu-product-image">
                                @if ($productImageUrl)
                                    <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">
                                @else
                                    <div class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
                                @endif
                            </div>
                            <div class="aovu-product-meta">
                                <h3>{{ $product->ten_san_pham }}</h3>
                                <div class="aovu-product-price">
                                    {{ number_format($salePrice > 0 && $salePrice < $originalPrice ? $salePrice : $originalPrice, 0, ',', '.') }}₫
                                    @if ($salePrice > 0 && $salePrice < $originalPrice)
                                        <span class="aovu-product-old">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if(($recommendedProducts ?? collect())->isNotEmpty())
        <section class="aovu-home-section soft">
            <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
                <div>
                    <div class="aovu-section-kicker">Đề xuất thông minh theo hành vi của bạn</div>
                    <h2 class="aovu-section-title">Gợi ý dành riêng cho bạn</h2>
                </div>
                <a class="aovu-text-link" href="{{ route('shop.products.index') }}">KHÁM PHÁ THÊM <span>↗</span></a>
            </div>
            <div class="aovu-product-grid">
                @foreach($recommendedProducts as $product)
                    @php
                        $productImage = $product->hinh_anh ?? null;
                        $productImageUrl = $productImage
                            ? (\Illuminate\Support\Str::startsWith($productImage, ['http://', 'https://'])
                                ? $productImage
                                : asset('storage/' . ltrim($productImage, '/')))
                            : null;
                        $salePrice = (float) ($product->gia_khuyen_mai ?? 0);
                        $originalPrice = (float) ($product->gia_san_pham ?? 0);
                        $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                    @endphp
                    <div style="position:relative">
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}" style="position:absolute;top:12px;right:12px;z-index:3;margin:0">
                            @csrf
                            <button type="submit" aria-label="Yêu thích" style="width:34px;height:34px;border-radius:50%;border:1px solid {{ $isWishlisted ? '#fda4af' : '#e2e8f0' }};background:{{ $isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.92)' }};color:{{ $isWishlisted ? '#e11d48' : '#64748b' }};font-size:16px;line-height:1;cursor:pointer;display:grid;place-items:center">
                                {{ $isWishlisted ? '♥' : '♡' }}
                            </button>
                        </form>
                        <a class="aovu-product-card aovu-scroll-reveal" data-reveal href="{{ route('shop.products.show', $product) }}">
                            <div class="aovu-product-image">
                                @if ($productImageUrl)
                                    <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">
                                @else
                                    <div class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
                                @endif
                            </div>
                            <div class="aovu-product-meta">
                                <h3>{{ $product->ten_san_pham }}</h3>
                                <div class="aovu-product-price">
                                    {{ number_format($salePrice > 0 && $salePrice < $originalPrice ? $salePrice : $originalPrice, 0, ',', '.') }}₫
                                    @if ($salePrice > 0 && $salePrice < $originalPrice)
                                        <span class="aovu-product-old">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="aovu-home-section">
        <div class="aovu-brand-story aovu-scroll-reveal" data-reveal>
            <div>
                <div class="aovu-section-kicker" style="color:#9bb6ff">Câu chuyện AOVU</div>
                <h2>Mặc theo cách<br>bạn muốn.</h2>
            </div>
            <div>
                <p>AOVU tin rằng phong cách không nằm ở việc chạy theo xu hướng, mà ở cảm giác tự tin khi bạn là chính mình.
                    Chọn những món đồ phù hợp, kết hợp theo cá tính và tạo nên dấu ấn riêng mỗi ngày.</p><a
                    href="{{ route('shop.products.index') }}">TÌM PHONG CÁCH CỦA BẠN ↗</a>
            </div>
        </div>
    </section>

    @if(($latestArticles ?? collect())->isNotEmpty())
        <section class="aovu-home-section soft">
            <div class="aovu-section-head aovu-scroll-reveal" data-reveal>
                <div>
                    <div class="aovu-section-kicker">Góc thời trang AOVU</div>
                    <h2 class="aovu-section-title">Tin tức &amp; Cẩm nang mua sắm</h2>
                </div>
                <a class="aovu-text-link" href="{{ route('news.index') }}">XEM TẤT CẢ BÀI VIẾT <span>↗</span></a>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px">
                @foreach($latestArticles as $article)
                    @php
                        $artImg = !empty($article->featured_image)
                            ? (\Illuminate\Support\Str::startsWith($article->featured_image, ['http://', 'https://'])
                                ? $article->featured_image
                                : (\Illuminate\Support\Facades\Storage::disk('public')->exists($article->featured_image)
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image)
                                    : null))
                            : null;
                    @endphp
                    <article style="display:flex;flex-direction:column;background:#fff;border:1px solid #e6ebf4;border-radius:16px;overflow:hidden">
                        <a href="{{ route('news.show', $article->slug) }}" style="display:block;height:210px;background:#f3f5fa;overflow:hidden">
                            @if($artImg)
                                <img src="{{ $artImg }}" alt="{{ $article->title }}" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                            @endif
                        </a>
                        <div style="padding:20px;display:flex;flex-direction:column;flex:1;gap:8px">
                            <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;color:#7a8599">
                                <span style="color:#164de0;font-weight:700">{{ $article->category?->name ?? 'Tin tức' }}</span>
                                <span>{{ $article->published_at?->format('d/m/Y') }}</span>
                            </div>
                            <h3 style="margin:0;font:500 19px/1.35 'Playfair Display',serif;color:#172033">
                                <a href="{{ route('news.show', $article->slug) }}">{{ $article->title }}</a>
                            </h3>
                            @if($article->excerpt)
                                <p style="margin:0;color:#667085;font-size:13px;line-height:1.6">{{ \Illuminate\Support\Str::limit($article->excerpt, 120) }}</p>
                            @endif
                            <a href="{{ route('news.show', $article->slug) }}" style="margin-top:auto;padding-top:8px;font-size:11px;font-weight:700;color:#164de0;letter-spacing:.06em">ĐỌC BÀI VIẾT →</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="aovu-benefits">
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Thiết kế dễ ứng dụng</b><span>Những lựa chọn linh hoạt,
                phù hợp nhiều hoàn cảnh và phong cách.</span></div>
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Chọn lựa theo cá tính</b><span>Đa dạng kiểu dáng để bạn
                tự do phối đồ và thể hiện bản thân.</span></div>
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Mua sắm thuận tiện</b><span>Khám phá sản phẩm, chọn phân
                loại và đặt hàng ngay trên AOVU.</span></div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const slides = Array.from(document.querySelectorAll('[data-banner-slide]'));
    if (slides.length <= 1) return;

    const dots = Array.from(document.querySelectorAll('[data-banner-dot]'));
    const prevBtn = document.getElementById('aovuBannerPrev');
    const nextBtn = document.getElementById('aovuBannerNext');
    let current = 0;

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, idx) => slide.classList.toggle('is-active', idx === current));
        dots.forEach((dot, idx) => dot.classList.toggle('is-active', idx === current));
    };

    prevBtn?.addEventListener('click', () => show(current - 1));
    nextBtn?.addEventListener('click', () => show(current + 1));
    dots.forEach((dot) => dot.addEventListener('click', () => show(Number(dot.dataset.bannerDot))));
    window.setInterval(() => show(current + 1), 5500);
})();
</script>
@endpush
