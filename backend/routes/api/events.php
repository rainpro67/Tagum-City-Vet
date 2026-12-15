<?php

use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/events/registrations/lookup/{identifier}', [EventController::class, 'lookupRegistration']);
    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::patch('/events/{id}', [EventController::class, 'update']);
    Route::patch('/events/{id}/status', [EventController::class, 'updateStatus']);
    Route::patch('/events/{eventId}/registrations/{registrationId}', [EventController::class, 'updateRegistration']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);
});
