<?php

use App\Models\AdminUser;
use App\Models\LoginLockout;
use App\Services\Security\TwoFactor;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ways back in from the server when nobody can sign in to the admin.
Artisan::command('admin:unlock', function () {
    $this->info('Cleared '.LoginLockout::query()->delete().' locked or counted IP address(es).');
})->purpose('Lift all admin login lock-outs');

Artisan::command('admin:reset-security {email}', function (TwoFactor $twoFactor) {
    $user = AdminUser::where('email', $this->argument('email'))->first();
    if (! $user) {
        $this->error('No admin user with that email.');

        return 1;
    }
    $twoFactor->disable($user);
    $user->passkeys()->delete();
    $this->info('Two-factor and passkeys removed for '.$user->email.'.');
})->purpose('Turn off two-factor and remove passkeys for one admin');
