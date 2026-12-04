<?php

use App\Http\Controllers\OccupancyAnalyticsController;
use Illuminate\Support\Facades\Route;

foreach (['admin', 'staff', 'member'] as $role) {
    Route::middleware(['auth', 'active.account', 'role:'.ucfirst($role)])
        ->prefix($role.'/gym-occupancy')->name($role.'.gym-occupancy.')
        ->controller(OccupancyAnalyticsController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/live', 'live')->name('live');
            Route::get('/history', 'history')->name('history');
        });
}
