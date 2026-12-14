<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\ModulePlaceholderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/beranda-media', ModulePlaceholderController::class)->name('homepage-media.index');
Route::get('/divisi', [DivisionController::class, 'index'])->name('divisions.index');
Route::post('/divisi', [DivisionController::class, 'store'])->name('divisions.store');
Route::match(['put', 'patch'], '/divisi/{division}', [DivisionController::class, 'update'])->name('divisions.update');
Route::delete('/divisi/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');
Route::get('/anggota', [MemberController::class, 'index'])->name('members.index');
Route::post('/anggota', [MemberController::class, 'store'])->name('members.store');
Route::match(['put', 'patch'], '/anggota/{member}', [MemberController::class, 'update'])->name('members.update');
Route::delete('/anggota/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
Route::get('/berita', ModulePlaceholderController::class)->name('news.index');
Route::get('/galeri', ModulePlaceholderController::class)->name('gallery.index');
