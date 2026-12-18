<?php

use App\Models\OnlineApplication;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('applications:expire', function (): void {
    $this->info('Expired applications: '.OnlineApplication::expirePending());
})->purpose('Expire pending member applications and clear their password hashes');
