<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\Master\PcPackageController;
use App\Http\Controllers\Master\PcCompatibilityController;
use App\Http\Controllers\Master\ReviewAdminController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Landingpage\FeaturedSectionController;
use App\Http\Controllers\Landingpage\EventController;
use App\Http\Controllers\Landingpage\PortfolioController as PortfolioSectionController;
use App\Http\Controllers\Landingpage\HelpSupportController;
use App\Http\Controllers\Landingpage\PcBuilderSectionController;
use App\Http\Controllers\Landingpage\FooterController;
use App\Http\Controllers\Landingpage\ContactSectionController;
use App\Http\Controllers\Landingpage\PartnerBrandSectionController;
use App\Http\Controllers\Landingpage\GamingPcController;
use App\Http\Controllers\Landingpage\HeaderController;
use App\Http\Controllers\Landingpage\SearchingCategoryController;
use App\Http\Controllers\Landingpage\TestimonialController;
use App\Http\Controllers\Landingpage\WhyChooseUsController;
use App\Http\Controllers\Landingpage\LegalPolicyController;
use App\Http\Controllers\Frontend\LegalController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Finance\FinanceDashboardController;
use App\Http\Controllers\Finance\FinanceReportController;
use App\Http\Controllers\ManualOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReviewController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\Blog\BlogPostController;
use App\Http\Controllers\Blog\BlogCategoryController;
use App\Http\Controllers\Blog\BlogTagController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\Careers\JobCategoryController;
use App\Http\Controllers\Careers\JobPostingController;
use App\Http\Controllers\Careers\JobApplicationController;
use App\Http\Controllers\Frontend\CareerController;
use App\Http\Controllers\LoginScheduleController;
use App\Http\Controllers\Settings\CareerSettingController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Affiliate\AdminAffiliateController;
use App\Http\Controllers\Affiliate\CommissionRuleController;
use App\Http\Controllers\Affiliate\AdminCommissionController;
use App\Http\Controllers\Affiliate\AdminWithdrawalController;
use App\Http\Controllers\Affiliate\AffiliateDashboardController;
use App\Http\Controllers\Affiliate\AffiliateCommissionController;
use App\Http\Controllers\Affiliate\AffiliateWithdrawalController;
use App\Http\Controllers\Affiliate\AffiliateProfileController;
use App\Http\Controllers\Affiliate\AffiliateBankAccountController;
use App\Http\Controllers\Frontend\AffiliateController;
use App\Http\Controllers\Landingpage\AffiliateLandingpageController;
use App\Http\Controllers\Settings\AffiliateSettingController;
use App\Http\Controllers\Settings\ClipperSettingController;
use App\Http\Controllers\Affiliate\ClipperSubmissionController;
use App\Http\Controllers\Affiliate\AdminClipperController;
use App\Http\Controllers\Affiliate\AdminClipperJobController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// SEO & Google Search Console Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/', [LandingPageController::class, 'index'])
    ->name('home');

// Frontend public routes
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/product/{id}', [ShopController::class, 'show'])->name('product.detail');
Route::post('/product/{id}/reviews', [ProductReviewController::class, 'store'])->name('product.review.store')->middleware('throttle:5,1');
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/vouchers', [CheckoutController::class, 'availableVouchers'])->name('checkout.vouchers');
Route::post('/checkout/voucher', [CheckoutController::class, 'applyVoucher'])->name('checkout.voucher');
Route::post('/checkout/shipping-rates', [CheckoutController::class, 'getShippingRates'])->name('checkout.shipping-rates');
Route::get('/checkout/shipper-area', [CheckoutController::class, 'searchShipperArea'])->name('checkout.shipper-area');
Route::post('/checkout/resolve-skus', [CheckoutController::class, 'resolveSkus'])->name('checkout.resolve-skus');
Route::post('/cart/sync-stock', [CheckoutController::class, 'syncCartStock'])->name('cart.sync-stock');
Route::get('/order/{orderNumber}', [CheckoutController::class, 'showUserOrder'])->name('orders.show-user');
Route::get('/order/{orderNumber}/invoice', [CheckoutController::class, 'invoiceUser'])->name('orders.invoice-user');
Route::post('/order/{orderNumber}/payment-proof', [CheckoutController::class, 'uploadPaymentProof'])->name('orders.upload-proof');
Route::post('/order/{orderNumber}/sync-tracking', [CheckoutController::class, 'syncTracking'])->name('orders.sync-tracking');
Route::post('/order/{orderNumber}/renew-payment', [CheckoutController::class, 'renewPayment'])->name('orders.renew-payment')->middleware('throttle:5,1');
Route::post('/order/{orderNumber}/check-payment', [CheckoutController::class, 'checkPayment'])->name('orders.check-payment')->middleware('throttle:20,1');
Route::post('/order/{orderNumber}/change-payment', [CheckoutController::class, 'changePaymentMethod'])->name('orders.change-payment')->middleware('throttle:5,1');
Route::post('/order/{orderNumber}/reviews', [OrderReviewController::class, 'store'])->name('order.review.store')->middleware('throttle:10,1');
Route::get('/order/{orderNumber}/qr-image', [CheckoutController::class, 'qrImage'])->name('orders.qr-image');

// Webhooks (no CSRF — dikecualikan via bootstrap/app.php)
Route::post('/webhooks/midtrans', [\App\Http\Controllers\MidtransWebhookController::class, 'handle'])
    ->name('webhooks.midtrans')
    ->middleware('throttle:60,1,ip'); // webhook tidak membawa cookie, jadi dihitung per IP

// GET ikut diterima: sebagian validator webhook mengecek endpoint lewat GET sebelum POST.
Route::match(['get', 'post'], '/webhooks/shipper', [\App\Http\Controllers\ShipperWebhookController::class, 'handle'])
    ->name('webhooks.shipper')
    ->middleware('throttle:120,1,ip');

// Wilayah Indonesia API
Route::prefix('api/region')->name('region.')->group(function () {
    Route::get('provinces', [RegionController::class, 'provinces'])->name('provinces');
    Route::get('regencies/{provinceCode}', [RegionController::class, 'regencies'])->name('regencies');
    Route::get('districts/{regencyCode}', [RegionController::class, 'districts'])->name('districts');
    Route::get('villages/{districtCode}', [RegionController::class, 'villages'])->name('villages');
    Route::get('search-regencies', [RegionController::class, 'searchRegencies'])->name('search-regencies');
});
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.detail');
Route::get('/contact', fn (\App\Services\ContactSectionService $s) => Inertia::render('frontend/Contact', [
    'contact' => $s->getOrCreate(),
]))->name('contact');
Route::post('/contact', [\App\Http\Controllers\Frontend\ContactMessageController::class, 'store'])->name('contact.send')->middleware('throttle:5,10');

// Pusat Kebijakan & Legal publik
Route::get('/kebijakan/{slug?}', [LegalController::class, 'show'])->name('legal.show');
Route::get('/kebijakan-garansi', fn () => redirect()->route('legal.show', 'kebijakan-garansi'));
Route::get('/kebijakan-retur', fn () => redirect()->route('legal.show', 'kebijakan-retur'));
Route::get('/kebijakan-privasi', fn () => redirect()->route('legal.show', 'kebijakan-privasi'));
Route::get('/syarat-ketentuan', fn () => redirect()->route('legal.show', 'syarat-ketentuan'));
Route::get('/pc-builder', [PcPackageController::class, 'builderIndex'])->name('pc-builder');
Route::get('/wishlist', fn() => Inertia::render('frontend/Wishlist'))->name('wishlist');
Route::post('/products/stock-status', [ShopController::class, 'stockStatus'])->name('products.stock-status');
Route::get('/track-order', [OrderTrackingController::class, 'index'])->name('track-order');
Route::get('/event/{slug}', [\App\Http\Controllers\EventPageController::class, 'show'])->name('event.show');
Route::get('/portfolio', [\App\Http\Controllers\PortfolioController::class, 'index'])->name('portfolio');
Route::get('/portfolio/{package}', [\App\Http\Controllers\PortfolioController::class, 'show'])->name('portfolio.build');
Route::post('/analytics/track-product-event', [\App\Http\Controllers\ProductAnalyticsTrackController::class, 'track'])->name('analytics.track-product-event')->middleware('throttle:120,1');

// Karir (publik) — route exact & POST sebelum wildcard
Route::get('/careers', [CareerController::class, 'index'])->name('careers.index');
Route::post('/careers/{id}/apply', [CareerController::class, 'apply'])->name('careers.apply')->middleware('throttle:3,60');

// Chat tamu tanpa login. Batas per IP sengaja longgar karena pengguna seluler sering berbagi IP;
// penyaring utamanya Turnstile saat memulai sesi.
Route::prefix('chat/guest')->name('chat.guest.')->controller(\App\Http\Controllers\GuestChatController::class)->group(function () {
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('state', 'state')->name('state');
        Route::get('poll', 'poll')->name('poll');
        Route::get('unread', 'unread')->name('unread');
    });
    Route::post('start', 'start')->name('start')->middleware('throttle:10,60,ip');
    Route::post('messages', 'send')->name('send')->middleware(['throttle:10,1', 'throttle:30,1,ip']);
});

Route::middleware(['auth', 'active', 'login.schedule'])->group(function () {
    // ── Frontend user routes (semua role bisa akses) ───────────────────────────
    Route::get('/account', [AccountController::class, 'show'])->name('account.profile');

    Route::middleware(['verified'])->group(function () {
        Route::patch('/account', [AccountController::class, 'updateProfile'])->name('account.profile.update');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.profile.password');

        Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
        Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
        Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
        Route::patch('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])->name('account.addresses.set-default');
    });

    Route::get('/my-orders', [OrderController::class, 'userIndex'])->name('orders.user-index');
    Route::get('/my-points', [\App\Http\Controllers\PointController::class, 'index'])->name('points.index');
    Route::get('/my-points/rewards', [\App\Http\Controllers\PointController::class, 'rewards'])->name('points.rewards');
    Route::post('/my-points/rewards/{reward}', [\App\Http\Controllers\PointController::class, 'redeem'])->name('points.redeem')->middleware('throttle:10,1');
    Route::post('/my-points/checkin', [\App\Http\Controllers\PointController::class, 'checkin'])->name('points.checkin')->middleware('throttle:10,1');

    Route::get('/my-builds', [\App\Http\Controllers\Frontend\PcCustomBuildController::class, 'index'])->name('pc-builds.index');
    Route::post('/my-builds', [\App\Http\Controllers\Frontend\PcCustomBuildController::class, 'store'])->name('pc-builds.store')->middleware('throttle:20,1');
    Route::delete('/my-builds/{pcPackage}', [\App\Http\Controllers\Frontend\PcCustomBuildController::class, 'destroy'])->name('pc-builds.destroy');

    // Chat pelanggan ↔ admin (polling). Poll diberi kuota longgar: 1 request/4 detik saat aktif.
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::middleware('throttle:120,1')->group(function () {
            Route::get('state', [\App\Http\Controllers\ChatController::class, 'state'])->name('state');
            Route::get('poll', [\App\Http\Controllers\ChatController::class, 'poll'])->name('poll');
            Route::get('unread', [\App\Http\Controllers\ChatController::class, 'unread'])->name('unread');
            Route::get('history/{session}', [\App\Http\Controllers\ChatController::class, 'history'])->name('history');
        });
        Route::post('messages', [\App\Http\Controllers\ChatController::class, 'send'])->name('send')->middleware('throttle:20,1');
    });

    // Inbox chat admin & sales. Di luar grup admin.access karena sales juga membalas chat.
    Route::prefix('admin/chat')->name('admin-chat.')->middleware('can:chat-page')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ChatController::class, 'index'])->name('index');
        Route::middleware('throttle:120,1')->group(function () {
            Route::get('inbox', [\App\Http\Controllers\Admin\ChatController::class, 'inbox'])->name('inbox');
            Route::get('awaiting', [\App\Http\Controllers\Admin\ChatController::class, 'awaiting'])->name('awaiting');
            Route::get('products', [\App\Http\Controllers\Admin\ChatController::class, 'products'])->name('products');
            Route::get('staff', [\App\Http\Controllers\Admin\ChatController::class, 'staff'])->name('staff');
            Route::get('{session}', [\App\Http\Controllers\Admin\ChatController::class, 'show'])->name('show')->withTrashed();
            Route::get('{session}/poll', [\App\Http\Controllers\Admin\ChatController::class, 'poll'])->name('poll');
        });
        Route::middleware('throttle:30,1')->group(function () {
            Route::post('{session}/messages', [\App\Http\Controllers\Admin\ChatController::class, 'send'])->name('send');
            Route::post('{session}/close', [\App\Http\Controllers\Admin\ChatController::class, 'close'])->name('close');
            Route::post('{session}/spam', [\App\Http\Controllers\Admin\ChatController::class, 'spam'])->name('spam');
            Route::post('{session}/claim', [\App\Http\Controllers\Admin\ChatController::class, 'claim'])->name('claim');
            Route::post('{session}/release', [\App\Http\Controllers\Admin\ChatController::class, 'release'])->name('release');
            Route::post('{session}/assign', [\App\Http\Controllers\Admin\ChatController::class, 'assign'])->name('assign');

            // Supervisi atasan (hapus/pulihkan/bukan spam, satu atau banyak). Permission dicek di BulkChatActionRequest.
            Route::post('bulk', [\App\Http\Controllers\Admin\ChatController::class, 'bulk'])->name('bulk');

            // Web Push Subscriptions
            Route::post('push-subscriptions', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
            Route::delete('push-subscriptions', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
        });
    });

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Admin panel routes (semua role selain user, sales, & affiliate) ─────────────
    Route::middleware(['admin.access'])->group(function () {

        Route::prefix('ai')->name('ai.')->middleware('throttle:30,1')->group(function () {
            Route::post('/chat', [\App\Http\Controllers\AiChatController::class, 'chat'])->name('chat');
            Route::post('/chat/execute', [\App\Http\Controllers\AiChatController::class, 'execute'])->name('chat.execute');
            Route::get('/commands', [\App\Http\Controllers\AiChatController::class, 'commands'])->name('commands');
            Route::get('/products', [\App\Http\Controllers\AiChatController::class, 'products'])->name('products');
            Route::get('/spec-batches/{batch}/csv', [\App\Http\Controllers\AiChatController::class, 'specBatchCsv'])->name('spec-batch.csv');
            Route::post('/feedback', [\App\Http\Controllers\AiChatController::class, 'feedback'])->name('feedback');
        });

        Route::middleware(['throttle:30,1'])->group(function () {
            Route::resource('users', UserController::class); // UserController HasMiddleware handles per-action auth
            Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
                ->name('users.toggle-active')
                ->middleware('can:user-toggle-active');
            Route::resource('roles', RoleController::class)->middleware('can:role-page');
            Route::resource('permissions', PermissionController::class)->middleware('can:permission-page');
            Route::get('activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index')
                ->middleware('can:activity-log-page');
            Route::resource('ip-blacklists', \App\Http\Controllers\IpBlacklistController::class)
                ->only(['index', 'store', 'update', 'destroy']); // IpBlacklistController HasMiddleware handles per-action auth
            Route::patch('ip-blacklists/{ip_blacklist}/toggle-active', [\App\Http\Controllers\IpBlacklistController::class, 'toggleActive'])
                ->name('ip-blacklists.toggle-active')
                ->middleware('can:ip-blacklist-toggle');
            Route::get('error-logs', [\App\Http\Controllers\ErrorLogController::class, 'index'])
                ->name('error-logs.index');
            Route::middleware('can:login-schedule-page')->group(function () {
                Route::get('login-schedule', [LoginScheduleController::class, 'index'])->name('login-schedule.index');
                Route::put('login-schedule', [LoginScheduleController::class, 'update'])->name('login-schedule.update');
            });
            Route::middleware('role:superadmin')->group(function () {
                Route::get('authentication', [\App\Http\Controllers\AuthenticationSettingController::class, 'index'])->name('authentication.index');
                Route::put('authentication', [\App\Http\Controllers\AuthenticationSettingController::class, 'update'])->name('authentication.update');
            });
        });

        Route::prefix('master')->name('master.')->middleware('throttle:60,1')->group(function () {
            Route::resource('categories', CategoryController::class); // CategoryController HasMiddleware handles per-action auth
            Route::prefix('products')->name('products.')->group(function () {
                Route::get('import/template-combined',[ProductImportController::class, 'templateCombined'])->name('import.template-combined');
                Route::get('import/template-parent', [ProductImportController::class, 'templateParent'])->name('import.template-parent');
                Route::get('import/template-sku',    [ProductImportController::class, 'templateSku'])->name('import.template-sku');
                Route::get('export/prices',          [ProductImportController::class, 'exportPrices'])->name('export.prices');
                Route::post('import/combined',       [ProductImportController::class, 'importCombined'])->name('import.combined');
                Route::post('import/parent',         [ProductImportController::class, 'importParent'])->name('import.parent');
                Route::post('import/sku',            [ProductImportController::class, 'importSku'])->name('import.sku');
                Route::post('import/prices',         [ProductImportController::class, 'importPrices'])->name('import.prices');
                Route::get('import/status/{id}',     [ProductImportController::class, 'importStatus'])->name('import.status');
                Route::get('bulk-skus',              [ProductController::class, 'getSkusForBulkEdit'])->name('bulk-skus');
                Route::patch('bulk-skus',            [ProductController::class, 'bulkUpdateSkus'])->name('bulk-skus-update');
                Route::delete('bulk-destroy',         [ProductController::class, 'bulkDestroy'])->name('bulk-destroy');
                Route::patch('bulk-toggle-status',   [ProductController::class, 'bulkToggleStatus'])->name('bulk-toggle-status');
                Route::patch('bulk-update',           [ProductController::class, 'bulkUpdateProducts'])->name('bulk-update');
                Route::patch('bulk-set-uniform',      [ProductController::class, 'bulkSetUniform'])->name('bulk-set-uniform');
                Route::get('bulk-edit',               [ProductController::class, 'bulkEditPage'])->name('bulk-edit');
                Route::delete('images/{image}',       [ProductController::class, 'deleteProductImage'])->name('images.delete');
                Route::post('{product}/images',       [ProductController::class, 'addProductImage'])->name('images.add');
                Route::post('description-image',      [ProductController::class, 'uploadDescriptionImage'])->name('description-image');
                Route::get('catalog',                 [ProductCatalogController::class, 'index'])->name('catalog');
                Route::get('catalog/preview',         [ProductCatalogController::class, 'preview'])->name('catalog.preview');
                Route::get('catalog/download',        [ProductCatalogController::class, 'download'])->name('catalog.download');
                Route::patch('{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('toggle-status');
                Route::post('{product}/preview-code-change', [ProductController::class, 'previewCodeChange'])->name('preview-code-change');
            });
            Route::resource('products', ProductController::class); // ProductController HasMiddleware handles per-action auth
            Route::resource('brands', BrandController::class); // BrandController HasMiddleware handles per-action auth
            Route::get('reviews', [ReviewAdminController::class, 'index'])->name('reviews.index')->middleware('can:review-page');
            Route::patch('reviews/settings/auto-approve', [ReviewAdminController::class, 'toggleAutoApprove'])->name('reviews.toggle-auto-approve')->middleware('can:review-approve');
            Route::post('reviews/bulk-approve', [ReviewAdminController::class, 'bulkApprove'])->name('reviews.bulk-approve')->middleware('can:review-approve');
            Route::delete('reviews/bulk-destroy', [ReviewAdminController::class, 'bulkDestroy'])->name('reviews.bulk-destroy')->middleware('can:review-delete');
            Route::patch('reviews/{id}/approve', [ReviewAdminController::class, 'approve'])->name('reviews.approve')->middleware('can:review-approve');
            Route::delete('reviews/{id}', [ReviewAdminController::class, 'destroy'])->name('reviews.destroy')->middleware('can:review-delete');
            Route::resource('pc-builder-categories', \App\Http\Controllers\Master\PcBuilderCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy']); // HasMiddleware handles per-action auth
            // Satu halaman dua tab: budget tier & kebutuhan. HasMiddleware handles per-action auth.
            Route::prefix('pc-options')->name('pc-options.')->group(function () {
                $c = \App\Http\Controllers\Master\PcOptionController::class;
                Route::get('/', [$c, 'index'])->name('index');
                Route::post('tiers', [$c, 'storeTier'])->name('tiers.store');
                Route::put('tiers/{tier}', [$c, 'updateTier'])->name('tiers.update');
                Route::delete('tiers/{tier}', [$c, 'destroyTier'])->name('tiers.destroy');
                Route::post('types', [$c, 'storeType'])->name('types.store');
                Route::put('types/{type}', [$c, 'updateType'])->name('types.update');
                Route::delete('types/{type}', [$c, 'destroyType'])->name('types.destroy');
            });
            Route::get('pc-packages/check-code', [PcPackageController::class, 'checkCode'])->name('pc-packages.check-code');
            Route::resource('pc-packages', PcPackageController::class)->except(['show']); // PcPackageController HasMiddleware handles per-action auth
            Route::resource('pc-compatibility', PcCompatibilityController::class)
                ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
                ->parameters(['pc-compatibility' => 'product']); // PcCompatibilityController HasMiddleware handles per-action auth
        });

        Route::resource('discounts', DiscountController::class)->middleware(['throttle:60,1']); // DiscountController HasMiddleware handles per-action auth

        Route::prefix('point-rewards')->name('point-rewards.')->middleware(['can:point-reward-page', 'throttle:60,1'])->group(function () {
            $c = \App\Http\Controllers\PointRewardController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/search-products', [$c, 'searchProducts'])->name('search-products');
            Route::post('/', [$c, 'store'])->name('store');
            Route::put('/{reward}', [$c, 'update'])->name('update');
            Route::delete('/{reward}', [$c, 'destroy'])->name('destroy');
            Route::get('/redemptions', [$c, 'redemptions'])->name('redemptions');
            Route::patch('/redemptions/{redemption}', [$c, 'updateRedemption'])->name('redemptions.update');
        });

        Route::prefix('transactions')->name('transactions.')->middleware('throttle:60,1')->group(function () {
            Route::middleware('can:voucher-page')->group(function () {
                Route::post('/vouchers/bulk', [VoucherController::class, 'bulkStore'])->name('vouchers.bulk-store');
                Route::patch('/vouchers/{voucher}/toggle-active', [VoucherController::class, 'toggleActive'])->name('vouchers.toggle-active');
                Route::resource('vouchers', VoucherController::class);
            });

            Route::middleware('can:order-page')->prefix('orders')->name('orders.')->group(function () {
                Route::get('/', [OrderController::class, 'index'])->name('index');

                Route::middleware('can:order-create')->group(function () {
                    Route::get('/create', [ManualOrderController::class, 'create'])->name('create');
                    Route::post('/', [ManualOrderController::class, 'store'])->name('store');
                    Route::get('/search-products', [ManualOrderController::class, 'searchProducts'])->name('search-products');
                    Route::get('/search-customers', [ManualOrderController::class, 'searchCustomers'])->name('search-customers');
                    Route::post('/apply-voucher', [ManualOrderController::class, 'applyVoucher'])->name('apply-voucher');
                });

                Route::middleware('can:order-update-status')->group(function () {
                    Route::patch('/{id}/status', [OrderController::class, 'updateStatus'])->name('update-status');
                    Route::post('/bulk-status', [OrderController::class, 'bulkUpdateStatus'])->name('bulk-status');
                });

                Route::middleware('can:order-update-shipping')->group(function () {
                    Route::patch('/{id}/shipping', [OrderController::class, 'updateShipping'])->name('update-shipping');
                });

                Route::middleware('can:order-shipper')->group(function () {
                    Route::post('/{id}/create-shipper', [OrderController::class, 'createShipperOrder'])->name('create-shipper');
                    Route::post('/{id}/sync-shipper', [OrderController::class, 'syncShipper'])->name('sync-shipper');
                    Route::get('/{id}/pickup-timeslots', [OrderController::class, 'pickupTimeslots'])->name('pickup-timeslots');
                    Route::post('/{id}/request-pickup', [OrderController::class, 'requestPickup'])->name('request-pickup');
                    Route::post('/bulk-pickup', [OrderController::class, 'bulkPickup'])->name('bulk-pickup');
                });

                Route::middleware('can:order-export')->group(function () {
                    Route::get('/{id}/invoice', [OrderController::class, 'invoice'])->name('invoice');
                    Route::get('/{id}/receipt', [OrderController::class, 'receipt'])->name('receipt');
                    Route::get('/{id}/shipper-label', [OrderController::class, 'shipperLabel'])->name('shipper-label');
                });

                Route::get('/{id}', [OrderController::class, 'show'])->name('show');
            });
        });

        Route::prefix('reports')->name('reports.')->middleware('throttle:60,1')->group(function () {
            Route::middleware('can:laporan-orders')->group(function () {
                Route::get('/orders',        [ReportController::class, 'orders'])->name('orders');
                Route::get('/orders/export', [ReportController::class, 'exportOrders'])->name('orders.export');
            });
            Route::middleware('can:laporan-products')->group(function () {
                Route::get('/products',                 [ReportController::class, 'products'])->name('products');
                Route::get('/products/export',          [ReportController::class, 'exportProducts'])->name('products.export');
                Route::get('/product-analytics',        [ReportController::class, 'productAnalytics'])->name('product-analytics');
                Route::get('/product-analytics/export', [ReportController::class, 'exportProductAnalytics'])->name('product-analytics.export');
            });
            Route::middleware('can:laporan-vouchers')->group(function () {
                Route::get('/vouchers',        [ReportController::class, 'vouchers'])->name('vouchers');
                Route::get('/vouchers/export', [ReportController::class, 'exportVouchers'])->name('vouchers.export');
            });
            Route::middleware('can:laporan-points')->group(function () {
                Route::get('/points',        [ReportController::class, 'points'])->name('points');
                Route::get('/points/export', [ReportController::class, 'exportPoints'])->name('points.export');
            });
            Route::middleware('can:laporan-sales')->group(function () {
                Route::get('/sales',        [ReportController::class, 'sales'])->name('sales');
                Route::get('/sales/export', [ReportController::class, 'exportSales'])->name('sales.export');
            });
            Route::middleware('can:laporan-stock')->group(function () {
                Route::get('/stock',        [ReportController::class, 'stock'])->name('stock');
                Route::get('/stock/export', [ReportController::class, 'exportStock'])->name('stock.export');
            });
            Route::middleware('can:laporan-applications')->group(function () {
                Route::get('/applications',        [ReportController::class, 'applications'])->name('applications');
                Route::get('/applications/export', [ReportController::class, 'exportApplications'])->name('applications.export');
            });
            Route::middleware('can:laporan-reviews')->group(function () {
                Route::get('/reviews',        [ReportController::class, 'reviews'])->name('reviews');
                Route::get('/reviews/export', [ReportController::class, 'exportReviews'])->name('reviews.export');
            });
            // Laporan finance untuk admin/superadmin — route terpisah dari dashboard role finance ('finance.report.*'),
            // sama-sama pakai FinanceReportController & halaman Vue yang sama (lihat routeContext()).
            // Permission dipisah per-menu (bukan satu 'laporan-keuangan' bundel) supaya bisa di-assign satu-satu di hak akses.
            Route::prefix('finance')->name('finance.')->group(function () {
                Route::get('/discounts', [FinanceReportController::class, 'discounts'])->name('discounts')->middleware('can:laporan-keuangan-diskon');
                Route::get('/midtrans',  [FinanceReportController::class, 'midtrans'])->name('midtrans')->middleware('can:laporan-keuangan-midtrans');
                Route::get('/shipper',   [FinanceReportController::class, 'shipper'])->name('shipper')->middleware('can:laporan-keuangan-shipper');
                Route::get('/fee-toko',  [FinanceReportController::class, 'feeToko'])->name('fee-toko')->middleware('can:laporan-keuangan-fee-toko');
                Route::get('/affiliate', [FinanceReportController::class, 'affiliate'])->name('affiliate')->middleware('can:laporan-keuangan-affiliate');
                Route::get('/clipper',   [FinanceReportController::class, 'clipper'])->name('clipper')->middleware('can:laporan-keuangan-clipper');
                Route::get('/{type}/export', [FinanceReportController::class, 'export'])->name('export'); // auth per-type di dalam method
            });
        });

        Route::prefix('settings')->name('admin-settings.')->middleware('throttle:60,1')->group(function () {
            Route::middleware('can:setting-store')->group(function () {
                Route::get('/profile', [\App\Http\Controllers\Settings\StoreProfileController::class, 'index'])->name('profile.index');
                Route::put('/profile', [\App\Http\Controllers\Settings\StoreProfileController::class, 'update'])->name('profile.update');
            });

            Route::middleware('can:setting-shipping')->group(function () {
                Route::get('/shipping', [\App\Http\Controllers\Settings\ShippingController::class, 'index'])->name('shipping.index');
                Route::put('/shipping', [\App\Http\Controllers\Settings\ShippingController::class, 'update'])->name('shipping.update');
                Route::get('/shipping/search-area', [\App\Http\Controllers\Settings\ShippingController::class, 'searchArea'])->name('shipping.search-area');
                Route::get('/shipping/test-connection', [\App\Http\Controllers\Settings\ShippingController::class, 'testConnection'])->name('shipping.test-connection');
            });

            Route::middleware('can:setting-payment')->group(function () {
                Route::get('/payment', [\App\Http\Controllers\Settings\PaymentController::class, 'index'])->name('payment.index');
                Route::put('/payment', [\App\Http\Controllers\Settings\PaymentController::class, 'update'])->name('payment.update');
                Route::get('/payment/test-midtrans', [\App\Http\Controllers\Settings\PaymentController::class, 'testMidtrans'])->name('payment.test-midtrans');
                Route::get('/promo', [\App\Http\Controllers\Settings\PromoController::class, 'index'])->name('promo.index');
                Route::put('/promo', [\App\Http\Controllers\Settings\PromoController::class, 'update'])->name('promo.update');
            });

            Route::middleware('can:career-setting-page')->group(function () {
                Route::get('/career', [CareerSettingController::class, 'index'])->name('career.index');
                Route::put('/career', [CareerSettingController::class, 'update'])->name('career.update');
            });
        });

        Route::prefix('finance')->name('finance.')->group(function () {
            Route::middleware('can:finance-dashboard')->group(function () {
                Route::get('/', [FinanceDashboardController::class, 'index'])->name('dashboard');
                Route::get('/kpis', [FinanceDashboardController::class, 'kpis'])->name('kpis');
                Route::get('/monthly', [FinanceDashboardController::class, 'monthly'])->name('monthly');
            });
            Route::middleware('can:laporan-keuangan')->prefix('report')->name('report.')->group(function () {
                Route::get('/vouchers', [FinanceReportController::class, 'vouchers'])->name('vouchers');
                Route::get('/discounts', [FinanceReportController::class, 'discounts'])->name('discounts');
                Route::get('/midtrans', [FinanceReportController::class, 'midtrans'])->name('midtrans');
                Route::get('/shipper', [FinanceReportController::class, 'shipper'])->name('shipper');
                Route::get('/fee-toko', [FinanceReportController::class, 'feeToko'])->name('fee-toko');
                Route::get('/affiliate', [FinanceReportController::class, 'affiliate'])->name('affiliate');
                Route::get('/clipper', [FinanceReportController::class, 'clipper'])->name('clipper');
                Route::get('/{type}/export', [FinanceReportController::class, 'export'])->name('export');
            });
        });

        Route::prefix('settings')->name('admin-settings.')->group(function () {
            Route::middleware('can:chat-ai-setting')->group(function () {
                Route::get('/chat-ai', [\App\Http\Controllers\Settings\ChatAiController::class, 'index'])->name('chat-ai.index');
                Route::put('/chat-ai', [\App\Http\Controllers\Settings\ChatAiController::class, 'update'])->name('chat-ai.update');
                Route::post('/chat-ai/test', [\App\Http\Controllers\Settings\ChatAiController::class, 'testConnection'])->name('chat-ai.test');
            });

            Route::middleware('can:setting-notification')->group(function () {
                Route::get('/notification', [\App\Http\Controllers\Settings\NotificationSettingController::class, 'index'])->name('notification.index');
                Route::put('/notification', [\App\Http\Controllers\Settings\NotificationSettingController::class, 'update'])->name('notification.update');
                Route::post('/notification/test-pusher', [\App\Http\Controllers\Settings\NotificationSettingController::class, 'testPusher'])->name('notification.test-pusher');
                Route::post('/notification/test-push', [\App\Http\Controllers\Settings\NotificationSettingController::class, 'testWebPush'])->name('notification.test-push');
            });
            // ... route lain ...
        });

        Route::prefix('careers')->name('careers.')->middleware('throttle:60,1')->group(function () {
            // JobCategoryController, JobPostingController, JobApplicationController have HasMiddleware
            Route::resource('job-categories', JobCategoryController::class)->except(['show', 'create', 'edit']);
            Route::post('job-postings/upload-image', [JobPostingController::class, 'uploadImage'])->name('job-postings.upload-image');
            Route::resource('job-postings', JobPostingController::class)->except(['show']);
            Route::post('job-applications/bulk-status', [JobApplicationController::class, 'bulkStatus'])->name('job-applications.bulk-status');
            Route::resource('job-applications', JobApplicationController::class)->only(['index', 'show', 'update', 'destroy']);
        });

        Route::prefix('blogs')->name('blogs.')->middleware('throttle:60,1')->group(function () {
            // BlogPostController, BlogCategoryController, BlogTagController have HasMiddleware
            Route::resource('posts', BlogPostController::class);
            Route::resource('categories', BlogCategoryController::class)->except(['show', 'create', 'edit']);
            Route::resource('tags', BlogTagController::class)->except(['show', 'create', 'edit']);
            Route::post('upload-image', [BlogPostController::class, 'uploadImage'])->name('upload-image');
        });

        Route::prefix('landingpage')->name('landingpage.')->group(function () {
            Route::get('header', [HeaderController::class, 'index'])->name('header.index');
            Route::put('header', [HeaderController::class, 'update'])->name('header.update');
            Route::get('gaming-pc', [GamingPcController::class, 'index'])->name('gaming-pc.index');
            Route::put('gaming-pc', [GamingPcController::class, 'update'])->name('gaming-pc.update');
            Route::get('searching-category', [SearchingCategoryController::class, 'index'])->name('searching-category.index');
            Route::put('searching-category', [SearchingCategoryController::class, 'update'])->name('searching-category.update');
            Route::get('featured-section', [FeaturedSectionController::class, 'index'])->name('featured-section.index');
            Route::put('featured-section', [FeaturedSectionController::class, 'update'])->name('featured-section.update');
            Route::get('why-choose-us', [WhyChooseUsController::class, 'index'])->name('why-choose-us.index');
            Route::put('why-choose-us', [WhyChooseUsController::class, 'update'])->name('why-choose-us.update');
            Route::get('testimonial', [TestimonialController::class, 'index'])->name('testimonial.index');
            Route::put('testimonial', [TestimonialController::class, 'update'])->name('testimonial.update');
            Route::get('footer', [FooterController::class, 'index'])->name('footer.index');
            Route::put('footer', [FooterController::class, 'update'])->name('footer.update');
            Route::resource('partner-brand', PartnerBrandSectionController::class);
            Route::get('contact', [ContactSectionController::class, 'index'])->name('contact.index');
            Route::put('contact', [ContactSectionController::class, 'update'])->name('contact.update');

            Route::get('help-support', [HelpSupportController::class, 'index'])->name('help-support.index');
            Route::put('help-support', [HelpSupportController::class, 'update'])->name('help-support.update');
            Route::get('pc-builder-section', [PcBuilderSectionController::class, 'index'])->name('pc-builder-section.index');
            Route::put('pc-builder-section', [PcBuilderSectionController::class, 'update'])->name('pc-builder-section.update');
            Route::resource('events', EventController::class)->except(['show']);
            Route::get('portfolio', [PortfolioSectionController::class, 'index'])->name('portfolio.index');
            Route::put('portfolio', [PortfolioSectionController::class, 'update'])->name('portfolio.update');
            Route::get('affiliate', [AffiliateLandingpageController::class, 'index'])->name('affiliate.index');
            Route::put('affiliate', [AffiliateLandingpageController::class, 'update'])->name('affiliate.update');
            Route::get('legal', [LegalPolicyController::class, 'index'])->name('legal.index');
            Route::put('legal/{legal}', [LegalPolicyController::class, 'update'])->name('legal.update');
        });

        Route::prefix('pages')->name('pages.')->middleware(['can:page-builder-page', 'throttle:60,1'])->group(function () {
            Route::post('upload-image', [\App\Http\Controllers\PageController::class, 'uploadImage'])->name('upload-image');
            Route::post('preview', [\App\Http\Controllers\PageController::class, 'storeDraftPreview'])->name('preview-draft');
            Route::get('preview/{key}', [\App\Http\Controllers\PageController::class, 'showDraftPreview'])->whereUuid('key')->name('preview-draft.show');
            Route::get('products', [\App\Http\Controllers\PageController::class, 'products'])->name('products');
            Route::post('{page}/duplicate', [\App\Http\Controllers\PageController::class, 'duplicate'])->name('duplicate');
            Route::get('{page}/preview', [\App\Http\Controllers\PageController::class, 'preview'])->name('preview');
        });
        Route::resource('pages', \App\Http\Controllers\PageController::class)->except(['show'])->middleware('can:page-builder-page');

        // Admin affiliate management
        Route::middleware('throttle:60,1')->group(function () {
            Route::prefix('affiliates')->name('affiliates.')->middleware('can:affiliate-page')->group(function () {
                Route::get('/', [AdminAffiliateController::class, 'index'])->name('index');
                Route::get('/{id}', [AdminAffiliateController::class, 'show'])->name('show');
                Route::patch('/{id}/approve', [AdminAffiliateController::class, 'approve'])->name('approve');
                Route::patch('/{id}/suspend', [AdminAffiliateController::class, 'suspend'])->name('suspend');
            });

            Route::prefix('affiliate-commission-rules')->name('affiliate-commission-rules.')->middleware('role:superadmin')->group(function () {
                Route::get('/', [CommissionRuleController::class, 'index'])->name('index');
                Route::get('/create', [CommissionRuleController::class, 'create'])->name('create');
                Route::post('/', [CommissionRuleController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [CommissionRuleController::class, 'edit'])->name('edit');
                Route::patch('/{id}', [CommissionRuleController::class, 'update'])->name('update');
                Route::delete('/{id}', [CommissionRuleController::class, 'destroy'])->name('destroy');
                Route::patch('/{id}/toggle', [CommissionRuleController::class, 'toggle'])->name('toggle');
            });

            Route::prefix('affiliate-commissions')->name('affiliate-commissions.')->middleware('can:affiliate-commission-page')->group(function () {
                Route::get('/', [AdminCommissionController::class, 'index'])->name('index');
                Route::get('/{id}', [AdminCommissionController::class, 'show'])->name('show');
                Route::post('/bulk-approve', [AdminCommissionController::class, 'bulkApprove'])->name('bulk-approve');
                Route::patch('/{id}/approve', [AdminCommissionController::class, 'approve'])->name('approve');
                Route::patch('/{id}/mark-paid', [AdminCommissionController::class, 'markPaid'])->name('mark-paid');
                Route::patch('/{id}/cancel', [AdminCommissionController::class, 'cancel'])->name('cancel');
            });

            Route::prefix('affiliate-withdrawals')->name('affiliate-withdrawals.')->middleware('can:affiliate-withdrawal-page')->group(function () {
                Route::get('/', [AdminWithdrawalController::class, 'index'])->name('index');
                Route::get('/{id}', [AdminWithdrawalController::class, 'show'])->name('show');
                Route::patch('/{id}/approve', [AdminWithdrawalController::class, 'approve'])->name('approve');
                Route::patch('/{id}/reject', [AdminWithdrawalController::class, 'reject'])->name('reject');
                Route::patch('/{id}/mark-paid', [AdminWithdrawalController::class, 'markPaid'])->name('mark-paid');
            });

            Route::prefix('clipper-jobs')->name('clipper-jobs.')->middleware('can:clipper-page')->group(function () {
                Route::get('/', [AdminClipperJobController::class, 'index'])->name('index');
                Route::post('/', [AdminClipperJobController::class, 'store'])->name('store');
                Route::put('/{id}', [AdminClipperJobController::class, 'update'])->name('update');
                Route::delete('/{id}', [AdminClipperJobController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('clipper')->name('clipper.')->middleware('can:clipper-page')->group(function () {
                Route::get('/', [AdminClipperController::class, 'index'])->name('index');
                Route::get('/{id}', [AdminClipperController::class, 'show'])->name('show');
                Route::post('/{id}/fetch-views', [AdminClipperController::class, 'fetchViews'])->name('fetch-views');
                Route::post('/{id}/recheck-safety', [AdminClipperController::class, 'recheckSafety'])->name('recheck-safety');
                Route::patch('/{id}/update-views', [AdminClipperController::class, 'updateViews'])->name('update-views')->middleware('can:clipper-approve');
                Route::patch('/{id}/approve', [AdminClipperController::class, 'approve'])->name('approve')->middleware('can:clipper-approve');
                Route::patch('/{id}/reject', [AdminClipperController::class, 'reject'])->name('reject')->middleware('can:clipper-approve');
                Route::patch('/{id}/flag', [AdminClipperController::class, 'flag'])->name('flag')->middleware('can:clipper-approve');
                Route::patch('/{id}/mark-paid', [AdminClipperController::class, 'markPaid'])->name('mark-paid')->middleware('can:clipper-approve');
            });

            Route::middleware('can:affiliate-setting')->group(function () {
                Route::get('settings/affiliate', [AffiliateSettingController::class, 'index'])->name('admin-settings.affiliate.index');
                Route::put('settings/affiliate', [AffiliateSettingController::class, 'update'])->name('admin-settings.affiliate.update');
                Route::post('settings/affiliate/sku-rates', [AffiliateSettingController::class, 'storeSku'])->name('admin-settings.affiliate.sku-rates.store');
                Route::post('settings/affiliate/sku-rates/bulk', [AffiliateSettingController::class, 'bulkStoreSku'])->name('admin-settings.affiliate.sku-rates.bulk');
                Route::delete('settings/affiliate/sku-rates/{skuCode}', [AffiliateSettingController::class, 'destroySku'])->name('admin-settings.affiliate.sku-rates.destroy');
            });

            Route::middleware('can:affiliate-setting')->group(function () {
                Route::get('settings/clipper', [ClipperSettingController::class, 'index'])->name('admin-settings.clipper.index');
                Route::put('settings/clipper', [ClipperSettingController::class, 'update'])->name('admin-settings.clipper.update');
            });
        });

    }); // end role:superadmin|admin
});

// Karir publik — wildcard didefinisikan SETELAH route admin spesifik agar tidak menimpa /careers/job-*
Route::get('/careers/{slug}', [CareerController::class, 'show'])->name('careers.show');

// Affiliate publik
Route::get('/affiliate', [AffiliateController::class, 'index'])->name('affiliate.landing');
Route::middleware(['auth', 'active', 'login.schedule'])->group(function () {
    Route::get('/affiliate/daftar', [AffiliateController::class, 'registerForm'])->name('affiliate.register');
    Route::post('/affiliate/daftar', [AffiliateController::class, 'register'])->name('affiliate.register.store');
});

// Affiliate dashboard (role: affiliate atau admin/superadmin)
Route::middleware(['auth', 'active', 'login.schedule', 'role:affiliate|superadmin|admin|sales'])
    ->prefix('affiliate-dashboard')->name('affiliate-dashboard.')
    ->group(function () {
        Route::get('/', [AffiliateDashboardController::class, 'index'])->name('index');
        Route::get('/commissions', [AffiliateCommissionController::class, 'index'])->name('commissions');
        Route::get('/withdrawals', [AffiliateWithdrawalController::class, 'index'])->name('withdrawals');
        Route::post('/withdrawals', [AffiliateWithdrawalController::class, 'store'])->name('withdrawals.store');
        Route::put('/profile', [AffiliateProfileController::class, 'update'])->name('profile.update');
        Route::get('/bank-accounts', [AffiliateBankAccountController::class, 'index'])->name('bank-accounts.index');
        Route::post('/bank-accounts', [AffiliateBankAccountController::class, 'store'])->name('bank-accounts.store');
        Route::put('/bank-accounts/{id}', [AffiliateBankAccountController::class, 'update'])->name('bank-accounts.update');
        Route::delete('/bank-accounts/{id}', [AffiliateBankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
        Route::patch('/bank-accounts/{id}/default', [AffiliateBankAccountController::class, 'setDefault'])->name('bank-accounts.set-default');
        Route::get('/clipper', [ClipperSubmissionController::class, 'index'])->name('clipper.index');
        Route::post('/clipper', [ClipperSubmissionController::class, 'store'])->name('clipper.store')->middleware('throttle:5,1');
    });

// Sales dashboard (role: sales atau superadmin)
Route::middleware(['auth', 'active', 'login.schedule', 'role:sales|superadmin'])
    ->prefix('sales-dashboard')->name('sales-dashboard.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Sales\SalesDashboardController::class, 'index'])->name('index');

        Route::prefix('orders')->name('orders.')->middleware('can:order-page')->group(function () {
            Route::get('/',     [OrderController::class, 'index'])->name('index');
            Route::get('/{id}', [OrderController::class, 'show'])->name('show');
            Route::middleware('can:order-update-status')->group(function () {
                Route::patch('/{id}/status', [OrderController::class, 'updateStatus'])->name('update-status');
                Route::post('/bulk-status',  [OrderController::class, 'bulkUpdateStatus'])->name('bulk-status');
            });
        });
    });

require __DIR__.'/settings.php';

// Halaman kustom dari Page Builder. Harus paling akhir: hanya jalan kalau tidak ada route lain yang cocok.
Route::fallback([\App\Http\Controllers\Frontend\PageController::class, 'show']);
