<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::view('/', 'home');
Route::view('/desks', 'desks');
Route::view('/memberships', 'memberships');
Route::view('/about', 'about');
Route::view('/faqs', 'faqs');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::view('/register', 'register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::view('/my-desk', 'my-desk')->name('my-desk');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
