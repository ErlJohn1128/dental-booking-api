<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\RegisterUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BlockedDateController;
use App\Http\Controllers\StatusController;
use App\Http\Middleware\AdminUserMiddleware;
use Illuminate\Support\Facades\Route;

// PUBLIC ROUTES (No login required)
Route::get('/', function () {
    return response()->json(200);
});

Route::post('/register', [RegisterUserController::class, 'store']);
Route::post('/login', [SessionController::class, 'store']);
Route::get('/blocked-dates', [BlockedDateController::class, 'index']);
Route::post('/appointments', [AppointmentController::class, 'store']);
Route::get('/appointments/codes', [StatusController::class, 'show']);

// USER ROUTES
Route::middleware('auth:sanctum')->group(function () {
    Route::delete('/logout', [SessionController::class, 'destroy']);

    // User profile management (Ownership is Checked)
    Route::get('/users/{user}', [RegisterUserController::class, 'show']);
    Route::patch('/users/{user}', [RegisterUserController::class, 'update']);
    Route::delete('/users/{user}', [RegisterUserController::class, 'destroy']);
});

// ADMIN ROUTES (Authenticated and isAdmin)
Route::middleware([AdminUserMiddleware::class])->group(function () {
    Route::get('/users', [RegisterUserController::class, 'index']);

    // Blocked Dates
    Route::post('/blocked-dates', [BlockedDateController::class, 'store']);
    Route::get('/blocked-dates/{blockedDate}', [BlockedDateController::class, 'show']);
    Route::patch('/blocked-dates/{blockedDate}', [BlockedDateController::class, 'update']);
    Route::delete('/blocked-dates/{blockedDate}', [BlockedDateController::class, 'destroy']);

    // Appointment
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update']);
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);

    // Appointment Status
    Route::patch('/appointments/codes/{appointment}', [StatusController::class, 'update']);
});
