<?php

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\OnlineApplicationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
    ->middleware('throttle:3,1,password-reset-email')
    ->name('password.email');
Route::get('/password/reset', [PasswordResetController::class, 'edit'])->name('password.reset');
Route::put('/password/reset', [PasswordResetController::class, 'update'])
    ->middleware('throttle:6,1,password-reset')
    ->name('password.update');

Route::middleware('guest')->controller(OnlineApplicationController::class)->group(function (): void {
    Route::get('/create-account', 'create')->name('applications.create');
    Route::post('/create-account/verification-link', 'sendVerificationLink')
        ->middleware('throttle:3,1,signup-verification-email')->name('applications.verification.send');
    Route::get('/create-account/verify-email', 'showEmailVerification')
        ->name('applications.verification.confirm');
    Route::post('/create-account/verify-email/submit', 'verifyEmail')
        ->middleware('throttle:6,1,signup-verification-check')->name('applications.verification.submit');
});

Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');
});
