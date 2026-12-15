<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/api/auth.php';

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

require __DIR__ . '/api/dashboard.php';
require __DIR__ . '/api/heatmap.php';
require __DIR__ . '/api/incidents.php';
require __DIR__ . '/api/bookings.php';
require __DIR__ . '/api/events.php';
require __DIR__ . '/api/stocks.php';
require __DIR__ . '/api/client-records.php';
require __DIR__ . '/api/reports.php';
require __DIR__ . '/api/audit-log.php';
require __DIR__ . '/api/users.php';
