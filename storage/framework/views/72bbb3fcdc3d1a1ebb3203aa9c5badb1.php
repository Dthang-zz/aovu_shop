<?php $__env->startSection('title', 'Đơn hàng'); ?>
<?php $__env->startSection('page-heading', 'Quản lý đơn hàng'); ?>
<?php $__env->startSection('page-subheading', 'Theo dõi thông tin khách hàng, thanh toán và tiến độ xử lý đơn.'); ?>
<?php $__env->startSection('breadcrumb', 'Đơn hàng'); ?>

<?php $__env->startSection('content'); ?>
<div class="row">
    <div class="col-lg-3 col-sm-6">
        <div class="small-box bg-white"><div class="inner"><p class="text-muted mb-1">Tổng đơn hàng</p><h3><?php echo e(number_format($counts->total ?? 0)); ?></h3></div><div class="icon text-primary"><i class="fas fa-shopping-bag"></i></div></div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box bg-white"><div class="inner"><p class="text-muted mb-1">Chờ xác nhận</p><h3><?php echo e(number_format($counts->pending ?? 0)); ?></h3></div><div class="icon text-warning"><i class="fas fa-clock"></i></div></div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box bg-white"><div class="inner"><p class="text-muted mb-1">Đang xử lý</p><h3><?php echo e(number_format($counts->processing ?? 0)); ?></h3></div><div class="icon text-primary"><i class="fas fa-cog"></i></div></div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box bg-white"><div class="inner"><p class="text-muted mb-1">Đang giao</p><h3><?php echo e(number_format($counts->shipping ?? 0)); ?></h3></div><div class="icon text-info"><i class="fas fa-shipping-fast"></i></div></div>
    </div>
</div>

<?php if(session('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle mr-1"></i><?php echo e(session('success')); ?>

        <button type="button" class="close" data-dismiss="alert" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header py-3">
        <div class="row align-items-center">
            <div class="col-md-4"><h3 class="card-title"><i class="fas fa-shopping-bag text-primary mr-2"></i>Danh sách đơn hàng</h3></div>
            <div class="col-md-8 mt-3 mt-md-0">
                <form method="GET" action="<?php echo e(route('admin.orders.index')); ?>" class="d-flex flex-wrap justify-content-md-end">
                    <div class="input-group input-group-sm mr-2 mb-1" style="max-width: 230px">
                        <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="form-control" placeholder="Mã đơn, khách hàng..." aria-label="Tìm đơn hàng">
                        <div class="input-group-append"><button class="btn btn-default" type="submit" aria-label="Tìm"><i class="fas fa-search"></i></button></div>
                    </div>
                    <select name="status" class="form-control form-control-sm mr-2 mb-1" style="max-width: 160px" aria-label="Lọc trạng thái đơn" onchange="this.form.requestSubmit()">
                        <option value="">Tất cả trạng thái</option>
                        <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($status); ?>" <?php if((string) request('status') === (string) $status): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <select name="payment_status" class="form-control form-control-sm mr-2 mb-1" style="max-width: 170px" aria-label="Lọc thanh toán" onchange="this.form.requestSubmit()">
                        <option value="">Mọi thanh toán</option>
                        <option value="0" <?php if(request('payment_status') === '0'): echo 'selected'; endif; ?>>Chưa thanh toán</option>
                        <option value="1" <?php if(request('payment_status') === '1'): echo 'selected'; endif; ?>>Đã thanh toán</option>
                    </select>
                    <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-default btn-sm mb-1" title="Xóa bộ lọc"><i class="fas fa-undo"></i></a>
                </form>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th class="pl-3">Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th class="text-right pr-3">Thao tác</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="pl-3"><a href="<?php echo e(route('admin.orders.show', $order->id)); ?>" class="font-weight-bold"><?php echo e($order->ma_don_hang); ?></a><div class="small text-muted">#<?php echo e($order->id); ?></div></td>
                            <td><div class="font-weight-bold text-dark"><?php echo e($order->ten_nguoi_nhan ?: ($order->account_name ?: 'Khách hàng')); ?></div><small class="text-muted"><?php echo e($order->sdt_nguoi_nhan ?: $order->email_nguoi_nhan ?: ''); ?></small></td>
                            <td><?php echo e($order->ngay_dat ? \Illuminate\Support\Carbon::parse($order->ngay_dat)->format('d/m/Y H:i') : '—'); ?></td>
                            <td class="font-weight-bold"><?php echo e(number_format((float) $order->tong_tien, 0, ',', '.')); ?> ₫</td>
                            <td><?php echo e(\App\Models\Order::paymentStatusLabel($order->trang_thai_thanh_toan === null ? null : (int) $order->trang_thai_thanh_toan)); ?></td>
                            <td><span class="badge badge-<?php echo e($statusBadges[$order->trang_thai] ?? 'secondary'); ?> px-2 py-1"><?php echo e($statuses[$order->trang_thai] ?? 'Không xác định'); ?></span></td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="<?php echo e(route('admin.orders.show', $order->id)); ?>" class="btn btn-default btn-sm text-primary"><i class="far fa-eye"></i> Xem</a>
                                <?php if(\App\Models\Order::allowedNextStatuses((int) $order->trang_thai) !== []): ?>
                                    <a href="<?php echo e(route('admin.orders.edit', $order->id)); ?>" class="btn btn-default btn-sm text-warning"><i class="fas fa-edit"></i> Sửa</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center py-5"><i class="fas fa-inbox fa-2x text-muted mb-2"></i><div class="text-muted">Không tìm thấy đơn hàng phù hợp.</div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <span class="text-muted small">Hiển thị <?php echo e($orders->firstItem() ?? 0); ?>–<?php echo e($orders->lastItem() ?? 0); ?> trên <?php echo e($orders->total()); ?> đơn hàng</span>
        <?php echo e($orders->links()); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>