<style>
    .aovu-announce {
        background: #0f172a;
        color: #f8fafc;
        font-size: 12px;
        padding: 8px var(--gutter);
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        letter-spacing: .01em;
    }
    .aovu-announce span { opacity: .9; }
    .aovu-announce strong { color: #60a5fa; font-weight: 700; }

    /* Search Drawer Overlay */
    .aovu-search-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        backdrop-filter: blur(4px);
        z-index: 1200;
        opacity: 0;
        pointer-events: none;
        transition: opacity .22s ease;
    }
    .aovu-search-overlay.is-open { opacity: 1; pointer-events: auto; }
    .aovu-search-panel {
        background: #fff;
        padding: 22px var(--gutter) 26px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, .18);
        transform: translateY(-14px);
        transition: transform .25s cubic-bezier(.22, 1, .36, 1);
    }
    .aovu-search-overlay.is-open .aovu-search-panel { transform: translateY(0); }
    .aovu-search-bar {
        max-width: 820px;
        margin: 0 auto;
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .aovu-search-input-wrap {
        flex: 1;
        position: relative;
        display: flex;
        align-items: center;
    }
    .aovu-search-input-wrap input {
        width: 100%;
        height: 48px;
        padding: 0 44px 0 18px;
        border: 1.5px solid #cbd5e1;
        border-radius: 999px;
        font-size: 15px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }
    .aovu-search-input-wrap input:focus {
        border-color: #1150ef;
        box-shadow: 0 0 0 4px rgba(17, 80, 239, .12);
    }
    .aovu-search-results {
        max-width: 820px;
        margin: 16px auto 0;
    }
    .aovu-search-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 12px;
        margin-top: 12px;
    }
    .aovu-search-item {
        display: flex;
        gap: 12px;
        align-items: center;
        padding: 10px;
        border: 1px solid #e8edf5;
        border-radius: 12px;
        background: #fff;
        transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .aovu-search-item:hover {
        transform: translateY(-2px);
        border-color: #1150ef;
        box-shadow: 0 8px 20px rgba(17, 80, 239, .08);
    }
    .aovu-search-item img {
        width: 52px;
        height: 64px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
        background: #f1f5f9;
    }

    /* Slide-out Mini-Cart Drawer */
    .aovu-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(3px);
        z-index: 1250;
        opacity: 0;
        pointer-events: none;
        transition: opacity .24s ease;
    }
    .aovu-drawer-backdrop.is-open { opacity: 1; pointer-events: auto; }
    .aovu-minicart {
        position: fixed;
        top: 0;
        right: 0;
        width: min(430px, 94vw);
        height: 100vh;
        background: #fff;
        z-index: 1260;
        display: flex;
        flex-direction: column;
        box-shadow: -16px 0 46px rgba(15, 23, 42, .18);
        transform: translateX(102%);
        transition: transform .28s cubic-bezier(.22, 1, .36, 1);
    }
    .aovu-minicart.is-open { transform: translateX(0); }
    .aovu-minicart-head {
        padding: 18px 20px;
        border-bottom: 1px solid #e8edf5;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .aovu-minicart-freeship {
        padding: 12px 20px;
        background: #f8fafd;
        border-bottom: 1px solid #e8edf5;
        font-size: 12px;
        color: #334155;
    }
    .aovu-freeship-bar {
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 7px;
    }
    .aovu-freeship-fill {
        height: 100%;
        background: linear-gradient(90deg, #1150ef, #16a34a);
        border-radius: 999px;
        transition: width .35s ease;
    }
    .aovu-minicart-body {
        flex: 1;
        overflow-y: auto;
        padding: 16px 20px;
    }
    .aovu-minicart-item {
        display: flex;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .aovu-minicart-item img {
        width: 68px;
        height: 84px;
        border-radius: 10px;
        object-fit: cover;
        background: #f5f7fb;
        flex-shrink: 0;
    }
    .aovu-qty-mini {
        display: inline-flex;
        align-items: center;
        border: 1px solid #dbe2ee;
        border-radius: 8px;
        overflow: hidden;
    }
    .aovu-qty-mini button {
        width: 26px;
        height: 26px;
        border: 0;
        background: #f8fafc;
        color: #0f172a;
        font-weight: 700;
    }
    .aovu-qty-mini span {
        min-width: 28px;
        text-align: center;
        font-size: 12px;
        font-weight: 700;
    }
    .aovu-minicart-foot {
        padding: 16px 20px 20px;
        border-top: 1px solid #e8edf5;
        background: #fff;
    }

    /* Quick-View Modal */
    .aovu-qv-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .52);
        backdrop-filter: blur(4px);
        z-index: 1280;
        display: grid;
        place-items: center;
        padding: 18px;
        opacity: 0;
        pointer-events: none;
        transition: opacity .22s ease;
    }
    .aovu-qv-backdrop.is-open { opacity: 1; pointer-events: auto; }
    .aovu-qv-modal {
        width: min(820px, 96vw);
        max-height: 90vh;
        overflow-y: auto;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 24px 64px rgba(15, 23, 42, .25);
        transform: scale(.96) translateY(10px);
        transition: transform .24s cubic-bezier(.22, 1, .36, 1);
        position: relative;
    }
    .aovu-qv-backdrop.is-open .aovu-qv-modal { transform: scale(1) translateY(0); }
    .aovu-qv-grid {
        display: grid;
        grid-template-columns: 1fr 1.1fr;
        gap: 24px;
        padding: 24px;
    }
    @media (max-width: 720px) {
        .aovu-qv-grid { grid-template-columns: 1fr; }
    }
    .aovu-qv-pill {
        padding: 7px 14px;
        border-radius: 9px;
        border: 1.5px solid #dbe2ee;
        background: #fff;
        color: #1e293b;
        font-size: 12px;
        font-weight: 600;
        transition: .16s ease;
    }
    .aovu-qv-pill.is-active {
        border-color: #1150ef;
        background: #eff6ff;
        color: #1150ef;
    }

    /* Floating UX Toast & Back to top */
    .aovu-ux-toast {
        position: fixed;
        top: 86px;
        right: 20px;
        z-index: 1400;
        padding: 12px 18px;
        border-radius: 12px;
        background: #0f172a;
        color: #fff;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 14px 32px rgba(15, 23, 42, .25);
        opacity: 0;
        transform: translateY(-10px);
        pointer-events: none;
        transition: opacity .2s ease, transform .2s ease;
    }
    .aovu-ux-toast.is-visible { opacity: 1; transform: translateY(0); }
    .aovu-ux-toast.is-error { background: #dc2626; }

    .aovu-back-top {
        position: fixed;
        right: 22px;
        bottom: 92px;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        border: 1px solid #dbe2ee;
        background: #fff;
        color: #1150ef;
        font-size: 18px;
        font-weight: 700;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .12);
        display: grid;
        place-items: center;
        z-index: 950;
        opacity: 0;
        pointer-events: none;
        transform: translateY(10px);
        transition: .22s ease;
    }
    .aovu-back-top.is-visible { opacity: 1; pointer-events: auto; transform: translateY(0); }
    .aovu-back-top:hover { background: #1150ef; color: #fff; border-color: #1150ef; }

    /* Quick-view trigger button on product cards */
    .aovu-qv-trigger {
        position: absolute;
        left: 10px;
        right: 10px;
        bottom: 10px;
        z-index: 3;
        height: 36px;
        border: 0;
        border-radius: 999px;
        background: rgba(15, 23, 42, .88);
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        backdrop-filter: blur(6px);
        opacity: 0;
        transform: translateY(6px);
        transition: opacity .2s ease, transform .2s ease, background .2s ease;
    }
    .shop-card:hover .aovu-qv-trigger,
    .aovu-product-card:hover .aovu-qv-trigger,
    .aovu-qv-trigger:focus {
        opacity: 1;
        transform: translateY(0);
    }
    .aovu-qv-trigger:hover { background: #1150ef; }
    @media (hover: none) {
        .aovu-qv-trigger { opacity: 1; transform: none; }
    }
</style>

{{-- Live Search Overlay --}}
<div id="aovuSearchOverlay" class="aovu-search-overlay" aria-hidden="true">
    <div class="aovu-search-panel">
        <form class="aovu-search-bar" action="{{ route('shop.products.index') }}" method="GET">
            <div class="aovu-search-input-wrap">
                <input type="search" id="aovuLiveSearchInput" name="q" placeholder="Tìm áo khoác, áo thun, quần jean, váy trẻ em..." autocomplete="off">
            </div>
            <button type="submit" style="height:48px;padding:0 22px;border:0;border-radius:999px;background:#1150ef;color:#fff;font-size:13px;font-weight:700;">Tìm kiếm</button>
            <button type="button" id="aovuSearchClose" style="width:44px;height:44px;border-radius:50%;border:1px solid #e2e8f0;background:#fff;font-size:20px;color:#475569;">×</button>
        </form>
        <div id="aovuSearchResults" class="aovu-search-results"></div>
    </div>
</div>

{{-- Slide-out Mini-Cart Drawer --}}
<div id="aovuMiniCartBackdrop" class="aovu-drawer-backdrop" aria-hidden="true"></div>
<aside id="aovuMiniCartDrawer" class="aovu-minicart" aria-label="Giỏ hàng nhanh">
    <div class="aovu-minicart-head">
        <strong style="font-size:16px;color:#0f172a;">Giỏ hàng của bạn (<span id="aovuMiniCartHeadCount">0</span>)</strong>
        <button type="button" id="aovuMiniCartClose" style="width:34px;height:34px;border-radius:50%;border:1px solid #e2e8f0;background:#fff;font-size:18px;color:#475569;">×</button>
    </div>
    <div class="aovu-minicart-freeship">
        <div id="aovuMiniCartFreeshipText">Mua từ <strong>499.000₫</strong> để được miễn phí vận chuyển toàn quốc!</div>
        <div class="aovu-freeship-bar"><div id="aovuMiniCartFreeshipFill" class="aovu-freeship-fill" style="width:0%"></div></div>
    </div>
    <div id="aovuMiniCartBody" class="aovu-minicart-body">
        <p style="text-align:center;color:#64748b;padding:36px 0;">Đang tải giỏ hàng...</p>
    </div>
    <div class="aovu-minicart-foot">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <span style="font-size:14px;color:#475569;">Tạm tính</span>
            <strong id="aovuMiniCartSubtotal" style="font-size:18px;color:#1150ef;">0₫</strong>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1.2fr;gap:10px;">
            <a href="{{ route('shop.cart') }}" style="height:44px;border-radius:12px;border:1.5px solid #cbd5e1;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#0f172a;">Xem giỏ hàng</a>
            <a href="{{ route('shop.checkout') }}" style="height:44px;border-radius:12px;background:#1150ef;color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;">Thanh toán ngay</a>
        </div>
    </div>
</aside>

{{-- Quick-View Modal --}}
<div id="aovuQuickViewBackdrop" class="aovu-qv-backdrop" aria-hidden="true">
    <div class="aovu-qv-modal" role="dialog" aria-modal="true" aria-label="Xem nhanh sản phẩm">
        <button type="button" id="aovuQuickViewClose" style="position:absolute;top:14px;right:14px;width:36px;height:36px;border-radius:50%;border:1px solid #e2e8f0;background:#fff;font-size:20px;color:#475569;z-index:5;">×</button>
        <div id="aovuQuickViewContent" style="padding:28px;text-align:center;color:#64748b;">Đang tải sản phẩm...</div>
    </div>
</div>

{{-- Toast & Back-to-top --}}
<div id="aovuUxToast" class="aovu-ux-toast" role="status" aria-live="polite"></div>
<button type="button" id="aovuBackTop" class="aovu-back-top" title="Lên đầu trang" aria-label="Lên đầu trang">↑</button>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.max(0, Number(n || 0))) + '₫';
    const suggestUrl = @json(Route::has('shop.search.suggest') ? route('shop.search.suggest') : null);
    const miniCartUrl = @json(Route::has('shop.cart.mini') ? route('shop.cart.mini') : null);
    const addToCartUrl = @json(Route::has('shop.cart.items.store') ? route('shop.cart.items.store') : null);

    // 1. Floating Toast helper
    const toastEl = document.getElementById('aovuUxToast');
    let toastTimer = null;
    function showToast(message, isError = false) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.toggle('is-error', isError);
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2800);
    }

    // 2. Back to top button
    const backTop = document.getElementById('aovuBackTop');
    window.addEventListener('scroll', () => {
        backTop?.classList.toggle('is-visible', window.scrollY > 360);
    }, { passive: true });
    backTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // 3. Live Search Autocomplete (Canifa style)
    const searchOverlay = document.getElementById('aovuSearchOverlay');
    const searchOpenBtn = document.getElementById('aovuSearchOpen');
    const searchCloseBtn = document.getElementById('aovuSearchClose');
    const searchInput = document.getElementById('aovuLiveSearchInput');
    const searchResults = document.getElementById('aovuSearchResults');
    let searchTimer = null;

    async function fetchSearchSuggest(keyword) {
        if (!suggestUrl || !searchResults) return;
        try {
            const res = await fetch(suggestUrl + '?q=' + encodeURIComponent(keyword), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const data = await res.json();
            let html = '';
            if (Array.isArray(data.recent_keywords) && data.recent_keywords.length > 0) {
                html += '<div style="margin-bottom:10px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;"><span style="font-size:12px;color:#64748b;font-weight:600;">Tìm gần đây:</span>' +
                    data.recent_keywords.map(k => `<a href="${data.search_url.split('?')[0]}?q=${encodeURIComponent(k)}" style="padding:4px 10px;border-radius:999px;background:#f1f5f9;color:#1e293b;font-size:12px;">${k}</a>`).join('') +
                    '</div>';
            }
            const items = Array.isArray(data.products) ? data.products : [];
            if (items.length === 0) {
                html += '<p style="font-size:13px;color:#64748b;margin:10px 0 0;">Không tìm thấy sản phẩm phù hợp với từ khóa này.</p>';
            } else {
                html += '<div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">' + (keyword ? 'Kết quả gợi ý' : 'Sản phẩm nổi bật') + '</div>';
                html += '<div class="aovu-search-grid">' + items.map(p => `
                    <a class="aovu-search-item" href="${p.url}">
                        ${p.image ? `<img src="${p.image}" alt="${p.name}">` : '<div style="width:52px;height:64px;border-radius:8px;background:#f1f5f9;flex-shrink:0;"></div>'}
                        <div style="min-width:0;flex:1;">
                            <div style="font-size:13px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${p.name}</div>
                            <div style="font-size:11px;color:#64748b;margin-top:2px;">${p.category}</div>
                            <div style="margin-top:4px;font-size:13px;font-weight:700;color:#1150ef;">
                                ${formatVnd(p.sale_price)}
                                ${p.sale_price < p.original_price ? `<span style="font-size:11px;color:#94a3b8;text-decoration:line-through;margin-left:6px;font-weight:400;">${formatVnd(p.original_price)}</span>` : ''}
                            </div>
                        </div>
                    </a>
                `).join('') + '</div>';
            }
            searchResults.innerHTML = html;
        } catch (_) {}
    }

    function openSearch() {
        searchOverlay?.classList.add('is-open');
        setTimeout(() => searchInput?.focus(), 60);
        fetchSearchSuggest(searchInput?.value || '');
    }
    function closeSearch() { searchOverlay?.classList.remove('is-open'); }
    searchOpenBtn?.addEventListener('click', openSearch);
    searchCloseBtn?.addEventListener('click', closeSearch);
    searchOverlay?.addEventListener('click', (e) => { if (e.target === searchOverlay) closeSearch(); });
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchSearchSuggest(searchInput.value.trim()), 200);
    });

    // 4. Slide-out Mini-Cart Drawer
    const miniDrawer = document.getElementById('aovuMiniCartDrawer');
    const miniBackdrop = document.getElementById('aovuMiniCartBackdrop');
    const miniClose = document.getElementById('aovuMiniCartClose');
    const miniBody = document.getElementById('aovuMiniCartBody');
    const miniHeadCount = document.getElementById('aovuMiniCartHeadCount');
    const miniSubtotal = document.getElementById('aovuMiniCartSubtotal');
    const miniFreeshipText = document.getElementById('aovuMiniCartFreeshipText');
    const miniFreeshipFill = document.getElementById('aovuMiniCartFreeshipFill');
    const headerCartBadge = document.getElementById('aovuHeaderCartCount');

    function renderMiniCart(data) {
        const count = Number(data.count || 0);
        if (miniHeadCount) miniHeadCount.textContent = String(count);
        if (headerCartBadge) {
            headerCartBadge.textContent = String(count);
            headerCartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
        }
        if (miniSubtotal) miniSubtotal.textContent = formatVnd(data.subtotal || 0);

        const threshold = Number(data.free_shipping_threshold || 499000);
        const remaining = Number(data.remaining_for_freeship || 0);
        const pct = Math.min(100, Math.round(((threshold - remaining) / Math.max(1, threshold)) * 100));
        if (miniFreeshipFill) miniFreeshipFill.style.width = pct + '%';
        if (miniFreeshipText) {
            miniFreeshipText.innerHTML = remaining <= 0 && count > 0
                ? '<strong style="color:#16a34a;">🎉 Chúc mừng! Đơn hàng của bạn được MIỄN PHÍ VẬN CHUYỂN.</strong>'
                : `Mua thêm <strong>${formatVnd(remaining)}</strong> để được <strong>MIỄN PHÍ VẬN CHUYỂN</strong>!`;
        }

        const items = Array.isArray(data.items) ? data.items : [];
        if (!miniBody) return;
        if (items.length === 0) {
            miniBody.innerHTML = '<div style="text-align:center;padding:48px 16px;color:#64748b;"><div style="font-size:34px;margin-bottom:10px;">🛍️</div><div style="font-weight:700;color:#0f172a;margin-bottom:6px;">Giỏ hàng đang trống</div><p style="font-size:13px;margin:0;">Hãy chọn thêm sản phẩm yêu thích của bạn nhé!</p></div>';
            return;
        }
        miniBody.innerHTML = items.map(item => `
            <div class="aovu-minicart-item">
                ${item.image ? `<img src="${item.image}" alt="${item.name}">` : '<div style="width:68px;height:84px;border-radius:10px;background:#f1f5f9;flex-shrink:0;"></div>'}
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;">
                        <a href="${item.url}" style="font-size:13px;font-weight:700;color:#0f172a;line-height:1.35;">${item.name}</a>
                        <button type="button" data-mini-remove="${item.remove_url}" style="border:0;background:none;color:#94a3b8;font-size:16px;line-height:1;padding:0 4px;" title="Xóa">×</button>
                    </div>
                    ${item.variant_label ? `<div style="font-size:11px;color:#64748b;margin-top:3px;">${item.variant_label}</div>` : ''}
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;">
                        <div class="aovu-qty-mini">
                            <button type="button" data-mini-qty="${item.update_url}" data-qty="${Math.max(1, item.quantity - 1)}">−</button>
                            <span>${item.quantity}</span>
                            <button type="button" data-mini-qty="${item.update_url}" data-qty="${item.quantity + 1}">+</button>
                        </div>
                        <strong style="font-size:13px;color:#1150ef;">${formatVnd(item.line_total)}</strong>
                    </div>
                </div>
            </div>
        `).join('');
    }

    async function refreshMiniCart() {
        if (!miniCartUrl) return;
        try {
            const res = await fetch(miniCartUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (res.ok) renderMiniCart(await res.json());
        } catch (_) {}
    }

    function openMiniCart() {
        miniDrawer?.classList.add('is-open');
        miniBackdrop?.classList.add('is-open');
        refreshMiniCart();
    }
    function closeMiniCart() {
        miniDrawer?.classList.remove('is-open');
        miniBackdrop?.classList.remove('is-open');
    }

    miniClose?.addEventListener('click', closeMiniCart);
    miniBackdrop?.addEventListener('click', closeMiniCart);
    document.querySelector('.aovu-cart')?.addEventListener('click', function(e) {
        if (window.location.pathname === '/cart') return;
        e.preventDefault();
        openMiniCart();
    });

    miniBody?.addEventListener('click', async function(e) {
        const qtyBtn = e.target.closest('[data-mini-qty]');
        if (qtyBtn) {
            const url = qtyBtn.dataset.miniQty;
            const qty = Number(qtyBtn.dataset.qty || 1);
            await fetch(url, {
                method: 'PATCH',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin',
                body: JSON.stringify({ quantity: qty })
            });
            refreshMiniCart();
            return;
        }
        const rmBtn = e.target.closest('[data-mini-remove]');
        if (rmBtn) {
            await fetch(rmBtn.dataset.miniRemove, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin'
            });
            showToast('Đã xóa sản phẩm khỏi giỏ hàng.');
            refreshMiniCart();
        }
    });

    refreshMiniCart();

    // 5. Quick-View Modal (Canifa style)
    const qvBackdrop = document.getElementById('aovuQuickViewBackdrop');
    const qvClose = document.getElementById('aovuQuickViewClose');
    const qvContent = document.getElementById('aovuQuickViewContent');

    function closeQuickView() { qvBackdrop?.classList.remove('is-open'); }
    qvClose?.addEventListener('click', closeQuickView);
    qvBackdrop?.addEventListener('click', (e) => { if (e.target === qvBackdrop) closeQuickView(); });

    async function openQuickView(productId) {
        if (!qvBackdrop || !qvContent) return;
        qvContent.innerHTML = '<div style="padding:48px;text-align:center;color:#64748b;">Đang tải thông tin sản phẩm...</div>';
        qvBackdrop.classList.add('is-open');

        try {
            const res = await fetch(`/shop/${productId}/quick-view`, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('Không thể tải sản phẩm.');
            const p = await res.json();
            const hasVariants = Array.isArray(p.variants) && p.variants.length > 0;
            const selectedAttrs = {};

            const attrHtml = hasVariants
                ? Object.entries(p.variant_attributes || {}).map(([name, vals]) => `
                    <div style="margin-top:12px;">
                        <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">${name}</div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            ${vals.map(v => `<button type="button" class="aovu-qv-pill" data-qv-attr="${name}" data-qv-val="${v}">${v}</button>`).join('')}
                        </div>
                    </div>
                `).join('')
                : '';

            qvContent.innerHTML = `
                <div class="aovu-qv-grid" style="text-align:left;">
                    <div>
                        <div style="border-radius:14px;overflow:hidden;background:#f5f7fb;aspect-ratio:4/5;">
                            ${p.images?.[0] ? `<img id="qvMainImg" src="${p.images[0]}" alt="${p.name}" style="width:100%;height:100%;object-fit:cover;">` : ''}
                        </div>
                        ${(p.images || []).length > 1 ? `<div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">${p.images.map((src, i) => `<img src="${src}" data-qv-thumb="${src}" style="width:54px;height:64px;border-radius:8px;object-fit:cover;cursor:pointer;border:2px solid ${i === 0 ? '#1150ef' : '#e2e8f0'};">`).join('')}</div>` : ''}
                    </div>
                    <div style="display:flex;flex-direction:column;">
                        <div style="font-size:11px;font-weight:700;color:#1150ef;text-transform:uppercase;">${p.category}</div>
                        <h3 style="margin:6px 0;font-size:20px;line-height:1.3;color:#0f172a;">${p.name}</h3>
                        <div style="font-size:12px;color:#64748b;">Mã: ${p.sku}</div>
                        <div style="margin:12px 0;display:flex;align-items:baseline;gap:10px;">
                            <strong id="qvPrice" style="font-size:22px;color:#1150ef;">${formatVnd(p.sale_price)}</strong>
                            ${p.sale_price < p.original_price ? `<span style="font-size:14px;color:#94a3b8;text-decoration:line-through;">${formatVnd(p.original_price)}</span>` : ''}
                        </div>
                        ${p.description ? `<p style="font-size:13px;color:#475569;line-height:1.55;margin:0 0 8px;">${p.description}</p>` : ''}
                        ${attrHtml}
                        <div id="qvStockHint" style="margin-top:12px;font-size:12px;color:#64748b;">
                            ${hasVariants ? 'Vui lòng chọn đầy đủ phân loại để thêm vào giỏ.' : (p.stock > 0 ? `Còn ${p.stock} sản phẩm` : 'Tạm hết hàng')}
                        </div>
                        <div style="display:flex;gap:10px;align-items:center;margin-top:16px;">
                            <input type="number" id="qvQty" value="1" min="1" max="100" style="width:74px;height:44px;border:1.5px solid #cbd5e1;border-radius:10px;text-align:center;font-weight:700;">
                            <button type="button" id="qvAddBtn" ${hasVariants || p.stock < 1 ? 'disabled' : ''} style="flex:1;height:44px;border:0;border-radius:12px;background:#1150ef;color:#fff;font-size:13px;font-weight:700;opacity:${hasVariants || p.stock < 1 ? '.5' : '1'};">Thêm vào giỏ hàng</button>
                        </div>
                        <a href="${p.url}" style="margin-top:12px;font-size:12px;color:#1150ef;text-decoration:underline;text-align:center;">Xem chi tiết đầy đủ sản phẩm →</a>
                    </div>
                </div>
            `;

            qvContent.querySelectorAll('[data-qv-thumb]').forEach(img => {
                img.addEventListener('click', () => {
                    const main = document.getElementById('qvMainImg');
                    if (main) main.src = img.dataset.qvThumb;
                });
            });

            let matchedVariant = null;
            const addBtn = document.getElementById('qvAddBtn');
            const stockHint = document.getElementById('qvStockHint');
            const priceEl = document.getElementById('qvPrice');

            qvContent.querySelectorAll('[data-qv-attr]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const attr = btn.dataset.qvAttr;
                    selectedAttrs[attr] = btn.dataset.qvVal;
                    qvContent.querySelectorAll(`[data-qv-attr="${attr}"]`).forEach(b => b.classList.remove('is-active'));
                    btn.classList.add('is-active');

                    const needed = Object.keys(p.variant_attributes || {});
                    if (needed.every(k => selectedAttrs[k])) {
                        matchedVariant = p.variants.find(v => needed.every(k => String(v.attributes?.[k] ?? '') === String(selectedAttrs[k])));
                        if (matchedVariant && matchedVariant.stock > 0) {
                            if (priceEl) priceEl.textContent = formatVnd(matchedVariant.price);
                            if (stockHint) stockHint.innerHTML = `<span style="color:#16a34a;font-weight:600;">Còn ${matchedVariant.stock} sản phẩm</span>`;
                            if (addBtn) { addBtn.disabled = false; addBtn.style.opacity = '1'; }
                        } else {
                            if (stockHint) stockHint.innerHTML = '<span style="color:#dc2626;font-weight:600;">Phân loại này tạm hết hàng.</span>';
                            if (addBtn) { addBtn.disabled = true; addBtn.style.opacity = '.5'; }
                        }
                    }
                });
            });

            addBtn?.addEventListener('click', async () => {
                if (!addToCartUrl) return;
                const qty = Math.max(1, Number(document.getElementById('qvQty')?.value || 1));
                addBtn.disabled = true;
                addBtn.textContent = 'Đang thêm...';
                try {
                    const r = await fetch(addToCartUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        credentials: 'same-origin',
                        body: JSON.stringify({ product_id: p.id, variant_id: matchedVariant?.id ?? null, quantity: qty })
                    });
                    const resp = await r.json();
                    if (!r.ok || !resp.success) throw new Error(resp.message || 'Không thể thêm vào giỏ hàng.');
                    closeQuickView();
                    showToast('✓ Đã thêm vào giỏ hàng!');
                    openMiniCart();
                } catch (err) {
                    showToast(err.message || 'Có lỗi xảy ra.', true);
                    addBtn.disabled = false;
                    addBtn.textContent = 'Thêm vào giỏ hàng';
                }
            });
        } catch (err) {
            qvContent.innerHTML = `<div style="padding:36px;color:#dc2626;">${err.message || 'Không thể tải sản phẩm.'}</div>`;
        }
    }

    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('[data-quick-view]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            openQuickView(trigger.dataset.quickView);
        }
    });

    // 6. Smooth AJAX Wishlist toggle (no page reload!)
    document.addEventListener('submit', async function(e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        // Wishlist toggle
        if (/\/yeu-thich\/\d+\/toggle$/.test(form.action)) {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    credentials: 'same-origin'
                });
                if (!res.ok) { form.submit(); return; }
                const data = await res.json();
                if (btn) {
                    const added = Boolean(data.added);
                    if (btn.textContent.trim().length <= 3) {
                        btn.textContent = added ? '♥' : '♡';
                        btn.style.color = added ? '#e11d48' : '#64748b';
                        btn.style.background = added ? '#fff1f2' : 'rgba(255,255,255,.92)';
                        btn.style.borderColor = added ? '#fda4af' : '#e2e8f0';
                    } else {
                        btn.textContent = added ? '♥ Đã lưu vào danh sách yêu thích (Nhấn để bỏ)' : '♡ Thêm vào danh sách yêu thích';
                        btn.style.color = added ? '#e11d48' : '';
                        btn.style.background = added ? '#fff1f2' : '#fff';
                        btn.style.borderColor = added ? '#fda4af' : '';
                    }
                }
                showToast(data.message || (data.added ? 'Đã thêm vào yêu thích ♥' : 'Đã bỏ khỏi yêu thích'));
            } catch (_) {
                form.submit();
            }
            return;
        }

        // Smooth AJAX Add-to-Cart on product detail page
        if (/\/cart\/items$/.test(form.action)) {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const fd = new FormData(form);
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    credentials: 'same-origin',
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Không thể thêm vào giỏ hàng.');
                showToast('✓ Đã thêm sản phẩm vào giỏ hàng!');
                openMiniCart();
            } catch (err) {
                showToast(err.message || 'Vui lòng kiểm tra lại phân loại/số lượng.', true);
            } finally {
                if (btn) btn.disabled = false;
            }
        }
    });

    // Escape closes overlays
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSearch();
            closeMiniCart();
            closeQuickView();
        }
    });
});
</script>
