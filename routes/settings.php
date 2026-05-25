<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\AppearanceController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;

Route::middleware('auth')->group(function () {
    Route::redirect('profile-user', '/profile-user/details');

    Route::get('profile-user/details', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile-user/details', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile-user/details', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('profile-user/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('profile-user/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('profile-user/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');
});
