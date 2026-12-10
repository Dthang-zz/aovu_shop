@extends('layouts.client')
@section('title', 'Đăng ký')
@section('eyebrow', 'AOVU / TÀI KHOẢN')
@section('page_heading', 'Tạo tài khoản mới')
@section('page_subtitle', 'Trở thành thành viên AOVU Shop để mua sắm nhanh chóng và lưu giữ địa chỉ giao hàng.')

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
            max-width: 580px;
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
                <h2 class="h4 font-weight-bold mb-1">Đăng ký tài khoản</h2>
                <p class="text-muted small mb-0">Điền thông tin cá nhân để bắt đầu trải nghiệm mua sắm tại AOVU.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success" role="alert">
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

            <form method="POST" action="{{ route('register.store') }}" novalidate>
                @csrf

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="ho_ten" class="small font-weight-bold">Họ và tên <span class="text-danger">*</span></label>
                        <input id="ho_ten" type="text" name="ho_ten"
                            class="form-control @error('ho_ten') is-invalid @enderror"
                            value="{{ old('ho_ten') }}"
                            maxlength="50" placeholder="Nguyễn Văn A" required autofocus>
                        @error('ho_ten')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="email" class="small font-weight-bold">Email <span class="text-danger">*</span></label>
                        <input id="email" type="email" name="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            maxlength="255" placeholder="you@example.com" required autocomplete="email">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="so_dien_thoai" class="small font-weight-bold">Số điện thoại</label>
                        <input id="so_dien_thoai" type="tel" name="so_dien_thoai"
                            class="form-control @error('so_dien_thoai') is-invalid @enderror"
                            value="{{ old('so_dien_thoai') }}"
                            maxlength="15" placeholder="09xxxxxxxx">
                        @error('so_dien_thoai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-4">
                        <label for="ngay_sinh" class="small font-weight-bold">Ngày sinh</label>
                        <input id="ngay_sinh" type="date" name="ngay_sinh"
                            class="form-control @error('ngay_sinh') is-invalid @enderror"
                            value="{{ old('ngay_sinh') }}"
                            max="{{ now()->subDay()->format('Y-m-d') }}">
                        @error('ngay_sinh')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-4">
                        <label for="gioi_tinh" class="small font-weight-bold">Giới tính</label>
                        <select id="gioi_tinh" name="gioi_tinh"
                            class="form-control @error('gioi_tinh') is-invalid @enderror">
                            <option value="">-- Chọn --</option>
                            <option value="1" @selected((string) old('gioi_tinh') === '1')>Nam</option>
                            <option value="0" @selected((string) old('gioi_tinh') === '0')>Nữ</option>
                            <option value="2" @selected((string) old('gioi_tinh') === '2')>Khác</option>
                        </select>
                        @error('gioi_tinh')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="password" class="small font-weight-bold">Mật khẩu <span class="text-danger">*</span></label>
                        <input id="password" type="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            minlength="8" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="password_confirmation" class="small font-weight-bold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                        <input id="password_confirmation" type="password" name="password_confirmation"
                            class="form-control @error('password_confirmation') is-invalid @enderror"
                            minlength="8" placeholder="Nhập lại mật khẩu" required autocomplete="new-password">
                        @error('password_confirmation')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group mb-4">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input @error('terms') is-invalid @enderror"
                            id="terms" name="terms" value="1" @checked(old('terms')) required>
                        <label class="custom-control-label small text-muted" for="terms">
                            Tôi đồng ý với điều khoản sử dụng và chính sách bảo mật của AOVU Shop.
                        </label>
                        @error('terms')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block aovu-auth-btn">
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="aovu-auth-footer">
                Đã có tài khoản?
                <a href="{{ route('login') }}">Đăng nhập</a>
            </div>
        </div>
    </div>
@endsection
