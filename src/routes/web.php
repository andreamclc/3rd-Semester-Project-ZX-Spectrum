<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MyDeskController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AboutController;
use App\Models\Booking;
use App\Models\Desk;
use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CheckOutController;
use App\Http\Controllers\ChangeHeightController;
use App\Http\Controllers\TimeExtentionController;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('my-desk');
    }

    $now = now();
    $deskCount = Desk::query()->count();
    $occupiedDeskCount = Booking::query()
        ->where('status', 'active')
        ->where('starts_at', '<=', $now)
        ->where('ends_at', '>', $now)
        ->distinct()
        ->count('desk_id');

    $freeDeskCount = $deskCount - $occupiedDeskCount;
    $freeDeskPercentage = $deskCount > 0
        ? ($freeDeskCount / $deskCount) * 100
        : 0;

    return view('home', compact(
        'deskCount',
        'occupiedDeskCount',
        'freeDeskCount',
        'freeDeskPercentage'
    ));
});
Route::get('/desks', [BookingController::class, 'index'])->name('desks.index');
Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/faqs', [AboutController::class, 'faqs'])->name('faqs');


Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::view('/register', 'register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/memberships/prices', [MembershipController::class, 'updatePrices'])->name('memberships.prices');

    Route::get('/my-bookings', [BookingController::class, 'myBookings'])
        ->name('bookings.mine');
    Route::patch('/my-bookings/{booking}/cancel', [BookingController::class, 'cancel'])
        ->name('bookings.cancel');

    Route::get('/my-desk', [MyDeskController::class, 'show'])->name('my-desk');
    Route::post('/my-desk/heights', [MyDeskController::class, 'updateHeights'])->name('my-desk.heights');
    Route::post('/my-desk/move', [MyDeskController::class, 'moveToPreset'])->name('my-desk.move');
    Route::post('/my-desk/cleaning-heights', [MyDeskController::class, 'saveCleaningHeights'])->name('my-desk.cleaning-heights');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::put('/about/team-members', [AboutController::class, 'updateTeamMembers'])
        ->name('about.team-members.update');
});

Route::get('/verify-access/{rfid}', AuthorisationController::class);
Route::get('/check-in/{ControllerAtDeskID}/{userID}', CheckInController::class);
Route::get('/check-out/{ControllerAtDeskID}/{userID}', CheckOutController::class);
Route::get('/change-height/{ControllerAtDeskID}/{userID}', ChangeHeightController::class);
Route::get('/time-change/{ControllerAtDeskID}/{userID}', TimeExtentionController::class);

