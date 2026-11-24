<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\UserIdentificationController;
use App\Http\Controllers\SittingHeightController;
use App\Http\Controllers\StandingHeightController;

Route::get('/verify-access/{rfid}', AuthorisationController::class);
Route::get('/sittingHeight/{uid}', SittingHeightController::class);
Route::get('/standingHeight/{uid}', StandingHeightController::class);
