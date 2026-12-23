@extends('layouts.client')
@section('title', 'Giỏ hàng')
@section('eyebrow', 'AOVU / LỰA CHỌN CỦA BẠN')
@section('page_heading', 'Giỏ hàng của bạn')
@section('page_subtitle', 'Kiểm tra sản phẩm, điều chỉnh số lượng và tiến hành đặt hàng.')

@push('styles')
    @include('partials.storefront-bootstrap')
    <style>
        .cart-item-thumb {
            width: 68px;
            height: 84px;
            object-fit: cover;
            border-radius: 6px;
            background: #f3f4f6;
            flex-shrink: 0;
            transition: opacity .2s ease, filter .2s ease;
        }

        .cart-item-thumb-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
        }

        tr.cart-item-unavailable {
            background-color: #FEF2F2;
        }

        tr.cart-item-unavailable > td:first-child {
            border-left: 4px solid #DC2626;
        }

        tr.cart-item-unavailable .cart-item-thumb {
            opacity: .5;
            filter: grayscale(35%);
        }

        .cart-recommend-section {
            margin-top: 3rem;
            overflow-x: hidden;
        }

        #cart-filled-card,
        #cart-empty-card {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
        }

        #cart-filled-card .table-responsive {
            display: block;
            width: 100%;
            min-width: 0;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        @media (max-width: 767.98px) {
            .cart-item-thumb {
                width: 48px;
                height: 60px;
            }

            #cart-filled-card .table th,
            #cart-filled-card .table td {
                padding: 0.5rem 0.45rem;
                font-size: 0.875rem;
            }

            #cart-filled-card .cart-quantity-input {
                width: 54px !important;
            }

            #cart-filled-card .card-footer {
                flex-direction: column;
                align-items: stretch !important;
                gap: 12px;
            }

            #cart-filled-card .card-footer .text-right {
                text-align: left !important;
                width: 100%;
            }

            #cart-checkout-btn {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $lines = $quote['lines'] ?? [];
        $hasItems = count($lines) > 0;
        $selectedCount = (int) ($quote['selected_count'] ?? 0);
        $availableCount = (int) ($quote['available_count'] ?? 0);
        $allSelected = (bool) ($quote['all_selected'] ?? false);
        $allowCheckout = ($canCheckout ?? ($selectedCount > 0)) && $selectedCount > 0;
        $recommendedProducts = $recommendedProducts ?? collect();
        $recommendedQuotes = $recommendedQuotes ?? [];
    @endphp

    <div class="container py-4">

        <h1 class="h3 font-weight-bold mb-4">Giỏ hàng</h1>

        @if (!empty($bestVoucherInfo))
            <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap" style="gap:10px">
                <div>
                    Ưu đãi tốt nhất cho giỏ hàng hiện tại:
                    <span class="badge badge-primary px-2 py-1">{{ $bestVoucherInfo['code'] }}</span>
                    giảm ngay <strong>-{{ number_format((int) $bestVoucherInfo['discount'], 0, ',', '.') }}₫</strong>
                    — sẽ được tự động áp dụng ở bước thanh toán!
                </div>
                <a href="{{ route('promotions.index') }}" class="font-weight-bold text-primary">Xem thêm mã giảm giá →</a>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="cart-page-alert" class="alert {{ ! empty($cartError) ? 'alert-warning' : 'd-none' }}" role="alert">
            {{ $cartError ?? '' }}
        </div>

        <div id="cart-filled-card" class="card storefront-card {{ $hasItems ? '' : 'd-none' }}">
            <div class="card-body p-0 table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th class="pl-3" style="width:44px">
                                <input type="checkbox" id="cart-select-all"
                                    data-selection-url="{{ route('shop.cart.selection') }}"
                                    aria-label="Chọn tất cả sản phẩm khả dụng"
                                    @checked($allSelected && $availableCount > 0)
                                    @disabled($availableCount === 0)>
                            </th>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody id="cart-items-body">
                        @foreach ($lines as $line)
                            @php
                                $cartKey = $line['cart_key'] ?? null;
                                $product = $line['product'] ?? null;
                                $productName = $line['product_name'] ?? $product?->ten_san_pham ?? 'Sản phẩm không còn tồn tại';
                                $isUnavailable = (bool) ($line['is_unavailable'] ?? false);
                                $isSelected = $isUnavailable ? false : (bool) ($line['is_selected'] ?? true);
                                $stockIssueMessage = $line['stock_issue_message'] ?? null;
                                $availableStock = (int) ($line['available_stock']
                                    ?? ($line['variant']
                                        ? (int) $line['variant']->stock
                                        : (int) ($product?->so_luong_ton ?? 0)));

                                $imagePath = $product?->hinh_anh ?: $product?->images?->first()?->link_hinh_anh;
                                $imageUrl = $imagePath
                                    ? (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])
                                        ? $imagePath
                                        : \Illuminate\Support\Facades\Storage::disk('public')->url($imagePath))
                                    : null;
                            @endphp

                            <tr data-cart-key="{{ $cartKey }}" class="{{ $isUnavailable ? 'cart-item-unavailable' : '' }}">
                                <td class="pl-3 align-middle">
                                    @if ($cartKey !== null)
                                        <input type="checkbox" class="cart-item-checkbox"
                                            data-cart-key="{{ $cartKey }}"
                                            data-selection-url="{{ route('shop.cart.items.selection', $cartKey) }}"
                                            aria-label="Chọn {{ $productName }}"
                                            @checked($isSelected)
                                            @disabled($isUnavailable)>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-start">
                                        @if ($product && $product->trang_thai)
                                            <a href="{{ route('shop.products.show', $product) }}" class="mr-3">
                                                @if ($imageUrl)
                                                    <img src="{{ $imageUrl }}" alt="{{ $productName }}" class="cart-item-thumb">
                                                @else
                                                    <div class="cart-item-thumb cart-item-thumb-placeholder">AOVU</div>
                                                @endif
                                            </a>
                                        @else
                                            <div class="mr-3">
                                                @if ($imageUrl)
                                                    <img src="{{ $imageUrl }}" alt="{{ $productName }}" class="cart-item-thumb">
                                                @else
                                                    <div class="cart-item-thumb cart-item-thumb-placeholder">AOVU</div>
                                                @endif
                                            </div>
                                        @endif

                                        <div class="min-w-0">
                                            @if ($product && $product->trang_thai)
                                                <a href="{{ route('shop.products.show', $product) }}" class="text-dark font-weight-bold text-decoration-none">
                                                    {{ $productName }}
                                                </a>
                                            @else
                                                <strong>{{ $productName }}</strong>
                                            @endif

                                            <div class="mt-1">
                                                <span class="badge badge-danger cart-stock-issue-badge {{ $isUnavailable && $stockIssueMessage ? '' : 'd-none' }}">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i><span class="cart-stock-issue-text">{{ $stockIssueMessage }}</span>
                                                </span>
                                            </div>

                                            @if (! empty($line['variant_label']))
                                                <div class="small text-muted mt-1">{{ $line['variant_label'] }}</div>
                                            @endif
                                            <div class="small text-muted mt-1">
                                                Tồn kho hiện tại: <span class="cart-line-stock">{{ number_format(max(0, $availableStock)) }}</span>
                                            </div>
                                            @if ($line['promotion'])
                                                <div class="small text-danger mt-1">
                                                    Khuyến mãi:
                                                    <span class="cart-line-promo-discount">-{{ number_format($line['promotion_discount'], 0, ',', '.') }} ₫</span>
                                                    · {{ $line['promotion']->ten_chuong_trinh }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    {{ number_format($line['unit_price'], 0, ',', '.') }} ₫
                                </td>

                                <td>
                                    @if ($cartKey !== null && $product !== null)
                                        <form method="POST" action="{{ route('shop.cart.items.update', $cartKey) }}"
                                            class="d-flex align-items-center cart-update-form">
                                            @csrf
                                            @method('PATCH')

                                            <input type="number" name="quantity" value="{{ $line['quantity'] }}"
                                                min="1" max="100"
                                                data-last-valid-qty="{{ $line['quantity'] }}"
                                                class="form-control form-control-sm cart-quantity-input"
                                                style="width:80px">

                                            <button type="submit" class="btn btn-default btn-sm ml-1 cart-update-btn"
                                                aria-label="Cập nhật số lượng">
                                                <i class="fas fa-sync"></i>
                                            </button>
                                        </form>
                                        <div class="small text-danger mt-1 d-none cart-item-error"></div>
                                    @else
                                        {{ $line['quantity'] }}
                                    @endif
                                </td>

                                <td class="cart-line-total">
                                    {{ number_format($line['line_total'], 0, ',', '.') }} ₫
                                </td>

                                <td>
                                    @if ($cartKey !== null)
                                        <form method="POST" action="{{ route('shop.cart.items.destroy', $cartKey) }}"
                                            class="cart-remove-form">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-link text-danger"
                                                aria-label="Xóa sản phẩm">
                                                <i class="far fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap">
                <a href="{{ route('shop.products.index') }}" class="btn btn-default">
                    Tiếp tục mua sắm
                </a>

                <div class="text-right">
                    <div class="small text-muted mb-1">
                        Đã chọn <strong id="cart-selected-count">{{ $selectedCount }}</strong> sản phẩm để thanh toán
                    </div>

                    <div id="cart-promotion-row" class="{{ ($quote['promotion_discount'] ?? 0) > 0 ? '' : 'd-none' }}">
                        Khuyến mãi sản phẩm:
                        <span id="cart-promotion-discount" class="text-danger">
                            -{{ number_format($quote['promotion_discount'] ?? 0, 0, ',', '.') }} ₫
                        </span>
                    </div>

                    <div class="h5 mb-2">
                        Tạm tính:
                        <strong id="cart-subtotal">
                            {{ number_format($quote['subtotal'] ?? 0, 0, ',', '.') }} ₫
                        </strong>
                    </div>

                    <a href="{{ route('shop.checkout') }}" id="cart-checkout-btn"
                        class="btn btn-primary {{ $allowCheckout ? '' : 'disabled' }}"
                        @if (! $allowCheckout) aria-disabled="true" tabindex="-1" @endif>
                        Tiến hành thanh toán
                    </a>
                </div>
            </div>
        </div>

        <div id="cart-empty-card" class="card storefront-card {{ $hasItems ? 'd-none' : '' }}">
            <div class="card-body text-center py-5">
                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>

                <h5>Giỏ hàng của bạn đang trống</h5>

                <p class="text-muted">
                    Hãy khám phá các sản phẩm của AOVU Shop nhé!
                </p>

                <a href="{{ route('shop.products.index') }}" class="btn btn-primary">
                    Tiếp tục mua sắm
                </a>
            </div>
        </div>

        @if ($recommendedProducts->isNotEmpty())
            <section id="cart-recommended-section" class="cart-recommend-section" aria-labelledby="cart-recommended-heading">
                <div class="d-flex align-items-end justify-content-between flex-wrap mb-3">
                    <div>
                        <div class="section-eyebrow mb-1">Gợi ý cho bạn</div>
                        <h2 id="cart-recommended-heading" class="section-heading h4 mb-0">CÓ THỂ BẠN CŨNG THÍCH</h2>
                    </div>
                    <a href="{{ route('shop.products.index') }}" class="small text-dark font-weight-bold text-decoration-none">
                        Xem tất cả <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>

                <div class="row">
                    @foreach ($recommendedProducts as $recProduct)
                        @php
                            $recQuote = $recommendedQuotes[$recProduct->id] ?? [
                                'original_price' => (int) $recProduct->gia_san_pham,
                                'sale_price' => (int) $recProduct->gia_san_pham,
                                'discount_percent' => 0,
                                'promotion' => null,
                            ];
                            $recImagePath = $recProduct->hinh_anh ?: $recProduct->images->first()?->link_hinh_anh;
                            $recImageUrl = $recImagePath
                                ? (\Illuminate\Support\Str::startsWith($recImagePath, ['http://', 'https://'])
                                    ? $recImagePath
                                    : \Illuminate\Support\Facades\Storage::disk('public')->url($recImagePath))
                                : null;
                        @endphp

                        <div class="col-6 col-md-4 col-lg-3 mb-4">
                            <div class="card storefront-card product-card h-100">
                                <a href="{{ route('shop.products.show', $recProduct) }}" class="product-image-wrap">
                                    @if ($recImageUrl)
                                        <img class="card-img-top storefront-image" src="{{ $recImageUrl }}" alt="{{ $recProduct->ten_san_pham }}" loading="lazy">
                                    @else
                                        <div class="storefront-image d-flex align-items-center justify-content-center text-muted">
                                            <i class="far fa-image fa-3x"></i>
                                        </div>
                                    @endif

                                    @if ($recQuote['promotion'])
                                        <span class="badge badge-danger position-absolute" style="top:12px;left:12px;padding:8px 10px;">
                                            -{{ rtrim(rtrim(number_format($recQuote['discount_percent'], 2, ',', '.'), '0'), ',') }}%
                                        </span>
                                    @endif
                                </a>

                                <div class="card-body d-flex flex-column">
                                    <a href="{{ route('shop.products.show', $recProduct) }}" class="product-name">
                                        {{ $recProduct->ten_san_pham }}
                                    </a>

                                    <div class="mt-2">
                                        @if ($recQuote['promotion'])
                                            <span class="product-price text-danger">{{ number_format($recQuote['sale_price'], 0, ',', '.') }} ₫</span>
                                            <span class="price-old ml-1">{{ number_format($recQuote['original_price'], 0, ',', '.') }} ₫</span>
                                        @else
                                            <span class="product-price">{{ number_format($recQuote['original_price'], 0, ',', '.') }} ₫</span>
                                        @endif
                                    </div>

                                    <a href="{{ route('shop.products.show', $recProduct) }}" class="product-quick-link mt-auto">
                                        Xem chi tiết <i class="fas fa-arrow-right ml-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const pageAlert = document.getElementById('cart-page-alert');
            const filledCard = document.getElementById('cart-filled-card');
            const emptyCard = document.getElementById('cart-empty-card');
            const promoRow = document.getElementById('cart-promotion-row');
            const promoDiscount = document.getElementById('cart-promotion-discount');
            const subtotalEl = document.getElementById('cart-subtotal');
            const selectedCountEl = document.getElementById('cart-selected-count');
            const selectAllCheckbox = document.getElementById('cart-select-all');
            const checkoutBtn = document.getElementById('cart-checkout-btn');
            const headerBadge = document.getElementById('header-cart-count');

            const formatMoney = (amount) => Number(amount || 0).toLocaleString('vi-VN') + ' ₫';

            const setPageAlert = (type, message) => {
                if (!pageAlert) return;
                if (!message) {
                    pageAlert.className = 'alert d-none';
                    pageAlert.textContent = '';
                    return;
                }
                pageAlert.className = `alert alert-${type}`;
                pageAlert.textContent = message;
            };

            const updateHeaderBadge = (count) => {
                if (!headerBadge || typeof count === 'undefined') return;
                const value = Number(count || 0);
                headerBadge.textContent = String(value);
                headerBadge.classList.toggle('d-none', value <= 0);
            };

            const updateSummary = (data) => {
                if (promoRow && promoDiscount) {
                    const discount = Number(data.promotion_discount || 0);
                    promoDiscount.textContent = '-' + formatMoney(discount);
                    promoRow.classList.toggle('d-none', discount <= 0);
                }

                if (subtotalEl && typeof data.subtotal !== 'undefined') {
                    subtotalEl.textContent = formatMoney(data.subtotal);
                }

                if (selectedCountEl && typeof data.selected_count !== 'undefined') {
                    selectedCountEl.textContent = String(Number(data.selected_count || 0));
                }

                if (selectAllCheckbox) {
                    const availableCheckboxes = Array.from(document.querySelectorAll('.cart-item-checkbox')).filter((cb) => !cb.disabled);
                    selectAllCheckbox.disabled = availableCheckboxes.length === 0;
                    if (typeof data.all_selected !== 'undefined') {
                        selectAllCheckbox.checked = availableCheckboxes.length > 0 && Boolean(data.all_selected);
                    }
                }

                if (checkoutBtn && typeof data.can_checkout !== 'undefined') {
                    const enabled = Boolean(data.can_checkout);
                    checkoutBtn.classList.toggle('disabled', !enabled);
                    if (enabled) {
                        checkoutBtn.removeAttribute('aria-disabled');
                        checkoutBtn.removeAttribute('tabindex');
                    } else {
                        checkoutBtn.setAttribute('aria-disabled', 'true');
                        checkoutBtn.setAttribute('tabindex', '-1');
                    }
                }

                updateHeaderBadge(data.cart_count);
            };

            const syncLineStates = (lineStates) => {
                if (!lineStates || typeof lineStates !== 'object') return;

                document.querySelectorAll('#cart-items-body tr[data-cart-key]').forEach((row) => {
                    const key = row.dataset.cartKey;
                    const state = key ? lineStates[key] : null;
                    if (!state) return;

                    const unavailable = Boolean(state.is_unavailable);
                    row.classList.toggle('cart-item-unavailable', unavailable);

                    const checkbox = row.querySelector('.cart-item-checkbox');
                    if (checkbox) {
                        checkbox.disabled = unavailable;
                        checkbox.checked = !unavailable && Boolean(state.is_selected);
                    }

                    const badge = row.querySelector('.cart-stock-issue-badge');
                    const badgeText = row.querySelector('.cart-stock-issue-text');
                    if (badge && badgeText) {
                        const message = state.stock_issue_message || '';
                        badgeText.textContent = message;
                        badge.classList.toggle('d-none', !unavailable || !message);
                    }

                    const stockEl = row.querySelector('.cart-line-stock');
                    if (stockEl && typeof state.available_stock !== 'undefined') {
                        stockEl.textContent = Number(state.available_stock).toLocaleString('vi-VN');
                    }

                    if (!unavailable) {
                        const rowError = row.querySelector('.cart-item-error');
                        if (rowError) {
                            rowError.classList.add('d-none');
                            rowError.textContent = '';
                        }
                    }
                });

                if (selectAllCheckbox) {
                    const availableCheckboxes = Array.from(document.querySelectorAll('.cart-item-checkbox')).filter((cb) => !cb.disabled);
                    selectAllCheckbox.disabled = availableCheckboxes.length === 0;
                    selectAllCheckbox.checked = availableCheckboxes.length > 0 && availableCheckboxes.every((cb) => cb.checked);
                }
            };

            const sendSelectionUpdate = async (url, isSelected, checkbox, previousChecked) => {
                if (!url) return;
                if (checkbox) checkbox.disabled = true;

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: new URLSearchParams({ is_selected: isSelected ? '1' : '0' })
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstError || data.message || 'Không thể cập nhật lựa chọn sản phẩm.');
                    }

                    syncLineStates(data.line_states);
                    updateSummary(data);
                    if (data.cart_error) {
                        setPageAlert('warning', data.cart_error);
                    } else {
                        setPageAlert(null, '');
                    }
                } catch (error) {
                    if (checkbox) checkbox.checked = previousChecked;
                    setPageAlert('danger', error.message || 'Không thể cập nhật lựa chọn sản phẩm.');
                } finally {
                    if (checkbox) {
                        const row = checkbox.closest('tr');
                        const rowUnavailable = row ? row.classList.contains('cart-item-unavailable') : false;
                        checkbox.disabled = checkbox === selectAllCheckbox
                            ? Array.from(document.querySelectorAll('.cart-item-checkbox')).filter((cb) => !cb.disabled).length === 0
                            : rowUnavailable;
                    }
                }
            };

            document.querySelectorAll('.cart-item-checkbox').forEach((checkbox) => {
                checkbox.addEventListener('change', () => {
                    const previousChecked = !checkbox.checked;
                    sendSelectionUpdate(checkbox.dataset.selectionUrl, checkbox.checked, checkbox, previousChecked);
                });
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', () => {
                    const previousChecked = !selectAllCheckbox.checked;
                    sendSelectionUpdate(selectAllCheckbox.dataset.selectionUrl, selectAllCheckbox.checked, selectAllCheckbox, previousChecked);
                });
            }

            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', (event) => {
                    if (checkoutBtn.classList.contains('disabled') || checkoutBtn.getAttribute('aria-disabled') === 'true') {
                        event.preventDefault();
                    }
                });
            }

            const submitQuantityUpdate = async (form) => {
                const row = form.closest('tr');
                const input = form.querySelector('.cart-quantity-input');
                const submitBtn = form.querySelector('.cart-update-btn');
                const rowError = row?.querySelector('.cart-item-error');

                if (!row || !input) return;

                if (rowError) {
                    rowError.classList.add('d-none');
                    rowError.textContent = '';
                }

                const lastValidQty = input.dataset.lastValidQty || input.defaultValue || '1';
                const quantity = input.value;

                if (submitBtn) submitBtn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: new URLSearchParams({ quantity })
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstError || data.message || 'Không thể cập nhật số lượng.');
                    }

                    input.value = String(data.quantity);
                    input.dataset.lastValidQty = String(data.quantity);

                    const lineTotal = row.querySelector('.cart-line-total');
                    if (lineTotal) lineTotal.textContent = formatMoney(data.line_total);

                    const linePromo = row.querySelector('.cart-line-promo-discount');
                    if (linePromo && typeof data.line_promotion_discount !== 'undefined') {
                        linePromo.textContent = '-' + formatMoney(data.line_promotion_discount);
                    }

                    const stockEl = row.querySelector('.cart-line-stock');
                    if (stockEl && typeof data.available_stock !== 'undefined') {
                        stockEl.textContent = Number(data.available_stock).toLocaleString('vi-VN');
                    }

                    updateSummary(data);
                    syncLineStates(data.line_states);
                    setPageAlert(data.cart_error ? 'warning' : 'success', data.cart_error || data.message || 'Đã cập nhật giỏ hàng.');
                } catch (error) {
                    input.value = lastValidQty;
                    const message = error.message || 'Số lượng không hợp lệ.';
                    if (rowError) {
                        rowError.textContent = message;
                        rowError.classList.remove('d-none');
                    }
                    setPageAlert('danger', message);
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            };

            document.querySelectorAll('.cart-update-form').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitQuantityUpdate(form);
                });

                const input = form.querySelector('.cart-quantity-input');
                if (input) {
                    input.addEventListener('change', () => {
                        submitQuantityUpdate(form);
                    });
                }
            });

            document.querySelectorAll('.cart-remove-form').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const row = form.closest('tr');
                    const button = form.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;

                    try {
                        const response = await fetch(form.action, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        });

                        const data = await response.json();
                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Không thể xóa sản phẩm khỏi giỏ hàng.');
                        }

                        if (row) row.remove();
                        updateSummary(data);
                        syncLineStates(data.line_states);

                        if (data.is_empty) {
                            if (filledCard) filledCard.classList.add('d-none');
                            if (emptyCard) emptyCard.classList.remove('d-none');
                            setPageAlert('info', data.message || 'Đã xóa sản phẩm khỏi giỏ hàng.');
                        } else {
                            setPageAlert(data.cart_error ? 'warning' : 'success', data.cart_error || data.message || 'Đã xóa sản phẩm khỏi giỏ hàng.');
                        }
                    } catch (error) {
                        if (button) button.disabled = false;
                        setPageAlert('danger', error.message || 'Có lỗi xảy ra khi xóa sản phẩm.');
                    }
                });
            });
        })();
    </script>
@endpush
