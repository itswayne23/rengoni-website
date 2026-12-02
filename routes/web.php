<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\UserActivityController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/programs', [CatalogController::class, 'index']);
    Route::get('/programs/{slug}', [CatalogController::class, 'show']);

    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware('auth')->group(function () {
        Route::get('/watchlist', [UserActivityController::class, 'watchlist']);
        Route::post('/watchlist/toggle', [UserActivityController::class, 'toggleWatchlist']);
        Route::get('/history', [UserActivityController::class, 'history']);
        Route::post('/history/progress', [UserActivityController::class, 'updateProgress']);
    });

    Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/programs', [AdminController::class, 'programsIndex']);
        Route::post('/programs', [AdminController::class, 'programStore']);
        Route::post('/programs/{program}', [AdminController::class, 'programUpdate']);
        Route::post('/programs/{program}/toggle', [AdminController::class, 'programToggleFlag']);
        Route::post('/programs/{program}/make-top', [AdminController::class, 'programMakeTop']);
        Route::delete('/programs/{program}', [AdminController::class, 'programDestroy']);

        Route::get('/categories', [AdminController::class, 'categoriesIndex']);
        Route::post('/categories', [AdminController::class, 'categoryStore']);
        Route::put('/categories/{category}', [AdminController::class, 'categoryUpdate']);
        Route::delete('/categories/{category}', [AdminController::class, 'categoryDestroy']);

        Route::get('/settings', [AdminController::class, 'settingsIndex']);
        Route::post('/settings', [AdminController::class, 'settingsUpdate']);

        Route::get('/users', [AdminController::class, 'usersIndex']);
        Route::post('/users/{user}/toggle-admin', [AdminController::class, 'userToggleAdmin']);
        Route::delete('/users/{user}', [AdminController::class, 'userDestroy']);
    });
});

// SPA Catch-All (excludes /api/* and /up)
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!api|up).*$');
