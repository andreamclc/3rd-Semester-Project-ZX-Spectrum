<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MyDeskController;
use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\UserIdentificationController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CheckOutController;
use App\Http\Controllers\ChangeHeightController;
use App\Http\Controllers\TimeExtentionController;

Route::view('/', 'home');
Route::get('/desks', [BookingController::class, 'index'])->name('desks.index');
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
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/my-desk', [MyDeskController::class, 'show'])->name('my-desk');
    Route::post('/my-desk/heights', [MyDeskController::class, 'updateHeights'])->name('my-desk.heights');
    Route::post('/my-desk/move', [MyDeskController::class, 'moveToPreset'])->name('my-desk.move');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/verify-access/{ControllerAtDeskID}/{rfid}', AuthorisationController::class);
Route::get('/check-in/{ControllerAtDeskID}/{userID}', CheckInController::class);
Route::get('/check-out/{ControllerAtDeskID}/{userID}', CheckOutController::class);
Route::get('/change-height/{ControllerAtDeskID}/{userID}', ChangeHeightController::class);
Route::get('/time-change/{ControllerAtDeskID}/{userID}', TimeExtentionController::class);

