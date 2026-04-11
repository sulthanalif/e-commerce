<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Landingpage\FeaturedSectionController;
use App\Http\Controllers\Landingpage\FooterController;
use App\Http\Controllers\Landingpage\GamingPcController;
use App\Http\Controllers\Landingpage\HeaderController;
use App\Http\Controllers\Landingpage\SearchingCategoryController;
use App\Http\Controllers\Landingpage\TestimonialController;
use App\Http\Controllers\Landingpage\WhyChooseUsController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', [LandingPageController::class, 'index'])
    ->middleware('throttle:100,1')
    ->name('home');

Route::middleware(['auth'])->group(function (){
    Route::get('dashboard', function () {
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
        Route::resource('brands', BrandController::class);
    });

    Route::prefix('landingpage')->name('landingpage.')->group(function () {
        Route::resource('header', HeaderController::class)->only(['index', 'update']);
        Route::resource('gaming-pc', GamingPcController::class)->only(['index', 'update']);
        Route::resource('searching-category', SearchingCategoryController::class)->only(['index', 'update']);
        Route::resource('featured-section', FeaturedSectionController::class)->only(['index', 'update']);
        Route::resource('why-choose-us', WhyChooseUsController::class)->only(['index', 'update']);
        Route::resource('testimonial', TestimonialController::class)->only(['index', 'update']);
        Route::resource('footer', FooterController::class)->only(['index', 'update']);
    })->middleware('can:landingpage-page');

});

require __DIR__.'/settings.php';
