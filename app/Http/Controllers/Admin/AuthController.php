<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Services\Security\LoginGuard;
use App\Services\Security\Passkeys;
use App\Services\Security\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** The password was right and the 6-digit code is still owed. */
    private const PENDING = 'admin.two_factor';

    private const PENDING_MINUTES = 10;

    public function __construct(private LoginGuard $guard) {}

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if ($wait = $this->guard->lockedFor($request->ip())) {
            return $this->refuse($request, LoginGuard::message($wait));
        }

        $auth = Auth::guard('admin');
        if (! $auth->validate($credentials)) {
            ActivityLog::record('login_failed', null, null, 'Failed login attempt for '.$credentials['email']);
            $wait = $this->guard->fail($request->ip(), $credentials['email']);

            // Same message whether the email or the password is wrong.
            return $this->refuse($request, $wait ? LoginGuard::message($wait) : 'These details do not match our records.');
        }

        $user = $auth->getLastAttempted();
        $auth->getProvider()->rehashPasswordIfRequired($user, $credentials);

        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put(self::PENDING, [
                'id' => $user->id,
                'remember' => $request->boolean('remember'),
                'until' => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
            ]);

            return redirect()->route('admin.login.code');
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    public function showCode(Request $request)
    {
        return $this->pendingUser($request) ? view('admin.two-factor') : redirect()->route('admin.login');
    }

    public function code(Request $request, TwoFactor $twoFactor)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Please sign in again.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);

        if ($wait = $this->guard->lockedFor($request->ip())) {
            return back()->withErrors(['code' => LoginGuard::message($wait)]);
        }
        if (! $twoFactor->verify($user, $data['code'])) {
            ActivityLog::record('login_failed', null, null, 'Wrong two-factor code for '.$user->email);
            $wait = $this->guard->fail($request->ip(), $user->email);

            return back()->withErrors(['code' => $wait ? LoginGuard::message($wait) : 'That code is not valid.']);
        }

        $remember = (bool) $request->session()->pull(self::PENDING)['remember'];

        return $this->signIn($request, $user, $remember);
    }

    public function passkeyOptions(Request $request, Passkeys $passkeys)
    {
        if ($wait = $this->guard->lockedFor($request->ip())) {
            return response()->json(['message' => LoginGuard::message($wait)], 429);
        }

        return response()->json($passkeys->loginOptions($request));
    }

    public function passkeyLogin(Request $request, Passkeys $passkeys)
    {
        if ($wait = $this->guard->lockedFor($request->ip())) {
            return response()->json(['message' => LoginGuard::message($wait)], 429);
        }
        $data = $request->validate([
            'id' => ['required', 'string', 'max:2000'],
            'clientDataJSON' => ['required', 'string', 'max:10000'],
            'authenticatorData' => ['required', 'string', 'max:10000'],
            'signature' => ['required', 'string', 'max:10000'],
        ]);

        $user = $passkeys->verify($request, $data['id'], $data['clientDataJSON'], $data['authenticatorData'], $data['signature']);
        if (! $user) {
            ActivityLog::record('login_failed', null, null, 'Failed passkey sign-in');
            $wait = $this->guard->fail($request->ip());

            return response()->json(['message' => $wait ? LoginGuard::message($wait) : 'That passkey was not accepted.'], 422);
        }

        $redirect = $this->signIn($request, $user, false); // a passkey is two factors on its own

        return response()->json(['redirect' => $redirect->getTargetUrl()]);
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', null, null, 'Logged out');
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function signIn(Request $request, AdminUser $user, bool $remember)
    {
        Auth::guard('admin')->login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(self::PENDING);
        $user->forceFill(['last_login_at' => now()])->save();
        $this->guard->success($request->ip());
        ActivityLog::record('login', null, null, 'Logged in');

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingUser(Request $request): ?AdminUser
    {
        $pending = $request->session()->get(self::PENDING);
        if (! $pending || $pending['until'] < now()->timestamp) {
            return null;
        }
        $user = AdminUser::find($pending['id']);

        return $user?->hasTwoFactor() ? $user : null;
    }

    private function refuse(Request $request, string $message)
    {
        return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }
}
