<?php $__env->startSection('title', 'Chi tiết đơn hàng'); ?>
<?php $__env->startSection('page-heading', 'Chi tiết đơn hàng'); ?>
<?php $__env->startSection('page-subheading', 'Xem thông tin giao nhận, sản phẩm và tiến độ xử lý.'); ?>
<?php $__env->startSection('breadcrumb'); ?>
    <a href="<?php echo e(route('admin.orders.index')); ?>">Đơn hàng</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php if(session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle mr-1"></i><?php echo e(session('success')); ?>

        <button type="button" class="close" data-dismiss="alert" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-file-invoice text-primary mr-2"></i><?php echo e($order->ma_don_hang); ?></h3>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <a href="<?php echo e(route('admin.orders.print', $order->id)); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-print mr-1"></i>In hóa đơn
                    </a>
                    <span class="badge badge-<?php echo e($order->status_badge); ?> px-2 py-1"><?php echo e($order->status_label); ?></span>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Người nhận</div><div class="font-weight-bold"><?php echo e($order->ten_nguoi_nhan ?: ($order->account_name ?: 'Khách hàng')); ?></div><div class="text-muted small"><?php echo e($order->sdt_nguoi_nhan ?: '—'); ?> · <?php echo e($order->email_nguoi_nhan ?: '—'); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Ngày đặt hàng</div><div class="font-weight-bold"><?php echo e($order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—'); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Địa chỉ giao hàng</div><div class="font-weight-bold"><?php echo e($order->dia_chi_nguoi_nhan ?: 'Chưa có địa chỉ'); ?></div></div>
                    <div class="col-sm-6 mb-3"><div class="text-muted small">Thanh toán</div><div class="font-weight-bold"><?php echo e($order->payment_status_label); ?></div><div class="text-muted small"><?php echo e($order->payment_method_name ?: 'Chưa chọn phương thức'); ?></div></div>
                    <?php if($order->ghi_chu): ?>
                        <div class="col-12 mb-3"><div class="text-muted small">Ghi chú của khách</div><div><?php echo e($order->ghi_chu); ?></div></div>
                    <?php endif; ?>
                </div>

                <h6 class="font-weight-bold border-top pt-3">Sản phẩm trong đơn</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Sản phẩm</th><th class="text-right">Đơn giá</th><th class="text-center">Số lượng</th><th class="text-right">Thành tiền</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td>
                                        <?php echo e($item->ten_san_pham ?: 'Sản phẩm'); ?>

                                        <?php if($item->ten_khuyen_mai): ?>
                                            <div class="small text-danger"><?php echo e($item->ten_khuyen_mai); ?> (<?php echo e(number_format((float) $item->phan_tram_giam, 2)); ?>%)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">
                                        <?php if(isset($item->gia_goc) && $item->gia_goc > $item->don_gia): ?>
                                            <div class="text-muted small"><s><?php echo e(number_format((float) $item->gia_goc, 0, ',', '.')); ?> ₫</s></div>
                                        <?php endif; ?>
                                        <?php echo e(number_format((float) $item->don_gia, 0, ',', '.')); ?> ₫
                                    </td>
                                    <td class="text-center"><?php echo e($item->so_luong ?? 0); ?></td>
                                    <td class="text-right"><?php echo e(number_format((float) ($item->thanh_tien ?? ((float) $item->don_gia * (int) $item->so_luong)), 0, ',', '.')); ?> ₫</td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="4" class="text-center text-muted">Đơn hàng chưa có thông tin sản phẩm.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="row justify-content-end">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Tiền hàng</span><span><?php echo e(number_format((float) $order->tien_hang, 0, ',', '.')); ?> ₫</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Phí vận chuyển</span><span><?php echo e(number_format((float) $order->phi_van_chuyen, 0, ',', '.')); ?> ₫</span></div>
                        <?php if($promotionDiscountsAvailable): ?>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted">Giảm từ chương trình</span><span>-<?php echo e(number_format((float) $order->tien_giam_khuyen_mai, 0, ',', '.')); ?> ₫</span></div>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted">Giảm từ voucher</span><span>-<?php echo e(number_format((float) $order->tien_giam_voucher, 0, ',', '.')); ?> ₫</span></div>
                        <?php else: ?>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted">Giảm giá</span><span>-<?php echo e(number_format((float) $order->tien_giam, 0, ',', '.')); ?> ₫</span></div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between border-top pt-2 mt-1 font-weight-bold"><span>Tổng thanh toán</span><span class="text-primary"><?php echo e(number_format((float) $order->tong_tien, 0, ',', '.')); ?> ₫</span></div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white"><a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i>Quay lại danh sách</a></div>
        </div>

        <?php echo $__env->make('admin.orders.partials.history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-tasks text-primary mr-2"></i>Trạng thái đơn hàng</h3></div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Trạng thái</span>
                    <span class="badge badge-<?php echo e($order->status_badge); ?> px-2 py-1"><?php echo e($order->status_label); ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Thanh toán</span>
                    <span class="font-weight-bold"><?php echo e($order->payment_status_label); ?></span>
                </div>
            </div>
            <div class="card-footer bg-white">
                <?php if($canEditStatus): ?>
                    <a href="<?php echo e(route('admin.orders.edit', $order->id)); ?>" class="btn btn-primary btn-block"><i class="fas fa-edit mr-1"></i>Chỉnh sửa trạng thái</a>
                <?php else: ?>
                    <div class="text-muted small"><i class="fas fa-check-circle text-success mr-1"></i>Đơn hàng đã kết thúc, không thể cập nhật thêm.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/admin/orders/show.blade.php ENDPATH**/ ?>