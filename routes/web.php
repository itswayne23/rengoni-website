<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\UserActivityController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/programs', [CatalogController::class, 'index']);
    Route::get('/programs/{slug}', [CatalogController::class, 'show']);

    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware('auth')->group(function () {
        Route::get('/watchlist', [UserActivityController::class, 'watchlist']);
        Route::post('/watchlist/toggle', [UserActivityController::class, 'toggleWatchlist']);
        Route::get('/history', [UserActivityController::class, 'history']);
        Route::post('/history/progress', [UserActivityController::class, 'updateProgress']);
    });
});

// SPA Catch-All (excludes /api/* and /up)
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!api|up).*$');
