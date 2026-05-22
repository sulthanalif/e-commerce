<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\Master\PcPackageController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Landingpage\FeaturedSectionController;
use App\Http\Controllers\Landingpage\HelpSupportController;
use App\Http\Controllers\Landingpage\FooterController;
use App\Http\Controllers\Landingpage\PartnerBrandSectionController;
use App\Http\Controllers\Landingpage\GamingPcController;
use App\Http\Controllers\Landingpage\HeaderController;
use App\Http\Controllers\Landingpage\SearchingCategoryController;
use App\Http\Controllers\Landingpage\TestimonialController;
use App\Http\Controllers\Landingpage\WhyChooseUsController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [LandingPageController::class, 'index'])
    ->name('home');

// Frontend public routes
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/product/{id}', [ShopController::class, 'show'])->name('product.detail');
Route::post('/product/{id}/reviews', [ProductReviewController::class, 'store'])->name('product.review.store')->middleware('throttle:5,1');
Route::get('/cart', fn() => Inertia::render('frontend/Cart'))->name('cart');
Route::get('/checkout', fn() => Inertia::render('frontend/Checkout'))->name('checkout');
Route::get('/blog', fn() => Inertia::render('frontend/Blog'))->name('blog');
Route::get('/blog/{slug}', fn($slug) => Inertia::render('frontend/BlogDetail', ['slug' => $slug]))->name('blog.detail');
Route::get('/contact', fn() => Inertia::render('frontend/Contact'))->name('contact');
Route::get('/pc-builder', [PcPackageController::class, 'builderIndex'])->name('pc-builder');
Route::get('/wishlist', fn() => Inertia::render('frontend/Wishlist'))->name('wishlist');
Route::get('/track-order', [OrderTrackingController::class, 'index'])->name('track-order');

Route::middleware(['auth'])->group(function (){
    Route::get('/account', [AccountController::class, 'show'])->name('account.profile');
    Route::patch('/account', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.profile.password');

    Route::get('dashboard', function () {
        if (auth()->user()->hasRole('user')) {
            return redirect()->route('home');
        }
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::middleware(['throttle:30,1'])->group(function () {
        Route::resource('users', UserController::class);
        Route::resource('roles', RoleController::class);
        Route::resource('permissions', PermissionController::class);
    });

    Route::prefix('master')->name('master.')->middleware('throttle:60,1')->group(function () {
        Route::resource('categories', CategoryController::class);
        Route::resource('products', ProductController::class);
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('import/template-parent', [ProductImportController::class, 'templateParent'])->name('import.template-parent');
            Route::get('import/template-sku',    [ProductImportController::class, 'templateSku'])->name('import.template-sku');
            Route::get('export/prices',          [ProductImportController::class, 'exportPrices'])->name('export.prices');
            Route::post('import/parent',         [ProductImportController::class, 'importParent'])->name('import.parent');
            Route::post('import/sku',            [ProductImportController::class, 'importSku'])->name('import.sku');
            Route::post('import/prices',         [ProductImportController::class, 'importPrices'])->name('import.prices');
        });
        Route::resource('brands', BrandController::class);
        Route::resource('pc-packages', PcPackageController::class)->except(['show']);
    });

    Route::resource('discounts', DiscountController::class)->middleware('throttle:60,1');

    Route::prefix('landingpage')->name('landingpage.')->group(function () {
        Route::resource('header', HeaderController::class)->only(['index', 'update']);
        Route::resource('gaming-pc', GamingPcController::class)->only(['index', 'update']);
        Route::resource('searching-category', SearchingCategoryController::class)->only(['index', 'update']);
        Route::resource('featured-section', FeaturedSectionController::class)->only(['index', 'update']);
        Route::resource('why-choose-us', WhyChooseUsController::class)->only(['index', 'update']);
        Route::resource('testimonial', TestimonialController::class)->only(['index', 'update']);
        Route::resource('footer', FooterController::class)->only(['index', 'update']);
        Route::resource('partner-brand', PartnerBrandSectionController::class)->only(['index', 'update']);
        Route::resource('help-support', HelpSupportController::class)->only(['index', 'update']);
    })->middleware('can:landingpage-page');

});

require __DIR__.'/settings.php';
