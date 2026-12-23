<?php $__env->startSection('title','Thanh toán'); ?>
<?php $__env->startSection('eyebrow','AOVU / THANH TOÁN'); ?>
<?php $__env->startSection('page_heading','Hoàn tất đơn hàng'); ?>
<?php $__env->startSection('page_subtitle','Khung giao diện thanh toán.'); ?>

<?php $__env->startPush('styles'); ?>
    <?php echo $__env->make('partials.storefront-bootstrap', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php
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
        $selectedWardIdV2 = old('to_ward_id_v2', $shippingDestination['to_ward_id_v2'] ?? '');
        $savedAddresses = $savedAddresses ?? collect();
        $selectedSavedAddress = $selectedSavedAddress ?? null;
        $selectedSavedAddressId = old('saved_address_id', $selectedSavedAddress?->id ?? '');
        $ghnProvinces = $ghnProvinces ?? [];
        $ghnWards = $ghnWards ?? [];
        $ghnConfigured = (bool) ($ghnConfigured ?? false);

        $formatMoney = fn($amount) => number_format((int) $amount, 0, ',', '.') . '₫';

        $selectedPaymentMethod = old('phuong_thuc_thanh_toan_id', $defaultPaymentMethodId ?? optional($paymentMethods->first())->id);
    ?>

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

        .checkout-payment-hint {
            margin-top: 14px;
            padding: 16px;
            border: 1px solid #c7d2fe;
            border-radius: 11px;
            background: #f5f8ff;
            color: #243247;
        }

        .checkout-payment-hint-title {
            font-weight: 750;
            margin-bottom: 8px;
            color: #1e3a8a;
        }

        .checkout-payment-hint-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 5px 0;
            font-size: 13px;
        }

        .checkout-payment-hint-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .checkout-payment-hint-note {
            margin: 9px 0 0;
            color: #64748b;
            font-size: 12px;
            line-height: 1.55;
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

        <?php if($errors->any()): ?>
            <div class="checkout-alert checkout-alert-error">
                <strong>Không thể hoàn tất đơn hàng.</strong>
                <ul style="padding-left:18px; margin-top:7px; list-style:disc;">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
            <div class="checkout-alert checkout-alert-error">
                <?php echo e(session('error')); ?>

            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('shop.checkout.store')); ?>" method="POST">
            <?php echo csrf_field(); ?>

            <div class="checkout-grid">

                
                <div>
                    <section class="checkout-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
                            <div>
                                <h2 style="margin:0;">01. Địa chỉ nhận hàng</h2>
                                <p style="margin:5px 0 0;color:#6b7280;font-size:13px;">Chọn địa chỉ đã lưu hoặc thêm địa chỉ mới như Shopee/TikTok Shop.</p>
                            </div>
                            <?php if(auth()->guard()->check()): ?>
                                <a href="<?php echo e(route('account.addresses.index')); ?>" style="font-size:13px;font-weight:700;color:#174fe8;text-decoration:none;">+ Thêm / quản lý địa chỉ</a>
                            <?php endif; ?>
                        </div>

                        <?php if(auth()->guard()->check()): ?>
                            <?php if($savedAddresses->isNotEmpty()): ?>
                                <div class="checkout-field">
                                    <label class="checkout-label" for="saved_address_selector">Địa chỉ giao hàng của bạn *</label>
                                    <select class="checkout-input" id="saved_address_selector" name="saved_address_id" required>
                                        <option value="">-- Chọn địa chỉ nhận hàng --</option>
                                        <?php $__currentLoopData = $savedAddresses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $savedAddr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($savedAddr->id); ?>"
                                                data-ten="<?php echo e($savedAddr->ten_nguoi_nhan); ?>"
                                                data-sdt="<?php echo e($savedAddr->sdt_nguoi_nhan); ?>"
                                                data-dia-chi-chi-tiet="<?php echo e($savedAddr->dia_chi_chi_tiet); ?>"
                                                data-tinh-thanh="<?php echo e($savedAddr->tinh_thanh); ?>"
                                                data-phuong-xa="<?php echo e($savedAddr->phuong_xa); ?>"
                                                data-province-id="<?php echo e($savedAddr->to_province_id ?? ''); ?>"
                                                data-ward-id-v2="<?php echo e($savedAddr->to_ward_id_v2 ?? ''); ?>"
                                                <?php if((string)$selectedSavedAddressId === (string)$savedAddr->id): echo 'selected'; endif; ?>>
                                                <?php echo e($savedAddr->ten_nguoi_nhan); ?> · <?php echo e($savedAddr->sdt_nguoi_nhan); ?> — <?php echo e($savedAddr->dia_chi_day_du); ?><?php echo e($savedAddr->isDefaultAddress() ? ' · Mặc định' : ''); ?>

                                            </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <?php $__errorArgs = ['saved_address_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="checkout-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div id="checkout-selected-address" style="padding:15px;border:1px solid #dbe4f5;border-radius:12px;background:#f8faff;margin-top:12px;">
                                    <div style="font-weight:750;color:#172033;" id="checkout-address-recipient"><?php echo e($selectedSavedAddress?->ten_nguoi_nhan ?? 'Chưa chọn địa chỉ'); ?></div>
                                    <div style="font-size:13px;color:#475569;margin-top:4px;" id="checkout-address-phone"><?php echo e($selectedSavedAddress?->sdt_nguoi_nhan ?? ''); ?></div>
                                    <div style="font-size:13px;color:#475569;margin-top:4px;" id="checkout-address-text"><?php echo e($selectedSavedAddress?->dia_chi_day_du ?? 'Vui lòng chọn địa chỉ nhận hàng.'); ?></div>
                                </div>
                                <input type="hidden" name="ten_nguoi_nhan" id="ten_nguoi_nhan" value="<?php echo e($selectedSavedAddress?->ten_nguoi_nhan ?? ''); ?>">
                                <input type="hidden" name="email_nguoi_nhan" id="email_nguoi_nhan" value="<?php echo e(auth()->user()->email ?? ''); ?>">
                                <input type="hidden" name="sdt_nguoi_nhan" id="sdt_nguoi_nhan" value="<?php echo e($selectedSavedAddress?->sdt_nguoi_nhan ?? ''); ?>">
                                <input type="hidden" name="dia_chi_nguoi_nhan" id="dia_chi_nguoi_nhan" value="<?php echo e($selectedSavedAddress?->dia_chi_chi_tiet ?? ''); ?>">
                                <input type="hidden" name="dia_chi_chi_tiet" id="dia_chi_chi_tiet" value="<?php echo e($selectedSavedAddress?->dia_chi_chi_tiet ?? ''); ?>">
                                <input type="hidden" name="tinh_thanh" id="checkout_tinh_thanh" value="<?php echo e($selectedSavedAddress?->tinh_thanh ?? ''); ?>">
                                <input type="hidden" name="phuong_xa" id="checkout_phuong_xa" value="<?php echo e($selectedSavedAddress?->phuong_xa ?? ''); ?>">
                                <input type="hidden" name="quan_huyen" value="">
                                <input type="hidden" name="to_province_id" id="to_province_id" value="<?php echo e($selectedSavedAddress?->to_province_id ?? ''); ?>">
                                <input type="hidden" name="to_ward_id_v2" id="to_ward_id_v2" value="<?php echo e($selectedSavedAddress?->to_ward_id_v2 ?? ''); ?>">
                            <?php else: ?>
                                <div style="padding:24px;text-align:center;border:1px dashed #cbd5e1;border-radius:12px;background:#f8fafc;">
                                    <div style="font-size:28px;margin-bottom:8px;">📍</div>
                                    <strong style="display:block;color:#172033;">Bạn chưa có địa chỉ giao hàng</strong>
                                    <p style="font-size:13px;color:#64748b;margin:6px 0 14px;">Thêm địa chỉ đầu tiên để tiếp tục đặt hàng.</p>
                                    <a href="<?php echo e(route('account.addresses.index')); ?>" class="checkout-address-cta" style="display:inline-flex;text-decoration:none;padding:12px 18px;border-radius:9px;background:#171717;color:#fff;font-weight:700;">+ Thêm địa chỉ nhận hàng</a>
                                </div>
                                <input type="hidden" name="saved_address_id" value="">
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="padding:22px;border:1px solid #e5e7eb;border-radius:12px;background:#f8fafc;">
                                <p style="margin:0 0 12px;color:#475569;">Bạn cần đăng nhập để sử dụng sổ địa chỉ và lưu địa chỉ nhận hàng.</p>
                                <a href="<?php echo e(route('login')); ?>" class="checkout-address-cta" style="display:inline-flex;text-decoration:none;padding:12px 18px;border-radius:9px;background:#171717;color:#fff;font-weight:700;">Đăng nhập để chọn địa chỉ</a>
                            </div>
                        <?php endif; ?>

                        <div class="checkout-field" style="margin-top:18px;margin-bottom:0;">
                            <label class="checkout-label" for="ghi_chu">Ghi chú đơn hàng (không bắt buộc)</label>
                            <textarea class="checkout-input" id="ghi_chu" name="ghi_chu" rows="2" maxlength="1000" placeholder="Ghi chú thêm cho người bán (nếu có)"><?php echo e(old('ghi_chu')); ?></textarea>
                            <?php $__errorArgs = ['ghi_chu'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="checkout-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </section>

                    
                    <section class="checkout-card">
                        <h2>02. Phương thức thanh toán</h2>

                        <?php $__empty_1 = true; $__currentLoopData = $paymentMethods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $methodCode = \Illuminate\Support\Str::upper(trim((string) ($method->ma_phuong_thuc ?? '')));
                                $methodNameLower = \Illuminate\Support\Str::lower((string) ($method->ten_phuong_thuc ?? ''));
                                $isSePayMethod = $methodCode === 'SEPAY' || ($methodCode === '' && \Illuminate\Support\Str::contains($methodNameLower, 'sepay'));
                                $isWalletMethod = $methodCode === 'WALLET' || ($methodCode === '' && \Illuminate\Support\Str::contains($methodNameLower, ['ví aovu', 'vi aovu', 'ví điện tử']));
                                $isCODMethod = $methodCode === 'COD' || ($methodCode === '' && \Illuminate\Support\Str::contains($methodNameLower, ['cod', 'nhận hàng']));
                                $methodDisabled = $isSePayMethod && (empty($sePayConfigured) || !auth()->check());
                            ?>
                            <?php if(! $isSePayMethod && ! $isWalletMethod && ! $isCODMethod) continue; ?>
                            <label class="checkout-payment-option" style="<?php echo e($methodDisabled ? 'opacity:.55;cursor:not-allowed;' : ''); ?>">
                                <input type="radio" class="checkout-payment-method" name="phuong_thuc_thanh_toan_id"
                                    value="<?php echo e($method->id); ?>"
                                    data-wallet="<?php echo e($isWalletMethod ? '1' : '0'); ?>"
                                    <?php echo e((string) $selectedPaymentMethod === (string) $method->id && ! $methodDisabled ? 'checked' : ''); ?>

                                    <?php echo e($methodDisabled ? 'disabled' : ''); ?>

                                    required>
                                <span>
                                    <strong>
                                        <?php if($isCODMethod): ?>
                                            Thanh toán khi nhận hàng (COD)
                                        <?php elseif($isWalletMethod): ?>
                                            Thanh toán bằng Ví AOVU
                                        <?php else: ?>
                                            Thanh toán online qua SePay
                                        <?php endif; ?>
                                    </strong>
                                    <small>
                                        <?php if($isCODMethod): ?>
                                            Thanh toán tiền mặt cho nhân viên giao hàng khi nhận sản phẩm.
                                        <?php elseif($isWalletMethod): ?>
                                            <?php if(auth()->check() && !empty($wallet)): ?>
                                                Số dư hiện tại: <?php echo e($formatMoney((int) $wallet->balance)); ?> — thanh toán trực tiếp từ Ví AOVU.
                                            <?php else: ?>
                                                Đăng nhập để thanh toán bằng số dư Ví AOVU.
                                            <?php endif; ?>
                                        <?php elseif($methodDisabled): ?>
                                            SePay chưa được cấu hình hoặc bạn chưa đăng nhập. Phương thức sẽ khả dụng sau khi hoàn tất cấu hình.
                                        <?php else: ?>
                                            Quét mã VietQR; SePay tự động xác nhận khi nhận được giao dịch hợp lệ.
                                        <?php endif; ?>
                                    </small>
                                </span>
                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="checkout-alert checkout-alert-error">
                                Chưa có phương thức COD, Ví AOVU hoặc SePay khả dụng. Vui lòng kiểm tra cấu hình phương thức thanh toán.
                            </div>
                        <?php endif; ?>

                        <div id="checkout-wallet-hint" class="checkout-payment-hint" style="display:none;background:#f5f8ff;border-color:#c7d2fe;">
                            <div class="checkout-payment-hint-title" style="color:#1e3a8a;">Thanh toán bằng Ví AOVU</div>
                            <?php if(auth()->guard()->check()): ?>
                                <div class="checkout-payment-hint-row">
                                    <span>Số dư khả dụng</span>
                                    <strong><?php echo e($formatMoney((int) ($wallet?->balance ?? 0))); ?></strong>
                                </div>
                                <?php if(!empty($wallet) && $wallet->hasPin()): ?>
                                    <div style="margin-top:10px;">
                                        <label class="checkout-label" for="wallet_pin">Mã PIN Ví AOVU (6 chữ số) *</label>
                                        <input type="password" class="checkout-input" id="wallet_pin" name="wallet_pin" inputmode="numeric" maxlength="6" placeholder="Nhập 6 chữ số mã PIN ví">
                                        <?php $__errorArgs = ['wallet_pin'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="checkout-error"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                <?php endif; ?>
                                <p class="checkout-payment-hint-note">
                                    Cần nạp thêm tiền? <a href="<?php echo e(route('wallet.index')); ?>" style="color:#1150ef;text-decoration:underline;font-weight:600;">Mở Ví AOVU để nạp ngay</a>.
                                </p>
                            <?php else: ?>
                                <p class="checkout-payment-hint-note">
                                    Vui lòng <a href="<?php echo e(route('login')); ?>" style="color:#1150ef;text-decoration:underline;font-weight:600;">đăng nhập</a> để sử dụng Ví AOVU.
                                </p>
                            <?php endif; ?>
                        </div>

                        <?php $__errorArgs = ['phuong_thuc_thanh_toan_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="checkout-error"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </section>

                </div>

                
                <div>
                    <section class="checkout-card">
                        <h2>Đơn hàng của bạn</h2>

                        <?php $__empty_1 = true; $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $product = $line['product'];

                                $image = $product->anh_dai_dien ?? ($product->hinh_anh ?? null);
                            ?>

                            <div class="checkout-product">

                                <?php if($image): ?>
                                    <img class="checkout-product-image"
                                        src="<?php echo e(\Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : asset('storage/' . ltrim($image, '/'))); ?>"
                                        alt="<?php echo e($product->ten_san_pham); ?>">
                                <?php else: ?>
                                    <div class="checkout-product-image"
                                        style="display:flex;align-items:center;justify-content:center;color:#aaa;font-size:12px;">
                                        AOVU
                                    </div>
                                <?php endif; ?>

                                <div class="checkout-product-info">
                                    <div class="checkout-product-name">
                                        <?php echo e($product->ten_san_pham); ?>

                                    </div>
                                    <?php if(!empty($line['variant_label'])): ?>
                                        <div class="checkout-product-meta"><?php echo e($line['variant_label']); ?></div>
                                    <?php endif; ?>

                                    <div class="checkout-product-meta">
                                        Số lượng: <?php echo e($line['quantity']); ?>

                                    </div>

                                    <div class="checkout-product-price">
                                        <?php echo e($formatMoney($line['line_total'])); ?>

                                    </div>
                                </div>

                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p style="color:#888;font-size:13px;">
                                Không có sản phẩm trong đơn hàng.
                            </p>
                        <?php endif; ?>

                        
                        <?php $activeCode = $quote['voucher_code'] ?? null; ?>
                        <div class="checkout-voucher">
                            <label class="checkout-label" for="voucher_code">Mã giảm giá &amp; Ưu đãi</label>

                            <div id="applied-voucher-banner"
                                style="display:<?php echo e(!empty($activeCode) ? 'flex' : 'none'); ?>;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:9px 12px;margin-bottom:10px;border-radius:8px;background:#ecfdf3;border:1px solid #abefc6;color:#067647;font-size:12px;">
                                <div>
                                    Mã đang áp dụng: <strong id="applied-voucher-banner-code"><?php echo e($activeCode); ?></strong>
                                    (<span id="applied-voucher-banner-discount">-<?php echo e($formatMoney($voucherDiscount)); ?></span>)
                                </div>
                                <?php if(!empty($autoAppliedVoucher)): ?>
                                    <span id="auto-best-badge" style="padding:2px 8px;border-radius:999px;background:#067647;color:#fff;font-size:10px;font-weight:700;">Tự động chọn mã giảm nhiều nhất</span>
                                <?php endif; ?>
                            </div>

                            <div class="checkout-voucher-row">
                                <input class="checkout-input" type="text" id="voucher_code"
                                    value="<?php echo e(old('voucher_code', $voucherCode ?? ($activeCode ?? ''))); ?>"
                                    placeholder="Nhập mã voucher" maxlength="50" autocomplete="off">
                                <button type="button" class="checkout-voucher-button" id="apply-voucher-button">
                                    ÁP DỤNG
                                </button>
                                <button type="button" class="checkout-voucher-remove-button" id="remove-voucher-button"
                                    style="<?php echo e(!empty($activeCode) ? '' : 'display:none;'); ?>">
                                    GỠ MÃ
                                </button>
                            </div>
                            <div id="checkout-voucher-message"
                                class="checkout-voucher-message <?php echo e(session('success') || !empty($activeCode) ? 'success' : ($errors->has('voucher_code') ? 'error' : '')); ?>"
                                role="status" aria-live="polite">
                                <?php if(session('success')): ?>
                                    <?php echo e(session('success')); ?>

                                <?php elseif($errors->has('voucher_code')): ?>
                                    <?php echo e($errors->first('voucher_code')); ?>

                                <?php elseif(!empty($activeCode)): ?>
                                    <?php echo e(!empty($autoAppliedVoucher) ? 'Đã tự động áp dụng mã giảm giá có lợi nhất: '.$activeCode : 'Đang áp dụng mã: '.$activeCode); ?>

                                <?php else: ?>
                                    Nhập mã giảm giá và nhấn Áp dụng để cập nhật tổng tiền.
                                <?php endif; ?>
                            </div>

                            <?php if(!empty($eligibleVouchers)): ?>
                                <div style="display:grid;gap:8px;margin-top:12px;max-height:220px;overflow-y:auto;">
                                    <?php $__currentLoopData = $eligibleVouchers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $vItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php $isCurrent = !empty($activeCode) && $activeCode === $vItem['code']; ?>
                                        <div data-voucher-card="<?php echo e($vItem['code']); ?>"
                                            style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border:1px solid <?php echo e($isCurrent ? '#16a34a' : '#e2e8f0'); ?>;border-radius:9px;background:<?php echo e($isCurrent ? '#f6fef9' : '#fff'); ?>;font-size:12px;">
                                            <div>
                                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                    <strong style="color:#164de0;"><?php echo e($vItem['code']); ?></strong>
                                                    <?php if($vItem['is_best']): ?>
                                                        <span style="padding:1px 7px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:10px;font-weight:700;">Giảm nhiều nhất</span>
                                                    <?php endif; ?>
                                                    <?php if($vItem['is_saved']): ?>
                                                        <span style="padding:1px 7px;border-radius:999px;background:#eff4ff;color:#1d4ed8;font-size:10px;font-weight:700;">Đã lưu</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="color:#475569;margin-top:2px;">
                                                    <?php if($vItem['is_eligible']): ?>
                                                        Giảm <strong>-<?php echo e($formatMoney($vItem['discount'])); ?></strong> cho đơn này
                                                    <?php else: ?>
                                                        Mua thêm <?php echo e($formatMoney($vItem['missing_amount'])); ?> để dùng mã này
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <button type="button"
                                                data-pick-voucher="<?php echo e($vItem['code']); ?>"
                                                <?php echo e(!$vItem['is_eligible'] ? 'disabled' : ''); ?>

                                                style="border:1px solid <?php echo e($vItem['is_eligible'] ? '#1954ed' : '#cbd5e1'); ?>;background:<?php echo e($vItem['is_eligible'] ? '#eff4ff' : '#f1f5f9'); ?>;color:<?php echo e($vItem['is_eligible'] ? '#1954ed' : '#94a3b8'); ?>;border-radius:999px;padding:5px 11px;font-size:11px;font-weight:700;cursor:<?php echo e($vItem['is_eligible'] ? 'pointer' : 'not-allowed'); ?>;white-space:nowrap;">
                                                <?php echo e($isCurrent ? 'Đang dùng' : 'Áp dụng'); ?>

                                            </button>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="border-top:1px solid #eee;margin-top:20px;padding-top:20px;">

                            <div class="checkout-summary-row">
                                <span>Tạm tính</span>
                                <strong id="checkout-gross-total"><?php echo e($formatMoney($grossTotal)); ?></strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-promotion-discount-row"
                                style="<?php echo e($promotionDiscount > 0 ? '' : 'display:none;'); ?>">
                                <span>Giảm giá khuyến mãi</span>
                                <strong id="checkout-promotion-discount" style="color:#16a34a;">
                                    -<?php echo e($formatMoney($promotionDiscount)); ?>

                                </strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-discount-row"
                                style="<?php echo e($voucherDiscount > 0 ? '' : 'display:none;'); ?>">
                                <span>Giảm giá voucher</span>
                                <strong id="checkout-voucher-discount" style="color:#16a34a;">
                                    -<?php echo e($formatMoney($voucherDiscount)); ?>

                                </strong>
                            </div>

                            <div class="checkout-summary-row" id="checkout-voucher-code-row"
                                style="<?php echo e(!empty($quote['voucher_code']) ? '' : 'display:none;'); ?>">
                                <span>Mã voucher</span>
                                <strong id="checkout-voucher-code-label"><?php echo e($quote['voucher_code'] ?? ''); ?></strong>
                            </div>

                            <div class="checkout-summary-row">
                                <span>
                                    Phí vận chuyển
                                    <small id="checkout-shipping-provider" style="display:block;font-size:11px;color:#888;">
                                        <?php echo e($shippingProvider); ?>

                                    </small>
                                </span>
                                <strong id="checkout-shipping-fee"
                                    style="<?php echo e($shippingFee === 0 ? 'color:#16a34a;' : ''); ?>">
                                    <?php echo e($shippingFee === 0 ? 'Miễn phí' : $formatMoney($shippingFee)); ?>

                                </strong>
                            </div>
                            <p id="checkout-shipping-note"
                                style="font-size:12px;color:#6b7280;margin:-6px 0 14px;line-height:1.5;">
                                <?php if($shippingNote !== ''): ?>
                                    <?php echo e($shippingNote); ?>

                                <?php elseif($shippingFee === 0): ?>
                                    Đơn hàng đủ điều kiện miễn phí vận chuyển (từ <?php echo e($formatMoney($freeShippingThreshold)); ?>).
                                <?php else: ?>
                                    Miễn phí vận chuyển cho đơn từ <?php echo e($formatMoney($freeShippingThreshold)); ?> (còn thiếu <?php echo e($formatMoney(max(0, $freeShippingThreshold - $subtotal))); ?>).
                                <?php endif; ?>
                            </p>

                            <div class="checkout-summary-row checkout-total">
                                <span>Tổng thanh toán</span>
                                <strong id="checkout-total"><?php echo e($formatMoney($total)); ?></strong>
                            </div>

                            <div style="margin-top:10px;padding:10px 12px;border-radius:9px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:12px;">
                                ★ Hoàn tất đơn hàng này bạn sẽ tích lũy thêm
                                <strong id="checkout-estimated-points">+<?php echo e((int) ($estimatedPoints ?? floor($total / 10000))); ?></strong> điểm thưởng (1 điểm / 10.000₫).
                            </div>

                            <p style="font-size:12px;color:#888;margin-top:12px;line-height:1.6;">
                                Bằng việc đặt hàng, bạn xác nhận các thông tin
                                nhận hàng và thanh toán đã chính xác.
                            </p>

                            <button type="submit" class="checkout-submit"
                                <?php echo e(count($lines) === 0 || $paymentMethods->isEmpty() || $savedAddresses->isEmpty() ? 'disabled' : ''); ?>>
                                XÁC NHẬN ĐẶT HÀNG
                            </button>

                            <a href="<?php echo e(route('shop.cart')); ?>" class="checkout-back">
                                ← Quay lại giỏ hàng
                            </a>

                        </div>
                    </section>
                </div>

            </div>
            <input type="hidden" name="voucher_code"
                value="<?php echo e($quote['voucher_code'] ?? ''); ?>"
                id="checkout-voucher-code">
        </form>
    </div>

    
    <form id="apply-voucher-form" action="<?php echo e(route('shop.checkout.voucher.apply')); ?>" method="POST"
        style="display:none;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="voucher_code" id="apply-voucher-code">
    </form>
    <form id="remove-voucher-form" action="<?php echo e(route('shop.checkout.voucher.remove')); ?>" method="POST"
        style="display:none;">
        <?php echo csrf_field(); ?>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const walletHint = document.getElementById('checkout-wallet-hint');
            const paymentRadios = document.querySelectorAll('.checkout-payment-method');

            function updatePaymentHints() {
                const selected = document.querySelector('.checkout-payment-method:checked');
                if (walletHint) {
                    walletHint.style.display = selected && selected.dataset.wallet === '1' ? 'block' : 'none';
                }
            }

            paymentRadios.forEach(function(radio) {
                radio.addEventListener('change', updatePaymentHints);
            });
            updatePaymentHints();

            const checkoutForm = document.querySelector('form[action="<?php echo e(route('shop.checkout.store')); ?>"]');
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
            const wardSelect = document.getElementById('to_ward_id_v2');
            const previewShippingUrl = <?php echo json_encode(route('shop.checkout.shipping-fee', [], false)) ?>;
            const ghnLocationsUrl = <?php echo json_encode(route('shop.checkout.ghn-locations', [], false)) ?>;

            function setVoucherMessage(message, type = '') {
                const el = document.getElementById('checkout-voucher-message');
                if (!el) return;
                el.textContent = message;
                el.className = 'checkout-voucher-message' + (type ? ' ' + type : '');
            }

            function formatMoney(value) { return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + '₫'; }

            function updateSummary(data) {
                const setText = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = value; };
                setText('checkout-gross-total', formatMoney(data.gross_total));
                setText('checkout-promotion-discount', '-' + formatMoney(data.promotion_discount));
                setText('checkout-voucher-discount', '-' + formatMoney(data.voucher_discount));
                setText('checkout-voucher-code-label', data.voucher_code || '');
                setText('checkout-shipping-fee', Number(data.shipping_fee || 0) === 0 ? 'Miễn phí' : formatMoney(data.shipping_fee));
                setText('checkout-total', formatMoney(data.total));
                setText('checkout-shipping-provider', data.shipping_provider || 'GHN');
                setText('checkout-shipping-note', data.shipping_note || '');
                const row = (id, show) => { const el = document.getElementById(id); if (el) el.style.display = show ? '' : 'none'; };
                row('checkout-promotion-discount-row', Number(data.promotion_discount) > 0);
                row('checkout-voucher-discount-row', Number(data.voucher_discount) > 0);
                row('checkout-voucher-code-row', !!data.voucher_code);
                row('remove-voucher-button', !!data.voucher_code);
                const points = document.getElementById('checkout-estimated-points');
                if (points && typeof data.estimated_points !== 'undefined') points.textContent = '+' + data.estimated_points;
            }

            function shippingDestinationParams() {
                const street = document.getElementById('dia_chi_nguoi_nhan')?.value || '';
                const ward = document.getElementById('checkout_phuong_xa')?.value || '';
                const province = document.getElementById('checkout_tinh_thanh')?.value || '';
                return {
                    saved_address_id: addressSelector?.value || '',
                    to_province_id: document.getElementById('to_province_id')?.value || '',
                    to_ward_id_v2: document.getElementById('to_ward_id_v2')?.value || '',
                    to_address_v2: [street, ward, province].filter(Boolean).join(', ')
                };
            }

            async function previewShippingFee() {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.querySelector('input[name="_token"]')?.value || '';
                const params = new URLSearchParams({...shippingDestinationParams(), voucher_code: orderInput?.value || ''});
                try {
                    const response = await fetch(previewShippingUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token},
                        body: params
                    });
                    const data = await response.json();
                    if (response.ok && data.success) updateSummary(data);
                } catch (e) { /* giữ nguyên tổng tiền hiện tại */ }
            }

            const addressSelector = document.getElementById('saved_address_selector');
            function applySelectedAddress(option) {
                if (!option || !option.value) return;
                const set = (id, value) => {
                    const el = document.getElementById(id);
                    if (el) el.value = value || '';
                };
                const street = option.dataset.diaChiChiTiet || '';
                const ward = option.dataset.phuongXa || '';
                const province = option.dataset.tinhThanh || '';
                const fullAddress = [street, ward, province].filter(Boolean).join(', ');

                set('ten_nguoi_nhan', option.dataset.ten);
                set('sdt_nguoi_nhan', option.dataset.sdt);
                set('dia_chi_nguoi_nhan', street);
                set('dia_chi_chi_tiet', street);
                set('checkout_tinh_thanh', province);
                set('checkout_phuong_xa', ward);
                set('to_province_id', option.dataset.provinceId);
                set('to_ward_id_v2', option.dataset.wardIdV2);

                const recipient = document.getElementById('checkout-address-recipient');
                const phone = document.getElementById('checkout-address-phone');
                const address = document.getElementById('checkout-address-text');
                if (recipient) recipient.textContent = option.dataset.ten || '';
                if (phone) phone.textContent = option.dataset.sdt || '';
                if (address) address.textContent = fullAddress;
            }

            addressSelector?.addEventListener('change', () => {
                applySelectedAddress(addressSelector.selectedOptions[0]);
                previewShippingFee();
            });

            if (addressSelector?.selectedOptions[0]?.value) {
                applySelectedAddress(addressSelector.selectedOptions[0]);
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/storefront/checkout.blade.php ENDPATH**/ ?>