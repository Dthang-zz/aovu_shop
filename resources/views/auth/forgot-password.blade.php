@extends('layouts.client')
@section('title', 'Quên mật khẩu')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Quên mật khẩu')
@section('page_subtitle', 'Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.')

@section('content')
    <div style="max-width:480px;margin:0 auto 70px;background:#fff;border:1px solid #e6ebf4;border-radius:16px;padding:28px;">
        @if (session('status'))
            <div style="padding:12px 14px;border-radius:10px;background:#ecfdf3;color:#067647;font-size:13px;margin-bottom:16px;">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div style="margin-bottom:16px;">
                <label for="email" style="display:block;font-size:13px;font-weight:700;margin-bottom:6px;">Địa chỉ email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="vidu@email.com"
                    style="width:100%;border:1px solid #d7dfec;border-radius:10px;padding:11px 14px;font-size:14px;">
                @error('email')
                    <p style="color:#dc2626;font-size:12px;margin:6px 0 0;">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" style="width:100%;padding:12px;border:0;border-radius:999px;background:#1150ef;color:#fff;font-weight:700;font-size:13px;">
                GỬI LIÊN KẾT ĐẶT LẠI MẬT KHẨU
            </button>
        </form>

        <p style="margin:18px 0 0;text-align:center;font-size:13px;color:#64748b;">
            <a href="{{ route('login') }}" style="color:#1150ef;font-weight:600;">Quay lại đăng nhập</a>
        </p>
    </div>
@endsection
