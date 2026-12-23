@php
    $hasChildren = $category->children->isNotEmpty();
    $isSelected = in_array((string) $category->id, $selectedCategories, true);
    $hasSelectedInBranch = function ($node) use (&$hasSelectedInBranch, $selectedCategories) {
        return in_array((string) $node->id, $selectedCategories, true)
            || $node->children->contains(fn ($child) => $hasSelectedInBranch($child));
    };
    $expandBranch = $hasSelectedInBranch($category);
@endphp
<div class="shop-category-node">
    <div class="shop-category-row">
        <button class="shop-category-toggle" type="button" data-category-toggle="shop-category-children-{{ $category->id }}"
            aria-expanded="{{ $hasChildren ? ($expandBranch ? 'true' : 'false') : 'true' }}" @disabled(!$hasChildren)>{{ $hasChildren ? ($expandBranch ? '−' : '+') : '·' }}</button>
        <label class="shop-check">
            <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked($isSelected)>
            <span>{{ $category->ten_danh_muc }}</span>
        </label>
    </div>
    @if ($hasChildren)
        <div class="shop-category-children" id="shop-category-children-{{ $category->id }}" @if (!$expandBranch) hidden @endif>
            @foreach ($category->children as $child)
                @include('storefront.products.partials.category-node', ['category' => $child, 'selectedCategories' => $selectedCategories])
            @endforeach
        </div>
    @endif
</div>
