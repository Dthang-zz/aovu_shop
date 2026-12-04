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

            .aovu-home-section {
                padding: clamp(68px, 8vw, 112px) var(--gutter)
            }

            .aovu-home-section.soft {
                background: #f6f8fc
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
    <section class="aovu-fashion-hero">
        <img src="{{ asset('images/aovu-fashion-hero.png') }}" alt="Bộ sưu tập thời trang AOVU với phong cách hiện đại">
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
@endsection

@section('content')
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
                @endphp
                <a class="aovu-product-card aovu-scroll-reveal" data-reveal
                    href="{{ route('shop.products.show', $product) }}">
                    <div class="aovu-product-image">
                        @if ($productImageUrl)
                        <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">@else<div
                                class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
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
                @endphp
                <a class="aovu-product-card aovu-scroll-reveal" data-reveal
                    href="{{ route('shop.products.show', $product) }}">
                    <div class="aovu-product-image">
                        @if ($productImage)
                        <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy">@else<div
                                class="aovu-product-placeholder">Hình ảnh sản phẩm<br>AOVU</div>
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
            @empty
                <div class="aovu-empty-products">Chưa có dữ liệu lượt bán. Sau khi có đơn hàng, các sản phẩm có lượt bán cao
                    sẽ được ưu tiên hiển thị tại đây.</div>
            @endforelse
        </div>
    </section>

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

    <section class="aovu-benefits">
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Thiết kế dễ ứng dụng</b><span>Những lựa chọn linh hoạt,
                phù hợp nhiều hoàn cảnh và phong cách.</span></div>
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Chọn lựa theo cá tính</b><span>Đa dạng kiểu dáng để bạn
                tự do phối đồ và thể hiện bản thân.</span></div>
        <div class="aovu-benefit aovu-scroll-reveal" data-reveal><b>Mua sắm thuận tiện</b><span>Khám phá sản phẩm, chọn phân
                loại và đặt hàng ngay trên AOVU.</span></div>
    </section>
@endsection
