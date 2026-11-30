<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Sanctum API Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments & Tracking
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy']);

    Route::get('/shipments/{shipment}/tracking', [ShipmentController::class, 'tracking']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTracking']);

    // Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ShipmentController::class, 'exceptions']);
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException']);
    Route::patch('/exceptions/{exception}', [ShipmentController::class, 'updateException']);

    // Carriers & Locations
    Route::get('/carriers', [ResourceController::class, 'carriers']);
    Route::post('/carriers', [ResourceController::class, 'storeCarrier'])->middleware('role:admin');

    Route::get('/locations', [ResourceController::class, 'locations']);
    Route::post('/locations', [ResourceController::class, 'storeLocation'])->middleware('role:admin');
});
