<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\ChecklistController;
use App\Http\Controllers\Api\DestinationController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\TripController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/trips', [TripController::class, 'index']);
    Route::post('/trips', [TripController::class, 'store']);
    Route::get('/trips/{trip}', [TripController::class, 'show']);
    Route::put('/trips/{trip}', [TripController::class, 'update']);
    Route::delete('/trips/{trip}', [TripController::class, 'destroy']);

    Route::get('/trips/{trip}/activities', [ActivityController::class, 'index']);
    Route::post('/trips/{trip}/activities', [ActivityController::class, 'store']);
    Route::put('/trips/{trip}/activities/{activity}', [ActivityController::class, 'update']);
    Route::delete('/trips/{trip}/activities/{activity}', [ActivityController::class, 'destroy']);

    Route::get('/trips/{trip}/budget', [BudgetController::class, 'show']);
    Route::put('/trips/{trip}/budget', [BudgetController::class, 'update']);
    Route::post('/trips/{trip}/budget/categories', [BudgetController::class, 'storeCategory']);
    Route::put('/trips/{trip}/budget/categories/{category}', [BudgetController::class, 'updateCategory']);
    Route::delete('/trips/{trip}/budget/categories/{category}', [BudgetController::class, 'destroyCategory']);

    Route::get('/trips/{trip}/checklist', [ChecklistController::class, 'show']);
    Route::post('/trips/{trip}/checklist/items', [ChecklistController::class, 'storeItem']);
    Route::put('/trips/{trip}/checklist/items/{item}', [ChecklistController::class, 'updateItem']);
    Route::delete('/trips/{trip}/checklist/items/{item}', [ChecklistController::class, 'destroyItem']);

    Route::get('/destination/weather', [DestinationController::class, 'weather']);
    Route::get('/destination/places', [DestinationController::class, 'places']);

    Route::get('/trips/{trip}/export/pdf', [ExportController::class, 'pdf']);
    Route::get('/trips/{trip}/export/csv', [ExportController::class, 'csv']);
});
