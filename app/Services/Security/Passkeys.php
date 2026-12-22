<?php

namespace App\Services\Security;

use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\Setting;
use Illuminate\Http\Request;
use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\WebAuthnException;

/**
 * Passkeys (WebAuthn). The device must verify its owner (fingerprint, face or PIN),
 * so a passkey counts as two factors. Browsers only allow this over HTTPS or on "localhost".
 */
class Passkeys
{
    private const CREATE_KEY = 'admin.passkey.create';

    private const GET_KEY = 'admin.passkey.get';

    private const TIMEOUT = 60;

    public function createOptions(Request $request, AdminUser $user): object
    {
        $webauthn = $this->webauthn($request);
        $args = $webauthn->getCreateArgs(
            hash('sha256', 'admin:'.$user->id, true), $user->email, $user->name, self::TIMEOUT,
            true, true, null,
            AdminPasskey::where('admin_user_id', $user->id)->pluck('credential_id')->map(fn ($id) => self::decode($id))->all(),
        );
        $request->session()->put(self::CREATE_KEY, base64_encode($webauthn->getChallenge()->getBinaryString()));

        return $args;
    }

    /** @throws WebAuthnException */
    public function register(Request $request, AdminUser $user, string $name, string $clientDataJson, string $attestationObject): AdminPasskey
    {
        $challenge = $this->challenge($request, self::CREATE_KEY);
        $this->requireSameOrigin($request, $clientDataJson);
        $data = $this->webauthn($request)->processCreate(self::decode($clientDataJson), self::decode($attestationObject), $challenge, true, true, false);
        $id = self::encode($data->credentialId);

        if (AdminPasskey::where('credential_hash', hash('sha256', $id))->exists()) {
            throw new WebAuthnException('This passkey is already registered.');
        }

        return AdminPasskey::create([
            'admin_user_id' => $user->id,
            'name' => $name,
            'credential_id' => $id,
            'credential_hash' => hash('sha256', $id),
            'public_key' => $data->credentialPublicKey,
            'sign_count' => (int) $data->signatureCounter,
        ]);
    }

    public function loginOptions(Request $request): object
    {
        $webauthn = $this->webauthn($request);
        // No list of credentials: the device offers the passkeys it holds for this site.
        $args = $webauthn->getGetArgs([], self::TIMEOUT, true, true, true, true, true, true);
        $request->session()->put(self::GET_KEY, base64_encode($webauthn->getChallenge()->getBinaryString()));

        return $args;
    }

    /** The user the passkey belongs to, or null if it does not check out. */
    public function verify(Request $request, string $id, string $clientDataJson, string $authenticatorData, string $signature): ?AdminUser
    {
        try {
            $challenge = $this->challenge($request, self::GET_KEY);
            $passkey = AdminPasskey::where('credential_hash', hash('sha256', $id))->first();
            if (! $passkey || ! $passkey->user) {
                return null;
            }
            $this->requireSameOrigin($request, $clientDataJson);
            $webauthn = $this->webauthn($request);
            $webauthn->processGet(self::decode($clientDataJson), self::decode($authenticatorData), self::decode($signature), $passkey->public_key, $challenge, $passkey->sign_count, true, true);
            $passkey->forceFill(['sign_count' => (int) ($webauthn->getSignatureCounter() ?? 0), 'last_used_at' => now()])->save();

            return $passkey->user;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function webauthn(Request $request): WebAuthn
    {
        return new WebAuthn(Setting::get('brand_name', config('app.name')).' admin', $request->getHost(), null, true);
    }

    /** The library accepts any host ending in ours; require exactly this site. */
    private function requireSameOrigin(Request $request, string $clientDataJson): void
    {
        $origin = json_decode(self::decode($clientDataJson), true)['origin'] ?? '';
        if ($origin !== $request->getSchemeAndHttpHost()) {
            throw new WebAuthnException('The passkey was created for a different address.');
        }
    }

    /** Each challenge is used once. */
    private function challenge(Request $request, string $key): string
    {
        $stored = $request->session()->pull($key);
        if (! $stored) {
            throw new WebAuthnException('The request expired. Try again.');
        }

        return base64_decode($stored);
    }

    public static function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }
}
