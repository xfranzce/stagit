<?php

namespace App\Services\Security;

use App\Models\AdminUser;
use App\Models\Setting;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Two-factor sign-in with a 6-digit code from an authenticator app (TOTP), plus one-time recovery codes. */
class TwoFactor
{
    public const RECOVERY_CODES = 8;

    public function __construct(private Google2FA $totp) {}

    /** Starts (or restarts) setup. Two-factor is not on until a first code is confirmed. */
    public function start(AdminUser $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->totp->generateSecretKey(32),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /** @return string[]|null The recovery codes (shown once), or null if the code was wrong. */
    public function confirm(AdminUser $user, string $code): ?array
    {
        if (! $user->two_factor_secret || ! $this->verifyCode($user, $code)) {
            return null;
        }
        $user->forceFill(['two_factor_confirmed_at' => now()]);
        $user->setRememberToken(Str::random(60)); // "keep me signed in" cookies from before two-factor stop working

        return $this->newRecoveryCodes($user);
    }

    /** @return string[] */
    public function newRecoveryCodes(AdminUser $user): array
    {
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, self::RECOVERY_CODES));
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();

        return $codes;
    }

    public function disable(AdminUser $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /** At sign-in: an app code, or a recovery code (which is then used up). */
    public function verify(AdminUser $user, string $code): bool
    {
        if ($this->verifyCode($user, $code)) {
            return true;
        }
        $hash = hash('sha256', Str::lower(trim($code)));
        $left = $user->two_factor_recovery_codes ?? [];
        if (! in_array($hash, $left, true)) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($left, [$hash]))])->save();

        return true;
    }

    private function verifyCode(AdminUser $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! $user->two_factor_secret || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        // Returns the time step of the code; a step that was already used is refused.
        $step = $this->totp->verifyKeyNewer($user->two_factor_secret, $code, (int) $user->two_factor_last_step, 1);
        if ($step === false) {
            return false;
        }
        $user->forceFill(['two_factor_last_step' => $step])->save();

        return true;
    }

    /** QR code for the authenticator app, as inline SVG (the secret never leaves this server). */
    public function qrSvg(AdminUser $user): string
    {
        $url = $this->totp->getQRCodeUrl(Setting::get('brand_name', config('app.name')).' admin', $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd())))->writeString($url);

        return trim(substr($svg, (int) strpos($svg, '<svg')));
    }
}
