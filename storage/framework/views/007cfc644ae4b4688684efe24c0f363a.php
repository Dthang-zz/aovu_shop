<?php
    $hasChildren = $category->children->isNotEmpty();
    $isSelected = in_array((string) $category->id, $selectedCategories, true);
    $hasSelectedInBranch = function ($node) use (&$hasSelectedInBranch, $selectedCategories) {
        return in_array((string) $node->id, $selectedCategories, true)
            || $node->children->contains(fn ($child) => $hasSelectedInBranch($child));
    };
    $expandBranch = $hasSelectedInBranch($category);
?>
<div class="shop-category-node">
    <div class="shop-category-row">
        <button class="shop-category-toggle" type="button" data-category-toggle="shop-category-children-<?php echo e($category->id); ?>"
            aria-expanded="<?php echo e($hasChildren ? ($expandBranch ? 'true' : 'false') : 'true'); ?>" <?php if(!$hasChildren): echo 'disabled'; endif; ?>><?php echo e($hasChildren ? ($expandBranch ? '−' : '+') : '·'); ?></button>
        <label class="shop-check">
            <input type="checkbox" name="categories[]" value="<?php echo e($category->id); ?>" <?php if($isSelected): echo 'checked'; endif; ?>>
            <span><?php echo e($category->ten_danh_muc); ?></span>
        </label>
    </div>
    <?php if($hasChildren): ?>
        <div class="shop-category-children" id="shop-category-children-<?php echo e($category->id); ?>" <?php if(!$expandBranch): ?> hidden <?php endif; ?>>
            <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('storefront.products.partials.category-node', ['category' => $child, 'selectedCategories' => $selectedCategories], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH D:\aovu_shop-main\aovu_shop-main\resources\views/storefront/products/partials/category-node.blade.php ENDPATH**/ ?>