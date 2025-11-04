<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ✅ Controllers
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes for your API are registered here. Public routes do not require
| authentication, while protected routes use the 'auth:api' middleware
| provided by Laravel Passport.
|
*/

// ==========================
// 🔓 PUBLIC ROUTES
// ==========================
Route::post('/register', [AuthController::class, 'register']);  // Register new user
Route::post('/login', [AuthController::class, 'login']);        // Login user and get access token


// ==========================
// 🔐 PROTECTED ROUTES (auth:api)
// ==========================
Route::middleware('auth:api')->group(function () {

    // ----- USER ROUTES -----
    Route::get('/profile', [AuthController::class, 'profile']);  // View authenticated user profile
    Route::post('/logout', [AuthController::class, 'logout']);   // Logout and revoke token

    // ----- PRODUCT ROUTES -----
    // Provides: index, store, show, update, destroy
    Route::apiResource('products', ProductController::class);

    // ----- ORDER ROUTES -----
    // You can modify the list of allowed actions here
    Route::apiResource('orders', OrderController::class)->only([
        'index',   // GET /orders  → list orders
        'store',   // POST /orders → create order
        'show',    // GET /orders/{id} → view single order
        'destroy', // DELETE /orders/{id} → cancel/delete order
    ]);
});
