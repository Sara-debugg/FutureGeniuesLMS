<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::post('/auth/token', [ApiController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/courses', [ApiController::class, 'courses']);
    Route::get('/courses/{course:slug}', [ApiController::class, 'course']);
    Route::middleware('api.token')->group(function (): void {
        Route::get('/me', [ApiController::class, 'me']);
        Route::delete('/auth/token', [ApiController::class, 'logout']);
        Route::get('/enrollments', [ApiController::class, 'progress']);
        Route::get('/classes', [ApiController::class, 'classes']);
        Route::post('/courses/{course:slug}/lessons/{lesson}/complete', [ApiController::class, 'complete']);
    });
});
