<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MaintenanceJobController;
use Illuminate\Support\Facades\Route;

Route::get('/meta', [AssetController::class, 'meta']);
Route::get('/dashboard', [AssetController::class, 'dashboard']);
Route::get('/assets/export', [AssetController::class, 'export']);
Route::get('/assets', [AssetController::class, 'index']);
Route::post('/assets', [AssetController::class, 'store']);
Route::get('/assets/{asset}', [AssetController::class, 'show']);
Route::put('/assets/{asset}', [AssetController::class, 'update']);
Route::get('/loans', [LoanController::class, 'index']);
Route::get('/maintenance-jobs', [MaintenanceJobController::class, 'index']);
Route::put('/password', [PasswordController::class, 'update']);
