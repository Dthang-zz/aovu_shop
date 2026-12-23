<?php $__env->startSection('title', 'Tài khoản của tôi'); ?>
<?php $__env->startSection('eyebrow', 'AOVU / TÀI KHOẢN'); ?>
<?php $__env->startSection('page_heading', 'Không gian của bạn'); ?>
<?php $__env->startSection('page_subtitle', 'Quản lý thông tin cá nhân, theo dõi đơn hàng và lưu lại những lựa chọn phù hợp với phong cách của bạn.'); ?>

<?php $__env->startPush('styles'); ?>
<style>
.account-page{max-width:1440px;margin:0 auto;padding:8px var(--gutter) 90px}
.account-welcome{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:28px;padding:24px 28px;border-radius:20px;background:linear-gradient(110deg,#102f83,#1d5af0 65%,#85aaff);color:#fff}
.account-person{display:flex;align-items:center;gap:16px;min-width:0}
.account-avatar{width:72px;height:72px;flex:0 0 72px;overflow:hidden;border:2px solid #ffffff80;border-radius:50%;background:#ffffff25;display:grid;place-items:center;font:500 28px 'Playfair Display',serif}
.account-avatar img{width:100%;height:100%;object-fit:cover}
.account-person h2{margin:0;font:500 24px 'Playfair Display',serif}
.account-person p{margin:6px 0 0;color:#ffffffc9;font-size:12px}
.account-role{display:inline-flex;margin-top:9px;padding:5px 9px;border:1px solid #ffffff55;border-radius:99px;font-size:10px;letter-spacing:.08em}
.account-shortcuts{display:flex;flex-wrap:wrap;gap:8px}
.account-shortcuts a,.account-shortcuts button{display:inline-flex;align-items:center;justify-content:center;min-height:39px;padding:0 14px;border:1px solid #ffffff70;border-radius:999px;background:#ffffff16;color:#fff;font-size:11px}
.account-shortcuts a:hover,.account-shortcuts button:hover{background:#fff;color:#1648cb}
.account-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:26px}
.account-stat{padding:19px;border:1px solid #e8edf5;border-radius:15px;background:#fff}
.account-stat span{display:block;color:#7d8798;font-size:11px}
.account-stat strong{display:block;margin-top:8px;color:#172033;font:500 30px 'Playfair Display',serif}
.account-layout{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr);gap:22px;align-items:start}
.account-panel{padding:25px;border:1px solid #e8edf5;border-radius:18px;background:#fff;box-shadow:0 10px 30px #1d35590a}
.account-panel+.account-panel{margin-top:20px}
.account-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;margin-bottom:20px}
.account-panel-head h3{margin:0;color:#172033;font:500 23px 'Playfair Display',serif}
.account-panel-head p{margin:6px 0 0;color:#8490a1;font-size:11px}
.account-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
.account-field{margin-bottom:15px}
.account-field.full{grid-column:1/-1}
.account-field label{display:block;margin-bottom:7px;color:#354054;font-size:11px;font-weight:700}
.account-field input,.account-field select{width:100%;height:43px;padding:0 12px;border:1px solid #dfe5ef;border-radius:9px;background:#fff;color:#253047;font:12px Archivo,sans-serif;outline:none}
.account-field input:focus,.account-field select:focus{border-color:#2459ed;box-shadow:0 0 0 3px #2459ed16}
.account-field input[type=file]{height:auto;padding:10px}
.account-help{margin:6px 0 0;color:#929baa;font-size:10px}
.account-primary{display:inline-flex;align-items:center;justify-content:center;min-height:43px;padding:0 20px;border:0;border-radius:999px;background:#1552ed;color:#fff;font-size:11px;font-weight:700}
.account-primary:hover{background:#0d40c7}
.account-alert{margin-bottom:18px;padding:12px 15px;border-radius:10px;background:#eaf8f0;color:#187747;font-size:12px}
.account-alert.error{background:#fff0f1;color:#b42332}
.account-orders{width:100%;border-collapse:collapse}
.account-orders th{text-align:left;padding:11px 9px;border-bottom:1px solid #e9edf4;color:#8992a2;font-size:10px;font-weight:600}
.account-orders td{padding:14px 9px;border-bottom:1px solid #f0f2f6;color:#354054;font-size:11px;vertical-align:middle}
.account-orders tr:last-child td{border-bottom:0}
.account-order-code{font-weight:700;color:#1a4ed5}
.account-status{display:inline-flex;padding:5px 8px;border-radius:99px;background:#f0f3f8;color:#586477;font-size:9px;white-space:nowrap}
.account-status.s0{background:#fff5dc;color:#986b00}.account-status.s1,.account-status.s2{background:#eaf2ff;color:#2456bd}.account-status.s3{background:#e8f7ef;color:#187747}.account-status.s4{background:#fff0f1;color:#b42332}
.account-empty{padding:28px;text-align:center;border:1px dashed #dfe5ef;border-radius:12px;color:#8791a1;font-size:12px}
.account-empty a{display:inline-block;margin-top:12px;color:#1552ed;font-weight:700}
.account-logout{display:inline}
.account-logout button{border:0;cursor:pointer}
@media(max-width:900px){.account-layout{grid-template-columns:1fr}.account-stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.account-welcome{align-items:flex-start;flex-direction:column;padding:20px}.account-person h2{font-size:21px}.account-panel{padding:19px}.account-form-grid{grid-template-columns:1fr}.account-field.full{grid-column:auto}.account-orders-wrap{overflow-x:auto}.account-orders{min-width:560px}}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $isAdmin = $account->isAdmin();
    $initials = collect(preg_split('/\s+/', trim($account->ho_ten ?? 'AOVU')))->filter()->take(2)->map(fn($part) => mb_substr($part,0,1))->implode('');
    $statusLabels = [0=>'Chờ xác nhận',1=>'Đã xác nhận',2=>'Đang giao hàng',3=>'Hoàn thành',4=>'Đã hủy'];
?>
<div class="account-page">
    <?php if(session('success')): ?><div class="account-alert"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="account-alert error">Có thông tin chưa hợp lệ. Vui lòng kiểm tra lại các trường được đánh dấu.</div><?php endif; ?>

    <section class="account-welcome">
        <div class="account-person">
            <div class="account-avatar">
                <?php if($account->avatarUrl()): ?><img src="<?php echo e($account->avatarUrl()); ?>" alt="Ảnh đại diện"><?php else: ?><?php echo e(mb_strtoupper($initials ?: 'A')); ?><?php endif; ?>
            </div>
            <div>
                <h2>Xin chào, <?php echo e($account->ho_ten ?: 'thành viên AOVU'); ?></h2>
                <p><?php echo e($account->email); ?> · Thành viên từ <?php echo e(optional($account->ngay_tao)->format('d/m/Y') ?? 'AOVU Shop'); ?></p>
                <span class="account-role"><?php echo e($isAdmin ? 'QUẢN TRỊ VIÊN' : 'KHÁCH HÀNG AOVU'); ?></span>
            </div>
        </div>
        <div class="account-shortcuts">
            <?php if($isAdmin): ?><a href="<?php echo e(route('admin.dashboard')); ?>">Vào trang quản trị</a><?php endif; ?>
            <?php if(Route::has('account.orders.index')): ?><a href="<?php echo e(route('account.orders.index')); ?>">Đơn hàng của tôi</a><?php endif; ?>
            <?php if(Route::has('account.addresses.index')): ?><a href="<?php echo e(route('account.addresses.index')); ?>">Sổ địa chỉ</a><?php endif; ?>
            <?php if(Route::has('wishlist.index')): ?><a href="<?php echo e(route('wishlist.index')); ?>">Yêu thích</a><?php endif; ?>
            <?php if(Route::has('loyalty.index')): ?><a href="<?php echo e(route('loyalty.index')); ?>">Tích điểm đổi quà</a><?php endif; ?>
            <a href="<?php echo e(route('shop.products.index')); ?>">Tiếp tục mua sắm</a>
            <form class="account-logout" method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button type="submit">Đăng xuất</button></form>
        </div>
    </section>

    <section class="account-stats">
        <div class="account-stat"><span>Tổng đơn hàng</span><strong><?php echo e($orderStats['total']); ?></strong></div>
        <div class="account-stat"><span>Chờ xác nhận</span><strong><?php echo e($orderStats['pending']); ?></strong></div>
        <div class="account-stat"><span>Đang xử lý / giao</span><strong><?php echo e($orderStats['shipping']); ?></strong></div>
        <div class="account-stat"><span>Đã hoàn thành</span><strong><?php echo e($orderStats['completed']); ?></strong></div>
    </section>

    <div class="account-layout">
        <div>
            <section class="account-panel">
                <div class="account-panel-head"><div><h3>Thông tin cá nhân</h3><p>Cập nhật thông tin để AOVU hỗ trợ bạn tốt hơn khi mua sắm.</p></div></div>
                <form method="POST" action="<?php echo e(route('account.profile.update')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                    <div class="account-form-grid">
                        <div class="account-field full"><label for="anh_dai_dien">Ảnh đại diện</label><input id="anh_dai_dien" name="anh_dai_dien" type="file" accept="image/jpeg,image/png,image/webp"><?php $__errorArgs = ['anh_dai_dien'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="account-help" style="color:#b42332"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><p class="account-help">JPG, PNG hoặc WEBP · tối đa 2MB</p></div>
                        <div class="account-field"><label for="ho_ten">Họ và tên *</label><input id="ho_ten" name="ho_ten" value="<?php echo e(old('ho_ten',$account->ho_ten)); ?>" required maxlength="50"><?php $__errorArgs = ['ho_ten'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="account-help" style="color:#b42332"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div class="account-field"><label for="email">Email *</label><input id="email" name="email" type="email" value="<?php echo e(old('email',$account->email)); ?>" required><?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="account-help" style="color:#b42332"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div class="account-field"><label for="so_dien_thoai">Số điện thoại</label><input id="so_dien_thoai" name="so_dien_thoai" type="tel" value="<?php echo e(old('so_dien_thoai',$account->so_dien_thoai)); ?>" maxlength="15"></div>
                        <div class="account-field"><label for="ngay_sinh">Ngày sinh</label><input id="ngay_sinh" name="ngay_sinh" type="date" value="<?php echo e(old('ngay_sinh',optional($account->ngay_sinh)->format('Y-m-d'))); ?>" max="<?php echo e(now()->subDay()->format('Y-m-d')); ?>"></div>
                        <div class="account-field"><label for="gioi_tinh">Giới tính</label><select id="gioi_tinh" name="gioi_tinh"><option value="">Chưa chọn</option><option value="1" <?php if((string)old('gioi_tinh',$account->gioi_tinh)==='1'): echo 'selected'; endif; ?>>Nam</option><option value="2" <?php if((string)old('gioi_tinh',$account->gioi_tinh)==='2'): echo 'selected'; endif; ?>>Nữ</option><option value="0" <?php if((string)old('gioi_tinh',$account->gioi_tinh)==='0'): echo 'selected'; endif; ?>>Khác</option></select></div>
                        <div class="account-field"><label for="size_thuong_mac">Kích cỡ thường mặc</label><select id="size_thuong_mac" name="size_thuong_mac"><option value="">Chưa chọn</option><?php $__currentLoopData = ['XS','S','M','L','XL','XXL','XXXL']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($size); ?>" <?php if(old('size_thuong_mac',$account->size_thuong_mac)===$size): echo 'selected'; endif; ?>><?php echo e($size); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                        <div class="account-field"><label for="phong_cach">Phong cách yêu thích</label><input id="phong_cach" name="phong_cach" value="<?php echo e(old('phong_cach',$account->phong_cach)); ?>" placeholder="Tối giản, năng động, streetwear..."></div>
                        <div class="account-field"><label for="chieu_cao">Chiều cao (cm)</label><input id="chieu_cao" name="chieu_cao" type="number" min="80" max="250" value="<?php echo e(old('chieu_cao',$account->chieu_cao)); ?>"></div>
                        <div class="account-field"><label for="can_nang">Cân nặng (kg)</label><input id="can_nang" name="can_nang" type="number" min="20" max="300" value="<?php echo e(old('can_nang',$account->can_nang)); ?>"></div>
                    </div>
                    <button class="account-primary" type="submit">Lưu thông tin</button>
                </form>
            </section>

            <section class="account-panel">
                <div class="account-panel-head"><div><h3>Đổi mật khẩu</h3><p>Sử dụng mật khẩu mạnh và không chia sẻ với người khác.</p></div></div>
                <form method="POST" action="<?php echo e(route('account.password.update')); ?>">
                    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                    <div class="account-form-grid">
                        <div class="account-field full"><label for="password_current">Mật khẩu hiện tại</label><input id="password_current" name="password_current" type="password" autocomplete="current-password" required><?php $__errorArgs = ['password_current'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="account-help" style="color:#b42332"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div class="account-field"><label for="password">Mật khẩu mới</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                        <div class="account-field"><label for="password_confirmation">Xác nhận mật khẩu mới</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="account-help" style="color:#b42332;margin-bottom:12px"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button class="account-primary" type="submit">Cập nhật mật khẩu</button>
                </form>
            </section>
        </div>

        <aside>
            <section class="account-panel">
                <div class="account-panel-head"><div><h3>Đơn hàng gần đây</h3><p>Theo dõi trạng thái các đơn mua tại AOVU.</p></div></div>
                <?php if($orders->isEmpty()): ?>
                    <div class="account-empty">Bạn chưa có đơn hàng nào.<br><a href="<?php echo e(route('shop.products.index')); ?>">Khám phá sản phẩm</a></div>
                <?php else: ?>
                    <div class="account-orders-wrap"><table class="account-orders"><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody>
                    <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr><td class="account-order-code"><?php echo e($order->ma_don_hang); ?></td><td><?php echo e($order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y') : '—'); ?></td><td><?php echo e(number_format((float)$order->tong_tien,0,',','.')); ?>₫</td><td><span class="account-status s<?php echo e($order->trang_thai); ?>"><?php echo e($statusLabels[$order->trang_thai] ?? 'Đang cập nhật'); ?></span></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody></table></div>
                <?php endif; ?>
            </section>
            <?php if($isAdmin): ?>
                <section class="account-panel">
                    <div class="account-panel-head"><div><h3>Khu vực quản trị</h3><p>Tài khoản của bạn có quyền quản trị hệ thống.</p></div></div>
                    <a class="account-primary" href="<?php echo e(route('admin.dashboard')); ?>">Mở trang Admin</a>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/auth/profile.blade.php ENDPATH**/ ?>