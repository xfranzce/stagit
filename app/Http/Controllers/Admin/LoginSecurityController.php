<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\LoginLockout;
use App\Models\Setting;
use App\Services\Security\LoginGuard;
use Illuminate\Http\Request;

/** "Login security" (Administrators only): lock-out rules, alerts, locked addresses, who has two-factor. */
class LoginSecurityController extends AdminController
{
    public function edit(Request $request, LoginGuard $guard)
    {
        return view('admin.login-security', [
            'maxAttempts' => $guard->maxAttempts(),
            'minutes' => $guard->firstLockMinutes(),
            'alertEmails' => Setting::get('lockout_alert_emails', ''),
            'recipients' => $guard->alertRecipients(),
            'locked' => LoginLockout::where('locked_until', '>', now())->orderByDesc('locked_until')->get(),
            'users' => AdminUser::withCount('passkeys')->orderBy('name')->get(),
            'yourIp' => $guard->key($request->ip()),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'lockout_max_attempts' => ['required', 'integer', 'between:2,20'],
            'lockout_minutes' => ['required', 'integer', 'between:1,1440'],
            'lockout_alert_emails' => ['nullable', 'string', 'max:500', function ($attribute, $value, $fail) {
                foreach (array_filter(preg_split('/[,;\s]+/', $value)) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail("\"{$email}\" is not a valid email address.");
                    }
                }
            }],
        ]);
        foreach (['lockout_max_attempts', 'lockout_minutes', 'lockout_alert_emails'] as $key) {
            Setting::put($key, (string) ($data[$key] ?? ''));
        }

        return redirect()->route('admin.login-security.edit')->with('status', 'Login security saved.');
    }

    public function unlock(LoginLockout $lockout, LoginGuard $guard)
    {
        $ip = $lockout->ip;
        $guard->unlock($lockout);
        ActivityLog::record('other', null, null, 'Unlocked '.$ip);

        return redirect()->route('admin.login-security.edit')->with('status', $ip.' can sign in again.');
    }
}
