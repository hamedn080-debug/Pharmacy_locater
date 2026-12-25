<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\NearbyController;
use App\Http\Controllers\Api\PharmacyController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Owner\InteractionController;
use App\Http\Controllers\Owner\InventoryController;
use App\Http\Controllers\Owner\PharmacyController as OwnerPharmacyController;
use App\Http\Controllers\Owner\ReservationController as OwnerReservationController;
use Illuminate\Support\Facades\Route;

// Everybody, without an account.
Route::get('search', SearchController::class)->middleware('throttle:60,1,search');
Route::get('nearby', NearbyController::class);
Route::get('pharmacies', [PharmacyController::class, 'index']);
Route::get('pharmacies/{pharmacy}', [PharmacyController::class, 'show']);

Route::middleware('auth')->group(function (): void {
    Route::get('notifications', [CustomerController::class, 'notifications']);
    Route::post('notifications/read', [CustomerController::class, 'readNotifications']);

    // Customer
    Route::middleware('permission:reservations.create')->group(function (): void {
        Route::get('reservations', [ReservationController::class, 'index']);
        Route::post('reservations', [ReservationController::class, 'store'])->middleware('throttle:10,1,reserve');
        Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy']);
        Route::post('pharmacies/{pharmacy}/messages', [CustomerController::class, 'storeMessage'])->middleware('throttle:5,1,message');
    });
    Route::middleware('permission:availability.request')->group(function (): void {
        Route::get('availability-requests', [CustomerController::class, 'requests']);
        Route::post('availability-requests', [CustomerController::class, 'storeRequest']);
        Route::delete('availability-requests/{availabilityRequest}', [CustomerController::class, 'destroyRequest']);
    });

    // Pharmacy owner. The role opens the door; Gate::authorize() in each action checks whose pharmacy it is.
    Route::prefix('owner')->group(function (): void {
        Route::middleware('permission:pharmacy.manage')->group(function (): void {
            Route::get('pharmacies', [OwnerPharmacyController::class, 'index']);
            Route::post('pharmacies', [OwnerPharmacyController::class, 'store']);
            Route::put('pharmacies/{pharmacy}', [OwnerPharmacyController::class, 'update']);
            Route::put('pharmacies/{pharmacy}/hours', [OwnerPharmacyController::class, 'updateHours']);
            Route::get('pharmacies/{pharmacy}/dashboard', [OwnerPharmacyController::class, 'dashboard']);
        });
        Route::middleware('permission:inventory.manage')->group(function (): void {
            Route::get('catalogue', [InventoryController::class, 'catalogue']);
            Route::get('pharmacies/{pharmacy}/inventory', [InventoryController::class, 'index']);
            Route::post('pharmacies/{pharmacy}/inventory', [InventoryController::class, 'store']);
            Route::get('pharmacies/{pharmacy}/logs', [InventoryController::class, 'logs']);
            Route::put('inventory/{item}', [InventoryController::class, 'update']);
            Route::post('inventory/{item}/batches', [InventoryController::class, 'addBatch']);
            Route::post('inventory/{item}/dispense', [InventoryController::class, 'dispense']);
            Route::post('batches/{batch}/adjust', [InventoryController::class, 'adjust']);
            Route::post('batches/{batch}/dispose', [InventoryController::class, 'dispose']);
        });
        Route::middleware('permission:reservations.fulfil')->group(function (): void {
            Route::get('pharmacies/{pharmacy}/reservations', [OwnerReservationController::class, 'index']);
            Route::post('reservations/{reservation}/pick-up', [OwnerReservationController::class, 'pickUp']);
            Route::post('reservations/{reservation}/cancel', [OwnerReservationController::class, 'cancel']);
        });
        Route::middleware('permission:interactions.manage')->group(function (): void {
            Route::get('pharmacies/{pharmacy}/interactions', [InteractionController::class, 'index']);
            Route::put('interactions/{interaction}', [InteractionController::class, 'update']);
        });
    });

    // Administration
    Route::prefix('admin')->controller(AdminController::class)->group(function (): void {
        Route::get('overview', 'overview')->middleware('permission:reports.view_all');
        Route::get('pharmacies', 'pharmacies')->middleware('permission:pharmacies.review');
        Route::post('pharmacies/{pharmacy}/decision', 'decide')->middleware('permission:pharmacies.review');
        Route::get('medicines', 'medicines')->middleware('permission:medicines.manage');
        Route::post('medicines', 'storeMedicine')->middleware('permission:medicines.manage');
        Route::post('medicines/{medicine}/toggle', 'toggleMedicine')->middleware('permission:medicines.manage');
        Route::get('users', 'users')->middleware('permission:users.manage');
        Route::post('users/{user}/status', 'setUserStatus')->middleware('permission:users.manage');
    });
});
