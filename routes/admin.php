<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\FinanceTransactionController;
use App\Http\Controllers\Admin\GalleryItemController;
use App\Http\Controllers\Admin\HomepageMediaController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\NewsArticleController;
use App\Http\Controllers\Admin\PillarController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/beranda-media', [HomepageMediaController::class, 'index'])->name('homepage-media.index');
Route::post('/beranda-media', [HomepageMediaController::class, 'store'])->name('homepage-media.store');
Route::match(['put', 'patch'], '/beranda-media/{homepageMedia}', [HomepageMediaController::class, 'update'])->name('homepage-media.update');
Route::delete('/beranda-media/{homepageMedia}', [HomepageMediaController::class, 'destroy'])->name('homepage-media.destroy');
Route::post('/beranda-media/{homepageMedia}/aktifkan', [HomepageMediaController::class, 'activate'])->name('homepage-media.activate');
Route::get('/pilar', [PillarController::class, 'index'])->name('pillars.index');
Route::post('/pilar', [PillarController::class, 'store'])->name('pillars.store');
Route::match(['put', 'patch'], '/pilar/{pillar}', [PillarController::class, 'update'])->name('pillars.update');
Route::delete('/pilar/{pillar}', [PillarController::class, 'destroy'])->name('pillars.destroy');
Route::get('/divisi', [DivisionController::class, 'index'])->name('divisions.index');
Route::post('/divisi', [DivisionController::class, 'store'])->name('divisions.store');
Route::match(['put', 'patch'], '/divisi/{division}', [DivisionController::class, 'update'])->name('divisions.update');
Route::delete('/divisi/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');
Route::get('/anggota', [MemberController::class, 'index'])->name('members.index');
Route::post('/anggota', [MemberController::class, 'store'])->name('members.store');
Route::match(['put', 'patch'], '/anggota/{member}', [MemberController::class, 'update'])->name('members.update');
Route::delete('/anggota/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
Route::get('/berita', [NewsArticleController::class, 'index'])->name('news.index');
Route::post('/berita', [NewsArticleController::class, 'store'])->name('news.store');
Route::match(['put', 'patch'], '/berita/{newsArticle}', [NewsArticleController::class, 'update'])->name('news.update');
Route::delete('/berita/{newsArticle}', [NewsArticleController::class, 'destroy'])->name('news.destroy');
Route::get('/galeri', [GalleryItemController::class, 'index'])->name('gallery.index');
Route::post('/galeri', [GalleryItemController::class, 'store'])->name('gallery.store');
Route::match(['put', 'patch'], '/galeri/{galleryItem}', [GalleryItemController::class, 'update'])->name('gallery.update');
Route::delete('/galeri/{galleryItem}', [GalleryItemController::class, 'destroy'])->name('gallery.destroy');
Route::get('/dana-osis', [FinanceTransactionController::class, 'index'])->name('finance.index');
Route::post('/dana-osis', [FinanceTransactionController::class, 'store'])->name('finance.store');
Route::match(['put', 'patch'], '/dana-osis/{financeTransaction}', [FinanceTransactionController::class, 'update'])->name('finance.update');
Route::delete('/dana-osis/{financeTransaction}', [FinanceTransactionController::class, 'destroy'])->name('finance.destroy');
