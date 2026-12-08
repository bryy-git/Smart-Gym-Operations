<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ConcernController;
use App\Http\Controllers\MemberMembershipController;
use App\Http\Controllers\MembershipPlanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatingScheduleController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active.account', 'role:Member'])
    ->prefix('member')->name('member.')
    ->group(function (): void {
        Route::get('/activity-logs', [ActivityLogController::class, 'memberIndex'])->name('activity-logs.index');
        Route::get('/concerns', [ConcernController::class, 'memberIndex'])->name('concerns.index');
        Route::get('/concerns/create', [ConcernController::class, 'create'])->name('concerns.create');
        Route::post('/concerns', [ConcernController::class, 'store'])->name('concerns.store');
        Route::get('/concerns/{concern}', [ConcernController::class, 'memberShow'])->whereNumber('concern')->name('concerns.show');
        Route::post('/concerns/{concern}/replies', [ConcernController::class, 'memberReply'])->whereNumber('concern')->name('concerns.reply');
        Route::post('/concerns/{concern}/rating', [ConcernController::class, 'rate'])->whereNumber('concern')->name('concerns.rate');

        Route::get('/operating-schedules', [OperatingScheduleController::class, 'publicIndex'])->name('operating-schedules.index');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/preview', [NotificationController::class, 'preview'])->name('notifications.preview');
        Route::get('/notifications/{notification}/view', [NotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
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
