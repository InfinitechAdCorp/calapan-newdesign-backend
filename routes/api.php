<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangayClearanceController;
use App\Http\Controllers\Api\BusinessPermitController;
use App\Http\Controllers\Api\BuildingPermitController;
use App\Http\Controllers\Api\CedulaController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
// Public routes - NO /api prefix needed (Laravel adds it automatically)
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Barangay Clearance Routes (Protected by authentication)


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/barangay-clearance', [BarangayClearanceController::class, 'store']);
    Route::get('/barangay-clearance', [BarangayClearanceController::class, 'index']);
    Route::get('/barangay-clearance/{id}', [BarangayClearanceController::class, 'show']);
    Route::delete('/barangay-clearance/{id}', [BarangayClearanceController::class, 'destroy']);
});

// Admin only routes
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::patch('/barangay-clearance/{id}/status', [BarangayClearanceController::class, 'updateStatus']);
});
Route::post('/business-permit', [BusinessPermitController::class, 'store']);
    Route::get('/business-permits', [BusinessPermitController::class, 'index']);
    Route::get('/business-permit/{id}', [BusinessPermitController::class, 'show']);
    
    // Admin routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/business-permits', [BusinessPermitController::class, 'adminIndex']);
        Route::patch('/admin/business-permit/{id}/status', [BusinessPermitController::class, 'updateStatus']);
    });


Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('building-permit', BuildingPermitController::class);
});
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('cedula', CedulaController::class);
});