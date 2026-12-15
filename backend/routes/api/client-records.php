<?php

use App\Http\Controllers\Api\ClientRecordController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/clients', [ClientRecordController::class, 'index']);
    Route::post('/clients', [ClientRecordController::class, 'store']);
    Route::get('/clients/lookup/{id}', [ClientRecordController::class, 'lookup']);
    Route::patch('/clients/{id}', [ClientRecordController::class, 'update']);
});
