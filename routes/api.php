<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HelpRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:api')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::apiResource('help-requests', HelpRequestController::class)->names('api.help-requests');
    Route::patch('/help-requests/{help_request}/complete', [HelpRequestController::class, 'complete'])
        ->name('api.help-requests.complete');
});
