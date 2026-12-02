<?php

use App\Http\Controllers\RfidAttendanceController;
use Illuminate\Support\Facades\Route;

Route::get('/rfid/health', [RfidAttendanceController::class, 'health']);
Route::post('/rfid/scans', RfidAttendanceController::class)->name('rfid.scans');
