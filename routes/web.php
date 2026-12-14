<?php

use App\Http\Controllers\DivisionController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/divisi', DivisionController::class)->name('divisions.index');

require __DIR__.'/settings.php';
