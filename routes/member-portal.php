<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\MemberMembershipController;
use App\Http\Controllers\MembershipPlanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatingScheduleController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active.account', 'role:Member'])
    ->prefix('member')->name('member.')
    ->group(function (): void {
        Route::get('/operating-schedules', [OperatingScheduleController::class, 'publicIndex'])->name('operating-schedules.index');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->whereNumber('notification')->name('notifications.read');
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification')->name('notifications.destroy');
        Route::get('/attendance', [AttendanceController::class, 'memberIndex'])->name('attendance.index');
        Route::get('/attendance/occupancy', [AttendanceController::class, 'memberOccupancy'])->name('attendance.occupancy');
        Route::post('/attendance/check-in', [AttendanceController::class, 'memberCheckIn'])->name('attendance.check-in');
        Route::post('/attendance/{attendance}/check-out', [AttendanceController::class, 'memberCheckOut'])->whereNumber('attendance')->name('attendance.check-out');
        Route::get('/plans', [MembershipPlanController::class, 'catalog'])->name('plans.index');
        Route::post('/plans/{plan}/purchase', [MemberMembershipController::class, 'storePurchaseRequest'])->whereNumber('plan')->name('plans.purchase');
        Route::get('/memberships', [MemberMembershipController::class, 'memberIndex'])->name('memberships.index');
        Route::post('/memberships/{membership}/renew', [MemberMembershipController::class, 'storeRenewalRequest'])->whereNumber('membership')->name('memberships.renew');
        Route::get('/membership-requests', [MemberMembershipController::class, 'memberRequests'])->name('membership-requests.index');
        Route::get('/payments', [PaymentController::class, 'memberIndex'])->name('payments.index');
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'memberReceipt'])->whereNumber('payment')->name('payments.receipt');
        Route::get('/payments/{payment}', [PaymentController::class, 'memberShow'])->whereNumber('payment')->name('payments.show');
    });
