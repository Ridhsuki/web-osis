<?php

use App\Http\Controllers\DivisionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/divisi', DivisionController::class)->name('divisions.index');
Route::get('/anggota', MemberController::class)->name('members.index');

require __DIR__.'/settings.php';
