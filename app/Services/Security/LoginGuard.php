<?php

namespace App\Services\Security;

use App\Mail\AdminLockout;
use App\Models\ActivityLog;
use App\Models\LoginLockout;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Brute-force protection for the admin: too many wrong passwords, codes or passkeys
 * from one IP address locks that address out. Each repeat doubles the lock.
 */
class LoginGuard
{
    public const WINDOW_MINUTES = 15;

    public const MAX_LOCK_MINUTES = 1440;

    public function maxAttempts(): int
    {
        return min(20, max(2, (int) Setting::get('lockout_max_attempts', 3)));
    }

    public function firstLockMinutes(): int
    {
        return min(self::MAX_LOCK_MINUTES, max(1, (int) Setting::get('lockout_minutes', 30)));
    }

    /** Who gets the alert: the lock-out addresses, else the enquiry notification addresses. */
    public function alertRecipients(): array
    {
        $raw = (string) (Setting::get('lockout_alert_emails') ?: Setting::get('notification_emails', ''));

        return array_values(array_filter(preg_split('/[,;\s]+/', $raw) ?: [], fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    /** IPv6 users own a whole /64 and can switch address at will, so the network is locked. */
    public function key(?string $ip): string
    {
        $ip = (string) $ip;
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $ip !== '' ? $ip : 'unknown';
        }
        $packed = inet_pton($ip);
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return inet_ntop(substr($packed, 12)); // an IPv4 address written as IPv6
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }

    /** Seconds this address is still locked out for (0 = not locked). */
    public function lockedFor(?string $ip): int
    {
        $until = LoginLockout::where('ip', $this->key($ip))->first()?->locked_until;

        return $until && $until->isFuture() ? (int) ceil(now()->diffInSeconds($until)) : 0;
    }

    /** Counts a failed attempt. Returns the seconds locked out if this one triggered a lock, else 0. */
    public function fail(?string $ip, ?string $email = null): int
    {
        $key = $this->key($ip);
        LoginLockout::firstOrCreate(['ip' => $key]);

        [$minutes, $attempts] = DB::transaction(function () use ($key, $email) {
            $row = LoginLockout::where('ip', $key)->lockForUpdate()->first();

            // A quiet day after the last lock-out starts the doubling again.
            if ($row->level > 0 && $row->locked_until?->lt(now()->subDay())) {
                $row->level = 0;
            }
            if (! $row->window_started_at || $row->window_started_at->lt(now()->subMinutes(self::WINDOW_MINUTES))) {
                $row->attempts = 0;
                $row->window_started_at = now();
            }
            $row->attempts++;
            $row->last_email = $email ? mb_substr($email, 0, 150) : $row->last_email;

            $minutes = 0;
            $attempts = $row->attempts;
            if ($row->attempts >= $this->maxAttempts()) {
                $minutes = (int) min($this->firstLockMinutes() * (2 ** min($row->level, 12)), self::MAX_LOCK_MINUTES);
                $row->locked_until = now()->addMinutes($minutes);
                $row->level++;
                $row->attempts = 0;
                $row->window_started_at = null;
            }
            $row->save();

            return [$minutes, $attempts];
        });

        if ($minutes) {
            $this->announce($key, $email, $minutes, $attempts);
        }

        return $minutes * 60;
    }

    /** A successful sign-in forgets the failed attempts (but not how often this address was locked). */
    public function success(?string $ip): void
    {
        LoginLockout::where('ip', $this->key($ip))->update(['attempts' => 0, 'window_started_at' => null]);
    }

    public function unlock(LoginLockout $lockout): void
    {
        $lockout->delete();
    }

    public static function message(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return 'Too many failed attempts from your address. Try again in '.$minutes.' '.($minutes === 1 ? 'minute' : 'minutes').'.';
    }

    /** History line and alert email. Neither may stop the sign-in page from answering. */
    private function announce(string $ip, ?string $email, int $minutes, int $attempts): void
    {
        ActivityLog::record('login_failed', null, null, "Locked out {$ip} for {$minutes} minutes after {$attempts} failed attempts");

        $to = $this->alertRecipients();
        if (! $to) {
            return;
        }
        $mail = new AdminLockout($ip, $email, $minutes, $attempts, (string) Setting::get('brand_name', config('app.name')), url('/admin'));
        app()->terminating(function () use ($to, $mail) { // after the response, so the visitor does not wait for SMTP
            try {
                Mail::to($to)->send($mail);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
