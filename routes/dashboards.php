<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\MemberDashboardController;
use App\Http\Controllers\StaffDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/dashboard', [AdminDashboardController::class, 'admin'])
    ->middleware(['auth', 'active.account', 'role:Admin'])
    ->name('admin.dashboard');
Route::get('/staff/dashboard', [StaffDashboardController::class, 'staff'])
    ->middleware(['auth', 'active.account', 'role:Staff'])
    ->name('staff.dashboard');
Route::get('/member/dashboard', [MemberDashboardController::class, 'member'])
    ->middleware(['auth', 'active.account', 'role:Member'])
    ->name('member.dashboard');
