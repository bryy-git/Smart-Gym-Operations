<?php

use App\Models\OnlineApplication;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('applications:expire', function (): void {
    $this->info('Expired applications: '.OnlineApplication::expirePending());
})->purpose('Expire pending member applications and clear their password hashes');

Artisan::command('accounts:team-reset-code {email}', function (string $email): int {
    $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
        ->whereIn('role', ['Admin', 'Staff'])->where('account_status', 'Active')->first();

    if ($user === null) {
        $this->error('No active team account matches that email address.');

        return 1;
    }

    $this->warn('Give this one-time code directly to the verified account holder.');
    $this->line(app(PasswordResetService::class)->issue($user));

    return 0;
})->purpose('Issue a password reset code for an active Admin or Staff account');
