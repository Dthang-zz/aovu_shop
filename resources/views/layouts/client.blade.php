<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AOVU Shop') | AOVU</title>
    <meta name="description" content="@yield('meta_description', 'AOVU Shop - Thời trang dành cho phong cách riêng của bạn.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <link
        href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    @stack('styles')
    <style>
        :root {
            --blue: #1150ef;
            --blue-dark: #0d3db8;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e5eaf3;
            --soft: #f6f8fc;
            --container: 1320px;
            --gutter: clamp(16px, 3vw, 40px)
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            margin: 0;
            background: #fff;
            color: var(--ink);
            font-family: 'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 14px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased
        }

        a {
            color: inherit;
            text-decoration: none
        }

        button,
        input,
        select,
        textarea {
            font: inherit
        }

        button {
            cursor: pointer
        }

        img {
            display: block;
            max-width: 100%
        }

        .aovu-header {
            position: sticky;
            top: 0;
            width: 100%;
            z-index: 1000;
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 14px;
            padding: 12px var(--gutter);
            background: rgba(17, 80, 239, .98);
            color: #fff;
            box-shadow: 0 4px 18px rgba(9, 35, 100, .1);
            transition: padding .25s ease, background .25s ease, box-shadow .25s ease
        }

        .aovu-brand {
            display: flex;
            align-items: center;
            gap: 9px;
            width: max-content;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.03em
        }

        .aovu-brand-mark {
            width: 34px;
            height: 30px
        }

        .aovu-nav {
            display: flex;
            gap: 3px;
            align-items: center;
            padding: 4px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .12);
            backdrop-filter: blur(10px)
        }

        .aovu-nav a,
        .aovu-mobile-nav a {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 15px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: .01em;
            white-space: nowrap;
            transition: .2s
        }

        .aovu-nav a:hover,
        .aovu-mobile-nav a:hover {
            background: rgba(255, 255, 255, .2)
        }

        .aovu-nav a.active {
            background: #fff;
            color: #161616
        }

        .aovu-nav-dropdown {
            position: relative;
        }

        .aovu-nav-dropbtn {
            display: flex;
            align-items: center;
            gap: 5px;
            min-height: 40px;
            padding: 0 15px;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: inherit;
            font-size: 12px;
            letter-spacing: -.02em;
            white-space: nowrap;
            transition: .2s;
        }

        .aovu-nav-dropbtn:hover,
        .aovu-nav-dropdown:hover .aovu-nav-dropbtn {
            background: rgba(255, 255, 255, .2);
        }

        .aovu-nav-menu {
            display: none;
            position: absolute;
            left: 0;
            top: calc(100% + 8px);
            min-width: 260px;
            padding: 10px;
            border-radius: 16px;
            background: #fff;
            color: var(--ink);
            border: 1px solid #e6ebf4;
            box-shadow: 0 18px 40px rgba(13, 27, 62, .16);
            z-index: 1200;
        }

        .aovu-nav-dropdown:hover .aovu-nav-menu,
        .aovu-nav-dropdown:focus-within .aovu-nav-menu {
            display: block;
        }

        .aovu-nav-menu a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 36px;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #1c263b;
        }

        .aovu-nav-menu a:hover {
            background: #f2f5fc;
            color: #164de0;
        }

        .aovu-nav-sub {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 10px;
            padding: 2px 12px 8px 20px;
        }

        .aovu-nav-sub a {
            display: inline;
            min-height: auto;
            padding: 0;
            font-size: 11px;
            font-weight: 500;
            color: #6b7689;
        }

        .aovu-nav-sub a:hover {
            background: transparent;
            color: #164de0;
            text-decoration: underline;
        }

        .aovu-actions {
            display: flex;
            align-items: center;
            justify-self: end;
            gap: 8px;
            flex-shrink: 0;
        }

        .aovu-action {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 14px;
            border: 1px solid rgba(255, 255, 255, .75);
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .03em;
            white-space: nowrap;
            background: transparent;
            color: inherit;
            transition: .2s;
        }

        .aovu-account-dropdown {
            position: relative;
        }

        .aovu-account-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            min-width: 220px;
            padding: 8px;
            border-radius: 14px;
            background: #fff;
            color: var(--ink);
            border: 1px solid #e6ebf4;
            box-shadow: 0 18px 40px rgba(13, 27, 62, .18);
            z-index: 1200;
        }

        .aovu-account-dropdown:hover .aovu-account-menu,
        .aovu-account-dropdown:focus-within .aovu-account-menu {
            display: block;
        }

        .aovu-account-menu a,
        .aovu-account-menu button {
            display: flex;
            align-items: center;
            width: 100%;
            min-height: 36px;
            padding: 6px 12px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            font-size: 12px;
            font-weight: 600;
            color: #1c263b;
            text-align: left;
            white-space: nowrap;
        }

        .aovu-account-menu a:hover,
        .aovu-account-menu button:hover {
            background: #f2f5fc;
            color: #164de0;
        }

        .aovu-account-menu .aovu-menu-divider {
            height: 1px;
            background: #edf0f5;
            margin: 6px 4px;
        }

        .aovu-account-menu .aovu-menu-logout {
            color: #b42332;
        }

        .aovu-account-menu .aovu-menu-logout:hover {
            background: #fff1f2;
            color: #b42332;
        }

        .aovu-action:hover {
            background: #fff;
            color: var(--blue)
        }

        .aovu-cart {
            border-color: transparent;
            background: rgba(255, 255, 255, .16)
        }

        .aovu-menu-button {
            display: none;
            width: 42px;
            height: 42px;
            border: 1px solid rgba(255, 255, 255, .35);
            border-radius: 50%;
            background: rgba(255, 255, 255, .15);
            color: #fff
        }

        .aovu-mobile-nav {
            display: none;
            position: absolute;
            top: 72px;
            left: 16px;
            right: 16px;
            padding: 9px;
            border: 1px solid rgba(255, 255, 255, .3);
            border-radius: 20px;
            background: rgba(17, 80, 239, .96);
            box-shadow: 0 18px 40px #102b6940
        }

        .aovu-mobile-nav.open {
            display: grid;
            gap: 5px
        }

        .aovu-mobile-nav a {
            justify-content: flex-start;
            min-height: 46px
        }

        .aovu-main {
            min-height: 55vh
        }

        .aovu-page-intro {
            padding: clamp(28px, 4vw, 44px) var(--gutter) 28px;
            background: linear-gradient(135deg, #1150ef 0%, #2563eb 65%, #3b82f6 100%);
            color: #fff
        }

        .aovu-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            opacity: .88
        }

        .aovu-page-title {
            margin: 8px 0 0;
            font-size: clamp(24px, 3vw, 34px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -.025em
        }

        .aovu-page-subtitle {
            max-width: 680px;
            margin: 10px 0 0;
            font-size: 14px;
            line-height: 1.6;
            opacity: .92
        }

        .aovu-container {
            width: 100%;
            max-width: var(--container);
            margin: 0 auto
        }

        .aovu-placeholder {
            margin: 0 var(--gutter) 80px;
            padding: clamp(24px, 4vw, 54px);
            border: 1px dashed #d8deeb;
            border-radius: 22px;
            background: #fbfcff;
            color: #6d7584
        }

        .aovu-placeholder strong {
            display: block;
            color: #222936;
            font: 500 17px Manrope, sans-serif;
            margin-bottom: 8px
        }

        .aovu-footer {
            padding: 42px var(--gutter);
            background: #101a35;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap
        }

        .aovu-footer-brand {
            font: 600 23px Manrope, sans-serif;
            letter-spacing: -.08em
        }

        .aovu-footer p {
            margin: 7px 0 0;
            color: #ffffffa6;
            font-size: 12px
        }

        .aovu-footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            color: #ffffffc9;
            font-size: 12px
        }

        .aovu-footer-links a:hover {
            color: #fff
        }

        .aovu-reveal {
            opacity: 0;
            filter: blur(8px);
            transform: translateY(.4em);
            animation: aovuWord .9s cubic-bezier(.2, .7, .2, 1) forwards
        }

        @keyframes aovuWord {
            to {
                opacity: 1;
                filter: blur(0);
                transform: translateY(0)
            }
        }

        /* Chuyển động dùng chung cho toàn bộ trang Client */
        .aovu-scroll-reveal {
            opacity: 0;
            transform: translateY(28px);
            filter: blur(5px);
            transition: opacity .8s cubic-bezier(.2, .7, .2, 1), transform .8s cubic-bezier(.2, .7, .2, 1), filter .8s cubic-bezier(.2, .7, .2, 1)
        }

        .aovu-scroll-reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
            filter: blur(0)
        }

        .aovu-stagger>* {
            transition-delay: var(--reveal-delay, 0ms)
        }

        .aovu-header {
            animation: aovuHeaderIn .75s cubic-bezier(.2, .7, .2, 1) both
        }

        .aovu-header.is-scrolled {
            padding-top: 12px;
            padding-bottom: 12px;
            background: rgba(13, 62, 190, .94);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 30px rgba(10, 30, 75, .18)
        }

        .aovu-nav a,
        .aovu-action,
        .aovu-footer-links a {
            transition: color .25s ease, background .25s ease, transform .25s ease, border-color .25s ease
        }

        .aovu-nav a:hover,
        .aovu-action:hover {
            transform: translateY(-2px)
        }

        .aovu-product-card {
            display: block;
            min-width: 0;
            group: normal;
            transition: transform .4s cubic-bezier(.2, .7, .2, 1)
        }

        .aovu-product-card:hover {
            transform: translateY(-7px)
        }

        .aovu-product-image {
            position: relative;
            overflow: hidden;
            aspect-ratio: 4/5;
            background: #edf1f8;
            border-radius: 14px
        }

        .aovu-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .75s cubic-bezier(.2, .7, .2, 1)
        }

        .aovu-product-card:hover .aovu-product-image img {
            transform: scale(1.055)
        }

        .aovu-product-meta {
            padding: 13px 2px 0
        }

        .aovu-product-meta h3 {
            margin: 0;
            font: 600 14px/1.45 Manrope, sans-serif
        }

        .aovu-product-meta p {
            margin: 7px 0 0;
            color: #687184;
            font-size: 13px
        }

        .aovu-product-price {
            margin-top: 9px;
            display: flex;
            gap: 9px;
            align-items: center;
            font: 600 14px Manrope, sans-serif
        }

        .aovu-product-old {
            color: #9aa1ad;
            text-decoration: line-through;
            font-size: 12px;
            font-weight: 400
        }

        .aovu-section-kicker {
            color: #1150ef;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase
        }

        .aovu-section-title {
            margin: 4px 0 0;
            font-size: clamp(20px, 2.2vw, 26px);
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -.02em;
            color: #0f172a
        }

        .aovu-section-sub {
            margin: 4px 0 0;
            font-size: 13px;
            color: #64748b
        }

        .aovu-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px
        }

        .aovu-text-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid #d7e0f0;
            background: #fff;
            color: #1150ef;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: background .2s, color .2s, border-color .2s
        }

        .aovu-text-link:hover {
            background: #1150ef;
            border-color: #1150ef;
            color: #fff
        }

        @keyframes aovuHeaderIn {
            from {
                opacity: 0;
                transform: translateY(-14px)
            }

            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        @media(max-width:860px) {
            .aovu-header {
                grid-template-columns: 1fr auto
            }

            .aovu-nav {
                display: none
            }

            .aovu-menu-button {
                display: inline-flex;
                align-items: center;
                justify-content: center
            }

            .aovu-actions {
                gap: 7px
            }

            .aovu-action.account {
                display: none
            }
        }

        @media(max-width:560px) {
            .aovu-header {
                padding-top: 16px;
                padding-bottom: 16px
            }

            .aovu-brand {
                font-size: 19px
            }

            .aovu-action {
                min-height: 38px;
                padding: 0 12px
            }

            .aovu-footer {
                padding-top: 32px;
                padding-bottom: 32px
            }
        }

        @media(prefers-reduced-motion:reduce) {

            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                animation-delay: 0ms !important;
                scroll-behavior: auto !important;
                transition-duration: .01ms !important
            }
        }
    </style>
</head>

<body>
    <div class="aovu-announce">
        <span>🚚 <strong>Freeship</strong> cho đơn từ {{ number_format(\App\Services\SettingService::int('free_shipping_threshold', \App\Services\CheckoutService::FREE_SHIPPING_THRESHOLD, 0), 0, ',', '.') }}₫</span>
        <span>🔄 Đổi trả linh hoạt trong <strong>7 ngày</strong></span>
        <span>⭐ Tích điểm đổi quà &amp; thanh toán <strong>Ví AOVU</strong></span>
    </div>
    <header class="aovu-header">
        <a class="aovu-brand" href="{{ route('home') }}" aria-label="AOVU trang chủ">
            <svg class="aovu-brand-mark" viewBox="0 0 40 30" fill="none" aria-hidden="true">
                <path d="M2 14.8 20 2l18 12.8v13H25V18h-10v9.8H2v-13Z" stroke="currentColor" stroke-width="1.7"
                    stroke-linejoin="round" />
                <path d="M8 10.5V4.8h5v2.1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
            </svg>
            AOVU
        </a>
        <nav class="aovu-nav" aria-label="Điều hướng chính">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Trang chủ</a>
            <a href="{{ route('shop.products.index') }}"
                class="{{ request()->routeIs('shop.products.*') ? 'active' : '' }}">Sản phẩm</a>
            <a href="{{ Route::has('promotions.index') ? route('promotions.index') : '#' }}"
                class="{{ request()->routeIs('promotions.*') ? 'active' : '' }}">Khuyến mãi</a>
            <a href="{{ Route::has('news.index') ? route('news.index') : '#' }}"
                class="{{ request()->routeIs('news.*') ? 'active' : '' }}">Tin tức</a>
            <a href="{{ route('contact') }}"
                class="{{ request()->routeIs('contact*') ? 'active' : '' }}">Liên hệ</a>
        </nav>
        <div class="aovu-actions">
            <button type="button" class="aovu-action" id="aovuSearchOpen" title="Tìm kiếm nhanh sản phẩm" style="padding:0 12px;">🔍 TÌM</button>
            <a class="aovu-action" href="{{ Route::has('wishlist.index') ? route('wishlist.index') : '#' }}" title="Sản phẩm yêu thích">♡ YÊU THÍCH</a>
            @auth
                <div class="aovu-account-dropdown" id="aovuNotifWrap">
                    <button type="button" class="aovu-action" id="aovuNotifBtn" title="Thông báo của bạn" style="position:relative;padding:0 12px;">
                        🔔 <span id="aovuNotifBadge" style="display:none;position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;line-height:18px;text-align:center;">0</span>
                    </button>
                    <div class="aovu-account-menu" id="aovuNotifMenu" style="min-width:300px;max-height:360px;overflow-y:auto;padding:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:4px 8px 8px;border-bottom:1px solid #e2e8f0;margin-bottom:6px;">
                            <strong style="font-size:13px;color:#0f172a;">Thông báo</strong>
                            <button type="button" id="aovuNotifReadAll" style="border:0;background:none;color:#1150ef;font-size:11px;font-weight:600;cursor:pointer;">Đánh dấu đã đọc</button>
                        </div>
                        <div id="aovuNotifList" style="font-size:12px;color:#475569;">Đang tải thông báo...</div>
                    </div>
                </div>
                <div class="aovu-account-dropdown">
                    <button type="button" class="aovu-action account">TÀI KHOẢN ▾</button>
                    <div class="aovu-account-menu">
                        <a href="{{ route('account.profile') }}">Tài khoản của tôi</a>
                        @if(Route::has('account.orders.index'))
                            <a href="{{ route('account.orders.index') }}">Trạng thái &amp; Lịch sử đơn hàng</a>
                        @endif
                        @if(Route::has('wallet.index'))
                            <a href="{{ route('wallet.index') }}">Ví tiền AOVU</a>
                        @endif
                        @if(Route::has('loyalty.index'))
                            <a href="{{ route('loyalty.index') }}">Tích điểm đổi quà</a>
                        @endif
                        @if(Route::has('account.addresses.index'))
                            <a href="{{ route('account.addresses.index') }}">Sổ địa chỉ</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <div class="aovu-menu-divider"></div>
                            <a href="{{ route('admin.dashboard') }}">Trang quản trị</a>
                        @endif
                        <div class="aovu-menu-divider"></div>
                        <form method="POST" action="{{ route('logout') }}" style="margin:0">
                            @csrf
                            <button type="submit" class="aovu-menu-logout">Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @else
                <a class="aovu-action account" href="{{ route('login') }}">ĐĂNG NHẬP</a>
                <a class="aovu-action aovu-register-link" href="{{ route('register') }}">ĐĂNG KÝ</a>
            @endauth
            @php
                $initialCartCount = (int) collect((array) session('storefront_cart', []))
                    ->sum(fn ($item): int => max(0, (int) (is_array($item) ? ($item['quantity'] ?? 0) : 0)));
            @endphp
            <a class="aovu-action aovu-cart" href="{{ route('shop.cart') }}" style="position:relative;gap:6px;">
                GIỎ HÀNG
                <span id="aovuHeaderCartCount" style="display:{{ $initialCartCount > 0 ? 'inline-flex' : 'none' }};min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;align-items:center;justify-content:center;">{{ $initialCartCount }}</span>
            </a>
            <button class="aovu-menu-button" type="button" aria-label="Mở menu" aria-expanded="false"
                aria-controls="aovuMobileNav">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>
        <nav class="aovu-mobile-nav" id="aovuMobileNav" aria-label="Menu di động">
            <a href="{{ route('home') }}">TRANG CHỦ</a>
            <a href="{{ route('shop.products.index') }}">SẢN PHẨM</a>
            <a href="{{ Route::has('promotions.index') ? route('promotions.index') : '#' }}">KHUYẾN MÃI</a>
            <a href="{{ Route::has('news.index') ? route('news.index') : '#' }}">TIN TỨC</a>
            <a href="{{ Route::has('wishlist.index') ? route('wishlist.index') : '#' }}">SẢN PHẨM YÊU THÍCH</a>
            <a href="{{ url('/lien-he') }}">LIÊN HỆ</a>
            @auth
                <a href="{{ Route::has('account.orders.index') ? route('account.orders.index') : '#' }}">LỊCH SỬ ĐƠN HÀNG</a>
                <a href="{{ Route::has('loyalty.index') ? route('loyalty.index') : '#' }}">TÍCH ĐIỂM ĐỔI QUÀ</a>
                <a href="{{ route('account.profile') }}">TÀI KHOẢN CỦA TÔI</a>
                @if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">TRANG QUẢN TRỊ</a>@endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">ĐĂNG XUẤT</button></form>
            @else
                <a href="{{ route('login') }}">ĐĂNG NHẬP</a>
                <a href="{{ route('register') }}">ĐĂNG KÝ TÀI KHOẢN</a>
            @endauth
            <a href="{{ route('shop.cart') }}">GIỎ HÀNG</a>
        </nav>
    </header>

    <main class="aovu-main">
        @yield('hero')
        @hasSection('page_heading')
            <section class="aovu-page-intro">
                <div class="aovu-eyebrow">@yield('eyebrow', 'AOVU / COLLECTION')</div>
                <h1 class="aovu-page-title">@yield('page_heading')</h1>
                @hasSection('page_subtitle')
                    <p class="aovu-page-subtitle">@yield('page_subtitle')</p>
                @endif
            </section>
        @endif
        @yield('content')
    </main>

    <footer class="aovu-footer">
        <div><a class="aovu-footer-brand" href="{{ route('home') }}">{{ $storeSettings['store_name'] ?? 'AOVU' }}</a>
            <p>Phong cách của bạn. Lựa chọn của bạn. · Hotline: {{ $storeSettings['store_hotline'] ?? '1900 6868' }} · {{ $storeSettings['store_email'] ?? 'support@aovu.vn' }}</p>
            <p style="font-size:12px;color:#64748b;margin-top:4px;">{{ $storeSettings['store_address'] ?? 'Số 68 Phố Chùa Bộc, Quận Đống Đa, Hà Nội' }}</p>
            @php
                $fbUrl = filter_var($storeSettings['social_facebook'] ?? '', FILTER_VALIDATE_URL) ? $storeSettings['social_facebook'] : null;
                $igUrl = filter_var($storeSettings['social_instagram'] ?? '', FILTER_VALIDATE_URL) ? $storeSettings['social_instagram'] : null;
                $ttUrl = filter_var($storeSettings['social_tiktok'] ?? '', FILTER_VALIDATE_URL) ? $storeSettings['social_tiktok'] : null;
            @endphp
            @if($fbUrl || $igUrl || $ttUrl)
                <div style="display:flex;gap:14px;margin-top:10px;font-size:13px;align-items:center;">
                    @if($fbUrl)<a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook AOVU"><i class="fab fa-facebook-f mr-1"></i>Facebook</a>@endif
                    @if($igUrl)<a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram AOVU"><i class="fab fa-instagram mr-1"></i>Instagram</a>@endif
                    @if($ttUrl)<a href="{{ $ttUrl }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok AOVU"><i class="fab fa-tiktok mr-1"></i>TikTok</a>@endif
                </div>
            @endif
        </div>
        <nav class="aovu-footer-links" aria-label="Liên kết chân trang">
            <a href="{{ route('shop.products.index') }}">Sản phẩm</a>
            <a href="{{ route('shop.cart') }}">Giỏ hàng</a>
            <a href="{{ route('account.profile') }}">Tài khoản</a>
            <a href="{{ url('/chinh-sach') }}">Chính sách</a>
            <a href="{{ url('/lien-he') }}">Liên hệ</a>
        </nav>
    </footer>
    @include('storefront.partials.support-chat-widget')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.aovu-header');
            const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 24);
            updateHeader();
            window.addEventListener('scroll', updateHeader, {
                passive: true
            });
            const button = document.querySelector('.aovu-menu-button');
            const menu = document.getElementById('aovuMobileNav');
            button?.addEventListener('click', function() {
                const open = menu.classList.toggle('open');
                button.setAttribute('aria-expanded', String(open));
            });
            menu?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
                menu.classList.remove('open');
                button?.setAttribute('aria-expanded', 'false')
            }));
            document.querySelectorAll(
                '.aovu-main section:not(.aovu-fashion-hero),.aovu-placeholder,.aovu-footer > *').forEach(
                item => {
                    if (!item.hasAttribute('data-reveal')) {
                        item.setAttribute('data-reveal', '');
                        item.classList.add('aovu-scroll-reveal')
                    }
                });
            const revealItems = document.querySelectorAll('[data-reveal], .aovu-scroll-reveal');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries, obs) => entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target)
                    }
                }), {
                    threshold: .12,
                    rootMargin: '0px 0px -35px 0px'
                });
                revealItems.forEach(item => observer.observe(item));
            } else {
                revealItems.forEach(item => item.classList.add('is-visible'))
            }
        });
    </script>
    <div id="aovuRealtimeToast" style="display:none;position:fixed;left:18px;bottom:18px;z-index:1100;max-width:320px;padding:12px 16px;border-radius:14px;background:#0f172a;color:#fff;box-shadow:0 14px 32px rgba(15,23,42,.28);font-size:12px;line-height:1.45;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;">
            <strong style="color:#60a5fa;font-size:11px;letter-spacing:.04em;">● ĐƠN HÀNG VỪA ĐẶT</strong>
            <button type="button" onclick="document.getElementById('aovuRealtimeToast').style.display='none'" style="border:0;background:none;color:#94a3b8;font-size:14px;line-height:1;cursor:pointer;">×</button>
        </div>
        <div id="aovuRealtimeToastText"></div>
        <div id="aovuRealtimeToastTime" style="color:#94a3b8;font-size:11px;margin-top:4px;"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const pollUrl = @json(Route::has('notifications.poll') ? route('notifications.poll') : null);
            const readAllUrl = @json(Route::has('notifications.read-all') ? route('notifications.read-all') : null);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const badge = document.getElementById('aovuNotifBadge');
            const listEl = document.getElementById('aovuNotifList');
            const readAllBtn = document.getElementById('aovuNotifReadAll');
            const toastEl = document.getElementById('aovuRealtimeToast');
            const toastText = document.getElementById('aovuRealtimeToastText');
            const toastTime = document.getElementById('aovuRealtimeToastTime');
            let lastToastOrderId = Number(sessionStorage.getItem('aovu_last_toast_order_id') || 0);

            function renderNotifications(data) {
                if (badge) {
                    const count = Number(data.unread_count || 0);
                    badge.textContent = count > 9 ? '9+' : String(count);
                    badge.style.display = count > 0 ? 'inline-block' : 'none';
                }
                if (listEl) {
                    const items = Array.isArray(data.notifications) ? data.notifications : [];
                    if (items.length === 0) {
                        listEl.innerHTML = '<div style="padding:12px 8px;text-align:center;color:#94a3b8;">Chưa có thông báo nào.</div>';
                    } else {
                        listEl.innerHTML = items.map(item => `
                            <a href="${item.url || '#'}" style="display:block;padding:8px 10px;border-radius:10px;margin-bottom:4px;background:${item.is_read ? '#fff' : '#eff6ff'};color:#0f172a;text-decoration:none;">
                                <div style="font-weight:700;font-size:12px;margin-bottom:2px;">${item.title}</div>
                                <div style="font-size:11px;color:#475569;line-height:1.4;">${item.message}</div>
                                <div style="font-size:10px;color:#94a3b8;margin-top:3px;">${item.time_ago}</div>
                            </a>
                        `).join('');
                    }
                }
                if (toastEl && data.recent_purchase && Number(data.recent_purchase.order_id) > lastToastOrderId) {
                    lastToastOrderId = Number(data.recent_purchase.order_id);
                    sessionStorage.setItem('aovu_last_toast_order_id', String(lastToastOrderId));
                    if (toastText) toastText.textContent = data.recent_purchase.text;
                    if (toastTime) toastTime.textContent = data.recent_purchase.time_ago;
                    toastEl.style.display = 'block';
                    setTimeout(() => { toastEl.style.display = 'none'; }, 7000);
                }
            }

            async function pollNotifications() {
                if (!pollUrl) return;
                try {
                    const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (res.ok) renderNotifications(await res.json());
                } catch (_) {}
            }

            readAllBtn?.addEventListener('click', async () => {
                if (!readAllUrl) return;
                try {
                    await fetch(readAllUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        credentials: 'same-origin'
                    });
                    pollNotifications();
                } catch (_) {}
            });

            pollNotifications();
            setInterval(() => {
                if (!document.hidden) {
                    pollNotifications();
                }
            }, 30000);
        });
    </script>
    @include('client.partials.canifa-ux')
    @stack('scripts')
</body>

</html>
