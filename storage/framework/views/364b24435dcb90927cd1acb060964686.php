<?php $__env->startSection('title', $product->ten_san_pham); ?>
<?php $__env->startSection('eyebrow', 'AOVU / SẢN PHẨM'); ?>
<?php $__env->startSection('page_heading', $product->ten_san_pham); ?>
<?php $__env->startSection('page_subtitle', 'Chọn thuộc tính sản phẩm theo từng nhóm để tìm đúng mẫu bạn cần.'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $mainImage = $product->images->first()?->link_hinh_anh ?: $product->hinh_anh;
    $mainImageUrl = $mainImage ? (\Illuminate\Support\Str::startsWith($mainImage, ['http://', 'https://']) ? $mainImage : \Illuminate\Support\Facades\Storage::url($mainImage)) : null;
    $variantPayload = $variants->map(function ($variant) {
        return [
            'id' => (int) $variant->id,
            'attributes' => $variant->display_attributes ?? [],
            'price' => $variant->price ? (int) $variant->price : null,
            'stock' => (int) $variant->stock,
            'sku' => $variant->sku,
        ];
    })->values();
?>
<div class="product-detail-wrap">
    <div class="product-detail-grid">
        <div class="product-gallery-col">
            <div class="product-gallery">
                <?php if(!empty($galleryImages)): ?>
                    <img src="<?php echo e($galleryImages[0]); ?>" alt="<?php echo e($product->ten_san_pham); ?>" class="product-main-image" id="product-main-image">
                <?php elseif($mainImageUrl): ?>
                    <img src="<?php echo e($mainImageUrl); ?>" alt="<?php echo e($product->ten_san_pham); ?>" class="product-main-image" id="product-main-image">
                <?php else: ?>
                    <div class="product-image-empty">Chưa có hình ảnh sản phẩm</div>
                <?php endif; ?>
            </div>
            <?php if(!empty($galleryImages) && count($galleryImages) > 1): ?>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px" id="product-thumb-strip" role="list" aria-label="Thư viện ảnh sản phẩm">
                    <?php $__currentLoopData = $galleryImages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $imgUrl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button"
                            class="product-thumb-btn <?php echo e($idx === 0 ? 'is-active' : ''); ?>"
                            data-gallery-src="<?php echo e($imgUrl); ?>"
                            aria-label="Xem ảnh <?php echo e($idx + 1); ?>"
                            style="width:72px;height:72px;padding:0;border-radius:12px;overflow:hidden;border:2px solid <?php echo e($idx === 0 ? '#1954ed' : '#e2e8f0'); ?>;background:#f6f7fa;cursor:pointer">
                            <img src="<?php echo e($imgUrl); ?>" alt="<?php echo e($product->ten_san_pham); ?> - ảnh <?php echo e($idx + 1); ?>" style="width:100%;height:100%;object-fit:cover">
                        </button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="product-info">
            <div class="product-kicker"><?php echo e($product->category->ten_danh_muc ?? 'AOVU COLLECTION'); ?></div>
            <h1><?php echo e($product->ten_san_pham); ?></h1>
            <div class="product-meta"><span>Mã: <?php echo e($product->ma_san_pham); ?></span><span class="stars">★★★★★</span><span><?php echo e($reviewSummary->total ?? 0); ?> đánh giá</span></div>
            <div class="product-price" id="product-price"><?php echo e(number_format($quote['sale_price'], 0, ',', '.')); ?>₫</div>
            <?php if(($quote['discount_percent'] ?? 0) > 0): ?>
                <div class="product-old-price"><?php echo e(number_format($quote['original_price'], 0, ',', '.')); ?>₫ · Giảm <?php echo e(rtrim(rtrim(number_format($quote['discount_percent'], 1), '0'), '.')); ?>%</div>
            <?php endif; ?>
            <p class="product-stock" id="product-stock">Tình trạng: <strong><?php echo e($variants->isNotEmpty() ? 'Vui lòng chọn phân loại' : ((int)$product->so_luong_ton > 0 ? 'Còn hàng' : 'Hết hàng')); ?></strong></p>
            <?php if($product->mo_ta): ?><p class="product-description"><?php echo e($product->mo_ta); ?></p><?php endif; ?>

            <?php if($variants->isNotEmpty()): ?>
                <form method="POST" action="<?php echo e(route('shop.cart.items.store')); ?>" id="variant-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                    <input type="hidden" name="variant_id" id="selected-variant-id">
                    <div class="variant-panel">
                        <div class="variant-panel-heading"><strong>Chọn phân loại</strong><span id="variant-hint">Hãy chọn đầy đủ thuộc tính</span></div>
                        <?php $__currentLoopData = $variantAttributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attributeName => $values): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="variant-group" data-attribute="<?php echo e($attributeName); ?>">
                                <div class="variant-group-title"><?php echo e($attributeName); ?></div>
                                <div class="variant-options">
                                    <?php $__currentLoopData = $values; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <button type="button" class="variant-option" data-value="<?php echo e($value); ?>"><?php echo e($value); ?></button>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <div class="variant-selected" id="variant-selected">Bạn chưa chọn phân loại</div>
                    <div class="quantity-row"><label for="product-quantity">Số lượng</label><div class="quantity-control"><button type="button" id="quantity-minus">−</button><input type="number" name="quantity" id="product-quantity" value="1" min="1" max="100"><button type="button" id="quantity-plus">+</button></div><span id="stock-limit"></span></div>
                    <div class="product-actions"><button type="submit" class="btn-add" id="add-to-cart" disabled>Thêm vào giỏ hàng</button><a class="btn-back" href="<?php echo e(route('shop.products.index')); ?>">Tiếp tục mua sắm</a></div>
                    <?php $__errorArgs = ['variant_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="variant-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php $__errorArgs = ['quantity'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="variant-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </form>
            <?php else: ?>
                <form method="POST" action="<?php echo e(route('shop.cart.items.store')); ?>">
                    <?php echo csrf_field(); ?><input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                    <div class="quantity-row"><label for="product-quantity">Số lượng</label><div class="quantity-control"><button type="button" class="qty-minus">−</button><input type="number" name="quantity" id="product-quantity" value="1" min="1" max="<?php echo e(max(1, (int)$product->so_luong_ton)); ?>"><button type="button" class="qty-plus">+</button></div><span>Còn <?php echo e($product->so_luong_ton); ?> sản phẩm</span></div>
                    <div class="product-actions"><button type="submit" class="btn-add" <?php echo e((int)$product->so_luong_ton < 1 ? 'disabled' : ''); ?>>Thêm vào giỏ hàng</button><a class="btn-back" href="<?php echo e(route('shop.products.index')); ?>">Tiếp tục mua sắm</a></div>
                </form>
            <?php endif; ?>
            <?php
                $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
            ?>
            <form method="POST" action="<?php echo e(route('wishlist.toggle', $product)); ?>" style="margin-top:12px">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-back" style="width:100%;cursor:pointer;<?php echo e($isWishlisted ? 'background:#fff1f2;border-color:#fda4af;color:#e11d48' : 'background:#fff'); ?>">
                    <?php echo e($isWishlisted ? '♥ Đã lưu vào danh sách yêu thích (Nhấn để bỏ)' : '♡ Thêm vào danh sách yêu thích'); ?>

                </button>
            </form>
        </div>
    </div>
    <section class="product-extra"><h2>Thông tin sản phẩm</h2><div class="product-extra-grid"><div><span>Chất liệu</span><strong><?php echo e($product->chat_lieu ?: 'Đang cập nhật'); ?></strong></div><div><span>Mã sản phẩm</span><strong><?php echo e($product->ma_san_pham); ?></strong></div><div><span>Hướng dẫn sử dụng</span><strong><?php echo e($product->huong_dan_su_dung ?: 'Xem hướng dẫn trên nhãn sản phẩm'); ?></strong></div></div></section>
    <section class="product-extra" aria-labelledby="product-reviews-heading">
        <h2 id="product-reviews-heading">Đánh giá sản phẩm (<?php echo e((int) ($reviewSummary->total ?? 0)); ?>)</h2>
        <?php if((int) ($reviewSummary->total ?? 0) > 0): ?>
            <div style="margin:12px 0 20px;font-size:15px;color:#30394a">
                <span class="stars">★</span>
                <strong><?php echo e(number_format((float) $reviewSummary->average_rating, 1, ',', '.')); ?></strong> / 5
                <span style="color:#7d8798">(<?php echo e(number_format((int) $reviewSummary->total)); ?> đánh giá)</span>
            </div>
            <div style="display:grid;gap:14px">
                <?php $__currentLoopData = $reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <article style="background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:18px">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px;flex-wrap:wrap">
                            <div>
                                <strong style="font-size:14px"><?php echo e($review->customer_name ?: 'Khách hàng'); ?></strong>
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:3px">
                                    <span class="stars" style="font-size:13px"><?php echo e(str_repeat('★', (int) $review->so_sao)); ?><?php echo e(str_repeat('☆', max(0, 5 - (int) $review->so_sao))); ?></span>
                                    <?php if(!empty($review->variant_label)): ?>
                                        <span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;background:#eef3ff;color:#1e4ed8;font-size:12px;font-weight:600">
                                            Phân loại: <?php echo e($review->variant_label); ?>

                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <small style="color:#8992a1"><?php echo e($review->ngay_dang ? \Illuminate\Support\Carbon::parse($review->ngay_dang)->format('d/m/Y') : ''); ?></small>
                        </div>
                        <?php if($review->noi_dung): ?>
                            <p style="margin:0;color:#354054;font-size:14px;line-height:1.65"><?php echo e($review->noi_dung); ?></p>
                        <?php endif; ?>
                        <?php if(!empty($review->review_images)): ?>
                            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px">
                                <?php $__currentLoopData = $review->review_images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reviewImgUrl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="<?php echo e($reviewImgUrl); ?>" target="_blank" rel="noopener" style="display:block">
                                        <img src="<?php echo e($reviewImgUrl); ?>" alt="Ảnh đánh giá từ <?php echo e($review->customer_name ?: 'Khách hàng'); ?>"
                                            style="width:84px;height:84px;object-fit:cover;border-radius:10px;border:1px solid #e2e8f0">
                                    </a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                        <?php if(!empty($review->phan_hoi)): ?>
                            <div style="margin-top:12px;padding:12px 14px;background:#f5f7fb;border-radius:10px;font-size:13px">
                                <strong style="color:#164de0">Phản hồi từ AOVU Shop:</strong>
                                <p style="margin:4px 0 0;color:#354054"><?php echo e($review->phan_hoi); ?></p>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php else: ?>
            <p style="color:#7d8798;font-size:14px;margin:10px 0 0">Sản phẩm chưa có đánh giá nào. Sau khi nhận hàng, bạn có thể đánh giá sản phẩm trong mục Lịch sử đơn hàng.</p>
        <?php endif; ?>
    </section>

    <?php if(($comboProducts ?? collect())->isNotEmpty()): ?>
        <section class="product-extra" aria-labelledby="combo-products-heading">
            <h2 id="combo-products-heading">Combo thường mua kèm &amp; Gợi ý phối đồ</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;margin-top:18px">
                <?php $__currentLoopData = $comboProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $combo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $cQuote = $comboQuotes[$combo->id] ?? ['sale_price' => (int) $combo->gia_san_pham, 'original_price' => (int) $combo->gia_san_pham];
                        $cImg = $combo->images->first()?->link_hinh_anh ?: $combo->hinh_anh;
                        $cImgUrl = $cImg ? (\Illuminate\Support\Str::startsWith($cImg, ['http://', 'https://']) ? $cImg : \Illuminate\Support\Facades\Storage::url($cImg)) : null;
                    ?>
                    <a href="<?php echo e(route('shop.products.show', $combo)); ?>" style="display:flex;flex-direction:column;background:#fff;border:1px solid #e8edf5;border-radius:14px;overflow:hidden;color:inherit">
                        <div style="height:220px;background:#f5f7fb;overflow:hidden">
                            <?php if($cImgUrl): ?>
                                <img src="<?php echo e($cImgUrl); ?>" alt="<?php echo e($combo->ten_san_pham); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                            <?php endif; ?>
                        </div>
                        <div style="padding:14px;display:flex;flex-direction:column;gap:6px;flex:1">
                            <span style="font-size:11px;font-weight:700;color:#164de0">PHỐI CÙNG SẢN PHẨM NÀY</span>
                            <strong style="font-size:14px;line-height:1.45;color:#172033"><?php echo e($combo->ten_san_pham); ?></strong>
                            <div style="margin-top:auto;font-size:15px;font-weight:700;color:#172033">
                                <?php echo e(number_format((int) $cQuote['sale_price'], 0, ',', '.')); ?>₫
                                <?php if((int) $cQuote['sale_price'] < (int) $cQuote['original_price']): ?>
                                    <span style="font-size:12px;color:#94a3b8;text-decoration:line-through;margin-left:6px"><?php echo e(number_format((int) $cQuote['original_price'], 0, ',', '.')); ?>₫</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if(($relatedProducts ?? collect())->isNotEmpty()): ?>
        <section class="product-extra" aria-labelledby="related-products-heading">
            <h2 id="related-products-heading">Sản phẩm liên quan</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;margin-top:18px">
                <?php $__currentLoopData = $relatedProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $rQuote = $relatedQuotes[$rel->id] ?? ['sale_price' => (int) $rel->gia_san_pham, 'original_price' => (int) $rel->gia_san_pham];
                        $rImg = $rel->images->first()?->link_hinh_anh ?: $rel->hinh_anh;
                        $rImgUrl = $rImg ? (\Illuminate\Support\Str::startsWith($rImg, ['http://', 'https://']) ? $rImg : \Illuminate\Support\Facades\Storage::url($rImg)) : null;
                    ?>
                    <a href="<?php echo e(route('shop.products.show', $rel)); ?>" style="display:flex;flex-direction:column;background:#fff;border:1px solid #e8edf5;border-radius:14px;overflow:hidden;color:inherit">
                        <div style="height:220px;background:#f5f7fb;overflow:hidden">
                            <?php if($rImgUrl): ?>
                                <img src="<?php echo e($rImgUrl); ?>" alt="<?php echo e($rel->ten_san_pham); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                            <?php endif; ?>
                        </div>
                        <div style="padding:14px;display:flex;flex-direction:column;gap:6px;flex:1">
                            <strong style="font-size:14px;line-height:1.45;color:#172033"><?php echo e($rel->ten_san_pham); ?></strong>
                            <div style="margin-top:auto;font-size:15px;font-weight:700;color:#172033">
                                <?php echo e(number_format((int) $rQuote['sale_price'], 0, ',', '.')); ?>₫
                                <?php if((int) $rQuote['sale_price'] < (int) $rQuote['original_price']): ?>
                                    <span style="font-size:12px;color:#94a3b8;text-decoration:line-through;margin-left:6px"><?php echo e(number_format((int) $rQuote['original_price'], 0, ',', '.')); ?>₫</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mainImg = document.getElementById('product-main-image');
    const thumbs = document.querySelectorAll('[data-gallery-src]');
    if (mainImg && thumbs.length > 0) {
        thumbs.forEach(btn => {
            btn.addEventListener('click', function () {
                mainImg.src = this.dataset.gallerySrc;
                thumbs.forEach(t => { t.style.borderColor = '#e2e8f0'; });
                this.style.borderColor = '#1954ed';
            });
        });
    }
});
</script>
<style>
.product-detail-wrap{max-width:1200px;margin:24px auto 60px;padding:0 24px;color:#0f172a}.product-detail-grid{display:grid;grid-template-columns:minmax(0,.95fr) minmax(380px,1.05fr);gap:clamp(24px,4vw,52px);align-items:start}.product-gallery{background:#f6f8fc;border:1px solid #e5eaf3;border-radius:16px;min-height:420px;display:flex;align-items:center;justify-content:center;overflow:hidden}.product-main-image{width:100%;height:460px;object-fit:contain;mix-blend-mode:multiply}.product-image-empty{width:100%;min-height:360px;display:grid;place-items:center;color:#94a3b8;font-size:14px}.product-kicker{font-size:12px;font-weight:700;letter-spacing:.08em;color:#1150ef;text-transform:uppercase;margin:4px 0 8px}.product-info h1{font:700 clamp(22px,2.5vw,30px)/1.28 'Be Vietnam Pro',system-ui,sans-serif;margin:0 0 10px;color:#0f172a}.product-meta{display:flex;align-items:center;gap:12px;flex-wrap:wrap;color:#64748b;font-size:13px}.stars{color:#f59e0b;letter-spacing:2px}.product-price{font-size:26px;font-weight:800;margin-top:18px;color:#1150ef}.product-old-price{font-size:13px;color:#94a3b8;margin-top:4px}.product-stock{font-size:13.5px;color:#475569;margin:12px 0}.product-stock strong{color:#0f766e}.product-description{font-size:14px;line-height:1.7;color:#475569;padding-bottom:16px;border-bottom:1px solid #edf1f7}.variant-panel{border-top:1px solid #edf1f7;margin-top:18px;padding-top:16px}.variant-panel-heading{display:flex;justify-content:space-between;gap:12px;font-size:13.5px;margin-bottom:14px}.variant-panel-heading span,.quantity-row>span{color:#64748b;font-size:12.5px}.variant-group{margin:0 0 16px}.variant-group-title{font-size:13px;font-weight:700;margin-bottom:8px;color:#0f172a}.variant-options{display:flex;flex-wrap:wrap;gap:8px}.variant-option{border:1px solid #cbd5e1;background:#fff;border-radius:9px;padding:8px 14px;color:#334155;font-size:13px;font-weight:600;min-width:52px;transition:.16s}.variant-option:hover{border-color:#1150ef;color:#1150ef}.variant-option.selected{background:#eff6ff;border:1.5px solid #1150ef;color:#1150ef;font-weight:700}.variant-option.unavailable{opacity:.35;text-decoration:line-through;cursor:not-allowed}.variant-selected{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;color:#475569;font-size:12.5px;margin:4px 0 14px}.quantity-row{display:flex;align-items:center;gap:14px;border-top:1px solid #edf1f7;padding:16px 0;margin-top:6px}.quantity-row label{font-size:13.5px;font-weight:700}.quantity-control{display:flex;align-items:center;border:1px solid #cbd5e1;border-radius:999px;overflow:hidden}.quantity-control button{border:0;background:#f8fafc;width:34px;height:34px;color:#334155;font-size:18px}.quantity-control input{width:42px;height:34px;border:0;text-align:center;outline:none;font-size:13.5px;font-weight:700;-moz-appearance:textfield}.quantity-control input::-webkit-inner-spin-button{display:none}.product-actions{display:flex;gap:10px;margin-top:8px}.btn-add,.btn-back{min-height:46px;border-radius:999px;display:flex;align-items:center;justify-content:center;padding:0 20px;font-size:13px;font-weight:700}.btn-add{flex:1;background:#1150ef;color:#fff;border:1px solid #1150ef}.btn-add:disabled{opacity:.45;cursor:not-allowed}.btn-back{border:1px solid #cbd5e1;color:#334155}.variant-error{color:#dc2626;font-size:12.5px}.product-extra{border-top:1px solid #edf1f7;margin-top:44px;padding-top:24px}.product-extra h2{font:700 22px/1.3 'Be Vietnam Pro',system-ui,sans-serif;color:#0f172a;margin:0 0 8px}.product-extra-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.product-extra-grid div{background:#f8fafc;border:1px solid #e5eaf3;border-radius:12px;padding:16px}.product-extra-grid span,.product-extra-grid strong{display:block}.product-extra-grid span{font-size:12px;color:#64748b;margin-bottom:6px}.product-extra-grid strong{font-size:13.5px;font-weight:600;line-height:1.55}@media(max-width:800px){.product-detail-grid{grid-template-columns:1fr}.product-gallery{min-height:300px}.product-main-image{height:340px}.product-info{min-width:0}.product-extra-grid{grid-template-columns:1fr}.product-actions{flex-direction:column}.btn-add,.btn-back{width:100%}}
</style>
<?php if($variants->isNotEmpty()): ?>
<script>
(() => {
    const variants = <?php echo json_encode($variantPayload, 15, 512) ?>;
    const groups = [...document.querySelectorAll('.variant-group')];
    const selected = {};
    const idInput = document.getElementById('selected-variant-id');
    const addButton = document.getElementById('add-to-cart');
    const hint = document.getElementById('variant-hint');
    const summary = document.getElementById('variant-selected');
    const stockText = document.getElementById('product-stock');
    const stockLimit = document.getElementById('stock-limit');
    const quantity = document.getElementById('product-quantity');
    const price = document.getElementById('product-price');
    const basePrice = <?php echo json_encode((int) $quote['sale_price'], 15, 512) ?>;
    const money = value => new Intl.NumberFormat('vi-VN').format(value) + '₫';
    const matches = (variant, exceptName = null) => Object.entries(selected).every(([name, value]) => name === exceptName || variant.attributes[name] === value);
    const complete = () => groups.every(group => selected[group.dataset.attribute]);
    function refresh() {
        groups.forEach(group => {
            const name = group.dataset.attribute;
            group.querySelectorAll('.variant-option').forEach(button => {
                const value = button.dataset.value;
                const available = variants.some(variant => variant.stock > 0 && matches(variant, name) && variant.attributes[name] === value);
                button.classList.toggle('selected', selected[name] === value);
                button.classList.toggle('unavailable', !available);
                button.disabled = !available;
            });
        });
        const variant = complete() ? variants.find(item => Object.entries(selected).every(([name, value]) => item.attributes[name] === value)) : null;
        if (variant) {
            idInput.value = variant.id;
            const out = variant.stock < 1;
            addButton.disabled = out;
            hint.textContent = out ? 'Mẫu này đã hết hàng' : 'Đã chọn mẫu sản phẩm';
            summary.textContent = Object.entries(selected).map(([name, value]) => name + ': ' + value).join(' · ');
            stockText.innerHTML = out ? 'Tình trạng: <strong style="color:#c34b55">Hết hàng</strong>' : 'Tình trạng: <strong>Còn ' + variant.stock + ' sản phẩm</strong>';
            stockLimit.textContent = 'Tối đa ' + variant.stock;
            quantity.max = Math.max(1, variant.stock);
            quantity.value = Math.min(Math.max(1, Number(quantity.value) || 1), Math.max(1, variant.stock));
            price.textContent = money(variant.price || basePrice);
        } else {
            idInput.value = '';
            addButton.disabled = true;
            hint.textContent = 'Hãy chọn đầy đủ thuộc tính';
            summary.textContent = Object.keys(selected).length ? 'Đã chọn: ' + Object.entries(selected).map(([name, value]) => name + ': ' + value).join(' · ') : 'Bạn chưa chọn phân loại';
            stockText.innerHTML = 'Tình trạng: <strong>Vui lòng chọn phân loại</strong>';
            stockLimit.textContent = '';
            price.textContent = money(basePrice);
        }
    }
    groups.forEach(group => group.querySelectorAll('.variant-option').forEach(button => button.addEventListener('click', () => {
        const name = group.dataset.attribute;
        const value = button.dataset.value;
        if (selected[name] === value) delete selected[name]; else selected[name] = value;
        // Bỏ lựa chọn ở nhóm sau nếu tổ hợp vừa chọn không còn biến thể phù hợp.
        groups.forEach(later => {
            const laterName = later.dataset.attribute;
            if (laterName !== name && selected[laterName] && !variants.some(item => item.stock > 0 && Object.entries(selected).every(([key, val]) => key === laterName || item.attributes[key] === val) && item.attributes[laterName] === selected[laterName])) delete selected[laterName];
        });
        refresh();
    })));
    document.getElementById('quantity-minus').addEventListener('click', () => quantity.value = Math.max(1, Number(quantity.value || 1) - 1));
    document.getElementById('quantity-plus').addEventListener('click', () => quantity.value = Math.min(Number(quantity.max || 100), Number(quantity.value || 1) + 1));
    document.getElementById('variant-form').addEventListener('submit', event => { if (!idInput.value) { event.preventDefault(); hint.textContent = 'Vui lòng chọn đầy đủ phân loại trước khi thêm vào giỏ'; } });
    refresh();
})();
</script>
<?php else: ?>
<script>
document.querySelectorAll('.qty-minus').forEach(button => button.addEventListener('click', () => { const input = button.parentElement.querySelector('input'); input.value = Math.max(1, Number(input.value || 1) - 1); }));
document.querySelectorAll('.qty-plus').forEach(button => button.addEventListener('click', () => { const input = button.parentElement.querySelector('input'); input.value = Math.min(Number(input.max || 100), Number(input.value || 1) + 1); }));
</script>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/storefront/products/show.blade.php ENDPATH**/ ?>