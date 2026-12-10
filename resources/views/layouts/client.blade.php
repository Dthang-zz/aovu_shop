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
    <link
        href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Playfair+Display:wght@400;500&display=swap"
        rel="stylesheet">
    @stack('styles')
    <style>
        :root {
            --blue: #1150ef;
            --ink: #111318;
            --muted: #747b89;
            --line: #e9edf4;
            --soft: #f5f7fb;
            --gutter: clamp(16px, 4vw, 64px)
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth;
            max-width: 100%;
            overflow-x: hidden
        }

        body {
            margin: 0;
            max-width: 100%;
            overflow-x: hidden;
            background: #fff;
            color: var(--ink);
            font-family: Archivo, sans-serif;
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
            padding: 22px var(--gutter);
            background: rgba(17, 80, 239, .98);
            color: #fff;
            box-shadow: 0 5px 22px rgba(9, 35, 100, .08);
            transition: padding .28s ease, background .28s ease, box-shadow .28s ease, backdrop-filter .28s ease
        }

        .aovu-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            width: max-content;
            font: 600 21px Manrope, sans-serif;
            letter-spacing: -.08em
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
            min-height: 40px;
            padding: 0 17px;
            border-radius: 999px;
            font-size: 12px;
            letter-spacing: -.02em;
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

        .aovu-actions {
            display: flex;
            align-items: center;
            justify-self: end;
            gap: 9px
        }

        .aovu-action {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 16px;
            border: 1px solid rgba(255, 255, 255, .75);
            border-radius: 999px;
            font-size: 11px;
            letter-spacing: .04em;
            transition: .2s
        }

        .aovu-action:hover {
            background: #fff;
            color: var(--blue)
        }

        .aovu-cart {
            border-color: transparent;
            background: rgba(255, 255, 255, .16)
        }

        .aovu-cart-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            margin-left: 6px;
            border-radius: 999px;
            background: #fff;
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
        }

        .aovu-cart-badge.is-empty {
            display: none;
        }

        .collapse:not(.show) {
            display: none;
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
            min-height: 55vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden
        }

        .aovu-page-intro {
            padding: clamp(52px, 8vw, 110px) var(--gutter) 34px;
            background: linear-gradient(180deg, #1150ef 0%, #7ea7fa 45%, #fff 100%);
            color: #fff
        }

        .aovu-eyebrow {
            font-size: 11px;
            letter-spacing: .18em;
            text-transform: uppercase;
            opacity: .8
        }

        .aovu-page-title {
            margin: 12px 0 0;
            font: 400 clamp(42px, 7vw, 88px)/.98 "Playfair Display", serif;
            letter-spacing: -.04em
        }

        .aovu-page-subtitle {
            max-width: 600px;
            margin: 18px 0 0;
            font: 400 clamp(14px, 1.5vw, 18px)/1.6 Manrope, sans-serif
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
            color: #2456d9;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase
        }

        .aovu-section-title {
            margin: 12px 0 0;
            font: 400 clamp(36px, 5vw, 68px)/1.02 'Playfair Display', serif;
            letter-spacing: -.035em
        }

        .aovu-section-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px
        }

        .aovu-text-link {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 7px;
            border-bottom: 1px solid currentColor;
            font-size: 11px;
            letter-spacing: .08em;
            white-space: nowrap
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
    @php $headerCartCount = (int) ($cartCount ?? 0); @endphp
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
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">TRANG CHỦ</a>
            <a href="{{ route('shop.products.index') }}"
                class="{{ request()->routeIs('shop.products.*') ? 'active' : '' }}">SẢN PHẨM</a>
            <a href="{{ Route::has('news.index') ? route('news.index') : '#' }}">TIN TỨC</a>
            <a href="{{ url('/lien-he') }}">LIÊN HỆ</a>
        </nav>
        <div class="aovu-actions">
            @auth
                <a class="aovu-action" href="{{ route('account.orders.index') }}" title="Lịch sử đơn hàng">ĐƠN HÀNG</a>
            @endauth
            <a class="aovu-action account"
                href="{{ auth()->check() ? route('account.profile') : route('login') }}">{{ auth()->check() ? 'TÀI KHOẢN' : 'ĐĂNG NHẬP' }}</a>
            <a class="aovu-action aovu-cart" href="{{ route('shop.cart') }}">GIỎ HÀNG<span id="header-cart-count" data-cart-count class="aovu-cart-badge{{ $headerCartCount > 0 ? '' : ' is-empty' }}">{{ $headerCartCount }}</span></a>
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
            <a href="{{ Route::has('news.index') ? route('news.index') : '#' }}">TIN TỨC</a>
            <a href="{{ url('/lien-he') }}">LIÊN HỆ</a>
            <a href="{{ auth()->check() ? route('account.profile') : route('login') }}">TÀI KHOẢN</a>
            @auth
                <a href="{{ route('account.orders.index') }}">Lịch sử đơn hàng</a>
            @endauth
            <a href="{{ route('shop.cart') }}">GIỎ HÀNG<span data-cart-count class="aovu-cart-badge{{ $headerCartCount > 0 ? '' : ' is-empty' }}">{{ $headerCartCount }}</span></a>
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
        <div><a class="aovu-footer-brand" href="{{ route('home') }}">AOVU</a>
            <p>Phong cách của bạn. Lựa chọn của bạn.</p>
        </div>
        <nav class="aovu-footer-links" aria-label="Liên kết chân trang">
            <a href="{{ route('shop.products.index') }}">Sản phẩm</a>
            <a href="{{ route('shop.cart') }}">Giỏ hàng</a>
            <a href="{{ route('account.profile') }}">Tài khoản</a>
            <a href="{{ url('/chinh-sach') }}">Chính sách</a>
            <a href="{{ url('/lien-he') }}">Liên hệ</a>
        </nav>
    </footer>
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
            const revealItems = document.querySelectorAll('[data-reveal]');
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

            document.addEventListener('click', function(event) {
                const trigger = event.target.closest('[data-toggle="collapse"]');
                if (!trigger) return;

                const selector = trigger.getAttribute('data-target') || trigger.getAttribute('href');
                if (!selector || !selector.startsWith('#')) return;

                const target = document.querySelector(selector);
                if (!target) return;

                if (trigger.tagName === 'A') {
                    event.preventDefault();
                }

                const isOpen = target.classList.toggle('show');
                document.querySelectorAll('[data-toggle="collapse"]').forEach((el) => {
                    const elSelector = el.getAttribute('data-target') || el.getAttribute('href');
                    if (elSelector === selector) {
                        el.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>

</html>
