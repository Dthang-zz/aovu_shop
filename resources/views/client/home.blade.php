@extends('layouts.client')
@section('title', 'Trang chủ')
@section('meta_description', 'AOVU Shop - Thời trang hiện đại, dễ phối đồ và thể hiện cá tính riêng.')

@push('styles')
    <style>
        /* ===== BANNER TRANG CHỦ (nổi bật, cân đối, dễ nhìn) ===== */
        .aovu-banner-wrap {
            background: #f6f8fc;
            padding: 18px var(--gutter) 12px;
        }
        .aovu-banner-carousel {
            position: relative;
            max-width: var(--container);
            margin: 0 auto;
            height: clamp(280px, 38vw, 450px);
            border-radius: 20px;
            overflow: hidden;
            background: #0f1b38;
            box-shadow: 0 18px 42px rgba(15, 23, 42, .12);
        }
        .aovu-banner-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity .5s ease;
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
            object-position: center;
            display: block;
        }
        .aovu-banner-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(95deg, rgba(12, 23, 52, .86) 0%, rgba(12, 23, 52, .56) 46%, rgba(12, 23, 52, .12) 100%);
            display: flex;
            align-items: center;
            padding: clamp(24px, 5vw, 56px);
        }
        .aovu-banner-content {
            max-width: 560px;
            color: #fff;
        }
        .aovu-banner-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .16);
            backdrop-filter: blur(8px);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #dbeafe;
            margin-bottom: 14px;
        }
        .aovu-banner-title {
            margin: 0 0 12px;
            font-size: clamp(26px, 3.6vw, 44px);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -.025em;
            color: #fff;
            text-shadow: 0 4px 18px rgba(0, 0, 0, .25);
        }
        .aovu-banner-desc {
            margin: 0 0 22px;
            font-size: 14px;
            line-height: 1.6;
            color: rgba(241, 245, 249, .9);
            max-width: 440px;
        }
        .aovu-banner-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .aovu-primary-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 999px;
            background: #1150ef;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
        }
        .aovu-primary-cta:hover {
            background: #0d3db8;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(17, 80, 239, .35);
        }
        .aovu-secondary-cta {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 11px 18px;
            border-radius: 999px;
            border: 1.5px solid rgba(255, 255, 255, .65);
            background: rgba(255, 255, 255, .1);
            backdrop-filter: blur(6px);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            transition: background .2s ease, color .2s ease;
        }
        .aovu-secondary-cta:hover {
            background: #fff;
            color: #0f172a;
        }
        .aovu-banner-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 4;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, .45);
            background: rgba(15, 23, 42, .45);
            backdrop-filter: blur(6px);
            color: #fff;
            font-size: 22px;
            line-height: 1;
            display: grid;
            place-items: center;
            transition: background .2s ease;
        }
        .aovu-banner-nav:hover { background: rgba(17, 80, 239, .9); border-color: #1150ef; }
        .aovu-banner-nav.prev { left: 16px; }
        .aovu-banner-nav.next { right: 16px; }
        .aovu-banner-footer {
            position: absolute;
            right: 22px;
            bottom: 18px;
            z-index: 4;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .aovu-banner-counter {
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(15, 23, 42, .55);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .05em;
        }
        .aovu-banner-dots {
            display: flex;
            gap: 6px;
        }
        .aovu-banner-dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            border: 0;
            padding: 0;
            background: rgba(255, 255, 255, .45);
            transition: width .22s, background .22s;
        }
        .aovu-banner-dot.is-active {
            width: 24px;
            background: #fff;
        }

        /* Fallback hero when no active banner in DB */
        .aovu-fallback-hero {
            position: relative;
            max-width: var(--container);
            margin: 0 auto;
            min-height: clamp(290px, 36vw, 420px);
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            align-items: center;
            padding: clamp(28px, 5vw, 56px);
            background: linear-gradient(125deg, #0f1f4d 0%, #1150ef 58%, #3b82f6 100%);
            color: #fff;
            box-shadow: 0 18px 42px rgba(17, 80, 239, .18);
        }
        .aovu-fallback-hero::after {
            content: "AOVU";
            position: absolute;
            right: -12px;
            bottom: -36px;
            font-size: clamp(110px, 18vw, 220px);
            font-weight: 800;
            letter-spacing: .06em;
            color: rgba(255, 255, 255, .07);
            pointer-events: none;
            user-select: none;
            line-height: 1;
        }
        .aovu-hero-highlights {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }
        .aovu-hero-pill {
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .14);
            font-size: 12px;
            font-weight: 600;
            color: #eff6ff;
        }

        /* ===== SECTION CHUNG ===== */
        .aovu-home-section {
            padding: clamp(28px, 4vw, 44px) var(--gutter);
        }
        .aovu-home-section.soft { background: #f6f8fc; }
        .aovu-home-inner {
            max-width: var(--container);
            margin: 0 auto;
        }

        /* ===== DANH MỤC GỌN ===== */
        .aovu-cat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 14px;
        }
        .aovu-cat-card {
            display: flex;
            flex-direction: column;
            border: 1px solid #e5eaf3;
            border-radius: 14px;
            background: #fff;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s, border-color .2s;
        }
        .aovu-cat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 26px rgba(17, 80, 239, .1);
            border-color: #1150ef;
        }
        .aovu-cat-img {
            position: relative;
            height: 118px;
            background: linear-gradient(135deg, #edf2ff, #dbeafe);
            overflow: hidden;
        }
        .aovu-cat-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .35s;
        }
        .aovu-cat-card:hover .aovu-cat-img img { transform: scale(1.06); }
        .aovu-cat-count {
            position: absolute;
            top: 8px;
            right: 8px;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(15, 23, 42, .75);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
        }
        .aovu-cat-body {
            padding: 11px 12px 13px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .aovu-cat-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .aovu-cat-meta {
            font-size: 11.5px;
            color: #64748b;
        }

        /* ===== LƯỚI SẢN PHẨM GỌN CÂN ĐỐI (5 CỘT DESKTOP) ===== */
        .aovu-product-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 16px;
        }
        .aovu-pcard {
            position: relative;
            display: flex;
            flex-direction: column;
            background: #fff;
            border: 1px solid #e7ecf4;
            border-radius: 13px;
            overflow: hidden;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }
        .aovu-pcard:hover {
            transform: translateY(-4px);
            border-color: #cbd5f5;
            box-shadow: 0 14px 28px rgba(15, 23, 42, .08);
        }
        .aovu-pcard-wish {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 4;
            margin: 0;
        }
        .aovu-wish-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid #e2e8f0;
            background: rgba(255, 255, 255, .94);
            color: #64748b;
            font-size: 15px;
            line-height: 1;
            display: grid;
            place-items: center;
            box-shadow: 0 4px 10px rgba(15, 23, 42, .08);
            transition: transform .15s, color .15s, background .15s;
        }
        .aovu-wish-btn:hover { transform: scale(1.08); }
        .aovu-wish-btn.is-active {
            background: #fff1f2;
            border-color: #fda4af;
            color: #e11d48;
        }
        .aovu-pcard-media {
            position: relative;
            display: block;
            aspect-ratio: 4/5;
            max-height: 270px;
            width: 100%;
            background: #f1f5f9;
            overflow: hidden;
        }
        .aovu-pcard-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .4s ease;
        }
        .aovu-pcard:hover .aovu-pcard-media img { transform: scale(1.05); }
        .aovu-pcard-empty {
            width: 100%;
            height: 100%;
            display: grid;
            place-items: center;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .16em;
        }
        .aovu-pcard-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .02em;
            color: #fff;
            background: #1150ef;
        }
        .aovu-pcard-badge.is-sale { background: #dc2626; }
        .aovu-pcard-badge.is-new { background: #0f766e; }
        .aovu-pcard-badge.is-hot { background: #ea580c; }
        .aovu-pcard-body {
            padding: 10px 12px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
        }
        .aovu-pcard-cat {
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .aovu-pcard-title {
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.4;
            color: #0f172a;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 38px;
        }
        .aovu-pcard-title:hover { color: #1150ef; }
        .aovu-pcard-foot {
            margin-top: auto;
            padding-top: 6px;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .aovu-pcard-prices {
            display: flex;
            align-items: baseline;
            gap: 7px;
            flex-wrap: wrap;
        }
        .aovu-pcard-price {
            font-size: 14.5px;
            font-weight: 700;
            color: #1150ef;
        }
        .aovu-pcard-price.is-sale { color: #dc2626; }
        .aovu-pcard-old {
            font-size: 12px;
            color: #94a3b8;
            text-decoration: line-through;
        }
        .aovu-pcard-sold {
            font-size: 11.5px;
            color: #64748b;
        }
        .aovu-empty-products {
            grid-column: 1 / -1;
            padding: 28px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            text-align: center;
            color: #64748b;
            background: #fff;
            font-size: 13.5px;
        }

        /* ===== CÂU CHUYỆN THƯƠNG HIỆU & LỢI ÍCH ===== */
        .aovu-brand-story {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: clamp(20px, 4vw, 56px);
            align-items: center;
            padding: clamp(28px, 4vw, 48px);
            background: #0f1b38;
            color: #fff;
            border-radius: 20px;
        }
        .aovu-brand-story h2 {
            margin: 8px 0 0;
            font-size: clamp(26px, 3vw, 38px);
            font-weight: 800;
            line-height: 1.18;
        }
        .aovu-brand-story p {
            margin: 0;
            color: #cbd5e1;
            font-size: 14px;
            line-height: 1.75;
        }
        .aovu-brand-story a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 16px;
            padding: 10px 18px;
            border-radius: 999px;
            background: #fff;
            color: #0f172a;
            font-size: 12.5px;
            font-weight: 700;
        }
        .aovu-benefits {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }
        .aovu-benefit {
            padding: 20px;
            border: 1px solid #e5eaf3;
            border-radius: 14px;
            background: #fff;
        }
        .aovu-benefit b {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #0f172a;
        }
        .aovu-benefit span {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .aovu-product-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (max-width: 920px) {
            .aovu-product-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .aovu-brand-story { grid-template-columns: 1fr; }
            .aovu-benefits { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .aovu-banner-wrap { padding: 12px 12px 6px; }
            .aovu-banner-carousel { height: 270px; border-radius: 14px; }
            .aovu-banner-overlay { padding: 20px; align-items: flex-end; background: linear-gradient(0deg, rgba(12, 23, 52, .88) 0%, rgba(12, 23, 52, .4) 65%, transparent 100%); }
            .aovu-banner-desc { display: none; }
            .aovu-product-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .aovu-pcard-media { max-height: 210px; }
            .aovu-section-head { align-items: flex-start; flex-direction: column; gap: 10px; }
        }
    </style>
@endpush

@section('hero')
    <div class="aovu-banner-wrap">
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
                                <div class="aovu-banner-kicker">AOVU · Bộ sưu tập nổi bật</div>
                                <h1 class="aovu-banner-title">{{ $banner->title }}</h1>
                                <p class="aovu-banner-desc">Thiết kế thời trang hiện đại, chất liệu thoải mái và dễ phối đồ cho mọi hoạt động mỗi ngày.</p>
                                <div class="aovu-banner-actions">
                                    <a class="aovu-primary-cta" href="{{ $banner->link_url ?: route('shop.products.index') }}">Khám phá ngay →</a>
                                    <a class="aovu-secondary-cta" href="{{ route('promotions.index') }}">Xem khuyến mãi</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if($banners->count() > 1)
                    <button type="button" class="aovu-banner-nav prev" id="aovuBannerPrev" aria-label="Banner trước">‹</button>
                    <button type="button" class="aovu-banner-nav next" id="aovuBannerNext" aria-label="Banner tiếp">›</button>
                    <div class="aovu-banner-footer">
                        <span class="aovu-banner-counter" id="aovuBannerCounter">01 / {{ str_pad((string) $banners->count(), 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="aovu-banner-dots" id="aovuBannerDots">
                            @foreach($banners as $banner)
                                <button type="button" class="aovu-banner-dot {{ $loop->first ? 'is-active' : '' }}" data-banner-dot="{{ $loop->index }}" aria-label="Chuyển tới banner {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @else
            <section class="aovu-fallback-hero">
                <div class="aovu-banner-content" style="position:relative;z-index:2;max-width:600px;">
                    <div class="aovu-banner-kicker">AOVU Shop · Thời trang mỗi ngày</div>
                    <h1 class="aovu-banner-title">Định hình phong cách của riêng bạn</h1>
                    <p class="aovu-banner-desc">Khám phá các thiết kế tối giản, năng động, dễ phối đồ với mức giá hợp lý và dịch vụ đổi trả linh hoạt.</p>
                    <div class="aovu-banner-actions">
                        <a class="aovu-primary-cta" href="{{ route('shop.products.index') }}">Mua sắm ngay →</a>
                        <a class="aovu-secondary-cta" href="{{ route('promotions.index') }}">Ưu đãi hôm nay</a>
                    </div>
                    <div class="aovu-hero-highlights">
                        <span class="aovu-hero-pill">🚚 Freeship đơn từ 499K</span>
                        <span class="aovu-hero-pill">🔄 Đổi trả trong 7 ngày</span>
                        <span class="aovu-hero-pill">⭐ Tích điểm đổi quà</span>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection

@section('content')
    @if(($homeCategories ?? collect())->isNotEmpty())
        <section class="aovu-home-section soft">
            <div class="aovu-home-inner">
                <div class="aovu-section-head">
                    <div>
                        <div class="aovu-section-kicker">Danh mục sản phẩm</div>
                        <h2 class="aovu-section-title">Khám phá theo danh mục</h2>
                    </div>
                    <a class="aovu-text-link" href="{{ route('shop.products.index') }}">Tất cả sản phẩm →</a>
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
                                    <div style="width:100%;height:100%;display:grid;place-items:center;font-size:15px;font-weight:800;letter-spacing:.18em;color:#1150ef">AOVU</div>
                                @endif
                                <span class="aovu-cat-count">{{ number_format($cat->total_products_count ?? 0) }} sp</span>
                            </div>
                            <div class="aovu-cat-body">
                                <div class="aovu-cat-name">{{ $cat->ten_danh_muc }}</div>
                                @if($cat->children->isNotEmpty())
                                    <div class="aovu-cat-meta">{{ $cat->children->count() }} nhóm con</div>
                                @else
                                    <div class="aovu-cat-meta">Xem sản phẩm →</div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 1. Sản phẩm nổi bật (tiêu chí: noi_bat = 1, ưu tiên lượt bán & lượt xem) --}}
    @if(($featuredProducts ?? collect())->isNotEmpty())
        <section class="aovu-home-section">
            <div class="aovu-home-inner">
                <div class="aovu-section-head">
                    <div>
                        <div class="aovu-section-kicker">Lựa chọn hàng đầu</div>
                        <h2 class="aovu-section-title">Sản phẩm nổi bật</h2>
                        <p class="aovu-section-sub">Các sản phẩm được cửa hàng chọn lọc nổi bật, ưu tiên lượt bán và lượt xem cao.</p>
                    </div>
                    <a class="aovu-text-link" href="{{ route('shop.products.index', ['sort' => 'popular']) }}">Xem tất cả →</a>
                </div>
                <div class="aovu-product-grid">
                    @foreach($featuredProducts as $product)
                        @include('client.partials.home-product-card', ['product' => $product, 'homeQuotes' => $homeQuotes ?? [], 'badgeLabel' => 'NỔI BẬT', 'badgeTone' => 'is-default'])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 2. Sản phẩm khuyến mãi (tiêu chí: đang giảm giá hoặc thuộc chương trình khuyến mãi) --}}
    @if(($promoProducts ?? collect())->isNotEmpty())
        <section class="aovu-home-section soft">
            <div class="aovu-home-inner">
                <div class="aovu-section-head">
                    <div>
                        <div class="aovu-section-kicker">Ưu đãi đang diễn ra</div>
                        <h2 class="aovu-section-title">Sản phẩm khuyến mãi</h2>
                        <p class="aovu-section-sub">Hiển thị sản phẩm đang giảm giá sâu nhất (giá sale trực tiếp hoặc khuyến mãi hệ thống).</p>
                    </div>
                    <a class="aovu-text-link" href="{{ route('shop.products.index', ['sort' => 'discount']) }}">Xem tất cả →</a>
                </div>
                <div class="aovu-product-grid">
                    @foreach($promoProducts as $product)
                        @include('client.partials.home-product-card', ['product' => $product, 'homeQuotes' => $homeQuotes ?? []])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Sản phẩm bán chạy (tiêu chí: da_ban > 0, xếp hạng giảm dần) --}}
    <section class="aovu-home-section">
        <div class="aovu-home-inner">
            <div class="aovu-section-head">
                <div>
                    <div class="aovu-section-kicker">Được yêu thích nhất</div>
                    <h2 class="aovu-section-title">Sản phẩm bán chạy</h2>
                    <p class="aovu-section-sub">Xếp hạng theo số lượng đã bán cao nhất (chỉ hiển thị sản phẩm có lượt bán &gt; 0).</p>
                </div>
                <a class="aovu-text-link" href="{{ route('shop.products.index', ['sort' => 'best_selling']) }}">Xem tất cả →</a>
            </div>
            <div class="aovu-product-grid">
                @forelse(($bestSellingProducts ?? collect()) as $product)
                    @include('client.partials.home-product-card', ['product' => $product, 'homeQuotes' => $homeQuotes ?? [], 'showSold' => true, 'badgeLabel' => 'BÁN CHẠY', 'badgeTone' => 'is-hot'])
                @empty
                    <div class="aovu-empty-products">Chưa có sản phẩm phát sinh lượt bán. Khi có đơn hàng, các sản phẩm bán chạy sẽ tự động hiển thị tại đây.</div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 4. Sản phẩm mới nhất (tiêu chí: sắp xếp theo ngay_nhap mới nhất) --}}
    <section class="aovu-home-section soft">
        <div class="aovu-home-inner">
            <div class="aovu-section-head">
                <div>
                    <div class="aovu-section-kicker">Hàng mới về</div>
                    <h2 class="aovu-section-title">Sản phẩm mới nhất</h2>
                    <p class="aovu-section-sub">Cập nhật tự động theo ngày nhập kho gần nhất.</p>
                </div>
                <a class="aovu-text-link" href="{{ route('shop.products.index', ['sort' => 'newest']) }}">Xem tất cả →</a>
            </div>
            <div class="aovu-product-grid">
                @forelse(($latestProducts ?? collect()) as $product)
                    @include('client.partials.home-product-card', ['product' => $product, 'homeQuotes' => $homeQuotes ?? [], 'badgeLabel' => 'MỚI', 'badgeTone' => 'is-new'])
                @empty
                    <div class="aovu-empty-products">Chưa có sản phẩm nào đang mở bán.</div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 5. Gợi ý dành riêng cho bạn (dựa trên sản phẩm & danh mục đã xem gần đây) --}}
    @if(($recommendedProducts ?? collect())->isNotEmpty())
        <section class="aovu-home-section">
            <div class="aovu-home-inner">
                <div class="aovu-section-head">
                    <div>
                        <div class="aovu-section-kicker">Cá nhân hóa trải nghiệm</div>
                        <h2 class="aovu-section-title">Gợi ý dành riêng cho bạn</h2>
                        <p class="aovu-section-sub">Đề xuất dựa trên sản phẩm và danh mục bạn đã xem gần đây (ưu tiên sản phẩm chưa xuất hiện ở trên).</p>
                    </div>
                    <a class="aovu-text-link" href="{{ route('shop.products.index') }}">Khám phá thêm →</a>
                </div>
                <div class="aovu-product-grid">
                    @foreach($recommendedProducts as $product)
                        @include('client.partials.home-product-card', ['product' => $product, 'homeQuotes' => $homeQuotes ?? []])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="aovu-home-section soft">
        <div class="aovu-home-inner">
            <div class="aovu-brand-story">
                <div>
                    <div class="aovu-section-kicker" style="color:#93c5fd">Câu chuyện AOVU</div>
                    <h2>Mặc theo cách bạn muốn.</h2>
                </div>
                <div>
                    <p>AOVU tin rằng phong cách không nằm ở việc chạy theo xu hướng, mà ở cảm giác tự tin và thoải mái khi là chính mình. Chọn những món đồ chất lượng, dễ phối hợp và tạo nên dấu ấn riêng mỗi ngày.</p>
                    <a href="{{ route('shop.products.index') }}">Tìm phong cách của bạn →</a>
                </div>
            </div>
        </div>
    </section>

    @if(($latestArticles ?? collect())->isNotEmpty())
        <section class="aovu-home-section">
            <div class="aovu-home-inner">
                <div class="aovu-section-head">
                    <div>
                        <div class="aovu-section-kicker">Góc thời trang AOVU</div>
                        <h2 class="aovu-section-title">Tin tức &amp; Cẩm nang mua sắm</h2>
                    </div>
                    <a class="aovu-text-link" href="{{ route('news.index') }}">Tất cả bài viết →</a>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px">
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
                        <article style="display:flex;flex-direction:column;background:#fff;border:1px solid #e5eaf3;border-radius:14px;overflow:hidden">
                            <a href="{{ route('news.show', $article->slug) }}" style="display:block;height:185px;background:#f1f5f9;overflow:hidden">
                                @if($artImg)
                                    <img src="{{ $artImg }}" alt="{{ $article->title }}" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                                @endif
                            </a>
                            <div style="padding:16px;display:flex;flex-direction:column;flex:1;gap:6px">
                                <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#64748b">
                                    <span style="color:#1150ef;font-weight:700">{{ $article->category?->name ?? 'Tin tức' }}</span>
                                    <span>{{ $article->published_at?->format('d/m/Y') }}</span>
                                </div>
                                <h3 style="margin:0;font-size:15.5px;font-weight:700;line-height:1.4;color:#0f172a">
                                    <a href="{{ route('news.show', $article->slug) }}">{{ $article->title }}</a>
                                </h3>
                                @if($article->excerpt)
                                    <p style="margin:0;color:#64748b;font-size:13px;line-height:1.55">{{ \Illuminate\Support\Str::limit($article->excerpt, 110) }}</p>
                                @endif
                                <a href="{{ route('news.show', $article->slug) }}" style="margin-top:auto;padding-top:6px;font-size:12.5px;font-weight:700;color:#1150ef">Đọc bài viết →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="aovu-home-section soft">
        <div class="aovu-home-inner">
            <div class="aovu-benefits">
                <div class="aovu-benefit"><b>Thiết kế dễ ứng dụng</b><span>Phom dáng hiện đại, dễ phối đồ và phù hợp nhiều hoàn cảnh.</span></div>
                <div class="aovu-benefit"><b>Đổi trả linh hoạt 7 ngày</b><span>Hỗ trợ đổi size, đổi mẫu hoặc hoàn tiền vào Ví AOVU nhanh chóng.</span></div>
                <div class="aovu-benefit"><b>Mua sắm tiện lợi</b><span>Lọc nhanh, xem nhanh, thanh toán COD / VietQR / Ví AOVU an toàn.</span></div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const carousel = document.getElementById('aovuBannerCarousel');
    const slides = Array.from(document.querySelectorAll('[data-banner-slide]'));
    if (!carousel || slides.length <= 1) return;

    const dots = Array.from(document.querySelectorAll('[data-banner-dot]'));
    const counter = document.getElementById('aovuBannerCounter');
    const prevBtn = document.getElementById('aovuBannerPrev');
    const nextBtn = document.getElementById('aovuBannerNext');
    const totalStr = String(slides.length).padStart(2, '0');
    let current = 0;
    let timer = null;

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, idx) => slide.classList.toggle('is-active', idx === current));
        dots.forEach((dot, idx) => dot.classList.toggle('is-active', idx === current));
        if (counter) counter.textContent = String(current + 1).padStart(2, '0') + ' / ' + totalStr;
    };

    const startAuto = () => {
        if (timer) window.clearInterval(timer);
        timer = window.setInterval(() => show(current + 1), 5000);
    };

    prevBtn?.addEventListener('click', () => { show(current - 1); startAuto(); });
    nextBtn?.addEventListener('click', () => { show(current + 1); startAuto(); });
    dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.bannerDot)); startAuto(); }));
    carousel.addEventListener('mouseenter', () => { if (timer) window.clearInterval(timer); });
    carousel.addEventListener('mouseleave', startAuto);
    startAuto();
})();
</script>
@endpush
