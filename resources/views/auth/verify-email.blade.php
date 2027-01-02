@extends('layouts.client')
@section('title', 'Xác thực email')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Xác thực địa chỉ email')
@section('page_subtitle', 'Vui lòng kiểm tra hộp thư và nhấn vào liên kết xác thực chúng tôi đã gửi.')

@section('content')
    <div style="max-width:520px;margin:0 auto 70px;background:#fff;border:1px solid #e6ebf4;border-radius:16px;padding:28px;text-align:center;">
        @if (session('status'))
            <div style="padding:12px 14px;border-radius:10px;background:#ecfdf3;color:#067647;font-size:13px;margin-bottom:16px;">
                {{ session('status') }}
            </div>
        @endif

        <p style="font-size:14px;color:#475569;line-height:1.6;margin:0 0 20px;">
            Nếu bạn chưa nhận được email xác thực, hãy nhấn nút bên dưới để chúng tôi gửi lại.
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" style="padding:12px 26px;border:0;border-radius:999px;background:#1150ef;color:#fff;font-weight:700;font-size:13px;">
                GỬI LẠI EMAIL XÁC THỰC
            </button>
        </form>
    </div>
@endsection
