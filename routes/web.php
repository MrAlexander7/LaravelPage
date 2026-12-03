<?php

use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [ContactMessageController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactMessageController::class, 'store'])->name('contact.store');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::post('/login', [PageController::class, 'loginAttempt'])->name('login.attempt');
