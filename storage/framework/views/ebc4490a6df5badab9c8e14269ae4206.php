<?php $__env->startSection('title', 'Sản phẩm thời trang'); ?>
<?php $__env->startSection('eyebrow', 'AOVU / CỬA HÀNG'); ?>
<?php $__env->startSection('page_heading', 'Khám phá sản phẩm'); ?>
<?php $__env->startSection('page_subtitle', 'Lọc nhanh theo danh mục, bộ sưu tập, khoảng giá hoặc đánh giá để chọn thiết kế phù hợp nhất.'); ?>

<?php $__env->startPush('styles'); ?>
    <style>
        .shop-page {
            max-width: var(--container);
            margin: 0 auto;
            padding: 20px var(--gutter) 64px;
        }
        .shop-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            padding: 12px 16px;
            border: 1px solid #e5eaf3;
            border-radius: 14px;
            background: #fff;
        }
        .shop-toolbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .shop-count {
            color: #475569;
            font-size: 13.5px;
        }
        .shop-count strong {
            color: #0f172a;
            font-weight: 700;
        }
        .shop-filter-toggle-btn {
            display: none;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
        }
        .shop-sort {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .shop-sort label {
            margin: 0;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }
        .shop-sort select {
            height: 38px;
            min-width: 195px;
            padding: 0 34px 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center;
            -webkit-appearance: none;
            appearance: none;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            outline: none;
            cursor: pointer;
            transition: border-color .18s, box-shadow .18s;
        }
        .shop-sort select:focus {
            border-color: #1150ef;
            box-shadow: 0 0 0 3px rgba(17, 80, 239, .14);
        }

        .shop-layout {
            display: grid;
            grid-template-columns: 256px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        /* ===== BỘ LỌC SẢN PHẨM (gọn, rõ, dễ nhìn) ===== */
        .shop-filter {
            position: sticky;
            top: 84px;
            padding: 18px;
            border: 1px solid #e5eaf3;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .04);
        }
        .shop-filter-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1px solid #edf1f7;
        }
        .shop-filter-head h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .shop-reset {
            font-size: 12px;
            font-weight: 600;
            color: #1150ef;
            text-decoration: none;
        }
        .shop-reset:hover { text-decoration: underline; }
        .shop-field {
            padding: 14px 0;
            border-top: 1px solid #f1f5f9;
        }
        .shop-field:first-of-type { border-top: 0; padding-top: 0; }
        .shop-field label,
        .shop-field-title {
            display: block;
            margin: 0 0 9px;
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
        }
        .shop-filter select,
        .shop-filter input[type="number"],
        .shop-filter input[type="search"] {
            width: 100%;
            height: 38px;
            padding: 0 11px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fff;
            color: #0f172a;
            font-size: 13px;
            outline: none;
            transition: border-color .18s, box-shadow .18s;
        }
        .shop-filter select:focus,
        .shop-filter input[type="number"]:focus,
        .shop-filter input[type="search"]:focus {
            border-color: #1150ef;
            box-shadow: 0 0 0 3px rgba(17, 80, 239, .12);
        }
        .shop-search { position: relative; }
        .shop-search input { padding-left: 36px; }
        .shop-search svg {
            position: absolute;
            left: 11px;
            top: 11px;
            color: #64748b;
        }

        .shop-price-presets {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 10px;
        }
        .shop-preset-btn {
            padding: 5px 9px;
            border-radius: 8px;
            border: 1px solid #dbe2ee;
            background: #f8fafc;
            color: #334155;
            font-size: 11.5px;
            font-weight: 600;
            transition: .16s ease;
        }
        .shop-preset-btn:hover,
        .shop-preset-btn.is-active {
            border-color: #1150ef;
            background: #eff6ff;
            color: #1150ef;
        }
        .shop-price-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .shop-price-row input { font-size: 12.5px; padding: 0 9px; }

        .shop-check-list {
            display: grid;
            gap: 7px;
            max-height: 280px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .shop-category-node { display: grid; gap: 6px; }
        .shop-category-row { display: flex; align-items: center; gap: 7px; min-height: 26px; }
        .shop-category-toggle {
            width: 22px;
            height: 22px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
            font-weight: 700;
            line-height: 1;
            display: grid;
            place-items: center;
            cursor: pointer;
            flex: 0 0 22px;
        }
        .shop-category-toggle:disabled { visibility: hidden; }
        .shop-category-children {
            margin-left: 14px;
            padding-left: 10px;
            border-left: 1.5px solid #e2e8f0;
            display: grid;
            gap: 6px;
        }
        .shop-category-children[hidden] { display: none; }
        .shop-check {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            color: #334155;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }
        .shop-check input {
            width: 15px;
            height: 15px;
            margin: 0;
            accent-color: #1150ef;
            cursor: pointer;
        }

        .shop-rating-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .shop-rating-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 10px;
            border-radius: 9px;
            border: 1px solid #dbe2ee;
            background: #f8fafc;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: .16s ease;
        }
        .shop-rating-pill:hover,
        .shop-rating-pill.is-active {
            border-color: #f59e0b;
            background: #fffbeb;
            color: #b45309;
        }
        .shop-rating-pill .star { color: #f59e0b; }

        .shop-filter-actions {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 8px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
        }
        .shop-apply {
            height: 40px;
            border: 0;
            border-radius: 10px;
            background: #1150ef;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            transition: background .18s;
        }
        .shop-apply:hover { background: #0d3db8; }
        .shop-clear {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 40px;
            padding: 0 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            color: #475569;
            font-size: 12.5px;
            font-weight: 600;
        }

        .shop-active-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin: 0 0 14px;
        }
        .shop-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 600;
        }
        .shop-chip a {
            color: #1e40af;
            font-weight: 800;
            line-height: 1;
        }

        /* ===== LƯỚI SẢN PHẨM 4 CỘT CÂN ĐỐI ===== */
        .shop-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px 16px;
        }
        .shop-card {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: #fff;
            border: 1px solid #e7ecf4;
            border-radius: 13px;
            overflow: hidden;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .shop-card:hover {
            transform: translateY(-3px);
            border-color: #cbd5f5;
            box-shadow: 0 12px 24px rgba(15, 23, 42, .08);
        }
        .shop-card-image {
            position: relative;
            display: block;
            overflow: hidden;
            aspect-ratio: 4/5;
            max-height: 270px;
            width: 100%;
            background: #f1f5f9;
        }
        .shop-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .4s ease;
        }
        .shop-card:hover .shop-card-image img { transform: scale(1.05); }
        .shop-image-fallback {
            display: flex;
            width: 100%;
            height: 100%;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
        }
        .shop-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            padding: 4px 8px;
            border-radius: 6px;
            background: #1150ef;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .shop-badge.is-sale { background: #dc2626; }
        .shop-card-body {
            padding: 11px 12px 13px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
        }
        .shop-card-category {
            margin: 0;
            color: #64748b;
            font-size: 11px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .shop-card-title {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin: 0;
            color: #0f172a;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.4;
            min-height: 38px;
            transition: color .18s;
        }
        .shop-card-title:hover { color: #1150ef; }
        .shop-card-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #64748b;
            font-size: 11.5px;
        }
        .shop-stars { color: #f59e0b; }
        .shop-card-price {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 7px;
            margin-top: auto;
            padding-top: 6px;
            color: #1150ef;
            font-size: 15px;
            font-weight: 700;
        }
        .shop-card-price.is-sale { color: #dc2626; }
        .shop-old-price {
            color: #94a3b8;
            font-size: 12px;
            font-weight: 400;
            text-decoration: line-through;
        }
        .shop-card-bottom {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: 4px;
            color: #64748b;
            font-size: 11.5px;
        }

        .shop-empty {
            grid-column: 1 / -1;
            padding: 52px 24px;
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            text-align: center;
            background: #f8fafc;
        }
        .shop-empty h3 {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }
        .shop-empty p { margin: 0 0 16px; color: #64748b; font-size: 13.5px; }
        .shop-empty a {
            display: inline-flex;
            padding: 10px 18px;
            border-radius: 999px;
            background: #1150ef;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
        }

        .shop-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            margin-top: 32px;
        }
        .shop-pagination a,
        .shop-pagination span {
            min-width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 11px;
            border: 1px solid #dbe2ee;
            border-radius: 10px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            background: #fff;
        }
        .shop-pagination .current {
            border-color: #1150ef;
            background: #1150ef;
            color: #fff;
        }
        .shop-pagination .disabled { opacity: .4; }
        .shop-pagination a:hover { border-color: #1150ef; color: #1150ef; }

        @media (max-width: 1180px) {
            .shop-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .shop-layout { grid-template-columns: 236px minmax(0, 1fr); gap: 18px; }
        }
        @media (max-width: 820px) {
            .shop-layout { grid-template-columns: 1fr; }
            .shop-filter-toggle-btn { display: inline-flex; }
            .shop-filter { position: static; display: none; }
            .shop-filter.is-mobile-open { display: block; }
            .shop-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 12px; }
            .shop-card-image { max-height: 220px; }
            .shop-sort { width: 100%; justify-content: space-between; }
            .shop-sort select { flex: 1; max-width: 240px; min-width: 0; }
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $activeCount = collect($filters ?? [])
            ->except('sort')
            ->filter(fn($value) => $value !== null && $value !== '' && (!is_array($value) || count($value) > 0))
            ->count();
    ?>

    <div class="shop-page">
        <div class="shop-toolbar">
            <div class="shop-toolbar-left">
                <button type="button" class="shop-filter-toggle-btn" id="shopMobileFilterToggle">
                    ☰ Bộ lọc <?php if($activeCount > 0): ?> (<?php echo e($activeCount); ?>) <?php endif; ?>
                </button>
                <div class="shop-count">
                    Hiển thị <strong><?php echo e($products->firstItem() ?? 0); ?>–<?php echo e($products->lastItem() ?? 0); ?></strong>
                    trong tổng số <strong><?php echo e(number_format($products->total())); ?></strong> sản phẩm
                </div>
            </div>
            <div class="shop-sort">
                <label for="shopSortSelect">Sắp xếp theo</label>
                <select id="shopSortSelect" form="shopFilterForm" name="sort" onchange="this.form.submit()">
                    <option value="newest" <?php if(($sort ?? 'newest') === 'newest'): echo 'selected'; endif; ?>>Mới nhất</option>
                    <option value="best_selling" <?php if(in_array($sort ?? '', ['best_selling', 'popular'], true)): echo 'selected'; endif; ?>>Bán chạy nhất</option>
                    <option value="price_asc" <?php if(($sort ?? '') === 'price_asc'): echo 'selected'; endif; ?>>Giá: thấp đến cao</option>
                    <option value="price_desc" <?php if(($sort ?? '') === 'price_desc'): echo 'selected'; endif; ?>>Giá: cao đến thấp</option>
                    <option value="discount" <?php if(($sort ?? '') === 'discount'): echo 'selected'; endif; ?>>Giảm giá nhiều nhất</option>
                    <option value="rating" <?php if(($sort ?? '') === 'rating'): echo 'selected'; endif; ?>>Đánh giá cao nhất</option>
                    <option value="name_asc" <?php if(($sort ?? '') === 'name_asc'): echo 'selected'; endif; ?>>Tên: A → Z</option>
                </select>
            </div>
        </div>

        <div class="shop-layout">
            <form class="shop-filter" id="shopFilterForm" method="GET" action="<?php echo e(route('shop.products.index')); ?>">
                <div class="shop-filter-head">
                    <h2>Bộ lọc sản phẩm</h2>
                    <a class="shop-reset" href="<?php echo e(route('shop.products.index')); ?>">Đặt lại</a>
                </div>

                <div class="shop-field">
                    <label for="shopSearch">Tìm sản phẩm</label>
                    <div class="shop-search">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        <input id="shopSearch" type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="Nhập tên hoặc mã SP...">
                    </div>
                </div>

                <div class="shop-field">
                    <span class="shop-field-title">Danh mục</span>
                    <div class="shop-check-list" id="shopCategoryTree">
                        <label class="shop-check">
                            <input type="checkbox" id="shopAllCategories" <?php if(empty($selectedCategories)): echo 'checked'; endif; ?>>
                            <span>Tất cả danh mục</span>
                        </label>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php echo $__env->make('storefront.products.partials.category-node', ['category' => $category, 'selectedCategories' => $selectedCategories], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>

                <?php if($collections->isNotEmpty()): ?>
                    <div class="shop-field">
                        <label for="shopCollection">Bộ sưu tập</label>
                        <select id="shopCollection" name="collection">
                            <option value="">Tất cả bộ sưu tập</option>
                            <?php $__currentLoopData = $collections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $collection): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($collection->id); ?>" <?php if((string) request('collection') === (string) $collection->id): echo 'selected'; endif; ?>>
                                    <?php echo e($collection->ten_bo_suu_tap); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="shop-field">
                    <span class="shop-field-title">Khoảng giá (VNĐ)</span>
                    <div class="shop-price-presets">
                        <button type="button" class="shop-preset-btn" data-min="" data-max="200000">Dưới 200k</button>
                        <button type="button" class="shop-preset-btn" data-min="200000" data-max="500000">200k – 500k</button>
                        <button type="button" class="shop-preset-btn" data-min="500000" data-max="1000000">500k – 1tr</button>
                        <button type="button" class="shop-preset-btn" data-min="1000000" data-max="">Trên 1tr</button>
                    </div>
                    <div class="shop-price-row">
                        <input id="shopMinPrice" type="number" name="min_price" min="0" value="<?php echo e(request('min_price')); ?>" placeholder="Từ (₫)">
                        <input id="shopMaxPrice" type="number" name="max_price" min="0" value="<?php echo e(request('max_price')); ?>" placeholder="Đến (₫)">
                    </div>
                    <?php $__errorArgs = ['max_price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p style="margin:6px 0 0;color:#dc2626;font-size:12px"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="shop-field">
                    <span class="shop-field-title">Ưu đãi</span>
                    <label class="shop-check">
                        <input type="checkbox" name="sale" value="1" <?php if(!empty(request('sale'))): echo 'checked'; endif; ?>>
                        <span>Chỉ sản phẩm đang giảm giá</span>
                    </label>
                </div>

                <div class="shop-field">
                    <span class="shop-field-title">Đánh giá tối thiểu</span>
                    <input type="hidden" name="rating" id="shopRatingValue" value="<?php echo e(request('rating')); ?>">
                    <div class="shop-rating-pills" id="shopRatingPills">
                        <?php $__currentLoopData = [3 => 'Từ 3★', 4 => 'Từ 4★', 5 => '5★']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $starVal => $starLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button"
                                class="shop-rating-pill <?php echo e((int) request('rating') === $starVal ? 'is-active' : ''); ?>"
                                data-rating-pill="<?php echo e($starVal); ?>">
                                <?php echo e($starLabel); ?>

                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>

                <div class="shop-filter-actions">
                    <button class="shop-apply" type="submit">Áp dụng lọc</button>
                    <a class="shop-clear" href="<?php echo e(route('shop.products.index')); ?>">Xóa</a>
                </div>
            </form>

            <div class="shop-results">
                <?php if($activeCount > 0): ?>
                    <div class="shop-active-filters">
                        <?php if(request('q')): ?>
                            <span class="shop-chip">Tìm: "<?php echo e(request('q')); ?>" <a href="<?php echo e(request()->fullUrlWithQuery(['q' => null, 'page' => null])); ?>">×</a></span>
                        <?php endif; ?>
                        <?php if(!empty($selectedCategories)): ?>
                            <span class="shop-chip"><?php echo e(count($selectedCategories)); ?> danh mục <a href="<?php echo e(request()->fullUrlWithQuery(['category' => null, 'categories' => null, 'page' => null])); ?>">×</a></span>
                        <?php endif; ?>
                        <?php if(request('collection')): ?>
                            <span class="shop-chip">Bộ sưu tập <a href="<?php echo e(request()->fullUrlWithQuery(['collection' => null, 'page' => null])); ?>">×</a></span>
                        <?php endif; ?>
                        <?php if(request('min_price') || request('max_price')): ?>
                            <span class="shop-chip">
                                Giá: <?php echo e(request('min_price') ? number_format((int) request('min_price'), 0, ',', '.') . '₫' : '0₫'); ?>

                                – <?php echo e(request('max_price') ? number_format((int) request('max_price'), 0, ',', '.') . '₫' : 'Không giới hạn'); ?>

                                <a href="<?php echo e(request()->fullUrlWithQuery(['min_price' => null, 'max_price' => null, 'page' => null])); ?>">×</a>
                            </span>
                        <?php endif; ?>
                        <?php if(request('rating')): ?>
                            <span class="shop-chip">Từ <?php echo e(request('rating')); ?>★ <a href="<?php echo e(request()->fullUrlWithQuery(['rating' => null, 'page' => null])); ?>">×</a></span>
                        <?php endif; ?>
                        <a href="<?php echo e(route('shop.products.index', ['sort' => $sort])); ?>" style="font-size:12px;color:#64748b;font-weight:600;text-decoration:underline;">Xóa tất cả</a>
                    </div>
                <?php endif; ?>

                <div class="shop-grid">
                    <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $quote = $quotes[$product->id] ?? [
                                'original_price' => (int) $product->gia_san_pham,
                                'sale_price' => (int) $product->gia_san_pham,
                                'discount_percent' => 0,
                            ];
                            $isDiscounted = (int) $quote['sale_price'] < (int) $quote['original_price'];
                            $imagePath = $product->images->first()?->link_hinh_anh ?: $product->hinh_anh;
                            $imageUrl = $imagePath
                                ? (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])
                                    ? $imagePath
                                    : \Illuminate\Support\Facades\Storage::url($imagePath))
                                : null;
                            $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
                        ?>
                        <article class="shop-card">
                            <form method="POST" action="<?php echo e(route('wishlist.toggle', $product)); ?>" style="position:absolute;top:8px;right:8px;z-index:4;margin:0">
                                <?php echo csrf_field(); ?>
                                <button type="submit"
                                    title="<?php echo e($isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích'); ?>"
                                    aria-label="<?php echo e($isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích'); ?>"
                                    style="width:32px;height:32px;border-radius:50%;border:1px solid <?php echo e($isWishlisted ? '#fda4af' : '#e2e8f0'); ?>;background:<?php echo e($isWishlisted ? '#fff1f2' : 'rgba(255,255,255,.94)'); ?>;color:<?php echo e($isWishlisted ? '#e11d48' : '#64748b'); ?>;font-size:15px;line-height:1;cursor:pointer;display:grid;place-items:center;box-shadow:0 4px 10px rgba(15,23,42,.08)">
                                    <?php echo e($isWishlisted ? '♥' : '♡'); ?>

                                </button>
                            </form>
                            <a class="shop-card-image" href="<?php echo e(route('shop.products.show', $product)); ?>">
                                <?php if($imageUrl): ?>
                                    <img src="<?php echo e($imageUrl); ?>" alt="<?php echo e($product->ten_san_pham); ?>" loading="lazy" onerror="this.style.display='none'">
                                <?php else: ?>
                                    <span class="shop-image-fallback">
                                        <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                                            <path d="M16 3.5 20.5 6l-2 4-2-1v12h-9V9l-2 1-2-4 4.5-2.5A4 4 0 0 0 12 6a4 4 0 0 0 4-2.5Z" />
                                        </svg>
                                    </span>
                                <?php endif; ?>
                                <?php if((float) ($quote['discount_percent'] ?? 0) > 0): ?>
                                    <span class="shop-badge is-sale">-<?php echo e(rtrim(rtrim(number_format($quote['discount_percent'], 1), '0'), '.')); ?>%</span>
                                <?php elseif($product->noi_bat): ?>
                                    <span class="shop-badge">NỔI BẬT</span>
                                <?php endif; ?>
                                <button type="button" class="aovu-qv-trigger" data-quick-view="<?php echo e($product->id); ?>">+ Xem nhanh</button>
                            </a>
                            <div class="shop-card-body">
                                <p class="shop-card-category"><?php echo e($product->category?->ten_danh_muc ?? 'Thời trang AOVU'); ?></p>
                                <a class="shop-card-title" href="<?php echo e(route('shop.products.show', $product)); ?>"><?php echo e($product->ten_san_pham); ?></a>
                                <div class="shop-card-rating">
                                    <span class="shop-stars">★</span>
                                    <?php if($product->average_rating): ?>
                                        <span><?php echo e(number_format((float) $product->average_rating, 1)); ?> (<?php echo e(number_format((int) $product->review_count)); ?>)</span>
                                    <?php else: ?>
                                        <span>Chưa có đánh giá</span>
                                    <?php endif; ?>
                                </div>
                                <div class="shop-card-price <?php echo e($isDiscounted ? 'is-sale' : ''); ?>">
                                    <span><?php echo e(number_format((int) $quote['sale_price'], 0, ',', '.')); ?>₫</span>
                                    <?php if($isDiscounted): ?>
                                        <span class="shop-old-price"><?php echo e(number_format((int) $quote['original_price'], 0, ',', '.')); ?>₫</span>
                                    <?php endif; ?>
                                </div>
                                <div class="shop-card-bottom">
                                    <span>Đã bán <?php echo e(number_format((int) ($product->da_ban ?? 0))); ?></span>
                                    <span><?php echo e($product->ma_san_pham); ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="shop-empty">
                            <h3>Chưa tìm thấy sản phẩm phù hợp</h3>
                            <p>Hãy thử thay đổi danh mục, khoảng giá hoặc mức đánh giá để xem thêm sản phẩm.</p>
                            <a href="<?php echo e(route('shop.products.index')); ?>">Xem tất cả sản phẩm</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if($products->hasPages()): ?>
                    <nav class="shop-pagination" aria-label="Phân trang sản phẩm">
                        <?php if($products->onFirstPage()): ?>
                            <span class="disabled" aria-disabled="true">←</span>
                        <?php else: ?>
                            <a href="<?php echo e($products->previousPageUrl()); ?>" rel="prev" aria-label="Trang trước">←</a>
                        <?php endif; ?>

                        <?php $__currentLoopData = $products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($page === $products->currentPage()): ?>
                                <span class="current" aria-current="page"><?php echo e($page); ?></span>
                            <?php else: ?>
                                <a href="<?php echo e($url); ?>"><?php echo e($page); ?></a>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                        <?php if($products->hasMorePages()): ?>
                            <a href="<?php echo e($products->nextPageUrl()); ?>" rel="next" aria-label="Trang sau">→</a>
                        <?php else: ?>
                            <span class="disabled" aria-disabled="true">→</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php $__env->startPush('scripts'); ?>
        <script>
            (() => {
                // Toggle mobile filter drawer
                const toggleBtn = document.getElementById('shopMobileFilterToggle');
                const filterForm = document.getElementById('shopFilterForm');
                toggleBtn?.addEventListener('click', () => {
                    filterForm?.classList.toggle('is-mobile-open');
                });

                // Category tree expand/collapse & "All" checkbox
                const categoryTree = document.getElementById('shopCategoryTree');
                if (categoryTree) {
                    const allToggle = document.getElementById('shopAllCategories');
                    const updateAllToggle = () => {
                        const checks = [...categoryTree.querySelectorAll('input[name="categories[]"]')];
                        if (allToggle) allToggle.checked = checks.length === 0 || checks.every(input => !input.checked);
                    };
                    categoryTree.querySelectorAll('[data-category-toggle]').forEach(button => {
                        button.addEventListener('click', () => {
                            const children = document.getElementById(button.dataset.categoryToggle);
                            const expanded = button.getAttribute('aria-expanded') === 'true';
                            button.setAttribute('aria-expanded', String(!expanded));
                            button.textContent = expanded ? '+' : '−';
                            if (children) children.hidden = expanded;
                        });
                    });
                    categoryTree.querySelectorAll('input[name="categories[]"]').forEach(input => {
                        input.addEventListener('change', updateAllToggle);
                    });
                    allToggle?.addEventListener('change', () => {
                        if (allToggle.checked) {
                            categoryTree.querySelectorAll('input[name="categories[]"]').forEach(input => input.checked = false);
                        }
                    });
                    updateAllToggle();
                }

                // Quick price preset chips
                const minInput = document.getElementById('shopMinPrice');
                const maxInput = document.getElementById('shopMaxPrice');
                document.querySelectorAll('.shop-preset-btn').forEach(btn => {
                    const bMin = btn.dataset.min || '';
                    const bMax = btn.dataset.max || '';
                    if ((minInput?.value || '') === bMin && (maxInput?.value || '') === bMax && (bMin !== '' || bMax !== '')) {
                        btn.classList.add('is-active');
                    }
                    btn.addEventListener('click', () => {
                        if (minInput) minInput.value = bMin;
                        if (maxInput) maxInput.value = bMax;
                        document.querySelectorAll('.shop-preset-btn').forEach(x => x.classList.remove('is-active'));
                        btn.classList.add('is-active');
                    });
                });

                // Rating pill toggle
                const ratingInput = document.getElementById('shopRatingValue');
                document.querySelectorAll('[data-rating-pill]').forEach(pill => {
                    pill.addEventListener('click', () => {
                        const val = pill.dataset.ratingPill || '';
                        const isSame = ratingInput && ratingInput.value === val;
                        if (ratingInput) ratingInput.value = isSame ? '' : val;
                        document.querySelectorAll('[data-rating-pill]').forEach(p => p.classList.remove('is-active'));
                        if (!isSame) pill.classList.add('is-active');
                    });
                });
            })();
        </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/storefront/products/index.blade.php ENDPATH**/ ?>