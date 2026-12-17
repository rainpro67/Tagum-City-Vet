<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\HeatmapController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['ok' => true, 'service' => 'Tagum City Veterinary Office VRMS API']));
    Route::get('/animals/{animal}/photo', [ClientController::class, 'animalPhoto']);

    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/dashboard', [DashboardController::class, 'summary']);
        Route::get('/dashboard/summary', [DashboardController::class, 'frontendSummary']);
        Route::get('/dashboard/bookings/upcoming', [DashboardController::class, 'upcomingBookings']);
        Route::get('/dashboard/events', [DashboardController::class, 'events']);
        Route::get('/heatmap', [HeatmapController::class, 'index']);
        Route::get('/animals/search', [StockController::class, 'searchAnimals']);

        Route::get('/incidents', [IncidentController::class, 'index']);
        Route::get('/incidents/export', [IncidentController::class, 'export']);
        Route::post('/incidents', [IncidentController::class, 'store']);
        Route::patch('/incidents/{incident}', [IncidentController::class, 'update']);
        Route::post('/incidents/{incident}/ban', [IncidentController::class, 'toggleBan']);
        Route::delete('/incidents/{incident}', [IncidentController::class, 'destroy']);

        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus']);
        Route::get('/bookings/verify-client', [BookingController::class, 'verifyClient']);
        Route::get('/bookings/schedule', [BookingController::class, 'scheduleBlocks']);
        Route::post('/bookings/schedule', [BookingController::class, 'toggleScheduleBlock']);
        Route::post('/bookings/schedule/batch', [BookingController::class, 'saveScheduleBatch']);

        Route::get('/events', [EventController::class, 'index']);
        Route::get('/events/verify-client', [EventController::class, 'verifyClient']);
        Route::post('/events', [EventController::class, 'store']);
        Route::get('/events/{event}', [EventController::class, 'show']);
        Route::patch('/events/{event}', [EventController::class, 'update']);
        Route::post('/events/{event}/start', [EventController::class, 'startEvent']);
        Route::post('/events/{event}/end', [EventController::class, 'endEvent']);
        Route::delete('/events/{event}', [EventController::class, 'destroy']);
        Route::get('/events/{event}/registrations', [EventController::class, 'registrations']);
        Route::post('/events/{event}/registrations', [EventController::class, 'storeRegistration']);
        Route::patch('/events/{event}/registrations/{registration}', [EventController::class, 'updateRegistration']);
        Route::patch('/events/{event}/registrations/{registration}', [EventController::class, 'updateRegistration']);
Route::patch('/events/{event}/registrations/{registration}/animals/{animalId}/status', [EventController::class, 'updateRegistrationAnimal']);

        Route::get('/stocks', [StockController::class, 'index']);
        Route::delete('/stocks/{item}', [StockController::class, 'destroyItem']);
        Route::get('/stocks/{item}/history/export', [StockController::class, 'exportHistory']);
        Route::get('/stocks/{item}/history', [StockController::class, 'history']);
        Route::post('/stocks/batches', [StockController::class, 'storeBatch']);
        Route::post('/stocks/batches/{batch}/use', [StockController::class, 'useBatch']);
        Route::post('/stocks/batches/{batch}/adjust', [StockController::class, 'adjustBatch']);
        Route::post('/stocks/batches/{batch}/dispose', [StockController::class, 'disposeBatch']);

        Route::get('/clients', [ClientController::class, 'index']);
        Route::post('/clients', [ClientController::class, 'store']);
        Route::get('/clients/{client}', [ClientController::class, 'show']);
        Route::patch('/clients/{client}', [ClientController::class, 'update']);
        Route::delete('/clients/{client}', [ClientController::class, 'destroy']);
        Route::post('/clients/{client}/animals', [ClientController::class, 'storeAnimal']);
        Route::post('/animals/{animal}/approve', [ClientController::class, 'approveAnimal']);
        Route::post('/animals/{animal}/reject', [ClientController::class, 'rejectAnimal']);
        Route::post('/clients/{client}/clinical-records', [ClientController::class, 'storeClinicalRecord']);

        Route::get('/reports', [ReportController::class, 'index']);
        Route::post('/reports', [ReportController::class, 'store']);
        Route::patch('/reports/{report}', [ReportController::class, 'update']);
        Route::delete('/reports/{report}', [ReportController::class, 'destroy']);

        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}/permissions', [UserController::class, 'updatePermissions']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);
        Route::patch('/users/{user}/password', [UserController::class, 'resetPassword']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);

        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus']);
Route::get('/bookings/{booking}/medicines', [BookingController::class, 'medicines']);
Route::get('/bookings/{booking}/animals/{animalId}/records', [BookingController::class, 'animalRecords']);
Route::patch('/bookings/{booking}/animals/{animalId}/status', [BookingController::class, 'updateAnimalStatus']);
    });
});

Route::prefix('dashboard')->middleware('auth:sanctum')->group(function () {
    Route::get('/summary', [DashboardController::class, 'frontendSummary']);
    Route::get('/bookings/upcoming', [DashboardController::class, 'upcomingBookings']);
    Route::get('/events', [DashboardController::class, 'events']);
});

Route::get('/heatmap', [HeatmapController::class, 'index'])->middleware('auth:sanctum');
