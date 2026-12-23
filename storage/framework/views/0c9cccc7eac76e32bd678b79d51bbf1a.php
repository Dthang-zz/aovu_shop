<?php $__env->startSection('title', 'Chỉnh sửa đơn hàng'); ?>
<?php $__env->startSection('page-heading', 'Chỉnh sửa trạng thái đơn hàng'); ?>
<?php $__env->startSection('page-subheading', 'Cập nhật tiến độ xử lý và ghi chú cho đơn hàng.'); ?>
<?php $__env->startSection('breadcrumb'); ?>
    <a href="<?php echo e(route('admin.orders.index')); ?>">Đơn hàng</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-file-invoice text-primary mr-2"></i><?php echo e($order->ma_don_hang); ?></h3>
                <span class="badge badge-<?php echo e($order->status_badge); ?> px-2 py-1"><?php echo e($order->status_label); ?></span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Người nhận</div><div class="font-weight-bold"><?php echo e($order->ten_nguoi_nhan ?: ($order->account_name ?: 'Khách hàng')); ?></div><div class="text-muted small"><?php echo e($order->sdt_nguoi_nhan ?: '—'); ?> · <?php echo e($order->email_nguoi_nhan ?: '—'); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Ngày đặt hàng</div><div class="font-weight-bold"><?php echo e($order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—'); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Thanh toán</div><div class="font-weight-bold"><?php echo e($order->payment_status_label); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Tổng thanh toán</div><div class="font-weight-bold text-primary"><?php echo e(number_format((float) $order->tong_tien, 0, ',', '.')); ?> đ</div></div>
                </div>
            </div>
            <div class="card-footer bg-white"><a href="<?php echo e(route('admin.orders.show', $order->id)); ?>" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i>Quay lại chi tiết</a></div>
        </div>

        <?php echo $__env->make('admin.orders.partials.history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-tasks text-primary mr-2"></i>Cập nhật trạng thái</h3></div>
            <?php if($errors->any()): ?>
                <div class="card-body pb-0"><div class="alert alert-danger" role="alert"><ul class="mb-0 pl-3"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div></div>
            <?php endif; ?>
            <?php if($allowedStatuses): ?>
                <form method="POST" action="<?php echo e(route('admin.orders.update', $order->id)); ?>" onsubmit="const sel = document.getElementById('trang_thai'); if (sel && sel.value === '<?php echo e(\App\Models\Order::STATUS_CANCELLED); ?>') { return confirm('Xác nhận hủy đơn hàng này? Tồn kho sẽ được hoàn lại.'); } if (sel && sel.value === '<?php echo e(\App\Models\Order::STATUS_COMPLETED); ?>') { return confirm('Xác nhận đơn hàng đã giao thành công?'); } return true;">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="trang_thai">Trạng thái tiếp theo</label>
                            <select name="trang_thai" id="trang_thai" class="form-control <?php $__errorArgs = ['trang_thai'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                <?php $__currentLoopData = $allowedStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($status); ?>" <?php if((string) old('trang_thai') === (string) $status): echo 'selected'; endif; ?>>
                                        <?php echo e($status === \App\Models\Order::STATUS_COMPLETED ? 'Giao thành công (Hoàn thành)' : $statuses[$status]); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php $__errorArgs = ['trang_thai'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <small class="form-text text-muted">Chuyển sang <strong>Giao thành công (Hoàn thành)</strong> sẽ ghi nhận đã thanh toán &amp; cộng điểm thưởng; <strong>Đã hủy</strong> sẽ hoàn lại tồn kho (và hoàn tiền vào ví nếu đã thanh toán).</small>
                        </div>
                        <div class="form-group mb-0">
                            <label for="ghi_chu">Ghi chú xử lý</label>
                            <textarea name="ghi_chu" id="ghi_chu" rows="3" maxlength="255" class="form-control <?php $__errorArgs = ['ghi_chu'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Ghi chú tùy chọn..."><?php echo e(old('ghi_chu')); ?></textarea>
                            <?php $__errorArgs = ['ghi_chu'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white"><button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save mr-1"></i>Lưu trạng thái</button></div>
                </form>
            <?php else: ?>
                <div class="card-body"><div class="alert alert-light border mb-0"><i class="fas fa-check-circle text-success mr-1"></i>Đơn hàng đã kết thúc, không thể cập nhật thêm.</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/admin/orders/edit.blade.php ENDPATH**/ ?>