<?php

use App\Http\Controllers\PublicSite\CatalogController;
use App\Http\Controllers\PublicSite\CategoryController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\PageController;
use App\Http\Controllers\PublicSite\ProductController;
use App\Http\Controllers\PublicSite\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route Website Publik
|--------------------------------------------------------------------------
| Semua route publik hanya menampilkan konten aktif dan tidak memerlukan
| autentikasi. Konten nonaktif atau terhapus mengembalikan 404.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/profil', [ProfileController::class, 'index'])->name('public.profile');

Route::get('/kategori', [CategoryController::class, 'index'])->name('public.categories.index');
Route::get('/kategori/{slug}', [CategoryController::class, 'show'])->name('public.categories.show');

Route::get('/produk', [ProductController::class, 'index'])->name('public.products.index');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('public.products.show');

Route::get('/katalog', [CatalogController::class, 'index'])->name('public.catalogs.index');
Route::get('/katalog/{catalog}/preview', [CatalogController::class, 'preview'])->name('public.catalogs.preview');
Route::get('/katalog/{catalog}/download', [CatalogController::class, 'download'])->name('public.catalogs.download');

Route::get('/galeri', [PageController::class, 'gallery'])->name('public.gallery');
Route::get('/mitra', [PageController::class, 'partners'])->name('public.partners');
Route::get('/faq', [PageController::class, 'faq'])->name('public.faq');
Route::get('/kontak', [PageController::class, 'contact'])->name('public.contact');
