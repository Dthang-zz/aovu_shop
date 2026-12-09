@extends('layouts.client')

@section('title', 'Thanh toán')
@section('eyebrow', 'AOVU / THANH TOÁN')
@section('page_heading', 'Hoàn tất đơn hàng')
@section('page_subtitle', 'Hệ thống tự động chọn mã giảm giá có lợi nhất cho đơn hàng của bạn.')

@section('content')
    @php
        $lines = $quote['lines'] ?? [];
        $grossTotal = (int) ($quote['gross_total'] ?? 0);
        $promotionDiscount = (int) ($quote['promotion_discount'] ?? 0);
        $voucherDiscount = (int) ($quote['voucher_discount'] ?? 0);
        $total = (int) ($quote['total'] ?? 0);
        $activeCode = $quote['voucher_code'] ?? null;

        $formatMoney = fn ($amount) => number_format((int) $amount, 0, ',', '.') . '₫';
        $selectedPaymentMethod = old('phuong_thuc_thanh_toan_id', optional($paymentMethods->first())->id);
    @endphp

    <style>
        .checkout-page{max-width:1240px;margin:0 auto;padding:8px var(--gutter) 76px;color:#1e293b}
        .checkout-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(340px,.95fr);gap:28px;align-items:start}
        .checkout-card{background:#fff;border:1px solid #e6ebf3;border-radius:16px;padding:24px;margin-bottom:20px}
        .checkout-card h2{font-size:18px;font-weight:700;margin:0 0 18px;color:#172033}
        .checkout-label{display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:#334155}
        .checkout-input{width:100%;border:1px solid #d8e0ec;border-radius:10px;padding:11px 14px;font-size:14px;outline:none;background:#fff}
        .checkout-input:focus{border-color:#1954ed;box-shadow:0 0 0 3px rgba(25,84,237,.1)}
        .checkout-field{margin-bottom:16px}
        .checkout-error{color:#dc2626;font-size:12px;margin-top:5px}
        .checkout-alert{padding:14px 16px;border-radius:10px;margin-bottom:18px;font-size:13px}
        .checkout-alert-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
        .checkout-product{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #eef2f7}
        .checkout-product:last-child{border-bottom:0;padding-bottom:0}
        .checkout-product-image{width:72px;height:86px;flex-shrink:0;border-radius:10px;background:#f3f5fa;object-fit:cover}
        .checkout-payment-option{display:flex;gap:12px;padding:14px;border:1px solid #e2e8f0;border-radius:11px;margin-bottom:10px;cursor:pointer}
        .checkout-payment-option:has(input:checked){border-color:#1954ed;background:#f5f8ff}
        .checkout-voucher{margin:18px 0;padding:16px;border:1px dashed #cbd5e1;border-radius:13px;background:#f8fafc}
        .applied-voucher-banner{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 13px;margin-bottom:12px;border-radius:10px;background:#ecfdf3;border:1px solid #abefc6;color:#067647;font-size:12px}
        .applied-voucher-banner strong{font-size:13px;letter-spacing:.05em}
        .auto-best-tag{display:inline-block;padding:2px 8px;border-radius:999px;background:#067647;color:#fff;font-size:10px;font-weight:700}
        .checkout-voucher-row{display:flex;gap:8px;align-items:stretch}
        .checkout-voucher-row .checkout-input{min-width:0;flex:1;text-transform:uppercase}
        .checkout-voucher-button{border:0;border-radius:10px;padding:0 16px;background:#1954ed;color:#fff;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
        .checkout-voucher-remove-button{border:1px solid #fecaca;border-radius:10px;padding:0 14px;background:#fff;color:#b91c1c;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
        .checkout-voucher-message{margin-top:8px;font-size:12px;line-height:1.5}
        .checkout-voucher-message.success{color:#15803d}
        .checkout-voucher-message.error{color:#b91c1c}
        .voucher-picker-list{display:grid;gap:8px;margin-top:12px;max-height:220px;overflow-y:auto}
        .voucher-picker-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;font-size:12px}
        .voucher-picker-item.is-selected{border-color:#16a34a;background:#f6fef9}
        .voucher-picker-btn{border:1px solid #1954ed;background:#eff4ff;color:#1954ed;border-radius:999px;padding:5px 12px;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap}
        .voucher-picker-btn:disabled{border-color:#cbd5e1;background:#f1f5f9;color:#94a3b8;cursor:not-allowed}
        .checkout-summary-row{display:flex;justify-content:space-between;gap:12px;margin-bottom:12px;font-size:14px;color:#64748b}
        .checkout-summary-row strong{color:#0f172a;font-weight:600}
        .checkout-total{border-top:1px solid #e2e8f0;padding-top:16px;margin-top:16px}
        .checkout-total span{font-size:15px;font-weight:700;color:#0f172a}
        .checkout-total strong{font-size:22px;font-weight:800;color:#d92d20}
        .loyalty-earn-box{margin-top:12px;padding:10px 13px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:12px}
        .checkout-submit{width:100%;border:0;background:#1954ed;color:#fff;border-radius:999px;padding:14px 20px;font-weight:700;font-size:13px;margin-top:18px;cursor:pointer}
        .checkout-submit:hover{background:#1342c2}
        .checkout-submit:disabled{opacity:.5;cursor:not-allowed}
        .checkout-back{display:inline-block;color:#64748b;font-size:13px;margin-top:14px}
        @media(max-width:860px){.checkout-grid{grid-template-columns:1fr}}
    </style>

    <div class="checkout-page">
        @if ($errors->any())
            <div class="checkout-alert checkout-alert-error">
                <strong>Không thể hoàn tất đơn hàng:</strong>
                <ul style="padding-left:18px;margin:6px 0 0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('shop.checkout.store') }}" method="POST">
            @csrf

            <div class="checkout-grid">
                <div>
                    <section class="checkout-card">
                        <h2>01. Thông tin nhận hàng</h2>

                        <div class="checkout-field">
                            <label class="checkout-label" for="ten_nguoi_nhan">Họ và tên người nhận *</label>
                            <input class="checkout-input" type="text" id="ten_nguoi_nhan" name="ten_nguoi_nhan"
                                value="{{ old('ten_nguoi_nhan', $customer['ten_nguoi_nhan'] ?? '') }}"
                                placeholder="Nhập họ và tên" maxlength="100" required>
                            @error('ten_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="email_nguoi_nhan">Email *</label>
                            <input class="checkout-input" type="email" id="email_nguoi_nhan" name="email_nguoi_nhan"
                                value="{{ old('email_nguoi_nhan', $customer['email_nguoi_nhan'] ?? '') }}"
                                placeholder="example@gmail.com" maxlength="255" required>
                            @error('email_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="sdt_nguoi_nhan">Số điện thoại *</label>
                            <input class="checkout-input" type="tel" id="sdt_nguoi_nhan" name="sdt_nguoi_nhan"
                                value="{{ old('sdt_nguoi_nhan', $customer['sdt_nguoi_nhan'] ?? '') }}"
                                placeholder="Nhập số điện thoại" maxlength="15" required>
                            @error('sdt_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="dia_chi_nguoi_nhan">Địa chỉ nhận hàng *</label>
                            <textarea class="checkout-input" id="dia_chi_nguoi_nhan" name="dia_chi_nguoi_nhan" rows="3" maxlength="255"
                                placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố" required>{{ old('dia_chi_nguoi_nhan', $customer['dia_chi_nguoi_nhan'] ?? '') }}</textarea>
                            @error('dia_chi_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field" style="margin-bottom:0">
                            <label class="checkout-label" for="ghi_chu">Ghi chú đơn hàng</label>
                            <textarea class="checkout-input" id="ghi_chu" name="ghi_chu" rows="2" maxlength="2000"
                                placeholder="Ghi chú thêm cho cửa hàng (nếu có)">{{ old('ghi_chu') }}</textarea>
                        </div>
                    </section>

                    <section class="checkout-card">
                        <h2>02. Phương thức thanh toán</h2>

                        @forelse ($paymentMethods as $method)
                            <label class="checkout-payment-option">
                                <input type="radio" class="checkout-payment-method" name="phuong_thuc_thanh_toan_id"
                                    value="{{ $method->id }}"
                                    {{ (string) $selectedPaymentMethod === (string) $method->id ? 'checked' : '' }}
                                    required>
                                <span>
                                    <strong style="display:block;font-size:14px">{{ $method->ten_phuong_thuc }}</strong>
                                    <small style="color:#64748b;font-size:12px">{{ $method->mo_ta ?: 'Thanh toán theo phương thức đã chọn.' }}</small>
                                </span>
                            </label>
                        @empty
                            <div class="checkout-alert checkout-alert-error">
                                Hiện chưa có phương thức thanh toán khả dụng.
                            </div>
                        @endforelse
                    </section>
                </div>

                <div>
                    <section class="checkout-card">
                        <h2>Đơn hàng của bạn</h2>

                        @foreach ($lines as $line)
                            @php
                                $product = $line['product'];
                                $image = $product->hinh_anh ?? null;
                                $imgUrl = $image ? (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : \Illuminate\Support\Facades\Storage::url($image)) : null;
                            @endphp
                            <div class="checkout-product">
                                @if ($imgUrl)
                                    <img class="checkout-product-image" src="{{ $imgUrl }}" alt="{{ $product->ten_san_pham }}">
                                @endif
                                <div style="flex:1;min-width:0">
                                    <div style="font-size:14px;font-weight:700">{{ $product->ten_san_pham }}</div>
                                    @if (!empty($line['variant_label']))
                                        <div style="color:#64748b;font-size:12px;margin-top:3px">{{ $line['variant_label'] }}</div>
                                    @endif
                                    <div style="color:#64748b;font-size:12px;margin-top:3px">Số lượng: {{ $line['quantity'] }}</div>
                                    <div style="font-size:13px;font-weight:700;margin-top:6px">{{ $formatMoney($line['line_total']) }}</div>
                                </div>
                            </div>
                        @endforeach

                        {{-- MÃ GIẢM GIÁ ĐANG ÁP DỤNG & TỰ ĐỘNG CHỌN MÃ TỐT NHẤT --}}
                        <div class="checkout-voucher">
                            <label class="checkout-label" for="voucher_code">Mã giảm giá & Ưu đãi</label>

                            <div id="applied-voucher-banner" class="applied-voucher-banner" style="{{ !empty($activeCode) ? '' : 'display:none;' }}">
                                <div>
                                    Mã đang áp dụng: <strong id="applied-voucher-banner-code">{{ $activeCode }}</strong>
                                    (<span id="applied-voucher-banner-discount">-{{ $formatMoney($voucherDiscount) }}</span>)
                                </div>
                                @if (!empty($autoAppliedVoucher))
                                    <span class="auto-best-tag" id="auto-best-badge">Tự động chọn mã giảm nhiều nhất</span>
                                @endif
                            </div>

                            <div class="checkout-voucher-row">
                                <input class="checkout-input" type="text" id="voucher_code"
                                    value="{{ old('voucher_code', $voucherCode ?? ($activeCode ?? '')) }}"
                                    placeholder="Nhập mã voucher" maxlength="50" autocomplete="off">
                                <button type="button" class="checkout-voucher-button" id="apply-voucher-button">ÁP DỤNG</button>
                                <button type="button" class="checkout-voucher-remove-button" id="remove-voucher-button"
                                    style="{{ !empty($activeCode) ? '' : 'display:none;' }}">GỠ MÃ</button>
                            </div>

                            <div id="checkout-voucher-message"
                                class="checkout-voucher-message {{ session('success') || !empty($activeCode) ? 'success' : ($errors->has('voucher_code') ? 'error' : '') }}"
                                role="status" aria-live="polite">
                                @if (session('success'))
                                    {{ session('success') }}
                                @elseif ($errors->has('voucher_code'))
                                    {{ $errors->first('voucher_code') }}
                                @elseif (!empty($activeCode))
                                    {{ !empty($autoAppliedVoucher) ? 'Đã tự động áp dụng mã giảm giá có lợi nhất: '.$activeCode : 'Đang áp dụng mã: '.$activeCode }}
                                @else
                                    Chọn nhanh mã bên dưới hoặc nhập mã giảm giá để áp dụng.
                                @endif
                            </div>

                            @if (!empty($eligibleVouchers))
                                <div class="voucher-picker-list">
                                    @foreach ($eligibleVouchers as $item)
                                        @php
                                            $isCurrent = !empty($activeCode) && $activeCode === $item['code'];
                                        @endphp
                                        <div class="voucher-picker-item {{ $isCurrent ? 'is-selected' : '' }}" data-voucher-card="{{ $item['code'] }}">
                                            <div>
                                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                                    <strong style="color:#164de0">{{ $item['code'] }}</strong>
                                                    @if ($item['is_best'])
                                                        <span style="padding:1px 7px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:10px;font-weight:700">Giảm nhiều nhất</span>
                                                    @endif
                                                    @if ($item['is_saved'])
                                                        <span style="padding:1px 7px;border-radius:999px;background:#eff4ff;color:#1d4ed8;font-size:10px;font-weight:700">Đã lưu</span>
                                                    @endif
                                                </div>
                                                <div style="color:#475569;margin-top:3px">
                                                    @if ($item['is_eligible'])
                                                        Giảm <strong>-{{ $formatMoney($item['discount']) }}</strong> cho đơn này
                                                    @else
                                                        Mua thêm {{ $formatMoney($item['missing_amount']) }} để dùng mã này
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="button"
                                                class="voucher-picker-btn"
                                                data-pick-voucher="{{ $item['code'] }}"
                                                {{ !$item['is_eligible'] ? 'disabled' : '' }}>
                                                {{ $isCurrent ? 'Đang dùng' : 'Áp dụng' }}
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div style="border-top:1px solid #eef2f7;margin-top:18px;padding-top:18px">
                            <div class="checkout-summary-row">
                                <span>Tạm tính</span>
                                <strong id="checkout-gross-total">{{ $formatMoney($grossTotal) }}</strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-promotion-discount-row"
                                style="{{ $promotionDiscount > 0 ? '' : 'display:none;' }}">
                                <span>Giảm giá khuyến mãi</span>
                                <strong id="checkout-promotion-discount" style="color:#16a34a">-{{ $formatMoney($promotionDiscount) }}</strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-discount-row"
                                style="{{ $voucherDiscount > 0 ? '' : 'display:none;' }}">
                                <span>Giảm giá voucher</span>
                                <strong id="checkout-voucher-discount" style="color:#16a34a">-{{ $formatMoney($voucherDiscount) }}</strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-code-row"
                                style="{{ !empty($activeCode) ? '' : 'display:none;' }}">
                                <span>Mã voucher đang áp dụng</span>
                                <strong id="checkout-voucher-code-label">{{ $activeCode ?? '' }}</strong>
                            </div>

                            <div class="checkout-summary-row">
                                <span>Phí vận chuyển</span>
                                <strong>Miễn phí</strong>
                            </div>

                            <div class="checkout-summary-row checkout-total">
                                <span>Tổng thanh toán</span>
                                <strong id="checkout-total">{{ $formatMoney($total) }}</strong>
                            </div>

                            <div class="loyalty-earn-box">
                                ★ Hoàn tất đơn hàng này bạn sẽ tích lũy thêm
                                <strong id="checkout-estimated-points">+{{ (int) ($estimatedPoints ?? 0) }}</strong> điểm thưởng (1 điểm / 10.000₫).
                            </div>

                            <button type="submit" class="checkout-submit"
                                {{ count($lines) === 0 || $paymentMethods->isEmpty() ? 'disabled' : '' }}>
                                XÁC NHẬN ĐẶT HÀNG
                            </button>

                            <a href="{{ route('shop.cart') }}" class="checkout-back">← Quay lại giỏ hàng</a>
                        </div>
                    </section>
                </div>
            </div>

            <input type="hidden" name="voucher_code"
                value="{{ old('voucher_code', $voucherCode ?? ($activeCode ?? '')) }}"
                id="checkout-voucher-code">
        </form>
    </div>

    <form id="apply-voucher-form" action="{{ route('shop.checkout.voucher.apply') }}" method="POST" style="display:none">
        @csrf
    </form>
    <form id="remove-voucher-form" action="{{ route('shop.checkout.voucher.remove') }}" method="POST" style="display:none">
        @csrf
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const applyButton = document.getElementById('apply-voucher-button');
            const removeButton = document.getElementById('remove-voucher-button');
            const voucherInput = document.getElementById('voucher_code');
            const applyForm = document.getElementById('apply-voucher-form');
            const removeForm = document.getElementById('remove-voucher-form');
            const orderInput = document.getElementById('checkout-voucher-code');
            const messageBox = document.getElementById('checkout-voucher-message');
            const banner = document.getElementById('applied-voucher-banner');
            const bannerCode = document.getElementById('applied-voucher-banner-code');
            const bannerDiscount = document.getElementById('applied-voucher-banner-discount');
            const autoBadge = document.getElementById('auto-best-badge');

            if (!applyButton || !removeButton || !voucherInput || !applyForm || !removeForm) return;

            function formatMoney(amount) {
                return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + '₫';
            }

            function setVoucherMessage(message, type) {
                if (!messageBox) return;
                messageBox.textContent = message;
                messageBox.classList.remove('success', 'error');
                if (type) messageBox.classList.add(type);
            }

            function updatePickerSelection(activeCode) {
                document.querySelectorAll('[data-voucher-card]').forEach(card => {
                    const isMatch = activeCode && card.dataset.voucherCard === activeCode;
                    card.classList.toggle('is-selected', Boolean(isMatch));
                    const btn = card.querySelector('[data-pick-voucher]');
                    if (btn && !btn.disabled) {
                        btn.textContent = isMatch ? 'Đang dùng' : 'Áp dụng';
                    }
                });
            }

            function updateSummary(data) {
                const gross = document.getElementById('checkout-gross-total');
                const promotionRow = document.getElementById('checkout-promotion-discount-row');
                const promotionValue = document.getElementById('checkout-promotion-discount');
                const voucherRow = document.getElementById('checkout-voucher-discount-row');
                const voucherValue = document.getElementById('checkout-voucher-discount');
                const voucherCodeRow = document.getElementById('checkout-voucher-code-row');
                const voucherCodeLabel = document.getElementById('checkout-voucher-code-label');
                const total = document.getElementById('checkout-total');
                const points = document.getElementById('checkout-estimated-points');

                if (gross) gross.textContent = formatMoney(data.gross_total);
                if (promotionValue) promotionValue.textContent = '-' + formatMoney(data.promotion_discount);
                if (promotionRow) promotionRow.style.display = Number(data.promotion_discount) > 0 ? '' : 'none';
                if (voucherValue) voucherValue.textContent = '-' + formatMoney(data.voucher_discount);
                if (voucherRow) voucherRow.style.display = Number(data.voucher_discount) > 0 ? '' : 'none';
                if (voucherCodeLabel) voucherCodeLabel.textContent = data.voucher_code || '';
                if (voucherCodeRow) voucherCodeRow.style.display = data.voucher_code ? '' : 'none';
                removeButton.style.display = data.voucher_code ? '' : 'none';
                if (total) total.textContent = formatMoney(data.total);
                if (points && typeof data.estimated_points !== 'undefined') {
                    points.textContent = '+' + data.estimated_points;
                }
                if (banner) {
                    banner.style.display = data.voucher_code ? '' : 'none';
                    if (bannerCode) bannerCode.textContent = data.voucher_code || '';
                    if (bannerDiscount) bannerDiscount.textContent = '-' + formatMoney(data.voucher_discount);
                    if (autoBadge) autoBadge.style.display = 'none';
                }
                updatePickerSelection(data.voucher_code || '');
            }

            async function applyVoucherCode(rawCode) {
                const code = (rawCode || '').trim().toUpperCase();
                if (!code) {
                    setVoucherMessage('Vui lòng nhập mã giảm giá.', 'error');
                    voucherInput.focus();
                    return;
                }

                const token = applyForm.querySelector('input[name="_token"]')?.value;
                applyButton.disabled = true;

                try {
                    const response = await fetch(applyForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token || ''
                        },
                        body: new URLSearchParams({ voucher_code: code })
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        const validationMessage = data.errors?.voucher_code?.[0];
                        throw new Error(validationMessage || data.message || 'Không thể áp dụng mã giảm giá.');
                    }

                    voucherInput.value = data.voucher_code;
                    if (orderInput) orderInput.value = data.voucher_code;
                    updateSummary(data);
                    setVoucherMessage(data.message || 'Áp dụng mã giảm giá thành công.', 'success');
                } catch (error) {
                    setVoucherMessage(error.message || 'Có lỗi xảy ra khi áp dụng mã giảm giá.', 'error');
                } finally {
                    applyButton.disabled = false;
                }
            }

            async function removeVoucher() {
                const token = removeForm.querySelector('input[name="_token"]')?.value;
                removeButton.disabled = true;

                try {
                    const response = await fetch(removeForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token || ''
                        },
                        body: new URLSearchParams()
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Không thể gỡ mã giảm giá.');
                    }

                    voucherInput.value = '';
                    if (orderInput) orderInput.value = '';
                    updateSummary(data);
                    setVoucherMessage(data.message || 'Đã gỡ mã giảm giá.', 'success');
                } catch (error) {
                    setVoucherMessage(error.message || 'Có lỗi xảy ra khi gỡ mã giảm giá.', 'error');
                } finally {
                    removeButton.disabled = false;
                }
            }

            applyButton.addEventListener('click', () => applyVoucherCode(voucherInput.value));
            removeButton.addEventListener('click', removeVoucher);
            voucherInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    applyVoucherCode(voucherInput.value);
                }
            });
            document.querySelectorAll('[data-pick-voucher]').forEach(btn => {
                btn.addEventListener('click', function () {
                    applyVoucherCode(this.dataset.pickVoucher);
                });
            });
        });
    </script>
@endsection
