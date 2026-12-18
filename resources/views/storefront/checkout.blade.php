@extends('layouts.client')
@section('title','Thanh toán')
@section('eyebrow','AOVU / THANH TOÁN')
@section('page_heading','Hoàn tất đơn hàng')
@section('page_subtitle','Khung giao diện thanh toán.')

@push('styles')
    @include('partials.storefront-bootstrap')
@endpush

@section('content')
    @php
        $lines = $quote['lines'] ?? [];
        $grossTotal = (int) ($quote['gross_total'] ?? 0);
        $promotionDiscount = (int) ($quote['promotion_discount'] ?? 0);
        $subtotal = (int) ($quote['subtotal'] ?? max(0, $grossTotal - $promotionDiscount));
        $voucherDiscount = (int) ($quote['voucher_discount'] ?? 0);
        $totalDiscount = (int) ($quote['total_discount'] ?? 0);
        $shippingFee = (int) ($quote['shipping_fee'] ?? 0);
        $shippingSource = (string) ($quote['shipping_source'] ?? 'fallback_no_address');
        $shippingProvider = (string) ($quote['shipping_provider'] ?? 'Biểu phí tiêu chuẩn');
        $shippingNote = (string) ($quote['shipping_note'] ?? '');
        $freeShippingThreshold = (int) ($quote['free_shipping_threshold'] ?? \App\Services\CheckoutService::FREE_SHIPPING_THRESHOLD);
        $total = (int) ($quote['total'] ?? 0);

        $selectedProvinceId = old('to_province_id', $shippingDestination['to_province_id'] ?? '');
        $selectedDistrictId = old('to_district_id', $shippingDestination['to_district_id'] ?? '');
        $selectedWardCode = old('to_ward_code', $shippingDestination['to_ward_code'] ?? '');
        $savedAddresses = $savedAddresses ?? collect();
        $selectedSavedAddress = $selectedSavedAddress ?? null;
        $selectedSavedAddressId = old('saved_address_id', $selectedSavedAddress?->id ?? '');
        $ghnProvinces = $ghnProvinces ?? [];
        $ghnDistricts = $ghnDistricts ?? [];
        $ghnWards = $ghnWards ?? [];
        $ghnConfigured = (bool) ($ghnConfigured ?? false);

        $formatMoney = fn($amount) => number_format((int) $amount, 0, ',', '.') . '₫';

        $selectedPaymentMethod = old('phuong_thuc_thanh_toan_id', $defaultPaymentMethodId ?? optional($paymentMethods->first())->id);
    @endphp

    <style>
        .checkout-page {
            max-width: 1200px;
            margin: 0 auto;
            padding: 36px 18px 70px;
            color: #202020;
        }

        .checkout-heading {
            margin-bottom: 30px;
        }

        .checkout-heading h1 {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .checkout-heading p {
            color: #777;
            margin-top: 7px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(320px, .9fr);
            gap: 28px;
            align-items: start;
        }

        .checkout-card {
            background: #fff;
            border: 1px solid #eaeaea;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .checkout-card h2 {
            font-size: 19px;
            font-weight: 750;
            margin-bottom: 20px;
        }

        .checkout-label {
            display: block;
            font-size: 13px;
            font-weight: 650;
            margin-bottom: 7px;
        }

        .checkout-input {
            width: 100%;
            border: 1px solid #dedede;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
            outline: none;
            transition: .2s;
            background: #fff;
        }

        .checkout-input:focus {
            border-color: #171717;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, .05);
        }

        .checkout-field {
            margin-bottom: 17px;
        }

        .checkout-location-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        @media(max-width: 640px) {
            .checkout-location-grid {
                grid-template-columns: 1fr;
            }
        }

        .checkout-error {
            color: #dc2626;
            font-size: 12px;
            margin-top: 5px;
        }

        .checkout-product {
            display: flex;
            gap: 14px;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .checkout-product:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .checkout-product-image {
            width: 76px;
            height: 90px;
            flex-shrink: 0;
            border-radius: 9px;
            background: #f5f5f5;
            object-fit: cover;
        }

        .checkout-product-info {
            flex: 1;
            min-width: 0;
        }

        .checkout-product-name {
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
        }

        .checkout-product-meta {
            color: #888;
            font-size: 12px;
            margin-top: 5px;
        }

        .checkout-product-price {
            font-size: 13px;
            font-weight: 700;
            margin-top: 8px;
        }

        .checkout-payment-option {
            display: flex;
            gap: 12px;
            padding: 15px;
            border: 1px solid #e5e5e5;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: .2s;
        }

        .checkout-payment-option:has(input:checked) {
            border-color: #171717;
            background: #fafafa;
        }

        .checkout-payment-option input {
            accent-color: #171717;
            margin-top: 4px;
        }

        .checkout-payment-option strong {
            display: block;
            font-size: 14px;
        }

        .checkout-payment-option small {
            display: block;
            color: #888;
            font-size: 12px;
            margin-top: 4px;
        }

        .checkout-summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            font-size: 14px;
            color: #666;
        }

        .checkout-summary-row strong {
            color: #222;
            font-weight: 650;
        }

        .checkout-total {
            border-top: 1px solid #eee;
            padding-top: 18px;
            margin-top: 18px;
        }

        .checkout-total span {
            font-size: 15px;
            font-weight: 750;
            color: #222;
        }

        .checkout-total strong {
            font-size: 23px;
            font-weight: 850;
            color: #d62828;
        }

        .checkout-submit {
            width: 100%;
            border: 0;
            background: #171717;
            color: #fff;
            border-radius: 9px;
            padding: 15px 20px;
            font-weight: 750;
            margin-top: 22px;
            cursor: pointer;
            transition: .2s;
        }

        .checkout-submit:hover {
            background: #383838;
        }

        .checkout-submit:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .checkout-back {
            display: inline-block;
            color: #666;
            font-size: 13px;
            margin-top: 17px;
            text-decoration: none;
        }

        .checkout-back:hover {
            color: #111;
        }

        .checkout-alert {
            padding: 14px 16px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .checkout-alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .checkout-voucher {
            margin: 18px 0 20px;
            padding: 16px;
            border: 1px dashed #d7d7d7;
            border-radius: 11px;
            background: #fafafa;
        }

        .checkout-voucher-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }

        .checkout-voucher-row .checkout-input {
            min-width: 0;
            flex: 1;
            text-transform: uppercase;
        }

        .checkout-voucher-button {
            border: 0;
            border-radius: 9px;
            padding: 0 17px;
            background: #171717;
            color: #fff;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
            white-space: nowrap;
        }

        .checkout-voucher-button:hover {
            background: #383838;
        }

        .checkout-voucher-remove-button {
            border: 1px solid #fecaca;
            border-radius: 9px;
            padding: 0 14px;
            background: #fff;
            color: #b91c1c;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
            white-space: nowrap;
        }

        .checkout-voucher-remove-button:hover {
            background: #fef2f2;
        }

        .checkout-voucher-remove-button:disabled,
        .checkout-voucher-button:disabled {
            opacity: .65;
            cursor: wait;
        }

        .checkout-voucher-message {
            margin-top: 8px;
            font-size: 12px;
            line-height: 1.5;
        }

        .checkout-voucher-message.success {
            color: #15803d;
        }

        .checkout-voucher-message.error {
            color: #b91c1c;
        }

        @media(max-width: 480px) {
            .checkout-voucher-row {
                flex-direction: column;
            }

            .checkout-voucher-button,
            .checkout-voucher-remove-button {
                min-height: 42px;
            }
        }

        .checkout-bank-hint {
            margin-top: 14px;
            padding: 16px;
            border: 1px solid #dbeafe;
            border-radius: 11px;
            background: #f7fbff;
            color: #243247;
        }

        .checkout-bank-hint-title {
            font-weight: 750;
            margin-bottom: 8px;
            color: #173b70;
        }

        .checkout-bank-hint-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 5px 0;
            font-size: 13px;
        }

        .checkout-bank-hint-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .checkout-bank-hint-note {
            margin: 9px 0 0;
            color: #64748b;
            font-size: 12px;
            line-height: 1.55;
        }

        @media(max-width: 800px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }

            .checkout-heading h1 {
                font-size: 25px;
            }

            .checkout-card {
                padding: 19px;
            }
        }
    </style>

    <div class="checkout-page">

        <div class="checkout-heading">
            <h1>Thanh toán</h1>
            <p>Hoàn tất thông tin để đặt hàng tại AOVU Shop.</p>
        </div>

        @if ($errors->any())
            <div class="checkout-alert checkout-alert-error">
                <strong>Không thể hoàn tất đơn hàng.</strong>
                <ul style="padding-left:18px; margin-top:7px; list-style:disc;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="checkout-alert checkout-alert-error">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('shop.checkout.store') }}" method="POST">
            @csrf

            <div class="checkout-grid">

                {{-- THÔNG TIN KHÁCH HÀNG --}}
                <div>

                    <section class="checkout-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
                            <h2 style="margin-bottom:0;">01. Thông tin nhận hàng</h2>
                            @auth
                                <a href="{{ route('account.addresses.index') }}" style="font-size:13px;font-weight:650;color:#171717;text-decoration:underline;">
                                    Quản lý sổ địa chỉ
                                </a>
                            @endauth
                        </div>

                        @auth
                            @if ($savedAddresses->isNotEmpty())
                                <div class="checkout-field" style="padding:14px;border:1px solid #e5e7eb;border-radius:11px;background:#f9fafb;">
                                    <label class="checkout-label" for="saved_address_selector" style="margin-bottom:8px;">
                                        Chọn nhanh từ sổ địa chỉ đã lưu
                                    </label>
                                    <select class="checkout-input" id="saved_address_selector" name="saved_address_id">
                                        <option value="">-- Nhập địa chỉ giao hàng mới --</option>
                                        @foreach ($savedAddresses as $savedAddr)
                                            @php
                                                $fullSavedText = $savedAddr->dia_chi_day_du ?: $savedAddr->dia_chi_chi_tiet;
                                            @endphp
                                            <option value="{{ $savedAddr->id }}"
                                                data-ten="{{ $savedAddr->ten_nguoi_nhan }}"
                                                data-sdt="{{ $savedAddr->sdt_nguoi_nhan }}"
                                                data-dia-chi="{{ $fullSavedText }}"
                                                data-dia-chi-chi-tiet="{{ $savedAddr->dia_chi_chi_tiet }}"
                                                data-tinh-thanh="{{ $savedAddr->tinh_thanh }}"
                                                data-quan-huyen="{{ $savedAddr->quan_huyen }}"
                                                data-phuong-xa="{{ $savedAddr->phuong_xa }}"
                                                data-province-id="{{ $savedAddr->to_province_id ?? '' }}"
                                                data-district-id="{{ $savedAddr->to_district_id ?? '' }}"
                                                data-ward-code="{{ $savedAddr->to_ward_code ?? '' }}"
                                                @selected((string) $selectedSavedAddressId === (string) $savedAddr->id)>
                                                {{ $savedAddr->ten_nguoi_nhan }} ({{ $savedAddr->sdt_nguoi_nhan }}) — {{ $fullSavedText }}{{ $savedAddr->isDefaultAddress() ? ' [Mặc định]' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        @endauth

                        <div class="checkout-field">
                            <label class="checkout-label" for="ten_nguoi_nhan">
                                Họ và tên người nhận *
                            </label>
                            <input class="checkout-input" type="text" id="ten_nguoi_nhan" name="ten_nguoi_nhan"
                                value="{{ old('ten_nguoi_nhan', $customer['ten_nguoi_nhan'] ?? '') }}" placeholder="Nhập họ và tên" maxlength="150" required>
                            @error('ten_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="email_nguoi_nhan">
                                Email *
                            </label>
                            <input class="checkout-input" type="email" id="email_nguoi_nhan" name="email_nguoi_nhan"
                                value="{{ old('email_nguoi_nhan', $customer['email_nguoi_nhan'] ?? '') }}" placeholder="example@gmail.com" maxlength="150"
                                required>
                            @error('email_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="sdt_nguoi_nhan">
                                Số điện thoại *
                            </label>
                            <input class="checkout-input" type="tel" id="sdt_nguoi_nhan" name="sdt_nguoi_nhan"
                                value="{{ old('sdt_nguoi_nhan', $customer['sdt_nguoi_nhan'] ?? '') }}" placeholder="Nhập số điện thoại" maxlength="20"
                                required>
                            @error('sdt_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label">
                                Khu vực giao hàng (Giao Hàng Nhanh)
                            </label>
                            <div class="checkout-location-grid">
                                <div>
                                    <select class="checkout-input" id="to_province_id" name="to_province_id" aria-label="Tỉnh/Thành phố">
                                        <option value="">Chọn Tỉnh/Thành</option>
                                        @foreach ($ghnProvinces as $province)
                                            <option value="{{ $province['id'] }}" @selected((string) $selectedProvinceId === (string) $province['id'])>
                                                {{ $province['name'] }}
                                            </option>
                                        @endforeach
                                        @if ($selectedProvinceId !== '' && $selectedProvinceId !== null && ! collect($ghnProvinces)->contains('id', (int) $selectedProvinceId))
                                            <option value="{{ $selectedProvinceId }}" selected>Tỉnh/Thành #{{ $selectedProvinceId }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div>
                                    <select class="checkout-input" id="to_district_id" name="to_district_id" aria-label="Quận/Huyện">
                                        <option value="">Chọn Quận/Huyện</option>
                                        @foreach ($ghnDistricts as $district)
                                            <option value="{{ $district['id'] }}" @selected((string) $selectedDistrictId === (string) $district['id'])>
                                                {{ $district['name'] }}
                                            </option>
                                        @endforeach
                                        @if ($selectedDistrictId !== '' && $selectedDistrictId !== null && ! collect($ghnDistricts)->contains('id', (int) $selectedDistrictId))
                                            <option value="{{ $selectedDistrictId }}" selected>Quận/Huyện #{{ $selectedDistrictId }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div>
                                    <select class="checkout-input" id="to_ward_code" name="to_ward_code" aria-label="Phường/Xã">
                                        <option value="">Chọn Phường/Xã</option>
                                        @foreach ($ghnWards as $ward)
                                            <option value="{{ $ward['code'] }}" @selected((string) $selectedWardCode === (string) $ward['code'])>
                                                {{ $ward['name'] }}
                                            </option>
                                        @endforeach
                                        @if ($selectedWardCode !== '' && $selectedWardCode !== null && ! collect($ghnWards)->contains('code', (string) $selectedWardCode))
                                            <option value="{{ $selectedWardCode }}" selected>Phường/Xã #{{ $selectedWardCode }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div style="font-size:12px;color:#6b7280;margin-top:6px;">
                                @if ($ghnConfigured)
                                    Chọn đầy đủ Tỉnh/Quận/Phường để tính phí giao hàng thực tế qua GHN.
                                @else
                                    Chọn Tỉnh/Thành, Quận/Huyện, Phường/Xã giao hàng (áp dụng biểu phí tiêu chuẩn 30.000₫, miễn phí đơn từ 499.000₫).
                                @endif
                            </div>
                        </div>

                        <div class="checkout-field">
                            <label class="checkout-label" for="dia_chi_nguoi_nhan">
                                Địa chỉ nhận hàng *
                            </label>
                            <textarea class="checkout-input" id="dia_chi_nguoi_nhan" name="dia_chi_nguoi_nhan" rows="3" maxlength="500"
                                placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố" required>{{ old('dia_chi_nguoi_nhan', $customer['dia_chi_nguoi_nhan'] ?? '') }}</textarea>
                            @error('dia_chi_nguoi_nhan')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>

                        @auth
                            <input type="hidden" name="tinh_thanh" id="checkout_tinh_thanh" value="{{ old('tinh_thanh', $customer['tinh_thanh'] ?? '') }}">
                            <input type="hidden" name="quan_huyen" id="checkout_quan_huyen" value="{{ old('quan_huyen', $customer['quan_huyen'] ?? '') }}">
                            <input type="hidden" name="phuong_xa" id="checkout_phuong_xa" value="{{ old('phuong_xa', $customer['phuong_xa'] ?? '') }}">

                            <div class="checkout-field" style="padding:12px 14px;border:1px dashed #d1d5db;border-radius:10px;background:#fcfcfc;">
                                <label style="display:flex;align-items:center;gap:9px;font-size:13px;font-weight:600;margin-bottom:6px;cursor:pointer;">
                                    <input type="checkbox" name="save_address" id="save_address" value="1"
                                        style="accent-color:#171717;width:16px;height:16px;"
                                        @checked(old('save_address'))>
                                    <span>Lưu địa chỉ này vào sổ địa chỉ</span>
                                </label>
                                <label style="display:flex;align-items:center;gap:9px;font-size:12.5px;color:#4b5563;margin-bottom:0;margin-left:25px;cursor:pointer;">
                                    <input type="checkbox" name="save_address_default" id="save_address_default" value="1"
                                        style="accent-color:#171717;width:15px;height:15px;"
                                        @checked(old('save_address_default'))>
                                    <span>Đặt làm địa chỉ giao hàng mặc định</span>
                                </label>
                            </div>
                        @endauth

                        <div class="checkout-field" style="margin-bottom:0;">
                            <label class="checkout-label" for="ghi_chu">
                                Ghi chú đơn hàng
                            </label>
                            <textarea class="checkout-input" id="ghi_chu" name="ghi_chu" rows="3" maxlength="1000"
                                placeholder="Ghi chú thêm cho người bán (nếu có)">{{ old('ghi_chu') }}</textarea>
                            @error('ghi_chu')
                                <div class="checkout-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </section>

                    {{-- PHƯƠNG THỨC THANH TOÁN --}}
                    <section class="checkout-card">
                        <h2>02. Phương thức thanh toán</h2>

                        @forelse ($paymentMethods as $method)
                            @php
                                $methodNameLower = \Illuminate\Support\Str::lower((string) $method->ten_phuong_thuc);
                                $isBankTransferMethod = \Illuminate\Support\Str::contains($methodNameLower, [
                                    'chuyển khoản',
                                    'ngân hàng',
                                    'bank transfer',
                                    'vnpay',
                                    'qr',
                                ]);
                                $isWalletMethod = \Illuminate\Support\Str::upper(trim((string) ($method->ma_phuong_thuc ?? ''))) === 'WALLET'
                                    || \Illuminate\Support\Str::contains($methodNameLower, ['ví aovu', 'vi aovu', 'ví điện tử']);
                            @endphp
                            <label class="checkout-payment-option">
                                <input type="radio" class="checkout-payment-method" name="phuong_thuc_thanh_toan_id"
                                    value="{{ $method->id }}"
                                    data-bank-transfer="{{ $isBankTransferMethod ? '1' : '0' }}"
                                    data-wallet="{{ $isWalletMethod ? '1' : '0' }}"
                                    {{ (string) $selectedPaymentMethod === (string) $method->id ? 'checked' : '' }}
                                    required>

                                <span>
                                    <strong>{{ $method->ten_phuong_thuc }}</strong>
                                    <small>
                                        @if ($isWalletMethod)
                                            @if (auth()->check() && !empty($wallet))
                                                Số dư hiện tại: {{ $formatMoney((int) $wallet->balance) }} — trừ trực tiếp khi đặt hàng.
                                            @else
                                                Đăng nhập để thanh toán nhanh bằng số dư Ví AOVU.
                                            @endif
                                        @else
                                            {{ ($method->mo_ta ?? null) ?: ($isBankTransferMethod ? 'Quét mã VietQR / chuyển khoản nhanh 24/7 để thanh toán.' : 'Thanh toán tiền mặt khi nhận hàng.') }}
                                        @endif
                                    </small>
                                </span>
                            </label>
                        @empty
                            <div class="checkout-alert checkout-alert-error">
                                Hiện chưa có phương thức thanh toán nào khả dụng.
                                Vui lòng liên hệ cửa hàng.
                            </div>
                        @endforelse

                        @php
                            $qrPreviewUrl = !empty($bankTransfer['qr_image'])
                                ? asset(ltrim((string) $bankTransfer['qr_image'], '/'))
                                : null;
                        @endphp
                        <div id="checkout-bank-transfer-hint" class="checkout-bank-hint" style="display:none;">
                            <div class="checkout-bank-hint-title">Quét mã QR để thanh toán nhanh (VietQR / Napas 247)</div>
                            <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-top:10px;">
                                @if ($qrPreviewUrl)
                                    <img src="{{ $qrPreviewUrl }}" alt="Mã QR thanh toán AOVU Shop"
                                        style="width:170px;max-width:100%;border-radius:10px;border:1px solid #dbeafe;background:#fff;">
                                @endif
                                <div style="flex:1;min-width:200px;">
                                    <div class="checkout-bank-hint-row">
                                        <span>Ngân hàng</span>
                                        <strong>{{ $bankTransfer['bank_name'] ?? 'MB Bank' }}</strong>
                                    </div>
                                    <div class="checkout-bank-hint-row">
                                        <span>Chủ tài khoản</span>
                                        <strong>{{ $bankTransfer['account_name'] ?? 'NGUYEN DUC THANH' }}</strong>
                                    </div>
                                    <div class="checkout-bank-hint-row">
                                        <span>Số tài khoản</span>
                                        <strong>{{ $bankTransfer['account_number'] ?? '0975204582' }}</strong>
                                    </div>
                                    <p class="checkout-bank-hint-note">
                                        Sau khi bấm <strong>XÁC NHẬN ĐẶT HÀNG</strong>, hệ thống sẽ tạo đơn và hiển thị mã đơn hàng cùng nội dung chuyển khoản chi tiết.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div id="checkout-wallet-hint" class="checkout-bank-hint" style="display:none;background:#f5f8ff;border-color:#c7d2fe;">
                            <div class="checkout-bank-hint-title" style="color:#1e3a8a;">Thanh toán bằng Ví AOVU</div>
                            @auth
                                <div class="checkout-bank-hint-row">
                                    <span>Số dư khả dụng</span>
                                    <strong>{{ $formatMoney((int) ($wallet?->balance ?? 0)) }}</strong>
                                </div>
                                @if (!empty($wallet) && $wallet->hasPin())
                                    <div style="margin-top:10px;">
                                        <label class="checkout-label" for="wallet_pin">Mã PIN Ví AOVU (6 chữ số) *</label>
                                        <input type="password" class="checkout-input" id="wallet_pin" name="wallet_pin" inputmode="numeric" maxlength="6" placeholder="Nhập 6 chữ số mã PIN ví">
                                        @error('wallet_pin')
                                            <div class="checkout-error">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif
                                <p class="checkout-bank-hint-note">
                                    Cần nạp thêm tiền? <a href="{{ route('wallet.index') }}" style="color:#1150ef;text-decoration:underline;font-weight:600;">Mở Ví AOVU để nạp ngay</a>.
                                </p>
                            @else
                                <p class="checkout-bank-hint-note">
                                    Vui lòng <a href="{{ route('login') }}" style="color:#1150ef;text-decoration:underline;font-weight:600;">đăng nhập</a> để sử dụng Ví AOVU.
                                </p>
                            @endauth
                        </div>

                        @error('phuong_thuc_thanh_toan_id')
                            <div class="checkout-error">{{ $message }}</div>
                        @enderror
                    </section>

                </div>

                {{-- TÓM TẮT ĐƠN HÀNG --}}
                <div>
                    <section class="checkout-card">
                        <h2>Đơn hàng của bạn</h2>

                        @forelse ($lines as $line)
                            @php
                                $product = $line['product'];

                                $image = $product->anh_dai_dien ?? ($product->hinh_anh ?? null);
                            @endphp

                            <div class="checkout-product">

                                @if ($image)
                                    <img class="checkout-product-image"
                                        src="{{ \Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : asset('storage/' . ltrim($image, '/')) }}"
                                        alt="{{ $product->ten_san_pham }}">
                                @else
                                    <div class="checkout-product-image"
                                        style="display:flex;align-items:center;justify-content:center;color:#aaa;font-size:12px;">
                                        AOVU
                                    </div>
                                @endif

                                <div class="checkout-product-info">
                                    <div class="checkout-product-name">
                                        {{ $product->ten_san_pham }}
                                    </div>
                                    @if (!empty($line['variant_label']))
                                        <div class="checkout-product-meta">{{ $line['variant_label'] }}</div>
                                    @endif

                                    <div class="checkout-product-meta">
                                        Số lượng: {{ $line['quantity'] }}
                                    </div>

                                    <div class="checkout-product-price">
                                        {{ $formatMoney($line['line_total']) }}
                                    </div>
                                </div>

                            </div>
                        @empty
                            <p style="color:#888;font-size:13px;">
                                Không có sản phẩm trong đơn hàng.
                            </p>
                        @endforelse

                        {{-- ÁP DỤNG MÃ GIẢM GIÁ --}}
                        @php $activeCode = $quote['voucher_code'] ?? null; @endphp
                        <div class="checkout-voucher">
                            <label class="checkout-label" for="voucher_code">Mã giảm giá &amp; Ưu đãi</label>

                            <div id="applied-voucher-banner"
                                style="display:{{ !empty($activeCode) ? 'flex' : 'none' }};align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:9px 12px;margin-bottom:10px;border-radius:8px;background:#ecfdf3;border:1px solid #abefc6;color:#067647;font-size:12px;">
                                <div>
                                    Mã đang áp dụng: <strong id="applied-voucher-banner-code">{{ $activeCode }}</strong>
                                    (<span id="applied-voucher-banner-discount">-{{ $formatMoney($voucherDiscount) }}</span>)
                                </div>
                                @if (!empty($autoAppliedVoucher))
                                    <span id="auto-best-badge" style="padding:2px 8px;border-radius:999px;background:#067647;color:#fff;font-size:10px;font-weight:700;">Tự động chọn mã giảm nhiều nhất</span>
                                @endif
                            </div>

                            <div class="checkout-voucher-row">
                                <input class="checkout-input" type="text" id="voucher_code"
                                    value="{{ old('voucher_code', $voucherCode ?? ($activeCode ?? '')) }}"
                                    placeholder="Nhập mã voucher" maxlength="50" autocomplete="off">
                                <button type="button" class="checkout-voucher-button" id="apply-voucher-button">
                                    ÁP DỤNG
                                </button>
                                <button type="button" class="checkout-voucher-remove-button" id="remove-voucher-button"
                                    style="{{ !empty($activeCode) ? '' : 'display:none;' }}">
                                    GỠ MÃ
                                </button>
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
                                    Nhập mã giảm giá và nhấn Áp dụng để cập nhật tổng tiền.
                                @endif
                            </div>

                            @if (!empty($eligibleVouchers))
                                <div style="display:grid;gap:8px;margin-top:12px;max-height:220px;overflow-y:auto;">
                                    @foreach ($eligibleVouchers as $vItem)
                                        @php $isCurrent = !empty($activeCode) && $activeCode === $vItem['code']; @endphp
                                        <div data-voucher-card="{{ $vItem['code'] }}"
                                            style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border:1px solid {{ $isCurrent ? '#16a34a' : '#e2e8f0' }};border-radius:9px;background:{{ $isCurrent ? '#f6fef9' : '#fff' }};font-size:12px;">
                                            <div>
                                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                    <strong style="color:#164de0;">{{ $vItem['code'] }}</strong>
                                                    @if ($vItem['is_best'])
                                                        <span style="padding:1px 7px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:10px;font-weight:700;">Giảm nhiều nhất</span>
                                                    @endif
                                                    @if ($vItem['is_saved'])
                                                        <span style="padding:1px 7px;border-radius:999px;background:#eff4ff;color:#1d4ed8;font-size:10px;font-weight:700;">Đã lưu</span>
                                                    @endif
                                                </div>
                                                <div style="color:#475569;margin-top:2px;">
                                                    @if ($vItem['is_eligible'])
                                                        Giảm <strong>-{{ $formatMoney($vItem['discount']) }}</strong> cho đơn này
                                                    @else
                                                        Mua thêm {{ $formatMoney($vItem['missing_amount']) }} để dùng mã này
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="button"
                                                data-pick-voucher="{{ $vItem['code'] }}"
                                                {{ !$vItem['is_eligible'] ? 'disabled' : '' }}
                                                style="border:1px solid {{ $vItem['is_eligible'] ? '#1954ed' : '#cbd5e1' }};background:{{ $vItem['is_eligible'] ? '#eff4ff' : '#f1f5f9' }};color:{{ $vItem['is_eligible'] ? '#1954ed' : '#94a3b8' }};border-radius:999px;padding:5px 11px;font-size:11px;font-weight:700;cursor:{{ $vItem['is_eligible'] ? 'pointer' : 'not-allowed' }};white-space:nowrap;">
                                                {{ $isCurrent ? 'Đang dùng' : 'Áp dụng' }}
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div style="border-top:1px solid #eee;margin-top:20px;padding-top:20px;">

                            <div class="checkout-summary-row">
                                <span>Tạm tính</span>
                                <strong id="checkout-gross-total">{{ $formatMoney($grossTotal) }}</strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-promotion-discount-row"
                                style="{{ $promotionDiscount > 0 ? '' : 'display:none;' }}">
                                <span>Giảm giá khuyến mãi</span>
                                <strong id="checkout-promotion-discount" style="color:#16a34a;">
                                    -{{ $formatMoney($promotionDiscount) }}
                                </strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-discount-row"
                                style="{{ $voucherDiscount > 0 ? '' : 'display:none;' }}">
                                <span>Giảm giá voucher</span>
                                <strong id="checkout-voucher-discount" style="color:#16a34a;">
                                    -{{ $formatMoney($voucherDiscount) }}
                                </strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-code-row"
                                style="{{ !empty($quote['voucher_code']) ? '' : 'display:none;' }}">
                                <span>Mã voucher</span>
                                <strong id="checkout-voucher-code-label">{{ $quote['voucher_code'] ?? '' }}</strong>
                            </div>

                            <div class="checkout-summary-row">
                                <span>
                                    Phí vận chuyển
                                    <small id="checkout-shipping-provider" style="display:block;font-size:11px;color:#888;">
                                        {{ $shippingProvider }}
                                    </small>
                                </span>
                                <strong id="checkout-shipping-fee"
                                    style="{{ $shippingFee === 0 ? 'color:#16a34a;' : '' }}">
                                    {{ $shippingFee === 0 ? 'Miễn phí' : $formatMoney($shippingFee) }}
                                </strong>
                            </div>
                            <p id="checkout-shipping-note"
                                style="font-size:12px;color:#6b7280;margin:-6px 0 14px;line-height:1.5;">
                                @if ($shippingNote !== '')
                                    {{ $shippingNote }}
                                @elseif ($shippingFee === 0)
                                    Đơn hàng đủ điều kiện miễn phí vận chuyển (từ {{ $formatMoney($freeShippingThreshold) }}).
                                @else
                                    Miễn phí vận chuyển cho đơn từ {{ $formatMoney($freeShippingThreshold) }} (còn thiếu {{ $formatMoney(max(0, $freeShippingThreshold - $subtotal)) }}).
                                @endif
                            </p>

                            <div class="checkout-summary-row checkout-total">
                                <span>Tổng thanh toán</span>
                                <strong id="checkout-total">{{ $formatMoney($total) }}</strong>
                            </div>

                            <div style="margin-top:10px;padding:10px 12px;border-radius:9px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:12px;">
                                ★ Hoàn tất đơn hàng này bạn sẽ tích lũy thêm
                                <strong id="checkout-estimated-points">+{{ (int) ($estimatedPoints ?? floor($total / 10000)) }}</strong> điểm thưởng (1 điểm / 10.000₫).
                            </div>

                            <p style="font-size:12px;color:#888;margin-top:12px;line-height:1.6;">
                                Bằng việc đặt hàng, bạn xác nhận các thông tin
                                nhận hàng và thanh toán đã chính xác.
                            </p>

                            <button type="submit" class="checkout-submit"
                                {{ count($lines) === 0 || $paymentMethods->isEmpty() ? 'disabled' : '' }}>
                                XÁC NHẬN ĐẶT HÀNG
                            </button>

                            <a href="{{ route('shop.cart') }}" class="checkout-back">
                                ← Quay lại giỏ hàng
                            </a>

                        </div>
                    </section>
                </div>

            </div>
            <input type="hidden" name="voucher_code"
                value="{{ $quote['voucher_code'] ?? '' }}"
                id="checkout-voucher-code">
        </form>
    </div>

    {{-- Form riêng để áp dụng voucher, không lồng form vào form đặt hàng. --}}
    <form id="apply-voucher-form" action="{{ route('shop.checkout.voucher.apply') }}" method="POST"
        style="display:none;">
        @csrf
        <input type="hidden" name="voucher_code" id="apply-voucher-code">
    </form>
    <form id="remove-voucher-form" action="{{ route('shop.checkout.voucher.remove') }}" method="POST"
        style="display:none;">
        @csrf
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const bankHint = document.getElementById('checkout-bank-transfer-hint');
            const walletHint = document.getElementById('checkout-wallet-hint');
            const paymentRadios = document.querySelectorAll('.checkout-payment-method');

            function updateBankTransferHint() {
                const selected = document.querySelector('.checkout-payment-method:checked');
                if (bankHint) {
                    bankHint.style.display = selected && selected.dataset.bankTransfer === '1' ? 'block' : 'none';
                }
                if (walletHint) {
                    walletHint.style.display = selected && selected.dataset.wallet === '1' ? 'block' : 'none';
                }
            }

            paymentRadios.forEach(function(radio) {
                radio.addEventListener('change', updateBankTransferHint);
            });
            updateBankTransferHint();

            const checkoutForm = document.querySelector('form[action="{{ route('shop.checkout.store') }}"]');
            const submitButton = checkoutForm?.querySelector('.checkout-submit');
            if (checkoutForm && submitButton) {
                checkoutForm.addEventListener('submit', function() {
                    if (submitButton.disabled) return;
                    submitButton.disabled = true;
                    submitButton.textContent = 'ĐANG XỬ LÝ...';
                });
            }

            const applyButton = document.getElementById('apply-voucher-button');
            const removeButton = document.getElementById('remove-voucher-button');
            const voucherInput = document.getElementById('voucher_code');
            const applyForm = document.getElementById('apply-voucher-form');
            const removeForm = document.getElementById('remove-voucher-form');
            const applyInput = document.getElementById('apply-voucher-code');
            const orderInput = document.getElementById('checkout-voucher-code');
            const provinceSelect = document.getElementById('to_province_id');
            const districtSelect = document.getElementById('to_district_id');
            const wardSelect = document.getElementById('to_ward_code');
            const previewShippingUrl = @json(route('shop.checkout.shipping-fee', [], false));
            const ghnLocationsUrl = @json(route('shop.checkout.ghn-locations', [], false));

            if (!applyButton || !removeButton || !voucherInput || !applyForm || !removeForm || !applyInput) return;

            const messageBox = document.getElementById('checkout-voucher-message');

            function shippingDestinationParams() {
                return {
                    to_province_id: provinceSelect ? provinceSelect.value : '',
                    to_district_id: districtSelect ? districtSelect.value : '',
                    to_ward_code: wardSelect ? wardSelect.value : ''
                };
            }

            function formatMoney(amount) {
                return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + '₫';
            }

            function setVoucherMessage(message, type) {
                if (!messageBox) return;
                messageBox.textContent = message;
                messageBox.classList.remove('success', 'error');
                if (type) messageBox.classList.add(type);
            }

            function updateSummary(data) {
                const gross = document.getElementById('checkout-gross-total');
                const promotionRow = document.getElementById('checkout-promotion-discount-row');
                const promotionValue = document.getElementById('checkout-promotion-discount');
                const voucherRow = document.getElementById('checkout-voucher-discount-row');
                const voucherValue = document.getElementById('checkout-voucher-discount');
                const voucherCodeRow = document.getElementById('checkout-voucher-code-row');
                const voucherCodeLabel = document.getElementById('checkout-voucher-code-label');
                const shippingFeeEl = document.getElementById('checkout-shipping-fee');
                const shippingProviderEl = document.getElementById('checkout-shipping-provider');
                const shippingNoteEl = document.getElementById('checkout-shipping-note');
                const total = document.getElementById('checkout-total');

                if (gross) gross.textContent = formatMoney(data.gross_total);
                if (promotionValue) promotionValue.textContent = '-' + formatMoney(data.promotion_discount);
                if (promotionRow) promotionRow.style.display = Number(data.promotion_discount) > 0 ? '' : 'none';
                if (voucherValue) voucherValue.textContent = '-' + formatMoney(data.voucher_discount);
                if (voucherRow) voucherRow.style.display = Number(data.voucher_discount) > 0 ? '' : 'none';
                if (voucherCodeLabel) voucherCodeLabel.textContent = data.voucher_code || '';
                if (voucherCodeRow) voucherCodeRow.style.display = data.voucher_code ? '' : 'none';
                removeButton.style.display = data.voucher_code ? '' : 'none';

                if (shippingProviderEl && data.shipping_provider) {
                    shippingProviderEl.textContent = data.shipping_provider;
                }

                if (shippingFeeEl && typeof data.shipping_fee !== 'undefined') {
                    const fee = Number(data.shipping_fee || 0);
                    shippingFeeEl.textContent = fee === 0 ? 'Miễn phí' : formatMoney(fee);
                    shippingFeeEl.style.color = fee === 0 ? '#16a34a' : '#222';
                }

                if (shippingNoteEl) {
                    if (data.shipping_note) {
                        shippingNoteEl.textContent = data.shipping_note;
                    } else if (typeof data.shipping_fee !== 'undefined' && typeof data.free_shipping_threshold !== 'undefined') {
                        const fee = Number(data.shipping_fee || 0);
                        const threshold = Number(data.free_shipping_threshold || 0);
                        const subtotal = Number(data.subtotal || 0);
                        if (fee === 0) {
                            shippingNoteEl.textContent = 'Đơn hàng đủ điều kiện miễn phí vận chuyển (từ ' + formatMoney(threshold) + ').';
                        } else {
                            const remaining = Math.max(0, threshold - subtotal);
                            shippingNoteEl.textContent = 'Miễn phí vận chuyển cho đơn từ ' + formatMoney(threshold) + ' (còn thiếu ' + formatMoney(remaining) + ').';
                        }
                    }
                }

                if (total) total.textContent = formatMoney(data.total);
                const points = document.getElementById('checkout-estimated-points');
                if (points && typeof data.estimated_points !== 'undefined') {
                    points.textContent = '+' + data.estimated_points;
                }
                const banner = document.getElementById('applied-voucher-banner');
                const bannerCode = document.getElementById('applied-voucher-banner-code');
                const bannerDiscount = document.getElementById('applied-voucher-banner-discount');
                const autoBadge = document.getElementById('auto-best-badge');
                if (banner) {
                    banner.style.display = data.voucher_code ? 'flex' : 'none';
                    if (bannerCode) bannerCode.textContent = data.voucher_code || '';
                    if (bannerDiscount) bannerDiscount.textContent = '-' + formatMoney(data.voucher_discount);
                    if (autoBadge) autoBadge.style.display = 'none';
                }
                document.querySelectorAll('[data-voucher-card]').forEach(card => {
                    const isMatch = data.voucher_code && card.dataset.voucherCard === data.voucher_code;
                    card.style.borderColor = isMatch ? '#16a34a' : '#e2e8f0';
                    card.style.background = isMatch ? '#f6fef9' : '#fff';
                    const btn = card.querySelector('[data-pick-voucher]');
                    if (btn && !btn.disabled) {
                        btn.textContent = isMatch ? 'Đang dùng' : 'Áp dụng';
                    }
                });
            }

            async function previewShippingFee() {
                const token = applyForm.querySelector('input[name="_token"]')?.value
                    || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || '';
                const params = new URLSearchParams({
                    ...shippingDestinationParams(),
                    voucher_code: orderInput ? orderInput.value : ''
                });

                try {
                    const response = await fetch(previewShippingUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token
                        },
                        body: params
                    });
                    const data = await response.json();
                    if (response.ok && data.success) {
                        updateSummary(data);
                    }
                } catch (error) {
                    // Giữ nguyên hiển thị hiện tại nếu mạng gián đoạn.
                }
            }

            function resetSelect(select, placeholder) {
                if (!select) return;
                select.innerHTML = '';
                const option = document.createElement('option');
                option.value = '';
                option.textContent = placeholder;
                select.appendChild(option);
            }

            async function loadLocations(type, params, targetSelect, placeholder, valueKey, labelKey) {
                if (!targetSelect) return;
                resetSelect(targetSelect, placeholder);
                const query = new URLSearchParams({ type, ...params });
                try {
                    const response = await fetch(`${ghnLocationsUrl}?${query.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success || !Array.isArray(data.items)) return;
                    data.items.forEach(function(item) {
                        const option = document.createElement('option');
                        option.value = String(item[valueKey]);
                        option.textContent = item[labelKey];
                        targetSelect.appendChild(option);
                    });
                } catch (error) {
                    // Fallback giữ nguyên select trống nếu lỗi kết nối.
                }
            }

            if (provinceSelect && districtSelect && wardSelect) {
                const tinhThanhInput = document.getElementById('checkout_tinh_thanh');
                const quanHuyenInput = document.getElementById('checkout_quan_huyen');
                const phuongXaInput = document.getElementById('checkout_phuong_xa');

                function syncLocationLabel(selectEl, hiddenInput) {
                    if (!selectEl || !hiddenInput) return;
                    const opt = selectEl.options[selectEl.selectedIndex];
                    hiddenInput.value = selectEl.value && opt ? opt.textContent.trim() : '';
                }

                function ensureSelectValue(selectEl, value, fallbackLabel) {
                    if (!selectEl) return;
                    const strVal = value ? String(value) : '';
                    if (!strVal) {
                        selectEl.value = '';
                        return;
                    }
                    const existing = Array.from(selectEl.options).some(function(o) { return o.value === strVal; });
                    if (!existing) {
                        const opt = document.createElement('option');
                        opt.value = strVal;
                        opt.textContent = fallbackLabel || ('#' + strVal);
                        selectEl.appendChild(opt);
                    }
                    selectEl.value = strVal;
                }

                provinceSelect.addEventListener('change', async function() {
                    syncLocationLabel(provinceSelect, tinhThanhInput);
                    resetSelect(wardSelect, 'Chọn Phường/Xã');
                    syncLocationLabel(wardSelect, phuongXaInput);
                    if (provinceSelect.value) {
                        await loadLocations('districts', { province_id: provinceSelect.value }, districtSelect, 'Chọn Quận/Huyện', 'id', 'name');
                    } else {
                        resetSelect(districtSelect, 'Chọn Quận/Huyện');
                    }
                    syncLocationLabel(districtSelect, quanHuyenInput);
                    previewShippingFee();
                });

                districtSelect.addEventListener('change', async function() {
                    syncLocationLabel(districtSelect, quanHuyenInput);
                    if (districtSelect.value) {
                        await loadLocations('wards', { district_id: districtSelect.value }, wardSelect, 'Chọn Phường/Xã', 'code', 'name');
                    } else {
                        resetSelect(wardSelect, 'Chọn Phường/Xã');
                    }
                    syncLocationLabel(wardSelect, phuongXaInput);
                    previewShippingFee();
                });

                wardSelect.addEventListener('change', function() {
                    syncLocationLabel(wardSelect, phuongXaInput);
                    previewShippingFee();
                });

                const savedSelector = document.getElementById('saved_address_selector');
                if (savedSelector) {
                    savedSelector.addEventListener('change', async function() {
                        const selectedOption = savedSelector.options[savedSelector.selectedIndex];
                        if (!selectedOption || !savedSelector.value) {
                            return;
                        }

                        const recipientInput = document.getElementById('ten_nguoi_nhan');
                        const phoneInput = document.getElementById('sdt_nguoi_nhan');
                        const addressTextarea = document.getElementById('dia_chi_nguoi_nhan');

                        if (recipientInput && selectedOption.dataset.ten) {
                            recipientInput.value = selectedOption.dataset.ten;
                        }
                        if (phoneInput && selectedOption.dataset.sdt) {
                            phoneInput.value = selectedOption.dataset.sdt;
                        }
                        if (addressTextarea && selectedOption.dataset.diaChi) {
                            addressTextarea.value = selectedOption.dataset.diaChi;
                        }

                        const pId = selectedOption.dataset.provinceId || '';
                        const dId = selectedOption.dataset.districtId || '';
                        const wCode = selectedOption.dataset.wardCode || '';

                        ensureSelectValue(provinceSelect, pId, selectedOption.dataset.tinhThanh || ('Tỉnh/Thành #' + pId));
                        if (pId) {
                            await loadLocations('districts', { province_id: pId }, districtSelect, 'Chọn Quận/Huyện', 'id', 'name');
                            ensureSelectValue(districtSelect, dId, selectedOption.dataset.quanHuyen || ('Quận/Huyện #' + dId));
                        } else {
                            resetSelect(districtSelect, 'Chọn Quận/Huyện');
                        }

                        if (dId) {
                            await loadLocations('wards', { district_id: dId }, wardSelect, 'Chọn Phường/Xã', 'code', 'name');
                            ensureSelectValue(wardSelect, wCode, selectedOption.dataset.phuongXa || ('Phường/Xã #' + wCode));
                        } else {
                            resetSelect(wardSelect, 'Chọn Phường/Xã');
                        }

                        if (tinhThanhInput) tinhThanhInput.value = selectedOption.dataset.tinhThanh || '';
                        if (quanHuyenInput) quanHuyenInput.value = selectedOption.dataset.quanHuyen || '';
                        if (phuongXaInput) phuongXaInput.value = selectedOption.dataset.phuongXa || '';

                        previewShippingFee();
                    });
                }
            }

            const saveAddressCheckbox = document.getElementById('save_address');
            const saveDefaultCheckbox = document.getElementById('save_address_default');
            if (saveAddressCheckbox && saveDefaultCheckbox) {
                saveDefaultCheckbox.addEventListener('change', function() {
                    if (saveDefaultCheckbox.checked) {
                        saveAddressCheckbox.checked = true;
                    }
                });
            }

            async function applyVoucher() {
                const code = voucherInput.value.trim().toUpperCase();
                if (!code) {
                    setVoucherMessage('Vui lòng nhập mã giảm giá.', 'error');
                    voucherInput.focus();
                    return;
                }

                const token = applyForm.querySelector('input[name="_token"]')?.value;
                applyButton.disabled = true;
                applyButton.textContent = 'ĐANG KIỂM TRA...';

                try {
                    const response = await fetch(applyForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token || ''
                        },
                        body: new URLSearchParams({
                            voucher_code: code,
                            ...shippingDestinationParams()
                        })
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
                    applyButton.textContent = 'ÁP DỤNG';
                }
            }

            async function removeVoucher() {
                const token = removeForm.querySelector('input[name="_token"]')?.value;
                removeButton.disabled = true;
                removeButton.textContent = 'ĐANG GỠ...';

                try {
                    const response = await fetch(removeForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token || ''
                        },
                        body: new URLSearchParams(shippingDestinationParams())
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Không thể gỡ mã giảm giá.');
                    }

                    voucherInput.value = '';
                    if (orderInput) orderInput.value = '';
                    applyInput.value = '';
                    updateSummary(data);
                    setVoucherMessage(data.message || 'Đã gỡ mã giảm giá.', 'success');
                } catch (error) {
                    setVoucherMessage(error.message || 'Có lỗi xảy ra khi gỡ mã giảm giá.', 'error');
                } finally {
                    removeButton.disabled = false;
                    removeButton.textContent = 'GỠ MÃ';
                }
            }

            applyButton.addEventListener('click', applyVoucher);
            removeButton.addEventListener('click', removeVoucher);

            document.querySelectorAll('[data-pick-voucher]').forEach(btn => {
                btn.addEventListener('click', function() {
                    voucherInput.value = this.dataset.pickVoucher || '';
                    applyVoucher();
                });
            });

            voucherInput.addEventListener('keydown', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    applyVoucher();
                }
            });
        });
    </script>
@endsection
