<?php

use App\Http\Controllers\AccountAddressController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoyaltyController as AdminLoyaltyController;
use App\Http\Controllers\Admin\NewsArticleController;
use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsCommentController as AdminNewsCommentController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RefundWalletController;
use App\Http\Controllers\Admin\ReturnRequestController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SearchAnalyticsController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SupportChatController as AdminSupportChatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PromotionPageController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SePayPaymentController;
use App\Http\Controllers\SePayWebhookController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WishlistController;
use App\Models\Banner;
use App\Models\Category;
use App\Models\NewsArticle;
use App\Models\Product;
use App\Services\ProductRecommendationService;
use App\Services\PromotionPricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});
Route::post('/webhooks/sepay', SePayWebhookController::class)->name('sepay.webhook');
Route::middleware('auth')->group(function () {
    Route::get('/sepay/payment/{reference}', [SePayPaymentController::class, 'show'])->name('sepay.payment');
    Route::get('/sepay/payment/{reference}/status', [SePayPaymentController::class, 'status'])->name('sepay.status');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/account', [AuthController::class, 'profile'])->name('account.profile');
    Route::put('/account', [AuthController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AuthController::class, 'updatePassword'])->name('account.password.update');

    Route::get('/account/addresses', [AccountAddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/account/addresses', [AccountAddressController::class, 'store'])->name('account.addresses.store');
    Route::match(['put', 'patch'], '/account/addresses/{address}', [AccountAddressController::class, 'update'])
        ->whereNumber('address')
        ->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountAddressController::class, 'destroy'])
        ->whereNumber('address')
        ->name('account.addresses.destroy');
    Route::match(['patch', 'post'], '/account/addresses/{address}/default', [AccountAddressController::class, 'setDefault'])
        ->whereNumber('address')
        ->name('account.addresses.default');

    Route::get('/orders', [AccountOrderController::class, 'index'])->name('account.orders.index');
    Route::get('/tai-khoan/don-hang', [AccountOrderController::class, 'index'])->name('account.orders.vn');
    Route::get('/orders/{order}', [AccountOrderController::class, 'show'])
        ->whereNumber('order')
        ->name('account.orders.show');
    Route::post('/orders/{order}/cancel', [AccountOrderController::class, 'cancel'])
        ->whereNumber('order')
        ->middleware('throttle:20,1')
        ->name('account.orders.cancel');
    Route::post('/orders/{order}/confirm-received', [AccountOrderController::class, 'confirmReceived'])
        ->whereNumber('order')
        ->middleware('throttle:20,1')
        ->name('account.orders.confirm-received');
    Route::post('/orders/{order}/reviews', [AccountOrderController::class, 'storeReview'])
        ->whereNumber('order')
        ->middleware('throttle:20,1')
        ->name('account.orders.reviews.store');
    Route::post('/orders/{order}/returns', [AccountOrderController::class, 'storeReturnRequest'])
        ->whereNumber('order')
        ->middleware('throttle:15,1')
        ->name('account.orders.returns.store');

    Route::get('/tich-diem', [LoyaltyController::class, 'index'])->name('loyalty.index');
    Route::post('/tich-diem/doi-qua', [LoyaltyController::class, 'redeem'])
        ->middleware('throttle:20,1')
        ->name('loyalty.redeem');

    Route::get('/vi-tien', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/vi-tien/nap-tien', [WalletController::class, 'topup'])
        ->middleware('throttle:20,1')
        ->name('wallet.topup');
    Route::post('/vi-tien/pin', [WalletController::class, 'updatePin'])
        ->middleware('throttle:10,1')
        ->name('wallet.pin');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
});

Route::get('/', function (PromotionPricingService $pricing, ProductRecommendationService $recommendations) {
    $banners = Schema::hasTable('banners')
        ? Banner::query()->active()->ordered()->get()
        : collect();

    // 1. Sản phẩm nổi bật: được đánh dấu noi_bat = 1, ưu tiên lượt bán & lượt xem cao.
    $featuredProducts = Product::query()
        ->with(['category', 'images'])
        ->where('trang_thai', true)
        ->where('noi_bat', true)
        ->orderByDesc('da_ban')
        ->orderByDesc('luot_xem')
        ->orderByDesc('id')
        ->limit(5)
        ->get();

    // 2. Sản phẩm khuyến mãi: đang giảm giá trực tiếp (gia_khuyen_mai < gia_san_pham) hoặc có chương trình khuyến mãi hoạt động.
    $allActiveForPromo = Product::query()
        ->with(['category', 'images'])
        ->where('trang_thai', true)
        ->get();
    $allPromoQuotes = $allActiveForPromo->isNotEmpty()
        ? $pricing->quotes($allActiveForPromo)
        : [];
    $promoEffectiveQuotes = [];
    foreach ($allActiveForPromo as $product) {
        $quote = $allPromoQuotes[$product->id] ?? [
            'original_price' => (int) $product->gia_san_pham,
            'sale_price' => (int) $product->gia_san_pham,
            'discount_percent' => 0,
        ];
        $original = (int) ($quote['original_price'] ?? $product->gia_san_pham);
        $promoSale = (int) ($quote['sale_price'] ?? $original);
        $directSale = (int) ($product->gia_khuyen_mai ?? 0);
        if ($directSale > 0 && $directSale < $promoSale) {
            $promoSale = $directSale;
        }
        $discountPercent = ($original > 0 && $promoSale < $original)
            ? round((($original - $promoSale) / $original) * 100, 1)
            : 0;
        $promoEffectiveQuotes[$product->id] = array_merge($quote, [
            'original_price' => $original,
            'sale_price' => $promoSale,
            'discount_percent' => $discountPercent,
        ]);
    }
    $promoProducts = $allActiveForPromo
        ->filter(function (Product $product) use ($promoEffectiveQuotes): bool {
            $quote = $promoEffectiveQuotes[$product->id] ?? null;

            return $quote !== null && (int) $quote['sale_price'] < (int) $quote['original_price'];
        })
        ->sortByDesc(fn (Product $product): float => (float) ($promoEffectiveQuotes[$product->id]['discount_percent'] ?? 0))
        ->take(5)
        ->values();

    // 3. Sản phẩm bán chạy: chỉ lấy sản phẩm có lượt bán > 0, xếp hạng từ cao đến thấp.
    $bestSellingProducts = Product::query()
        ->with(['category', 'images'])
        ->where('trang_thai', true)
        ->where('da_ban', '>', 0)
        ->orderByDesc('da_ban')
        ->orderByDesc('luot_xem')
        ->orderByDesc('id')
        ->limit(5)
        ->get();

    // 4. Sản phẩm mới nhất: sắp xếp theo ngày nhập kho gần nhất.
    $latestProducts = Product::query()
        ->with(['category', 'images'])
        ->where('trang_thai', true)
        ->orderByDesc('ngay_nhap')
        ->orderByDesc('id')
        ->limit(5)
        ->get();

    // 5. Gợi ý dành riêng cho bạn: ưu tiên danh mục/sản phẩm đã xem gần đây, hạn chế trùng với mục trên.
    $shownIds = $featuredProducts->pluck('id')
        ->merge($promoProducts->pluck('id'))
        ->merge($bestSellingProducts->pluck('id'))
        ->merge($latestProducts->pluck('id'))
        ->unique()
        ->values()
        ->all();
    $recommendedProducts = $recommendations->personalizedRecommendations(request(), 5, $shownIds);

    $homeQuotes = $promoEffectiveQuotes;

    $homeCategories = collect();
    if (Schema::hasTable('danh_mucs')) {
        $allCats = Category::query()->where('trang_thai', true)->orderBy('ten_danh_muc')->get();
        $childrenByParent = $allCats->groupBy('danh_muc_cha_id');
        $countsByCat = [];
        $imagesByCat = [];

        if (Schema::hasTable('san_phams')) {
            $countsByCat = DB::table('san_phams')
                ->where('trang_thai', true)
                ->whereNotNull('danh_muc_id')
                ->groupBy('danh_muc_id')
                ->selectRaw('danh_muc_id, COUNT(*) as aggregate')
                ->pluck('aggregate', 'danh_muc_id')
                ->map(fn ($count): int => (int) $count)
                ->all();

            $productImgs = DB::table('san_phams')
                ->where('trang_thai', true)
                ->whereNotNull('danh_muc_id')
                ->whereNotNull('hinh_anh')
                ->where('hinh_anh', '!=', '')
                ->orderByDesc('noi_bat')
                ->orderByDesc('id')
                ->get(['danh_muc_id', 'hinh_anh']);

            foreach ($productImgs as $row) {
                $cid = (int) $row->danh_muc_id;
                if (! isset($imagesByCat[$cid])) {
                    $imagesByCat[$cid] = (string) $row->hinh_anh;
                }
            }
        }

        $homeCategories = $allCats
            ->filter(fn (Category $cat): bool => $cat->danh_muc_cha_id === null)
            ->values()
            ->map(function (Category $cat) use ($childrenByParent, $countsByCat, $imagesByCat): Category {
                $children = $childrenByParent->get($cat->id, collect())->values();
                $ids = array_merge([(int) $cat->id], $children->pluck('id')->map(fn ($id): int => (int) $id)->all());
                $total = 0;
                $cover = null;
                foreach ($ids as $id) {
                    $total += $countsByCat[$id] ?? 0;
                    if ($cover === null && isset($imagesByCat[$id])) {
                        $cover = $imagesByCat[$id];
                    }
                }
                $cat->setRelation('children', $children);
                $cat->setAttribute('total_products_count', $total);
                $cat->setAttribute('cover_image', $cover);

                return $cat;
            });
    }

    $latestArticles = Schema::hasTable('news_articles')
        ? NewsArticle::query()
            ->with('category')
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
        : collect();

    return view('client.home', compact(
        'banners',
        'homeCategories',
        'featuredProducts',
        'promoProducts',
        'bestSellingProducts',
        'latestProducts',
        'recommendedProducts',
        'homeQuotes',
        'latestArticles'
    ));
})->name('home');

// Trang liên hệ & chính sách AOVU Shop
Route::get('/lien-he', [ContactController::class, 'index'])->name('contact');
Route::post('/lien-he', [ContactController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('contact.store');
Route::view('/chinh-sach', 'client.policies')->name('policies');
Route::get('/shop', [StorefrontController::class, 'index'])->name('shop.products.index');
Route::get('/shop/search-suggest', [StorefrontController::class, 'searchSuggest'])
    ->middleware('throttle:90,1')
    ->name('shop.search.suggest');
Route::delete('/shop/search-history', [StorefrontController::class, 'clearSearchHistory'])->name('shop.search-history.clear');
Route::get('/shop/{product}/quick-view', [StorefrontController::class, 'quickView'])
    ->whereNumber('product')
    ->middleware('throttle:90,1')
    ->name('shop.products.quick-view');
Route::get('/shop/{product}', [StorefrontController::class, 'show'])
    ->whereNumber('product')
    ->name('shop.products.show');
Route::get('/tin-tuc', [NewsController::class, 'index'])->name('news.index');
Route::get('/tin-tuc/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::middleware('auth')->group(function (): void {
    Route::post('/tin-tuc/{slug}/binh-luan', [NewsController::class, 'storeComment'])
        ->middleware('throttle:20,1')
        ->name('news.comments.store');
    Route::post('/tin-tuc/{slug}/binh-luan/{comment}/tra-loi', [NewsController::class, 'replyComment'])
        ->whereNumber('comment')
        ->middleware('throttle:20,1')
        ->name('news.comments.reply');
    Route::patch('/tin-tuc/{slug}/binh-luan/{comment}', [NewsController::class, 'updateComment'])
        ->whereNumber('comment')
        ->middleware('throttle:20,1')
        ->name('news.comments.update');
    Route::delete('/tin-tuc/{slug}/binh-luan/{comment}', [NewsController::class, 'destroyComment'])
        ->whereNumber('comment')
        ->middleware('throttle:20,1')
        ->name('news.comments.destroy');
});
Route::get('/khuyen-mai', [PromotionPageController::class, 'index'])->name('promotions.index');
Route::post('/khuyen-mai/luu-ma/{voucher}', [PromotionPageController::class, 'saveVoucher'])
    ->whereNumber('voucher')
    ->middleware('throttle:30,1')
    ->name('promotions.vouchers.save');
Route::get('/yeu-thich', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/yeu-thich/{product}/toggle', [WishlistController::class, 'toggle'])
    ->whereNumber('product')
    ->middleware('throttle:60,1')
    ->name('wishlist.toggle');
Route::post('/cart/items', [StorefrontController::class, 'addToCart'])->name('shop.cart.items.store');
Route::get('/cart/mini', [StorefrontController::class, 'miniCart'])
    ->middleware('throttle:90,1')
    ->name('shop.cart.mini');
Route::get('/cart', [StorefrontController::class, 'cart'])->name('shop.cart');
Route::patch('/cart/items/{item}', [StorefrontController::class, 'updateCart'])->name('shop.cart.items.update');
Route::patch('/cart/items/{item}/selection', [StorefrontController::class, 'updateCartSelection'])->name('shop.cart.items.selection');
Route::patch('/cart/selection', [StorefrontController::class, 'toggleCartSelectAll'])->name('shop.cart.selection');
Route::delete('/cart/items/{item}', [StorefrontController::class, 'removeFromCart'])->name('shop.cart.items.destroy');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('shop.checkout');
Route::post('/checkout/shipping-fee', [StorefrontController::class, 'previewShippingFee'])
    ->middleware('throttle:30,1')
    ->name('shop.checkout.shipping-fee');
Route::get('/checkout/ghn/locations', [StorefrontController::class, 'ghnLocations'])
    ->middleware('throttle:60,1')
    ->name('shop.checkout.ghn-locations');
Route::post('/checkout/voucher', [StorefrontController::class, 'applyVoucher'])
    ->middleware('throttle:20,1')
    ->name('shop.checkout.voucher.apply');
Route::post('/checkout/voucher/remove', [StorefrontController::class, 'removeVoucher'])
    ->middleware('throttle:20,1')
    ->name('shop.checkout.voucher.remove');
Route::post('/checkout', [StorefrontController::class, 'placeOrder'])->name('shop.checkout.store');
Route::get('/checkout/vnpay/return', [StorefrontController::class, 'vnpayReturn'])
    ->name('shop.checkout.vnpay.return');
Route::get('/checkout/vnpay/ipn', [StorefrontController::class, 'vnpayIpn'])
    ->name('shop.checkout.vnpay.ipn');
Route::post('/checkout/vnpay/{orderCode}/retry', [StorefrontController::class, 'retryVnPay'])
    ->middleware('throttle:15,1')
    ->name('shop.checkout.vnpay.retry');
Route::post('/checkout/vnpay/{orderCode}/cancel', [StorefrontController::class, 'cancelVnPay'])
    ->middleware('throttle:15,1')
    ->name('shop.checkout.vnpay.cancel');
Route::get('/checkout/success', [StorefrontController::class, 'orderConfirmation'])->name('shop.checkout.success');

Route::get('/support-chat', [SupportChatController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('support-chat.index');
Route::post('/support-chat/messages', [SupportChatController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('support-chat.store');

Route::get('/notifications/poll', [NotificationController::class, 'poll'])
    ->middleware('throttle:60,1')
    ->name('notifications.poll');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', DashboardController::class)->name('admin.dashboard');
    Route::prefix('/admin/support-chat')->name('admin.support-chat.')->group(function () {
        Route::get('/', [AdminSupportChatController::class, 'index'])->name('index');
        Route::get('/customers', [AdminSupportChatController::class, 'customers'])->name('customers');
        Route::get('/customers/{customer}/orders', [AdminSupportChatController::class, 'orders'])
            ->whereNumber('customer')
            ->name('customers.orders');
        Route::get('/orders/{order}/items', [AdminSupportChatController::class, 'orderItems'])
            ->whereNumber('order')
            ->name('orders.items');
        Route::post('/conversations/{conversation}/return-requests', [ReturnRequestController::class, 'storeFromConversation'])
            ->whereNumber('conversation')
            ->middleware('throttle:20,1')
            ->name('return-requests.store');
        Route::get('/conversations/{conversation}/messages', [AdminSupportChatController::class, 'messages'])
            ->whereNumber('conversation')
            ->middleware('throttle:60,1')
            ->name('messages');
        Route::post('/conversations/{conversation}/messages', [AdminSupportChatController::class, 'storeMessage'])
            ->whereNumber('conversation')
            ->middleware('throttle:30,1')
            ->name('messages.store');
        Route::patch('/conversations/{conversation}/status', [AdminSupportChatController::class, 'updateStatus'])
            ->whereNumber('conversation')
            ->middleware('throttle:30,1')
            ->name('status.update');
    });

    // Quản lý danh mục
    Route::resource('/admin/categories', CategoryController::class)
        ->names([
            'index' => 'admin.categories.index',
            'create' => 'admin.categories.create',
            'show' => 'admin.categories.show',
            'store' => 'admin.categories.store',
            'edit' => 'admin.categories.edit',
            'update' => 'admin.categories.update',
            'destroy' => 'admin.categories.destroy',
        ]);

    // Quản lý sản phẩm
    Route::resource('/admin/products', ProductController::class)
        ->names([
            'index' => 'admin.products.index',
            'create' => 'admin.products.create',
            'show' => 'admin.products.show',
            'store' => 'admin.products.store',
            'edit' => 'admin.products.edit',
            'update' => 'admin.products.update',
            'destroy' => 'admin.products.destroy',
        ]);

    // Quản lý đơn hàng
    Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/admin/orders/{order}', [OrderController::class, 'show'])
        ->whereNumber('order')
        ->name('admin.orders.show');
    Route::get('/admin/orders/{order}/print', [OrderController::class, 'printInvoice'])
        ->whereNumber('order')
        ->name('admin.orders.print');
    Route::get('/admin/orders/{order}/edit', [OrderController::class, 'edit'])
        ->whereNumber('order')
        ->name('admin.orders.edit');
    Route::put('/admin/orders/{order}', [OrderController::class, 'update'])
        ->whereNumber('order')
        ->name('admin.orders.update');

    // Quản lý người dùng
    Route::get('/admin/users/export', [UserController::class, 'export'])->name('admin.users.export');
    Route::post('/admin/users/bulk-action', [UserController::class, 'bulkAction'])->name('admin.users.bulk-action');
    Route::resource('/admin/users', UserController::class)->names('admin.users');
    Route::patch('/admin/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
        ->whereNumber('user')
        ->name('admin.users.toggle-status');
    Route::post('/admin/users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->whereNumber('user')
        ->name('admin.users.reset-password');
    Route::post('/admin/users/{user}/admin-note', [UserController::class, 'updateAdminNote'])
        ->whereNumber('user')
        ->name('admin.users.admin-note');
    Route::post('/admin/users/{user}/addresses', [UserController::class, 'storeAddress'])
        ->whereNumber('user')
        ->name('admin.users.addresses.store');
    Route::delete('/admin/users/{user}/addresses/{address}', [UserController::class, 'destroyAddress'])
        ->whereNumber(['user', 'address'])
        ->name('admin.users.addresses.destroy');
    Route::patch('/admin/users/{user}/addresses/{address}/default', [UserController::class, 'setDefaultAddress'])
        ->whereNumber(['user', 'address'])
        ->name('admin.users.addresses.default');

    // Khuyến mãi tự động
    Route::resource('/admin/promotions', PromotionController::class)->names('admin.promotions');

    // Mã giảm giá (Voucher): khai báo route tĩnh trước resource để tránh xung đột {voucher}.
    Route::get('/admin/vouchers/export', [VoucherController::class, 'export'])
        ->name('admin.vouchers.export');
    Route::delete('/admin/vouchers/bulk-destroy', [VoucherController::class, 'bulkDestroy'])
        ->name('admin.vouchers.bulk-destroy');
    Route::patch('/admin/vouchers/{voucher}/toggle', [VoucherController::class, 'toggleStatus'])
        ->whereNumber('voucher')
        ->name('admin.vouchers.toggle');
    Route::resource('/admin/vouchers', VoucherController::class)
        ->except(['show'])
        ->names('admin.vouchers');

    Route::resource('/admin/banners', BannerController::class)->names('admin.banners');

    // Quản lý đổi trả
    Route::get('/admin/returns', [ReturnRequestController::class, 'index'])->name('admin.returns.index');
    Route::get('/admin/returns/create', [ReturnRequestController::class, 'create'])->name('admin.returns.create');
    Route::post('/admin/returns', [ReturnRequestController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('admin.returns.store');
    Route::get('/admin/returns/{returnRequest}', [ReturnRequestController::class, 'show'])
        ->whereNumber('returnRequest')
        ->name('admin.returns.show');
    Route::get('/admin/returns/{returnRequest}/edit', [ReturnRequestController::class, 'edit'])
        ->whereNumber('returnRequest')
        ->name('admin.returns.edit');
    Route::put('/admin/returns/{returnRequest}', [ReturnRequestController::class, 'update'])
        ->whereNumber('returnRequest')
        ->name('admin.returns.update');

    Route::get('/admin/finance/refunds', [RefundWalletController::class, 'index'])
        ->name('admin.finance.refunds.index');
    Route::post('/admin/finance/refunds/{returnRequest}/confirm-manual-payment', [RefundWalletController::class, 'confirmManualPayment'])
        ->whereNumber('returnRequest')
        ->name('admin.finance.refunds.confirm-manual-payment');

    Route::get('/admin/wallets', [AdminWalletController::class, 'index'])->name('admin.wallets.index');
    Route::patch('/admin/wallets/{wallet}/toggle-lock', [AdminWalletController::class, 'toggleLock'])
        ->whereNumber('wallet')
        ->name('admin.wallets.toggle-lock');
    Route::post('/admin/wallets/{wallet}/adjust', [AdminWalletController::class, 'adjust'])
        ->whereNumber('wallet')
        ->name('admin.wallets.adjust');

    Route::get('/admin/loyalty', [AdminLoyaltyController::class, 'index'])->name('admin.loyalty.index');
    Route::post('/admin/loyalty', [AdminLoyaltyController::class, 'store'])->name('admin.loyalty.store');
    Route::patch('/admin/loyalty/{reward}/toggle', [AdminLoyaltyController::class, 'toggle'])
        ->whereNumber('reward')
        ->name('admin.loyalty.toggle');
    Route::delete('/admin/loyalty/{reward}', [AdminLoyaltyController::class, 'destroy'])
        ->whereNumber('reward')
        ->name('admin.loyalty.destroy');

    Route::get('/admin/search-analytics', [SearchAnalyticsController::class, 'index'])->name('admin.search-analytics.index');

    Route::get('/admin/contacts', [AdminContactMessageController::class, 'index'])->name('admin.contacts.index');
    Route::patch('/admin/contacts/{contact}', [AdminContactMessageController::class, 'update'])
        ->whereNumber('contact')
        ->name('admin.contacts.update');

    Route::get('/admin/settings', [SettingController::class, 'index'])->name('admin.settings.index');
    Route::put('/admin/settings', [SettingController::class, 'update'])->name('admin.settings.update');

    Route::get('/admin/reviews', [ReviewController::class, 'index'])->name('admin.reviews.index');
    Route::get('/admin/reviews/{review}', [ReviewController::class, 'show'])
        ->whereNumber('review')
        ->name('admin.reviews.show');
    Route::put('/admin/reviews/{review}', [ReviewController::class, 'update'])
        ->whereNumber('review')
        ->name('admin.reviews.update');

    Route::get('/admin/news-comments', [AdminNewsCommentController::class, 'index'])
        ->name('admin.news-comments.index');
    Route::patch('/admin/news-comments/{comment}/status', [AdminNewsCommentController::class, 'updateStatus'])
        ->whereNumber('comment')
        ->name('admin.news-comments.status');
    Route::post('/admin/news-comments/{comment}/replies', [AdminNewsCommentController::class, 'reply'])
        ->whereNumber('comment')
        ->middleware('throttle:30,1')
        ->name('admin.news-comments.reply');
    Route::delete('/admin/news-comments/{comment}', [AdminNewsCommentController::class, 'destroy'])
        ->whereNumber('comment')
        ->name('admin.news-comments.destroy');

    Route::get('/admin/news/{article}/preview', [NewsArticleController::class, 'preview'])
        ->whereNumber('article')
        ->name('admin.news.preview');
    Route::resource('/admin/news', NewsArticleController::class)
        ->parameters(['news' => 'article'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('admin.news');
    Route::resource('/admin/news-categories', NewsCategoryController::class)
        ->parameters(['news-categories' => 'newsCategory'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('admin.news-categories');
}); // Admin routes protected by authentication and Admin role.
