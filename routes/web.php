<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

require __DIR__.'/auth.php';
require __DIR__.'/dashboards.php';
require __DIR__.'/member-management.php';
require __DIR__.'/operations.php';
require __DIR__.'/member-portal.php';
require __DIR__.'/occupancy.php';
