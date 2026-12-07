<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\StandardController;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::middleware('permission:master-data.view')->group(function () {
            Route::get('/institutions', [OrganizationController::class, 'institutions']);
            Route::get('/faculties', [OrganizationController::class, 'faculties']);
            Route::get('/study-programs', [OrganizationController::class, 'studyPrograms']);
            Route::get('/units', [OrganizationController::class, 'units']);
        });

        Route::middleware('permission:master-data.manage')->group(function () {
            Route::post('/faculties', [OrganizationController::class, 'storeFaculty']);
            Route::post('/study-programs', [OrganizationController::class, 'storeStudyProgram']);
            Route::post('/units', [OrganizationController::class, 'storeUnit']);
        });

        Route::middleware('permission:standards.view')->group(function () {
            Route::get('/standards', [StandardController::class, 'index']);
            Route::get('/standards/{standard}', [StandardController::class, 'show']);
        });

        Route::middleware('permission:standards.manage')->group(function () {
            Route::post('/standards', [StandardController::class, 'store']);
            Route::put('/standards/{standard}', [StandardController::class, 'update']);
            Route::post('/standards/{standard}/indicators', [StandardController::class, 'storeIndicator']);
            Route::put('/standards/{standard}/indicators/{indicator}', [StandardController::class, 'updateIndicator']);
            Route::delete('/standards/{standard}/indicators/{indicator}', [StandardController::class, 'destroyIndicator']);
        });
    });
});
