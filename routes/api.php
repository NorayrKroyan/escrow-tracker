<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\EscrowController;

Route::get('/escrow/accounts', [EscrowController::class, 'accounts']);
Route::get('/escrow/accounts/{id}', [EscrowController::class, 'accountDetail']);
Route::post('/escrow/accounts/{id}/transactions', [EscrowController::class, 'addTransaction']);
Route::get('/escrow/accounts/{id}/pdf', [EscrowController::class, 'pdf']);
