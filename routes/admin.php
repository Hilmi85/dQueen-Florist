<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BusinessSettingController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->except(['show']);

        Route::patch('products/{product}/images/{image}', [ProductController::class, 'updateImage'])->name('products.images.update');
        Route::patch('products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->name('products.images.primary');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::resource('products', ProductController::class)->except(['show']);

        Route::get('catalogs/{catalog}/preview', [CatalogController::class, 'preview'])->name('catalogs.preview');
        Route::resource('catalogs', CatalogController::class)->except(['show']);

        Route::resource('banners', BannerController::class)->except(['show']);
        Route::resource('gallery', GalleryController::class)->except(['show'])->parameters(['gallery' => 'gallery']);

        Route::resource('partners', PartnerController::class)->except(['show']);
        Route::resource('faqs', FaqController::class)->except(['show']);

        Route::get('business-settings', [BusinessSettingController::class, 'index'])->name('business-settings.index');
        Route::match(['put', 'patch'], 'business-settings', [BusinessSettingController::class, 'update'])->name('business-settings.update');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::match(['put', 'patch'], 'profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::match(['put', 'patch'], 'profile/password', [ProfileController::class, 'passwordUpdate'])->name('profile.password.update');
    });
});
