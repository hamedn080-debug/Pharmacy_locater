<?php

use App\Http\Controllers\AuthController;
use App\Models\City;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['cities' => City::orderBy('id')->get()]))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1,login');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:6,1,register');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('account', 'account')->name('account');
    Route::get('owner', fn () => view('owner', ['cities' => City::orderBy('id')->get()]))->middleware('permission:pharmacy.manage')->name('owner');
    Route::view('admin', 'admin')->middleware('permission:pharmacies.review')->name('admin');
});
