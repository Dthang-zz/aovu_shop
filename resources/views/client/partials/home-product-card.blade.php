@php
    $quote = $homeQuotes[$product->id] ?? null;
    $originalPrice = (int) ($quote['original_price'] ?? $product->gia_san_pham ?? 0);
    $rawSalePrice = (int) ($product->gia_khuyen_mai ?? 0);
    $salePrice = $quote !== null
        ? (int) $quote['sale_price']
        : (($rawSalePrice > 0 && $rawSalePrice < $originalPrice) ? $rawSalePrice : $originalPrice);
    $discountPercent = $quote !== null
        ? (float) ($quote['discount_percent'] ?? 0)
        : (($originalPrice > 0 && $salePrice < $originalPrice) ? round((($originalPrice - $salePrice) / $originalPrice) * 100, 1) : 0);

    $imagePath = $product->images->first()?->link_hinh_anh ?? $product->hinh_anh ?? null;
    $productImageUrl = $imagePath
        ? (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])
            ? $imagePath
            : (\Illuminate\Support\Str::startsWith($imagePath, ['storage/'])
                ? asset($imagePath)
                : asset('storage/' . ltrim($imagePath, '/'))))
        : null;
    $isWishlisted = in_array((int) $product->id, $wishlistProductIds ?? [], true);
    $cardBadge = $badgeLabel ?? null;
    if ($cardBadge === null) {
        if ($discountPercent > 0) {
            $cardBadge = '-' . rtrim(rtrim(number_format($discountPercent, 1), '0'), '.') . '%';
        } elseif (!empty($product->noi_bat)) {
            $cardBadge = 'NỔI BẬT';
        }
    }
    $badgeTone = $discountPercent > 0 ? 'is-sale' : ($badgeTone ?? 'is-default');
@endphp
<article class="aovu-pcard">
    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="aovu-pcard-wish">
        @csrf
        <button type="submit"
            title="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
            aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}"
            class="aovu-wish-btn {{ $isWishlisted ? 'is-active' : '' }}">
            {{ $isWishlisted ? '♥' : '♡' }}
        </button>
    </form>
    <a class="aovu-pcard-media" href="{{ route('shop.products.show', $product) }}">
        @if ($productImageUrl)
            <img src="{{ $productImageUrl }}" alt="{{ $product->ten_san_pham }}" loading="lazy" onerror="this.style.display='none'">
        @else
            <div class="aovu-pcard-empty">AOVU</div>
        @endif
        @if ($cardBadge)
            <span class="aovu-pcard-badge {{ $badgeTone }}">{{ $cardBadge }}</span>
        @endif
        <button type="button" class="aovu-qv-trigger" data-quick-view="{{ $product->id }}">+ Xem nhanh</button>
    </a>
    <div class="aovu-pcard-body">
        <div class="aovu-pcard-cat">{{ $product->category?->ten_danh_muc ?? 'Thời trang AOVU' }}</div>
        <a class="aovu-pcard-title" href="{{ route('shop.products.show', $product) }}">{{ $product->ten_san_pham }}</a>
        <div class="aovu-pcard-foot">
            <div class="aovu-pcard-prices">
                <span class="aovu-pcard-price {{ $discountPercent > 0 ? 'is-sale' : '' }}">{{ number_format($salePrice, 0, ',', '.') }}₫</span>
                @if ($salePrice < $originalPrice)
                    <span class="aovu-pcard-old">{{ number_format($originalPrice, 0, ',', '.') }}₫</span>
                @endif
            </div>
            @if (!empty($showSold) || (int) ($product->da_ban ?? 0) > 0)
                <span class="aovu-pcard-sold">Đã bán {{ number_format((int) ($product->da_ban ?? 0)) }}</span>
            @endif
        </div>
    </div>
</article>
