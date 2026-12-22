<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminPasskey;
use App\Services\Security\Passkeys;
use App\Services\Security\TwoFactor;
use Illuminate\Http\Request;
use lbuchs\WebAuthn\WebAuthnException;

/** "My security": each signed-in person manages their own two-factor and passkeys. */
class SecurityController extends AdminController
{
    private const PASSWORD = ['required', 'string', 'current_password:admin'];

    public function show(Request $request, TwoFactor $twoFactor)
    {
        $user = $request->user('admin');
        $pending = $user->two_factor_secret && ! $user->hasTwoFactor();

        return view('admin.security', [
            'user' => $user,
            'passkeys' => AdminPasskey::where('admin_user_id', $user->id)->orderBy('created_at')->get(),
            'pending' => $pending,
            'qr' => $pending ? $twoFactor->qrSvg($user) : null,
            'secret' => $pending ? $user->two_factor_secret : null,
        ]);
    }

    public function start(Request $request, TwoFactor $twoFactor)
    {
        $request->validate(['current_password' => self::PASSWORD]);
        $user = $request->user('admin');
        if (! $user->hasTwoFactor()) {
            $twoFactor->start($user);
        }

        return redirect()->route('admin.security.show');
    }

    public function confirm(Request $request, TwoFactor $twoFactor)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $codes = $twoFactor->confirm($request->user('admin'), $data['code']);
        if (! $codes) {
            return back()->withErrors(['code' => 'That code is not valid. Check the clock on your phone and try the newest code.']);
        }

        return redirect()->route('admin.security.show')->with('status', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request, TwoFactor $twoFactor)
    {
        $request->validate(['current_password' => self::PASSWORD]);
        $user = $request->user('admin');
        abort_unless($user->hasTwoFactor(), 404);

        return redirect()->route('admin.security.show')->with('status', 'New recovery codes created. The old ones no longer work.')
            ->with('recovery_codes', $twoFactor->newRecoveryCodes($user));
    }

    public function disable(Request $request, TwoFactor $twoFactor)
    {
        $user = $request->user('admin');
        if ($user->hasTwoFactor()) {
            $request->validate(['current_password' => self::PASSWORD]);
        }
        $twoFactor->disable($user); // also cancels an unfinished setup

        return redirect()->route('admin.security.show')->with('status', 'Two-factor authentication is off.');
    }

    public function passkeyOptions(Request $request, Passkeys $passkeys)
    {
        $request->validate(['current_password' => self::PASSWORD]);

        return response()->json($passkeys->createOptions($request, $request->user('admin')));
    }

    public function storePasskey(Request $request, Passkeys $passkeys)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'clientDataJSON' => ['required', 'string', 'max:20000'],
            'attestationObject' => ['required', 'string', 'max:60000'],
        ]);

        try {
            $passkeys->register($request, $request->user('admin'), trim((string) ($data['name'] ?? '')) ?: 'Passkey', $data['clientDataJSON'], $data['attestationObject']);
        } catch (WebAuthnException $e) {
            report($e);

            return response()->json(['message' => 'The passkey could not be added. '.$e->getMessage()], 422);
        }
        $request->session()->flash('status', 'Passkey added.');

        return response()->json(['redirect' => route('admin.security.show')]);
    }

    public function destroyPasskey(Request $request, int $passkey)
    {
        AdminPasskey::where('admin_user_id', $request->user('admin')->id)->findOrFail($passkey)->delete();

        return redirect()->route('admin.security.show')->with('status', 'Passkey removed.');
    }
}
