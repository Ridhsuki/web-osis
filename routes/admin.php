<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModulePlaceholderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/beranda-media', ModulePlaceholderController::class)->name('homepage-media.index');
Route::get('/divisi', ModulePlaceholderController::class)->name('divisions.index');
Route::get('/anggota', ModulePlaceholderController::class)->name('members.index');
Route::get('/berita', ModulePlaceholderController::class)->name('news.index');
Route::get('/galeri', ModulePlaceholderController::class)->name('gallery.index');
