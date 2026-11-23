<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserIdentificationController;
use App\Http\Controllers\SittingHeightController;
use App\Http\Controllers\StandingHeightController;

Route::get('/schedule', ScheduleController::class);
Route::get('/userid/{rfid}', UserIdentificationController::class);
Route::get('/sittingHeight/{uid}', SittingHeightController::class);
Route::get('/standingHeight/{uid}', StandingHeightController::class);
