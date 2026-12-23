@extends('layouts.client')

@section('title', 'Chuyển khoản đơn hàng')
@section('eyebrow', 'AOVU / THANH TOÁN QR')
@section('page_heading', 'Hướng dẫn chuyển khoản')
@section('page_subtitle', 'Quét mã VietQR hoặc chuyển khoản theo thông tin bên dưới để hoàn tất đơn hàng.')

@section('content')
    @php
        $transfer = $confirmation['bank_transfer'];
        $formatMoney = fn ($amount) => number_format((int) $amount, 0, ',', '.') . '₫';
    @endphp

    <div style="max-width:980px;margin:8px auto 80px;padding:0 20px">
        <section style="background:#fff;border:1px solid #e6ebf3;border-radius:18px;padding:28px">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:28px;align-items:center">
                <div style="text-align:center">
                    <img src="{{ $transfer['qr_url'] }}" alt="Mã QR chuyển khoản cho đơn hàng {{ $confirmation['order_code'] }}"
                        style="width:min(100%,320px);border:1px solid #eef2f7;border-radius:12px;background:#fff">
                    <div style="font-size:12px;color:#64748b;margin-top:10px">Mở ứng dụng ngân hàng và quét mã QR này</div>
                </div>

                <div>
                    <h2 style="font-size:19px;font-weight:700;margin:0 0 14px;color:#172033">Thông tin chuyển khoản</h2>
                    <div style="border:1px solid #e6ebf3;border-radius:12px;overflow:hidden;font-size:14px">
                        <div style="display:flex;justify-content:space-between;padding:12px 15px;border-bottom:1px solid #eef2f7">
                            <span style="color:#64748b">Mã đơn hàng</span>
                            <strong>{{ $confirmation['order_code'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:12px 15px;border-bottom:1px solid #eef2f7">
                            <span style="color:#64748b">Ngân hàng</span>
                            <strong>{{ $transfer['bank_name'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:12px 15px;border-bottom:1px solid #eef2f7">
                            <span style="color:#64748b">Số tài khoản</span>
                            <strong>{{ $transfer['account_number'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:12px 15px;border-bottom:1px solid #eef2f7">
                            <span style="color:#64748b">Chủ tài khoản</span>
                            <strong>{{ $transfer['account_name'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:12px 15px;border-bottom:1px solid #eef2f7">
                            <span style="color:#64748b">Nội dung chuyển khoản</span>
                            <div style="display:flex;align-items:center;gap:8px">
                                <strong style="color:#1954ed">{{ $transfer['transfer_content'] }}</strong>
                                <button type="button" data-copy="{{ $transfer['transfer_content'] }}" style="border:1px solid #d5dde9;background:#fff;border-radius:8px;padding:4px 10px;font-size:12px;cursor:pointer">Sao chép</button>
                            </div>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:12px 15px;background:#f8fafc">
                            <span style="color:#64748b">Số tiền cần chuyển</span>
                            <strong style="color:#d92d20;font-size:19px">{{ $formatMoney($transfer['amount']) }}</strong>
                        </div>
                    </div>

                    <div style="margin-top:16px;padding:13px 15px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:13px;line-height:1.6">
                        Vui lòng giữ nguyên nội dung chuyển khoản <strong>{{ $transfer['transfer_content'] }}</strong> để AOVU Shop xác nhận nhanh chóng.
                    </div>

                    <style>
                        .bank-action-link{padding:11px 20px;border-radius:999px;font-size:13px;font-weight:700;display:inline-block}
                        .bank-action-primary{background:#1954ed;color:#fff}
                        .bank-action-secondary{border:1px solid #d5dde9;color:#1e293b}
                    </style>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
                        @auth
                            <a href="{{ route('account.orders.index') }}" class="bank-action-link bank-action-primary">Đơn hàng của tôi</a>
                        @endauth
                        <a href="{{ route('shop.products.index') }}" class="bank-action-link bank-action-secondary">Về cửa hàng</a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-copy]');
            if (!button) return;
            const value = button.getAttribute('data-copy');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(value).then(() => {
                    const oldText = button.textContent;
                    button.textContent = 'Đã sao chép';
                    setTimeout(() => { button.textContent = oldText; }, 1400);
                });
            }
        });
    </script>
@endsection
