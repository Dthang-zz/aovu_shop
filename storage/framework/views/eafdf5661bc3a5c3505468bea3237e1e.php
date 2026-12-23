<?php $__env->startSection('title', 'Ví AOVU của tôi'); ?>
<?php $__env->startSection('eyebrow', 'TÀI KHOẢN / VÍ ĐIỆN TỬ'); ?>
<?php $__env->startSection('page_heading', 'Ví tiền AOVU'); ?>
<?php $__env->startSection('page_subtitle', 'Nạp tiền nhanh qua VietQR, thanh toán đơn hàng tức thì và nhận hoàn tiền tự động vào ví.'); ?>

<?php $__env->startSection('content'); ?>
    <section class="aovu-container" style="padding: 24px var(--gutter) 72px; max-width: 1180px; margin: 0 auto;">
        <?php if(session('success')): ?>
            <div style="margin-bottom:18px;padding:14px 18px;border-radius:12px;background:#ecfdf3;border:1px solid #abefc6;color:#067647;font-size:14px;font-weight:600;">
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div style="margin-bottom:18px;padding:14px 18px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:14px;">
                <ul style="margin:0;padding-left:18px;">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin-bottom:28px;">
            <div style="padding:24px;border-radius:18px;background:linear-gradient(135deg,#1150ef,#1d4ed8);color:#fff;box-shadow:0 16px 36px rgba(17,80,239,.2);">
                <div style="font-size:12px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">Số dư khả dụng</div>
                <div style="font-size:34px;font-weight:700;margin:10px 0 6px;"><?php echo e(number_format((int) $wallet->balance, 0, ',', '.')); ?>₫</div>
                <div style="font-size:12px;opacity:.88;">
                    <?php if($wallet->is_locked): ?>
                        Trạng thái: Đang tạm khóa
                    <?php elseif($wallet->hasPin()): ?>
                        Bảo mật: Đã bật mã PIN 6 số
                    <?php else: ?>
                        Bảo mật: Chưa cài mã PIN (khuyến nghị bật)
                    <?php endif; ?>
                </div>
            </div>

            <div style="padding:22px;border-radius:18px;background:#fff;border:1px solid #e6ebf4;">
                <div style="font-size:12px;color:#64748b;font-weight:600;">Tổng tiền đã nạp</div>
                <div style="font-size:24px;font-weight:700;color:#0f766e;margin-top:8px;">+<?php echo e(number_format((int) $stats['total_topup'], 0, ',', '.')); ?>₫</div>
                <div style="font-size:12px;color:#64748b;margin-top:8px;">Tiền hoàn vào ví: <strong>+<?php echo e(number_format((int) $stats['total_refund'], 0, ',', '.')); ?>₫</strong></div>
            </div>

            <div style="padding:22px;border-radius:18px;background:#fff;border:1px solid #e6ebf4;">
                <div style="font-size:12px;color:#64748b;font-weight:600;">Tổng thanh toán qua ví</div>
                <div style="font-size:24px;font-weight:700;color:#1e293b;margin-top:8px;">-<?php echo e(number_format((int) $stats['total_spent'], 0, ',', '.')); ?>₫</div>
                <div style="font-size:12px;color:#64748b;margin-top:8px;">Dùng trực tiếp tại bước <a href="<?php echo e(route('shop.checkout')); ?>" style="color:#1150ef;text-decoration:underline;">Thanh toán</a></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:22px;margin-bottom:32px;align-items:start;">
            
            <div style="padding:24px;border-radius:18px;background:#fff;border:1px solid #e6ebf4;">
                <h2 style="margin:0 0 6px;font-size:19px;color:#0f172a;">Nạp tiền vào Ví AOVU</h2>
                <p style="margin:0 0 16px;font-size:13px;color:#64748b;">Chọn số tiền cần nạp. Bạn sẽ được chuyển sang trang QR SePay và ví chỉ tăng số dư sau khi ngân hàng xác nhận.</p>

                <form method="POST" action="<?php echo e(route('wallet.topup')); ?>">
                    <?php echo csrf_field(); ?>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                        <?php $__currentLoopData = [100000, 200000, 500000, 1000000, 2000000]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $preset): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button"
                                onclick="document.getElementById('wallet-topup-amount').value=<?php echo e($preset); ?>"
                                style="padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#f8fafc;color:#0f172a;font-size:13px;font-weight:600;">
                                <?php echo e(number_format($preset, 0, ',', '.')); ?>₫
                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <div style="margin-bottom:14px;">
                        <label for="wallet-topup-amount" style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Số tiền nạp (VNĐ)</label>
                        <input id="wallet-topup-amount" type="number" name="amount" min="10000" max="50000000" step="1000"
                            value="<?php echo e(old('amount', 500000)); ?>" required
                            style="width:100%;height:44px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;font-size:15px;">
                    </div>

                    <div style="margin-bottom:16px;padding:12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;color:#475569;line-height:1.6;">
                        <strong>Nạp tiền tự động qua SePay</strong><br>Hệ thống tạo mã chuyển khoản riêng cho mỗi lần nạp. Vui lòng chuyển đúng số tiền và nội dung hiển thị trên trang QR để ví được cộng tự động.
                    </div>

                    <input type="hidden" name="channel" value="sepay">
                    <button type="submit"
                        style="width:100%;height:46px;border:0;border-radius:12px;background:#1150ef;color:#fff;font-size:14px;font-weight:700;">
                        Tạo mã QR nạp Ví AOVU
                    </button>
                </form>
            </div>

            
            <div style="padding:24px;border-radius:18px;background:#fff;border:1px solid #e6ebf4;">
                <h2 style="margin:0 0 6px;font-size:19px;color:#0f172a;">Mã PIN bảo mật Ví</h2>
                <p style="margin:0 0 16px;font-size:13px;color:#64748b;">
                    <?php echo e($wallet->hasPin() ? 'Ví của bạn đang được bảo vệ bằng mã PIN 6 số khi thanh toán.' : 'Thiết lập mã PIN 6 số để xác nhận mỗi khi thanh toán đơn hàng bằng Ví AOVU.'); ?>

                </p>

                <form method="POST" action="<?php echo e(route('wallet.pin')); ?>">
                    <?php echo csrf_field(); ?>
                    <?php if($wallet->hasPin()): ?>
                        <div style="margin-bottom:12px;">
                            <label for="current_pin" style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Mã PIN hiện tại</label>
                            <input id="current_pin" type="password" name="current_pin" inputmode="numeric" maxlength="6" required
                                style="width:100%;height:42px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;">
                        </div>
                    <?php endif; ?>

                    <div style="margin-bottom:12px;">
                        <label for="pin" style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Mã PIN mới (6 chữ số)</label>
                        <input id="pin" type="password" name="pin" inputmode="numeric" maxlength="6" required
                            style="width:100%;height:42px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;">
                    </div>

                    <div style="margin-bottom:16px;">
                        <label for="pin_confirmation" style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px;">Nhập lại mã PIN mới</label>
                        <input id="pin_confirmation" type="password" name="pin_confirmation" inputmode="numeric" maxlength="6" required
                            style="width:100%;height:42px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;">
                    </div>

                    <button type="submit"
                        style="width:100%;height:44px;border:1px solid #1150ef;border-radius:12px;background:#fff;color:#1150ef;font-size:14px;font-weight:700;">
                        <?php echo e($wallet->hasPin() ? 'Đổi mã PIN' : 'Thiết lập mã PIN'); ?>

                    </button>
                </form>
            </div>
        </div>

        <?php if(($pendingTopups ?? collect())->isNotEmpty()): ?>
            <div style="padding:18px 22px;border-radius:16px;background:#fffaf0;border:1px solid #fed7aa;margin-bottom:22px;">
                <strong style="color:#9a3412;display:block;margin-bottom:10px;">Các yêu cầu nạp ví đang chờ thanh toán</strong>
                <?php $__currentLoopData = $pendingTopups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pending): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:8px 0;border-top:1px solid #ffedd5;flex-wrap:wrap;">
                        <span><?php echo e(number_format((int)$pending->amount,0,',','.')); ?>₫ · <code><?php echo e($pending->reference_code); ?></code></span>
                        <a href="<?php echo e(route('sepay.payment', ['reference' => $pending->reference_code])); ?>" style="color:#164de0;font-weight:700;">Tiếp tục thanh toán →</a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        
        <div style="padding:24px;border-radius:18px;background:#fff;border:1px solid #e6ebf4;">
            <h2 style="margin:0 0 16px;font-size:19px;color:#0f172a;">Lịch sử giao dịch Ví</h2>

            <?php if($transactions->isEmpty()): ?>
                <p style="margin:0;color:#64748b;font-size:14px;">Bạn chưa có giao dịch nào trong Ví AOVU.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:14px;">
                        <thead>
                            <tr style="border-bottom:1px solid #e2e8f0;color:#64748b;text-align:left;font-size:12px;text-transform:uppercase;">
                                <th style="padding:10px 12px;">Thời gian</th>
                                <th style="padding:10px 12px;">Mã GD</th>
                                <th style="padding:10px 12px;">Loại</th>
                                <th style="padding:10px 12px;">Nội dung</th>
                                <th style="padding:10px 12px;text-align:right;">Số tiền</th>
                                <th style="padding:10px 12px;text-align:right;">Số dư tại thời điểm giao dịch</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:12px;white-space:nowrap;color:#475569;"><?php echo e($tx->created_at?->format('d/m/Y H:i')); ?></td>
                                    <td style="padding:12px;font-family:monospace;font-size:12px;color:#334155;"><?php echo e($tx->reference_code); ?></td>
                                    <td style="padding:12px;">
                                        <span style="display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;<?php echo e($tx->isCredit() ? 'background:#ecfdf3;color:#067647;' : 'background:#eff6ff;color:#1d4ed8;'); ?>">
                                            <?php echo e($tx->typeLabel()); ?>

                                        </span>
                                    </td>
                                    <td style="padding:12px;color:#0f172a;"><?php echo e($tx->description); ?></td>
                                    <td style="padding:12px;text-align:right;font-weight:700;white-space:nowrap;color:<?php echo e($tx->isCredit() ? '#067647' : '#b91c1c'); ?>;">
                                        <?php echo e($tx->isCredit() ? '+' : '-'); ?><?php echo e(number_format((int) $tx->amount, 0, ',', '.')); ?>₫
                                    </td>
                                    <td style="padding:12px;text-align:right;white-space:nowrap;color:#334155;">
                                        <?php echo e(number_format((int) $tx->balance_after, 0, ',', '.')); ?>₫
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>

                <?php if($transactions->hasPages()): ?>
                    <div style="margin-top:16px;">
                        <?php echo e($transactions->links()); ?>

                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/client/wallet.blade.php ENDPATH**/ ?>