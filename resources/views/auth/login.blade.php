@extends('layouts.client')
@section('title', 'Đăng nhập')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Chào mừng trở lại')
@section('page_subtitle', 'Đăng nhập để theo dõi đơn hàng, quản lý sổ địa chỉ và nhận ưu đãi dành riêng cho bạn.')

@push('styles')
    @include('partials.storefront-bootstrap')
    <style>
        .aovu-auth-wrap {
            padding: clamp(24px, 4vw, 48px) 16px 64px;
            display: flex;
            justify-content: center;
        }

        .aovu-auth-card {
            width: 100%;
            max-width: 460px;
            border: 1px solid #e6ebf5;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 20px 50px rgba(17, 24, 39, 0.06);
            padding: clamp(24px, 4vw, 38px);
            animation: aovuAuthIn .55s cubic-bezier(.2, .7, .2, 1) both;
        }

        @keyframes aovuAuthIn {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .aovu-auth-card .form-control {
            height: 44px;
            border-radius: 10px;
            border-color: #dce3f0;
            padding: 0 14px;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .aovu-auth-card .form-control:focus {
            border-color: #1150ef;
            box-shadow: 0 0 0 3px rgba(17, 80, 239, 0.12);
        }

        .aovu-auth-btn {
            height: 46px;
            border-radius: 999px;
            background: #1150ef;
            border-color: #1150ef;
            font-weight: 600;
            letter-spacing: .02em;
            transition: transform .2s ease, background-color .2s ease, box-shadow .2s ease;
        }

        .aovu-auth-btn:hover {
            background: #0c3ec2;
            border-color: #0c3ec2;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(17, 80, 239, 0.24);
        }

        .aovu-auth-footer {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #eef2f8;
            text-align: center;
            font-size: 14px;
            color: #64748b;
        }

        .aovu-auth-footer a {
            color: #1150ef;
            font-weight: 600;
        }

        .aovu-auth-footer a:hover {
            text-decoration: underline;
        }
    </style>
@endpush

@section('content')
    <div class="aovu-auth-wrap">
        <div class="aovu-auth-card">
            <div class="mb-4">
                <h2 class="h4 font-weight-bold mb-1">Đăng nhập tài khoản</h2>
                <p class="text-muted small mb-0">Nhập email và mật khẩu đã đăng ký tại AOVU Shop.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning" role="alert">
                    {{ session('warning') }}
                </div>
            @endif
            @if (session('status'))
                <div class="alert alert-info" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 pl-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label for="email" class="small font-weight-bold">Email <span class="text-danger">*</span></label>
                    <input id="email" type="email" name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        required autofocus autocomplete="email">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group mb-4">
                    <label for="password" class="small font-weight-bold">Mật khẩu <span class="text-danger">*</span></label>
                    <input id="password" type="password" name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Nhập mật khẩu"
                        required autocomplete="current-password">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-block aovu-auth-btn">
                    Đăng nhập
                </button>
            </form>

            <div class="aovu-auth-footer">
                Chưa có tài khoản?
                <a href="{{ route('register') }}">Đăng ký ngay</a>
            </div>
        </div>
    </div>
@endsection
