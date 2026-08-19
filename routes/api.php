<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\HelpRequestController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProfileRelationshipController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\UserReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('api.login');
    Route::post('/register', [AuthController::class, 'register'])->name('api.register');
});

Route::middleware('auth:api')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('api.profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('api.profile.update');
    Route::get('/profile/blocked-users', [ProfileRelationshipController::class, 'blocked'])->name('api.profile.blocked-users');
    Route::get('/profiles', [UserProfileController::class, 'index'])->name('api.profiles.index');
    Route::get('/profiles/{user:uid}', [UserProfileController::class, 'show'])->name('api.profiles.show');
    Route::post('/profiles/{user:uid}/follow', [FollowController::class, 'toggle'])->name('api.profiles.follow');
    Route::get('/profiles/{user:uid}/followers', [ProfileRelationshipController::class, 'followers'])->name('api.profiles.followers');
    Route::get('/profiles/{user:uid}/following', [ProfileRelationshipController::class, 'following'])->name('api.profiles.following');
    Route::put('/profiles/{user:uid}/block', [ProfileRelationshipController::class, 'block'])->name('api.profiles.block');
    Route::delete('/profiles/{user:uid}/block', [ProfileRelationshipController::class, 'unblock'])->name('api.profiles.unblock');
    Route::post('/profiles/{user:uid}/reports', [UserReportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('api.profiles.reports.store');

    Route::get('/help-requests/{help_request}/applications', [ApplicationController::class, 'index'])->name('api.applications.index');
    Route::post('/help-requests/{help_request}/applications', [ApplicationController::class, 'store'])->name('api.applications.store');
    Route::patch('/applications/{application}/accept', [ApplicationController::class, 'accept'])->name('api.applications.accept');

    Route::get('/help-requests/{help_request}/messages', [MessageController::class, 'index'])->name('api.messages.index');
    Route::post('/help-requests/{help_request}/messages', [MessageController::class, 'store'])->name('api.messages.store');
    Route::get('/applications/{application}/messages', [MessageController::class, 'applicationIndex'])->name('api.application-messages.index');
    Route::post('/applications/{application}/messages', [MessageController::class, 'applicationStore'])->name('api.application-messages.store');
    Route::patch('/messages/{message}', [MessageController::class, 'update'])->name('api.messages.update');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('api.messages.destroy');

    Route::post('/help-requests/{help_request}/reviews', [ReviewController::class, 'store'])->name('api.reviews.store');
    Route::patch('/reviews/{review}', [ReviewController::class, 'update'])->name('api.reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('api.reviews.destroy');

    Route::apiResource('help-requests', HelpRequestController::class)->names('api.help-requests');
    Route::patch('/help-requests/{help_request}/complete', [HelpRequestController::class, 'complete'])
        ->name('api.help-requests.complete');
});
