<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SpaController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');
Route::get('/app/{path?}', SpaController::class)
    ->where('path', '.*')
    ->name('spa');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::resource('help-requests', HelpRequestController::class)->middleware(['auth', 'verified']);
Route::patch('/help-requests/{help_request}/complete', [HelpRequestController::class, 'complete'])
    ->middleware(['auth', 'verified'])
    ->name('help-requests.complete');

Route::middleware('auth')->group(function () {
    Route::patch('/locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/my-profile', [MyProfileController::class, 'show'])->name('my-profile.show');
    Route::get('/profiles', [UserProfileController::class, 'index'])->name('profiles.index');
    Route::get('/users/{user:uid}', [UserProfileController::class, 'show'])->name('users.show');
    Route::post('/users/{user:uid}/follow', [FollowController::class, 'toggle'])->name('users.follow');

    Route::get('/help-requests/{help_request}/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/help-requests/{help_request}/applications', [ApplicationController::class, 'store'])->name('applications.store');
    Route::patch('/applications/{application}/accept', [ApplicationController::class, 'accept'])->name('applications.accept');

    Route::get('/help-requests/{help_request}/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/help-requests/{help_request}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/applications/{application}/messages', [MessageController::class, 'applicationIndex'])->name('application-messages.index');
    Route::post('/applications/{application}/messages', [MessageController::class, 'applicationStore'])->name('application-messages.store');
    Route::get('/messages/{message}/edit', [MessageController::class, 'edit'])->name('messages.edit');
    Route::put('/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/help-requests/{help_request}/reviews/create', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/help-requests/{help_request}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/reviews/{review}', [ReviewController::class, 'show'])->name('reviews.show');
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

require __DIR__.'/auth.php';
