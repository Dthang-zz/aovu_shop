<?php $__env->startSection('title', 'Đăng nhập'); ?>
<?php $__env->startSection('eyebrow', 'AOVU / TÀI KHOẢN'); ?>
<?php $__env->startSection('page_heading', 'Chào mừng bạn trở lại'); ?>
<?php $__env->startSection('page_subtitle', 'Đăng nhập để tiếp tục khám phá phong cách và quản lý đơn hàng của bạn tại AOVU.'); ?>

<?php $__env->startPush('styles'); ?>
    <style>
        .auth-wrap {
            max-width: 1120px;
            margin: 0 auto;
            padding: 18px var(--gutter) 90px
        }

        .auth-card {
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            overflow: hidden;
            border: 1px solid #e8ecf3;
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(18, 39, 88, .08)
        }

        .auth-aside {
            position: relative;
            display: flex;
            min-height: 560px;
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
            padding: clamp(28px, 5vw, 62px)
        }

        .auth-form-area h2 {
            margin: 0 0 8px;
            color: #172033;
            font: 500 28px 'Playfair Display', serif
        }

        .auth-intro {
            margin: 0 0 28px;
            color: #7a8495;
            font-size: 13px;
            line-height: 1.7
        }

        .auth-field {
            margin: 0 0 18px
        }

        .auth-field label {
            display: block;
            margin: 0 0 8px;
            color: #273247;
            font-size: 12px;
            font-weight: 700
        }

        .auth-input-wrap {
            position: relative
        }

        .auth-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid #dfe5ef;
            border-radius: 11px;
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

        .auth-input-wrap .auth-input {
            padding-right: 48px
        }

        .auth-eye {
            position: absolute;
            top: 0;
            right: 0;
            width: 46px;
            height: 48px;
            border: 0;
            background: transparent;
            color: #7b8493
        }

        .auth-error {
            margin: 7px 0 0;
            color: #c53d4c;
            font-size: 11px
        }

        .auth-alert {
            margin: 0 0 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #effaf3;
            color: #247443;
            font-size: 12px
        }

        .auth-alert.error {
            background: #fff1f2;
            color: #b42332
        }

        .auth-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 2px 0 22px;
            color: #667185;
            font-size: 11px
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
            margin: 22px 0 0;
            text-align: center;
            color: #778194;
            font-size: 12px
        }

        .auth-switch a {
            color: #1552ed;
            font-weight: 700
        }

        .auth-link {
            color: #1552ed;
            font-weight: 600
        }

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0;
            color: #a0a8b5;
            font-size: 10px
        }

        .auth-divider:before,
        .auth-divider:after {
            content: "";
            height: 1px;
            flex: 1;
            background: #edf0f5
        }

        @media(max-width:760px) {
            .auth-card {
                grid-template-columns: 1fr
            }

            .auth-aside {
                min-height: 230px;
                padding: 26px
            }

            .auth-aside h2 {
                margin: 18px 0;
                font-size: 42px
            }

            .auth-aside p {
                margin-bottom: 0
            }

            .auth-form-area {
                padding: 28px 22px
            }
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <div class="auth-wrap">
        <div class="auth-card">
            <aside class="auth-aside">
                <small>AOVU — PHONG CÁCH CỦA BẠN</small>
                <div>
                    <h2>Mỗi ngày là một cách thể hiện chính mình.</h2>
                    <p>Đăng nhập để lưu lại lựa chọn yêu thích, theo dõi đơn hàng và trải nghiệm mua sắm thuận tiện hơn.</p>
                </div>
                <small>THỜI TRANG · PHONG CÁCH · CÁ TÍNH</small>
            </aside>
            <div class="auth-form-area">
                <h2>Đăng nhập tài khoản</h2>
                <p class="auth-intro">Nhập email và mật khẩu đã đăng ký với AOVU Shop.</p>

                <?php if(session('success')): ?>
                    <div class="auth-alert"><?php echo e(session('success')); ?></div>
                <?php endif; ?>
                <?php if(session('status')): ?>
                    <div class="auth-alert"><?php echo e(session('status')); ?></div>
                <?php endif; ?>
                <?php if($errors->any()): ?>
                    <div class="auth-alert error">Thông tin đăng nhập chưa chính xác. Vui lòng kiểm tra lại.</div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('login.store')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="auth-field">
                        <label for="email">Địa chỉ email</label>
                        <input class="auth-input <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="email" name="email"
                            type="email" value="<?php echo e(old('email')); ?>" placeholder="vidu@email.com" autocomplete="username"
                            required autofocus>
                        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="auth-error"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="auth-field">
                        <label for="password">Mật khẩu</label>
                        <div class="auth-input-wrap">
                            <input class="auth-input <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="password" name="password"
                                type="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                            <button class="auth-eye" type="button" data-toggle-password="password"
                                aria-label="Hiện mật khẩu">◎</button>
                        </div>
                        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="auth-error"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="auth-options">
                        <span>Phiên đăng nhập được bảo vệ an toàn.</span>
                        <a class="auth-link" href="<?php echo e(route('register')); ?>">Tạo tài khoản</a>
                    </div>
                    <button class="auth-submit" type="submit">ĐĂNG NHẬP</button>
                </form>
                <p class="auth-switch">Bạn chưa có tài khoản? <a href="<?php echo e(route('register')); ?>">Đăng ký ngay</a></p>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-label', input.type === 'password' ? 'Hiện mật khẩu' : 'Ẩn mật khẩu')
        }));
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/auth/login.blade.php ENDPATH**/ ?>