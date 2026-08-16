<?php

use App\Http\Controllers\dev\CommandController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('dev')->group(function () {
    Route::get('/clear-cache', [CommandController::class, 'clearCache']);
    Route::get('/create-symlink', [CommandController::class, 'createSymlink']);
    Route::get('/run-migrate', [CommandController::class, 'runMigrate']);
    Route::get('/run-migrate-reset', [CommandController::class, 'runMigrateReset']);
    Route::get('/npm-dev', [CommandController::class, 'runNpmDev']);
    Route::get('/npm-build', [CommandController::class, 'runNpmBuild']);
    Route::get('/npm-install', [CommandController::class, 'runNpmInstall']);
    Route::get('/install-vite', [CommandController::class, 'installVite']);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
