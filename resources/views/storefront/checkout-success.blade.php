@extends('layouts.client')

@section('title', 'Đặt hàng thành công')
@section('eyebrow', 'AOVU / HOÀN TẤT')
@section('page_heading', 'Đặt hàng thành công')
@section('page_subtitle', 'Cảm ơn bạn đã mua sắm tại AOVU Shop. Đơn hàng của bạn đang được chuẩn bị.')

@section('content')
    <div style="max-width:640px;margin:12px auto 80px;padding:0 20px">
        <div style="background:#fff;border:1px solid #e6ebf3;border-radius:18px;padding:38px 28px;text-align:center">
            <div style="width:60px;height:60px;border-radius:50%;background:#dcfce7;color:#15803d;font-size:28px;display:grid;place-items:center;margin:0 auto 16px">✓</div>
            <h2 style="margin:0 0 10px;font:500 28px 'Playfair Display',serif;color:#172033">Đơn hàng đã được ghi nhận</h2>
            <p style="margin:0 0 8px;color:#475569;font-size:15px">
                Mã đơn hàng: <strong style="color:#1954ed">{{ $confirmation['order_code'] }}</strong>
            </p>
            <p style="margin:0 0 8px;font-size:18px;color:#172033">
                Tổng thanh toán: <strong style="color:#d92d20">{{ number_format((int) $confirmation['total'], 0, ',', '.') }}₫</strong>
            </p>
            @if (!empty($confirmation['payment_method']))
                <p style="margin:0 0 16px;font-size:13px;color:#64748b">
                    Phương thức: {{ $confirmation['payment_method'] }}
                    @if (!empty($confirmation['payment_status_label']))
                        <span style="display:inline-block;margin-left:6px;padding:2px 8px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:11px;font-weight:700">{{ $confirmation['payment_status_label'] }}</span>
                    @endif
                </p>
            @endif
            <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:22px">
                @auth
                    <a href="{{ route('account.orders.index') }}" style="padding:12px 22px;border-radius:999px;background:#1954ed;color:#fff;font-size:13px;font-weight:700">Xem lịch sử đơn hàng</a>
                @endauth
                <a href="{{ route('shop.products.index') }}" style="padding:12px 22px;border-radius:999px;border:1px solid #d5dde9;color:#1e293b;font-size:13px;font-weight:700">Tiếp tục mua sắm</a>
            </div>
        </div>
    </div>
@endsection
