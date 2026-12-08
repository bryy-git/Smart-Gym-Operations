<?php

use App\Http\Controllers\MemberManagementController;
use App\Http\Controllers\OnlineApplicationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RfidEnrollmentController;
use Illuminate\Support\Facades\Route;

foreach (['admin', 'staff'] as $audience) {
    Route::middleware(['auth', 'active.account', 'role:'.ucfirst($audience)])
        ->prefix($audience)
        ->name($audience.'.')
        ->controller(MemberManagementController::class)
        ->group(function (): void {
            Route::get('/member-applications', [OnlineApplicationController::class, 'index'])->name('applications.index');
            Route::get('/member-applications/{application}', [OnlineApplicationController::class, 'review'])
                ->whereNumber('application')->name('applications.review');
            Route::patch('/member-applications/{application}', [OnlineApplicationController::class, 'decide'])
                ->whereNumber('application')->name('applications.decide');
            Route::get('/members/{member}/password-reset', [PasswordResetController::class, 'memberReset'])
                ->whereNumber('member')->name('members.password-reset');
            Route::post('/members/{member}/password-reset', [PasswordResetController::class, 'issueForMember'])
                ->whereNumber('member')->name('members.password-reset.issue');

            Route::post('/rfid-enrollments', [RfidEnrollmentController::class, 'store'])->name('rfid-enrollments.store');
            Route::get('/rfid-enrollments/{enrollment}', [RfidEnrollmentController::class, 'show'])
                ->whereUuid('enrollment')->name('rfid-enrollments.show');
            Route::delete('/rfid-enrollments/{enrollment}', [RfidEnrollmentController::class, 'destroy'])
                ->whereUuid('enrollment')->name('rfid-enrollments.destroy');

            Route::get('/members', 'index')->name('members.index');
            Route::get('/members/create', 'create')->name('members.create');
            Route::post('/members', 'store')->name('members.store');
            Route::get('/members/{member}/status/{targetStatus}', 'confirmStatus')
                ->whereNumber('member')->whereIn('targetStatus', ['Active', 'Inactive'])
                ->name('members.status.confirm');
            Route::patch('/members/{member}/status/{targetStatus}', 'updateStatus')
                ->whereNumber('member')->whereIn('targetStatus', ['Active', 'Inactive'])
                ->name('members.status.update');
            Route::get('/members/{member}/edit', 'edit')->whereNumber('member')->name('members.edit');
            Route::put('/members/{member}', 'update')->whereNumber('member')->name('members.update');
            Route::patch('/members/{member}/rfid-card', 'updateRfidCard')
                ->whereNumber('member')->name('members.rfid-card.update');
            Route::get('/members/{member}', 'show')->whereNumber('member')->name('members.show');
        });
}

Route::middleware(['auth', 'active.account', 'role:Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->controller(MemberManagementController::class)
    ->group(function (): void {
        Route::get('/members/{member}/delete', 'confirmDelete')->whereNumber('member')->name('members.delete.confirm');
        Route::delete('/members/{member}', 'destroy')->whereNumber('member')->name('members.destroy');
    });
