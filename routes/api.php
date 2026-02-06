<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\EscrowController;
use App\Http\Controllers\Api\DriverPerformanceController;


Route::get('/escrow/accounts', [EscrowController::class, 'accounts']);
Route::get('/escrow/accounts/{id}', [EscrowController::class, 'accountDetail']);
Route::post('/escrow/accounts/{id}/transactions', [EscrowController::class, 'addTransaction']);
Route::get('/escrow/accounts/{id}/pdf', [EscrowController::class, 'pdf']);

Route::get('/driver-performance/filters', [DriverPerformanceController::class, 'filters']);
Route::get('/driver-performance/date-ranges', [DriverPerformanceController::class, 'dateRanges']);
Route::get('/driver-performance/report', [DriverPerformanceController::class, 'report']);
