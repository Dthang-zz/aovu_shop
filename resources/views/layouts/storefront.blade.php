<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trang chủ') | AOVU Shop</title>
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <style>
        :root {
            --aovu-ink: #17212b;
            --aovu-muted: #6c7885;
            --aovu-blue: #263e58;
            --aovu-accent: #d9a66b;
            --aovu-accent-dark: #a87534;
            --aovu-bg: #f7f7f5;
            --aovu-border: #e7e9ec;
        }
        html { scroll-behavior: smooth; }
        body {
            background: var(--aovu-bg);
            color: #202a33;
            font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main.shop-main { flex: 1 0 auto; }

        /* Announcement bar */
        .announcement {
            background: var(--aovu-ink);
            color: #f3f5f7;
            font-size: 11px;
            letter-spacing: .12em;
            text-transform: uppercase;
            text-align: center;
            padding: 9px 14px;
        }
        .announcement a {
            color: var(--aovu-accent);
            font-weight: 700;
            text-decoration: none;
            margin-left: 8px;
        }
        .announcement a:hover { text-decoration: underline; }

        /* Header & main menu */
        .storefront-header {
            background: #fff;
            border-bottom: 1px solid var(--aovu-border);
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 4px 20px rgba(20, 30, 40, .04);
        }
        .shop-navbar {
            max-width: 1320px;
            min-height: 76px;
            display: flex;
            align-items: center;
            gap: 22px;
        }
        .brand-mark {
            font-weight: 900;
            font-size: 26px;
            letter-spacing: .18em;
            color: var(--aovu-ink) !important;
            text-decoration: none !important;
            line-height: 1.05;
            flex-shrink: 0;
        }
        .brand-mark small {
            display: block;
            font-size: 9px;
            letter-spacing: .34em;
            font-weight: 600;
            color: var(--aovu-accent-dark);
            margin-top: 2px;
            text-align: center;
        }
        .shop-nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .shop-nav-links > li > a,
        .shop-nav-links > li > .nav-dropdown-toggle {
            color: #2c3742;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            padding: 8px 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-bottom: 2px solid transparent;
            transition: color .2s, border-color .2s;
            background: transparent;
            border-top: 0;
            border-left: 0;
            border-right: 0;
            cursor: pointer;
            white-space: nowrap;
        }
        .shop-nav-links > li > a:hover,
        .shop-nav-links > li > a.is-active,
        .shop-nav-links > li > .nav-dropdown-toggle:hover,
        .shop-nav-links > li.show > .nav-dropdown-toggle {
            color: var(--aovu-accent-dark);
            border-bottom-color: var(--aovu-accent);
        }

        /* Category dropdown menu */
        .nav-category-menu {
            min-width: 280px;
            border: 1px solid var(--aovu-border);
            border-radius: 4px;
            padding: 10px 0;
            box-shadow: 0 16px 36px rgba(20, 30, 40, .12);
            margin-top: 8px;
        }
        .nav-category-item {
            padding: 7px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--aovu-ink);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none !important;
            transition: background .15s, color .15s;
        }
        .nav-category-item:hover {
            background: #f6f4ef;
            color: var(--aovu-accent-dark);
        }
        .nav-subcategories {
            padding: 2px 18px 8px 28px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px 12px;
        }
        .nav-subcategories a {
            font-size: 12px;
            color: var(--aovu-muted);
            text-decoration: none;
        }
        .nav-subcategories a:hover {
            color: var(--aovu-accent-dark);
            text-decoration: underline;
        }

        /* Header search */
        .header-search {
            flex: 1 1 240px;
            max-width: 300px;
            margin-left: auto;
        }
        .header-search .form-control {
            height: 38px;
            border-radius: 999px 0 0 999px;
            border: 1px solid #dde1e6;
            border-right: 0;
            font-size: 13px;
            padding-left: 16px;
            background: #f9fafb;
        }
        .header-search .form-control:focus {
            background: #fff;
            border-color: var(--aovu-ink);
            box-shadow: none;
        }
        .header-search .btn {
            height: 38px;
            border-radius: 0 999px 999px 0;
            border: 1px solid #dde1e6;
            border-left: 0;
            background: #f9fafb;
            color: #465362;
            padding: 0 14px;
        }
        .header-search .btn:hover {
            background: var(--aovu-ink);
            border-color: var(--aovu-ink);
            color: #fff;
        }

        /* Header actions */
        .shop-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        .shop-actions a.auth-link {
            color: #26333e;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .shop-actions a.auth-link:hover { color: var(--aovu-accent-dark); }
        .shop-icon {
            width: 38px;
            height: 38px;
            border: 1px solid #e2e5e9;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--aovu-ink);
            text-decoration: none !important;
            position: relative;
            transition: .2s;
            background: #fff;
        }
        .shop-icon:hover {
            background: var(--aovu-ink);
            border-color: var(--aovu-ink);
            color: #fff;
        }
        .cart-badge {
            position: absolute;
            top: -5px;
            right: -6px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: var(--aovu-accent-dark);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
        }
        .mobile-menu-btn {
            width: 38px;
            height: 38px;
            border: 1px solid #e2e5e9;
            border-radius: 6px;
            background: #fff;
            color: var(--aovu-ink);
            display: none;
            align-items: center;
            justify-content: center;
        }

        /* Category quick menu bar */
        .category-menubar {
            background: #fafaf8;
            border-top: 1px solid #f0f1f3;
        }
        .category-menubar-inner {
            max-width: 1320px;
            display: flex;
            align-items: center;
            gap: 6px;
            overflow-x: auto;
            scrollbar-width: none;
            padding-top: 8px;
            padding-bottom: 8px;
        }
        .category-menubar-inner::-webkit-scrollbar { display: none; }
        .category-pill-link {
            font-size: 12px;
            font-weight: 600;
            color: #465362;
            text-decoration: none !important;
            padding: 5px 13px;
            border-radius: 999px;
            white-space: nowrap;
            transition: .18s;
            border: 1px solid transparent;
        }
        .category-pill-link:hover {
            color: var(--aovu-ink);
            background: #efede8;
        }
        .category-pill-link.is-active {
            background: var(--aovu-ink);
            color: #fff;
        }
        .category-pill-link.is-sale {
            color: #b43c3c;
        }
        .category-pill-link.is-sale.is-active {
            background: #b43c3c;
            color: #fff;
        }

        /* Shared storefront layout & cards */
        .shop-main {
            max-width: 1320px;
            padding-top: 28px;
            padding-bottom: 56px;
        }
        .storefront-card {
            border: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            background: #fff;
            transition: transform .25s, box-shadow .25s;
        }
        .storefront-image {
            height: 320px;
            width: 100%;
            object-fit: cover;
            background: #eee;
            transition: transform .45s;
        }
        .product-image-wrap {
            overflow: hidden;
            position: relative;
            background: #eee;
            display: block;
        }
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 32px rgba(24, 36, 48, .10);
        }
        .product-card:hover .storefront-image { transform: scale(1.035); }
        .product-card .card-body { padding: 16px 16px 18px; }
        .product-name {
            font-size: 14px;
            line-height: 1.5;
            min-height: 42px;
            color: #27323c;
            font-weight: 600;
            text-decoration: none !important;
        }
        .product-name:hover { color: var(--aovu-accent-dark); }
        .product-price { font-size: 17px; font-weight: 800; color: #18232c; }
        .price-old { color: #929aa2; text-decoration: line-through; font-size: 12px; }
        .product-quick-link {
            font-size: 11px;
            letter-spacing: .12em;
            text-transform: uppercase;
            border: 1px solid #27343e;
            color: #27343e;
            padding: 11px;
            display: block;
            text-align: center;
            text-decoration: none !important;
            margin-top: 15px;
            transition: .2s;
        }
        .product-quick-link:hover { background: #27343e; color: #fff; }
        .storefront-banner { height: min(42vw, 520px); min-height: 240px; object-fit: cover; }
        .carousel-indicators li { background: #fff; opacity: .65; }
        .carousel-indicators .active { opacity: 1; }
        .section-eyebrow {
            font-size: 11px;
            letter-spacing: .24em;
            text-transform: uppercase;
            color: #9b7346;
            font-weight: 700;
        }
        .section-heading { font-weight: 800; letter-spacing: -.025em; color: #1b2731; }
        .section-subtitle { color: var(--aovu-muted); font-size: 14px; }
        .shop-benefits {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            background: white;
            border: 1px solid #e9ecef;
            margin: 26px 0 42px;
        }
        .benefit-item { padding: 20px 14px; text-align: center; border-right: 1px solid #e9ecef; }
        .benefit-item:last-child { border-right: 0; }
        .benefit-item i { color: #b27a3d; font-size: 18px; margin-bottom: 8px; }
        .benefit-item strong { display: block; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; }
        .benefit-item span { display: block; color: #89939c; font-size: 11px; margin-top: 4px; }

        /* Footer */
        .shop-footer {
            background: #17212b;
            color: #dce2e7;
            padding: 52px 0 24px;
            margin-top: auto;
        }
        .shop-footer a { color: #dce2e7; }
        .footer-brand { font-size: 25px; font-weight: 900; letter-spacing: .18em; color: white; }
        .footer-brand-sub { font-size: 10px; letter-spacing: .32em; color: var(--aovu-accent); font-weight: 600; }
        .footer-note { color: #9da9b4; font-size: 13px; line-height: 1.75; }
        .footer-title {
            font-size: 11px;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: white;
            font-weight: 700;
            margin-bottom: 14px;
        }
        .footer-links a {
            display: block;
            font-size: 13px;
            color: #b9c3cb;
            margin: 8px 0;
            text-decoration: none;
            transition: color .15s, transform .15s;
        }
        .footer-links a:hover { color: var(--aovu-accent); }
        .footer-social a {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, .16);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            color: #dce2e7;
            text-decoration: none;
            transition: .2s;
        }
        .footer-social a:hover {
            background: var(--aovu-accent);
            border-color: var(--aovu-accent);
            color: var(--aovu-ink);
        }
        .flash-wrap { max-width: 1320px; margin: 14px auto 0; padding: 0 15px; }

        @media (max-width: 991.98px) {
            .shop-nav-links,
            .header-search,
            .category-menubar { display: none; }
            .mobile-menu-btn { display: inline-flex; }
            .shop-actions { margin-left: auto; }
            .shop-benefits { grid-template-columns: repeat(2, 1fr); }
            .benefit-item:nth-child(2) { border-right: 0; }
            .benefit-item:nth-child(1),
            .benefit-item:nth-child(2) { border-bottom: 1px solid #e9ecef; }
        }
        @media (max-width: 767.98px) {
            .shop-navbar { min-height: 64px; gap: 10px; }
            .brand-mark { font-size: 21px; }
            .shop-actions { gap: 8px; }
            .shop-actions .auth-link,
            .shop-actions .auth-register-btn { display: none; }
            .storefront-image { height: 220px; }
            .shop-benefits { grid-template-columns: 1fr; }
            .benefit-item { border-right: 0; border-bottom: 1px solid #e9ecef; }
            .benefit-item:last-child { border-bottom: 0; }
            .shop-main { padding-top: 18px; }
            .storefront-banner { min-height: 190px; }
            .footer-columns > div { margin-bottom: 26px; }
        }
    </style>
    @yield('styles')
</head>
<body>
    @php
        $navCategories = $navCategories ?? collect();
        $cartItemCount = $cartItemCount ?? 0;
        $currentCategoryParam = request()->query('category');
        $isHomeRoute = request()->routeIs('home');
        $isShopRoute = request()->routeIs('shop.products.*');
        $isNewsRoute = request()->routeIs('news.*');
    @endphp

    <div class="announcement">
        <span>Miễn phí vận chuyển toàn quốc cho đơn từ 499.000₫ · Bộ sưu tập mới đã lên kệ</span>
        <a href="{{ route('shop.products.index', ['sale' => 1]) }}">Xem ưu đãi <i class="fas fa-arrow-right ml-1"></i></a>
    </div>

    <header class="storefront-header">
        <div class="container shop-navbar">
            <button class="mobile-menu-btn" type="button" data-toggle="collapse" data-target="#mobileShopMenu" aria-controls="mobileShopMenu" aria-expanded="false" aria-label="Mở menu">
                <i class="fas fa-bars"></i>
            </button>

            <a href="{{ route('home') }}" class="brand-mark">
                AOVU
                <small>FASHION STORE</small>
            </a>

            <nav aria-label="Menu chính">
                <ul class="shop-nav-links ml-2">
                    <li>
                        <a href="{{ route('home') }}" @class(['is-active' => $isHomeRoute && ! request()->hasAny(['category', 'q', 'sale'])])>Trang chủ</a>
                    </li>
                    <li>
                        <a href="{{ route('shop.products.index') }}" @class(['is-active' => $isShopRoute && ! request()->boolean('sale') && ! $currentCategoryParam])>Cửa hàng</a>
                    </li>
                    <li class="dropdown">
                        <button type="button" class="nav-dropdown-toggle dropdown-toggle" id="navCategoryDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            Danh mục
                        </button>
                        <div class="dropdown-menu nav-category-menu" aria-labelledby="navCategoryDropdown">
                            <a href="{{ route('shop.products.index') }}#collection" class="nav-category-item">
                                <span><i class="fas fa-th-large mr-2 text-muted"></i>Tất cả sản phẩm</span>
                                <i class="fas fa-chevron-right small text-muted"></i>
                            </a>
                            @if ($navCategories->isNotEmpty())
                                <div class="dropdown-divider my-1"></div>
                                @foreach ($navCategories as $navCategory)
                                    <a href="{{ route('shop.products.index', ['category' => $navCategory->id]) }}#collection" class="nav-category-item">
                                        <span>{{ $navCategory->ten_danh_muc }}</span>
                                        @if (isset($navCategory->products_count))
                                            <span class="badge badge-light border">{{ $navCategory->products_count }}</span>
                                        @endif
                                    </a>
                                    @if ($navCategory->children->isNotEmpty())
                                        <div class="nav-subcategories">
                                            @foreach ($navCategory->children as $childCategory)
                                                <a href="{{ route('shop.products.index', ['category' => $childCategory->id]) }}#collection">{{ $childCategory->ten_danh_muc }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                @endforeach
                            @endif
                        </div>
                    </li>
                    <li>
                        <a href="{{ route('shop.products.index', ['sale' => 1]) }}#collection" @class(['is-active' => request()->boolean('sale')])>Khuyến mãi</a>
                    </li>
                    <li>
                        <a href="{{ route('news.index') }}" @class(['is-active' => $isNewsRoute])>Tin tức</a>
                    </li>
                </ul>
            </nav>

            <form method="GET" action="{{ route('shop.products.index') }}" class="header-search" role="search">
                <div class="input-group">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm áo, đầm, quần..." aria-label="Tìm kiếm sản phẩm">
                    <div class="input-group-append">
                        <button class="btn" type="submit" aria-label="Tìm kiếm"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>

            <div class="shop-actions">
                @php $headerCartCount = (int) ($cartCount ?? $cartItemCount ?? 0); @endphp
                <a class="shop-icon" href="{{ route('shop.cart') }}" title="Giỏ hàng" aria-label="Giỏ hàng">
                    <i class="fas fa-shopping-bag"></i>
                    <span id="header-cart-count" class="cart-badge {{ $headerCartCount > 0 ? '' : 'd-none' }}">{{ $headerCartCount > 99 ? '99+' : $headerCartCount }}</span>
                </a>
                @auth
                    <a class="auth-link" href="{{ route('account.orders.index') }}" title="Lịch sử đơn hàng">Đơn hàng của tôi</a>
                    <div class="dropdown d-none d-md-block">
                        <a class="auth-link dropdown-toggle d-inline-flex align-items-center" href="#" id="accountDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="far fa-user mr-1"></i>{{ auth()->user()->ho_ten }}
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="accountDropdown">
                            <a class="dropdown-item" href="{{ route('account.orders.index') }}"><i class="fas fa-receipt mr-2 text-muted"></i>Lịch sử đơn hàng</a>
                            <a class="dropdown-item" href="{{ route('account.addresses.index') }}"><i class="fas fa-map-marker-alt mr-2 text-muted"></i>Sổ địa chỉ</a>
                            <a class="dropdown-item" href="{{ route('account.profile') }}"><i class="far fa-id-card mr-2 text-muted"></i>Tài khoản của tôi</a>
                            @if (method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
                                <a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="fas fa-tachometer-alt mr-2 text-muted"></i>Trang quản trị</a>
                            @endif
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt mr-2"></i>Đăng xuất</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a class="auth-link" href="{{ route('login') }}">Đăng nhập</a>
                    <a class="btn btn-sm btn-dark px-3 auth-register-btn" href="{{ route('register') }}">Đăng ký</a>
                @endauth
            </div>
        </div>

        @if ($navCategories->isNotEmpty())
            <div class="category-menubar">
                <div class="container category-menubar-inner">
                    <a href="{{ route('shop.products.index') }}#collection" @class(['category-pill-link', 'is-active' => $isShopRoute && ! $currentCategoryParam && ! request()->boolean('sale')])>
                        Tất cả
                    </a>
                    @foreach ($navCategories as $navCategory)
                        @php
                            $isSelectedCat = (string) $currentCategoryParam === (string) $navCategory->id
                                || $navCategory->children->contains(fn ($child) => (string) $child->id === (string) $currentCategoryParam);
                        @endphp
                        <a href="{{ route('shop.products.index', ['category' => $navCategory->id]) }}#collection" @class(['category-pill-link', 'is-active' => $isSelectedCat])>
                            {{ $navCategory->ten_danh_muc }}
                        </a>
                    @endforeach
                    <a href="{{ route('shop.products.index', ['sale' => 1]) }}#collection" @class(['category-pill-link is-sale', 'is-active' => request()->boolean('sale')])>
                        <i class="fas fa-fire-alt mr-1"></i>Đang giảm giá
                    </a>
                </div>
            </div>
        @endif

        <div class="collapse border-top bg-white" id="mobileShopMenu">
            <div class="container py-3">
                <form method="GET" action="{{ route('shop.products.index') }}" class="mb-3" role="search">
                    <div class="input-group input-group-sm">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm kiếm sản phẩm...">
                        <div class="input-group-append">
                            <button class="btn btn-dark" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </form>
                <div class="list-group list-group-flush mb-3">
                    <a href="{{ route('home') }}" class="list-group-item list-group-item-action px-0 font-weight-bold">Trang chủ</a>
                    <a href="{{ route('shop.products.index') }}" class="list-group-item list-group-item-action px-0 font-weight-bold">Tất cả sản phẩm</a>
                    <a href="{{ route('shop.products.index', ['sale' => 1]) }}#collection" class="list-group-item list-group-item-action px-0 text-danger font-weight-bold">Khuyến mãi hot</a>
                    <a href="{{ route('news.index') }}" class="list-group-item list-group-item-action px-0 font-weight-bold">Tin tức thời trang</a>
                </div>
                @if ($navCategories->isNotEmpty())
                    <div class="small text-uppercase text-muted font-weight-bold mb-2">Danh mục sản phẩm</div>
                    <div class="d-flex flex-wrap mb-3" style="gap: 6px;">
                        @foreach ($navCategories as $navCategory)
                            <a href="{{ route('shop.products.index', ['category' => $navCategory->id]) }}#collection" class="btn btn-sm btn-outline-secondary">
                                {{ $navCategory->ten_danh_muc }}
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    @auth
                        <a href="{{ route('account.profile') }}" class="btn btn-sm btn-outline-dark"><i class="far fa-user mr-1"></i>{{ auth()->user()->ho_ten }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-dark">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-dark flex-fill">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-dark flex-fill">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    @if (session('success') || session('info') || session('error'))
        <div class="flash-wrap">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Đóng">&times;</button>
                </div>
            @endif
            @if (session('info'))
                <div class="alert alert-info alert-dismissible fade show">
                    {{ session('info') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Đóng">&times;</button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Đóng">&times;</button>
                </div>
            @endif
        </div>
    @endif

    <main class="container shop-main">
        @yield('content')
    </main>

    <footer class="shop-footer">
        <div class="container" style="max-width: 1320px;">
            <div class="row footer-columns">
                <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                    <div class="footer-brand">AOVU</div>
                    <div class="footer-brand-sub mb-3">FASHION STORE</div>
                    <p class="footer-note">
                        Phong cách của bạn. Lựa chọn của bạn. AOVU mang đến những thiết kế thời trang tinh giản, dễ ứng dụng và bền vững cho nhịp sống hiện đại.
                    </p>
                    <p class="footer-note mb-2">
                        <i class="fas fa-map-marker-alt mr-2 text-warning"></i>128 Phố Thời Trang, Hà Nội<br>
                        <i class="fas fa-phone-alt mr-2 text-warning"></i>1900 6868 (08:30 – 21:30)<br>
                        <i class="fas fa-envelope mr-2 text-warning"></i>support@aovu.vn
                    </p>
                    <div class="footer-social mt-3">
                        <a href="#" aria-label="Facebook AOVU"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram AOVU"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="TikTok AOVU"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 footer-links mb-4 mb-lg-0">
                    <div class="footer-title">Danh mục nổi bật</div>
                    <a href="{{ route('shop.products.index') }}#collection">Tất cả sản phẩm</a>
                    @foreach ($navCategories->take(5) as $footerCategory)
                        <a href="{{ route('shop.products.index', ['category' => $footerCategory->id]) }}#collection">{{ $footerCategory->ten_danh_muc }}</a>
                    @endforeach
                </div>

                <div class="col-lg-2 col-md-6 footer-links mb-4 mb-md-0">
                    <div class="footer-title">Khám phá</div>
                    <a href="{{ route('home') }}">Trang chủ</a>
                    <a href="{{ route('shop.products.index', ['sale' => 1]) }}#collection">Ưu đãi & Giảm giá</a>
                    <a href="{{ route('news.index') }}">Tin tức thời trang</a>
                    <a href="{{ route('shop.cart') }}">Giỏ hàng</a>
                    @auth
                        <a href="{{ route('account.profile') }}">Tài khoản của tôi</a>
                    @else
                        <a href="{{ route('login') }}">Đăng nhập</a>
                        <a href="{{ route('register') }}">Tạo tài khoản</a>
                    @endauth
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="footer-title">Hỗ trợ & Cam kết</div>
                    <p class="footer-note mb-2"><i class="fas fa-check mr-2 text-warning"></i>Đổi trả hỗ trợ trong 7 ngày</p>
                    <p class="footer-note mb-2"><i class="fas fa-truck mr-2 text-warning"></i>Miễn phí giao hàng đơn từ 499.000₫</p>
                    <p class="footer-note mb-3"><i class="fas fa-shield-alt mr-2 text-warning"></i>Thanh toán COD & Chuyển khoản VietQR</p>
                    <div class="p-3" style="background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08);">
                        <div class="small font-weight-bold text-white mb-1">Cần tư vấn chọn size?</div>
                        <div class="footer-note" style="font-size: 12px;">Nhấn biểu tượng chat ở góc phải để trò chuyện trực tiếp với CSKH AOVU.</div>
                    </div>
                </div>
            </div>
            <hr style="border-color: #2d3b48; margin: 30px 0 18px;">
            <div class="d-flex justify-content-between align-items-center flex-wrap footer-note" style="gap: 10px;">
                <span>© {{ date('Y') }} AOVU Fashion Store. All rights reserved.</span>
                <span>Thời trang hiện đại · Thanh toán an toàn · Hỗ trợ tận tâm</span>
            </div>
        </div>
    </footer>

    @include('storefront.partials.support-chat-widget')
    <script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @yield('scripts')
</body>
</html>
