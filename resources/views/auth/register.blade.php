@extends('layouts.client')

@section('title', 'Đăng ký tài khoản')
@section('eyebrow', 'AOVU / THÀNH VIÊN')
@section('page_heading', 'Bắt đầu phong cách riêng')
@section('page_subtitle', 'Tạo tài khoản AOVU để mua sắm thuận tiện, lưu thông tin nhận hàng và theo dõi đơn hàng của
    bạn.')

    @push('styles')
        <style>
            .auth-wrap {
                max-width: 1120px;
                margin: 0 auto;
                padding: 18px var(--gutter) 90px
            }

            .auth-card {
                display: grid;
                grid-template-columns: .82fr 1.18fr;
                overflow: hidden;
                border: 1px solid #e8ecf3;
                border-radius: 24px;
                background: #fff;
                box-shadow: 0 24px 70px rgba(18, 39, 88, .08)
            }

            .auth-aside {
                position: relative;
                display: flex;
                min-height: 650px;
                flex-direction: column;
                justify-content: space-between;
                padding: 42px;
                background: linear-gradient(145deg, #0e43d2, #3979f6 58%, #b6ccff);
                color: #fff;
                overflow: hidden
            }

            .auth-aside:after {
                content: "";
                position: absolute;
                width: 390px;
                height: 390px;
                right: -150px;
                bottom: -170px;
                border: 1px solid #ffffff55;
                border-radius: 50%;
                box-shadow: 0 0 0 35px #ffffff12, 0 0 0 75px #ffffff0c
            }

            .auth-aside small {
                font-size: 10px;
                letter-spacing: .2em
            }

            .auth-aside h2 {
                position: relative;
                z-index: 1;
                max-width: 390px;
                margin: 30px 0;
                font: 400 clamp(38px, 5vw, 64px)/1.02 'Playfair Display', serif
            }

            .auth-aside p {
                position: relative;
                z-index: 1;
                max-width: 310px;
                color: #ffffffd9;
                font-size: 13px;
                line-height: 1.8
            }

            .auth-form-area {
                padding: clamp(28px, 5vw, 58px)
            }

            .auth-form-area h2 {
                margin: 0 0 8px;
                color: #172033;
                font: 500 28px 'Playfair Display', serif
            }

            .auth-intro {
                margin: 0 0 25px;
                color: #7a8495;
                font-size: 13px;
                line-height: 1.7
            }

            .auth-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0 14px
            }

            .auth-field {
                margin: 0 0 16px
            }

            .auth-field.full {
                grid-column: 1/-1
            }

            .auth-field label {
                display: block;
                margin: 0 0 8px;
                color: #273247;
                font-size: 12px;
                font-weight: 700
            }

            .auth-input {
                width: 100%;
                height: 46px;
                padding: 0 13px;
                border: 1px solid #dfe5ef;
                border-radius: 10px;
                background: #fff;
                color: #202a3b;
                font-size: 13px;
                outline: none;
                transition: border .2s, box-shadow .2s
            }

            .auth-input:focus {
                border-color: #2459ed;
                box-shadow: 0 0 0 3px #2459ed18
            }

            .auth-input.is-invalid {
                border-color: #d94b58
            }

            .auth-field select.auth-input {
                appearance: auto
            }

            .auth-error {
                margin: 6px 0 0;
                color: #c53d4c;
                font-size: 11px
            }

            .auth-terms {
                display: flex;
                align-items: flex-start;
                gap: 9px;
                margin: 4px 0 20px;
                color: #687386;
                font-size: 11px;
                line-height: 1.6
            }

            .auth-terms input {
                width: 15px;
                height: 15px;
                margin: 1px 0 0;
                accent-color: #1552ed
            }

            .auth-terms a,
            .auth-switch a {
                color: #1552ed;
                font-weight: 700
            }

            .auth-submit {
                width: 100%;
                height: 49px;
                border: 0;
                border-radius: 999px;
                background: #1552ed;
                color: #fff;
                font-size: 12px;
                font-weight: 700;
                letter-spacing: .04em;
                transition: transform .2s, background .2s
            }

            .auth-submit:hover {
                transform: translateY(-2px);
                background: #0d40c7
            }

            .auth-switch {
                margin: 20px 0 0;
                text-align: center;
                color: #778194;
                font-size: 12px
            }

            .auth-alert {
                margin: 0 0 17px;
                padding: 12px 14px;
                border-radius: 10px;
                background: #fff1f2;
                color: #b42332;
                font-size: 12px
            }

            @media(max-width:760px) {
                .auth-card {
                    grid-template-columns: 1fr
                }

                .auth-aside {
                    min-height: 220px;
                    padding: 25px
                }

                .auth-aside h2 {
                    margin: 17px 0;
                    font-size: 40px
                }

                .auth-aside p {
                    margin-bottom: 0
                }

                .auth-form-area {
                    padding: 27px 20px
                }
            }

            @media(max-width:460px) {
                .auth-grid {
                    grid-template-columns: 1fr
                }

                .auth-field.full {
                    grid-column: auto
                }
            }
        </style>
    @endpush

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <aside class="auth-aside">
                <small>AOVU — PHONG CÁCH CỦA BẠN</small>
                <div>
                    <h2>Chọn điều bạn mặc. Thể hiện điều bạn là.</h2>
                    <p>Tham gia cộng đồng AOVU và khám phá những thiết kế dành cho phong cách riêng của bạn.</p>
                </div>
                <small>THÀNH VIÊN AOVU SHOP</small>
            </aside>
            <div class="auth-form-area">
                <h2>Tạo tài khoản mới</h2>
                <p class="auth-intro">Điền thông tin bên dưới để đăng ký. Tài khoản mới mặc định là khách hàng và không thể
                    tự cấp quyền quản trị.</p>

                @if ($errors->any())
                    <div class="auth-alert">Vui lòng kiểm tra lại các thông tin được đánh dấu bên dưới.</div>
                @endif

                <form method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <div class="auth-grid">
                        <div class="auth-field full">
                            <label for="ho_ten">Họ và tên <span aria-hidden="true">*</span></label>
                            <input class="auth-input @error('ho_ten') is-invalid @enderror" id="ho_ten" name="ho_ten"
                                type="text" value="{{ old('ho_ten') }}" maxlength="50" placeholder="Nguyễn Văn A"
                                autocomplete="name" required>
                            @error('ho_ten')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="email">Địa chỉ email <span aria-hidden="true">*</span></label>
                            <input class="auth-input @error('email') is-invalid @enderror" id="email" name="email"
                                type="email" value="{{ old('email') }}" maxlength="255" placeholder="vidu@email.com"
                                autocomplete="email" required>
                            @error('email')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="so_dien_thoai">Số điện thoại</label>
                            <input class="auth-input @error('so_dien_thoai') is-invalid @enderror" id="so_dien_thoai"
                                name="so_dien_thoai" type="tel" value="{{ old('so_dien_thoai') }}" maxlength="15"
                                placeholder="09xxxxxxxx" autocomplete="tel">
                            @error('so_dien_thoai')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="ngay_sinh">Ngày sinh</label>
                            <input class="auth-input @error('ngay_sinh') is-invalid @enderror" id="ngay_sinh"
                                name="ngay_sinh" type="date" value="{{ old('ngay_sinh') }}"
                                max="{{ now()->subDay()->format('Y-m-d') }}" autocomplete="bday">
                            @error('ngay_sinh')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="gioi_tinh">Giới tính</label>
                            <select class="auth-input @error('gioi_tinh') is-invalid @enderror" id="gioi_tinh"
                                name="gioi_tinh">
                                <option value="">Không muốn tiết lộ</option>
                                <option value="1" @selected(old('gioi_tinh') === '1')>Nam</option>
                                <option value="2" @selected(old('gioi_tinh') === '2')>Nữ</option>
                                <option value="0" @selected(old('gioi_tinh') === '0')>Khác</option>
                            </select>
                            @error('gioi_tinh')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="password">Mật khẩu <span aria-hidden="true">*</span></label>
                            <input class="auth-input @error('password') is-invalid @enderror" id="password" name="password"
                                type="password" minlength="8" placeholder="Ít nhất 8 ký tự" autocomplete="new-password"
                                required>
                            @error('password')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="auth-field">
                            <label for="password_confirmation">Xác nhận mật khẩu <span aria-hidden="true">*</span></label>
                            <input class="auth-input" id="password_confirmation" name="password_confirmation"
                                type="password" minlength="8" placeholder="Nhập lại mật khẩu" autocomplete="new-password"
                                required>
                        </div>
                    </div>
                    <label class="auth-terms">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
                        <span>Tôi xác nhận thông tin đã cung cấp là chính xác và đồng ý với các điều khoản, chính sách của
                            AOVU Shop.</span>
                    </label>
                    @error('terms')
                        <p class="auth-error" style="margin:-12px 0 15px">{{ $message }}</p>
                    @enderror
                    <button class="auth-submit" type="submit">TẠO TÀI KHOẢN</button>
                </form>
                <p class="auth-switch">Bạn đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
            </div>
        </div>
    </div>
@endsection
