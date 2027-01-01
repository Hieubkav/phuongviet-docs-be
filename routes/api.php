<?php

use App\Http\Controllers\Api\AdminArticleController;
use App\Http\Controllers\Api\AdminBackupController;
use App\Http\Controllers\Api\AdminCompanyController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminMediaController;
use App\Http\Controllers\Api\AdminMenuController;
use App\Http\Controllers\Api\AdminSettingsController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicDocController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'ok' => true,
        'service' => config('app.name', 'PV HDSD ERP API'),
        'time' => now()->toISOString(),
    ]);
});

// Auth
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Public Docs (không cần đăng nhập)
Route::prefix('public')->group(function () {
    Route::get('/companies', [PublicDocController::class, 'companies']);
    Route::get('/companies/{slug}', [PublicDocController::class, 'companyBySlug']);
});

// Admin API (yêu cầu Bearer Token Sanctum)
Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'stats']);

    // Settings
    Route::get('/settings', [AdminSettingsController::class, 'show']);
    Route::put('/settings', [AdminSettingsController::class, 'update']);

    // Admin Users
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::post('/users', [AdminUserController::class, 'store']);
    Route::patch('/users/{id}', [AdminUserController::class, 'update']);
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);

    // Companies
    Route::get('/companies', [AdminCompanyController::class, 'index']);
    Route::post('/companies', [AdminCompanyController::class, 'store']);
    Route::get('/companies/{id}', [AdminCompanyController::class, 'show']);
    Route::put('/companies/{id}', [AdminCompanyController::class, 'update']);
    Route::post('/companies/{id}/logo', [AdminCompanyController::class, 'uploadLogo']);
    Route::delete('/companies/{id}', [AdminCompanyController::class, 'destroy']);

    // Menus
    Route::get('/companies/{companyId}/menu', [AdminMenuController::class, 'show']);
    Route::put('/companies/{companyId}/menu', [AdminMenuController::class, 'update']);

    // Articles
    Route::get('/articles', [AdminArticleController::class, 'index']);
    Route::post('/articles', [AdminArticleController::class, 'store']);
    Route::get('/articles/{id}', [AdminArticleController::class, 'show']);
    Route::put('/articles/{id}', [AdminArticleController::class, 'update']);
    Route::post('/articles/{id}/duplicate', [AdminArticleController::class, 'duplicate']);
    Route::delete('/articles/{id}', [AdminArticleController::class, 'destroy']);

    // Media (Images & Attachments)
    Route::get('/media', [AdminMediaController::class, 'index']);
    Route::post('/media/upload', [AdminMediaController::class, 'upload']);
    Route::delete('/media/by-path', [AdminMediaController::class, 'destroyByPath']);
    Route::delete('/media/{id}', [AdminMediaController::class, 'destroy']);

    // Backup / Import / Export / Reseed
    Route::get('/export/json', [AdminBackupController::class, 'exportJson']);
    Route::get('/export/zip', [AdminBackupController::class, 'exportZip']);
    Route::post('/import/json', [AdminBackupController::class, 'importJson']);
    Route::post('/import/zip', [AdminBackupController::class, 'importZip']);
    Route::post('/reseed', [AdminBackupController::class, 'reseed']);
});
