<?php if($history->isNotEmpty()): ?>
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-history text-primary mr-2"></i>Lịch sử trạng thái</h3></div>
        <div class="card-body">
            <?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="border-bottom pb-3 mb-3">
                    <span class="badge badge-<?php echo e($statusBadges[$entry->trang_thai] ?? 'secondary'); ?>"><?php echo e($statuses[$entry->trang_thai] ?? 'Không xác định'); ?></span>
                    <span class="text-muted small ml-2"><?php echo e($entry->ngay_cap_nhat ? \Illuminate\Support\Carbon::parse($entry->ngay_cap_nhat)->format('d/m/Y H:i') : '—'); ?></span>
                    <?php if($entry->ghi_chu): ?><div class="mt-1"><?php echo e($entry->ghi_chu); ?></div><?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/admin/orders/partials/history.blade.php ENDPATH**/ ?>