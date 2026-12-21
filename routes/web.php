<?php

use App\Http\Controllers\DivisionController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NewsArticleController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/divisi', DivisionController::class)->name('divisions.index');
Route::get('/anggota', MemberController::class)->name('members.index');
Route::get('/berita', [NewsArticleController::class, 'index'])->name('news.index');
Route::get('/berita/{slug}', [NewsArticleController::class, 'show'])->name('news.show');
Route::get('/galeri', GalleryController::class)->name('gallery.index');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

require __DIR__.'/settings.php';
