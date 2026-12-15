<?php

use App\Http\Controllers\RfidController;
use Illuminate\Support\Facades\Route;

Route::post('/rfid/tap', [RfidController::class, 'tap'])
    ->Middleware('throttle:60,1')
    ->name('rfid.tap');

Route::post('/rfid/toggle', [RfidController::class, 'toggle'])
    ->middleware('throttle:60,1')
    ->name('rfid.toggle');