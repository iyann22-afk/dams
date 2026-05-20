<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuditController;

// File Management
Route::prefix('documents')->group(function () {
    Route::post('/',                   [DocumentController::class, 'upload']);
    Route::get('/{id}/download',       [DocumentController::class, 'download']);
    Route::put('/{id}/rename',         [DocumentController::class, 'rename']);
    Route::delete('/{id}',             [DocumentController::class, 'destroy']);
    Route::get('/search',              [DocumentController::class, 'search']);
});

// Dashboard Statistik
Route::prefix('dashboard')->group(function () {
    Route::get('/top-projects',        [DashboardController::class, 'topProjects']);
    Route::get('/top-uploaders',       [DashboardController::class, 'topUploaders']);
    Route::get('/extensions',          [DashboardController::class, 'extensionDistribution']);
    Route::get('/storage-report',      [DashboardController::class, 'storageReport']);
});

// Audit Trail
Route::get('/audit',                   [AuditController::class, 'index']);
