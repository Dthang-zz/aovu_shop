@extends('layouts.storefront')

@section('title', 'Giỏ hàng - AOVU Shop')

@section('content')
    @php
        $lines = $quote['lines'] ?? [];
        $hasItems = count($lines) > 0;
        $allowCheckout = $canCheckout ?? $hasItems;
    @endphp

    <div class="container py-4">

        <h1 class="h3 font-weight-bold mb-4">Giỏ hàng</h1>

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
                            <th class="pl-3">Sản phẩm</th>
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
                                $availableStock = $line['variant']
                                    ? (int) $line['variant']->stock
                                    : (int) ($line['product']->so_luong_ton ?? 0);
                            @endphp

                            <tr data-cart-key="{{ $cartKey }}">
                                <td class="pl-3">
                                    <strong>{{ $line['product']->ten_san_pham }}</strong>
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
                                </td>

                                <td>
                                    {{ number_format($line['unit_price'], 0, ',', '.') }} ₫
                                </td>

                                <td>
                                    @if ($cartKey !== null)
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

    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const pageAlert = document.getElementById('cart-page-alert');
            const filledCard = document.getElementById('cart-filled-card');
            const emptyCard = document.getElementById('cart-empty-card');
            const promoRow = document.getElementById('cart-promotion-row');
            const promoDiscount = document.getElementById('cart-promotion-discount');
            const subtotalEl = document.getElementById('cart-subtotal');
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
@endsection
