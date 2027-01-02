@extends('layouts.client')
@section('title', 'Đặt lại mật khẩu')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Đặt lại mật khẩu')
@section('page_subtitle', 'Nhập mật khẩu mới cho tài khoản của bạn.')

@section('content')
    <div style="max-width:480px;margin:0 auto 70px;background:#fff;border:1px solid #e6ebf4;border-radius:16px;padding:28px;">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div style="margin-bottom:14px;">
                <label for="email" style="display:block;font-size:13px;font-weight:700;margin-bottom:6px;">Địa chỉ email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                    style="width:100%;border:1px solid #d7dfec;border-radius:10px;padding:11px 14px;font-size:14px;">
                @error('email')
                    <p style="color:#dc2626;font-size:12px;margin:6px 0 0;">{{ $message }}</p>
                @enderror
            </div>

            <div style="margin-bottom:14px;">
                <label for="password" style="display:block;font-size:13px;font-weight:700;margin-bottom:6px;">Mật khẩu mới</label>
                <input id="password" type="password" name="password" required minlength="8"
                    style="width:100%;border:1px solid #d7dfec;border-radius:10px;padding:11px 14px;font-size:14px;">
                @error('password')
                    <p style="color:#dc2626;font-size:12px;margin:6px 0 0;">{{ $message }}</p>
                @enderror
            </div>

            <div style="margin-bottom:18px;">
                <label for="password_confirmation" style="display:block;font-size:13px;font-weight:700;margin-bottom:6px;">Xác nhận mật khẩu mới</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                    style="width:100%;border:1px solid #d7dfec;border-radius:10px;padding:11px 14px;font-size:14px;">
            </div>

            <button type="submit" style="width:100%;padding:12px;border:0;border-radius:999px;background:#1150ef;color:#fff;font-weight:700;font-size:13px;">
                CẬP NHẬT MẬT KHẨU
            </button>
        </form>
    </div>
@endsection
