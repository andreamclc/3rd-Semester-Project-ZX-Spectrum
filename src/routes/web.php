<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::view('/desks', 'desks');
Route::view('/memberships', 'memberships');
Route::view('/about', 'about');
Route::view('/faqs', 'faqs');
Route::view('/my-desk', 'my-desk');
Route::view('/login', 'login');
Route::view('/register', 'register');
Route::view('/purchase', 'purchase');
Route::view('/settings', 'settings');
