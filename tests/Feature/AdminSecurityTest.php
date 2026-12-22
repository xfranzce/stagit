<?php

namespace Tests\Feature;

use App\Mail\AdminLockout;
use App\Models\AdminPasskey;
use App\Models\AdminUser;
use App\Models\LoginLockout;
use App\Models\Setting;
use App\Services\Security\LoginGuard;
use App\Services\Security\Passkeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flush();
        // Browsers (and the passkey library) allow plain http only on "localhost".
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        // The route throttles have their own limits; these tests are about the lock-out.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function user(string $role = 'admin'): AdminUser
    {
        return AdminUser::create(['name' => ucfirst($role), 'email' => $role.'@example.com', 'password' => self::PASSWORD, 'role' => $role]);
    }

    private function signIn(string $password = self::PASSWORD, string $email = 'admin@example.com')
    {
        return $this->post('/admin/login', ['email' => $email, 'password' => $password]);
    }

    public function test_three_wrong_passwords_lock_the_address_and_email_an_alert(): void
    {
        Mail::fake();
        Setting::put('lockout_alert_emails', 'owner@example.com');
        $this->user();

        $this->signIn('wrong');
        $this->signIn('wrong');
        Mail::assertNothingSent();
        $this->signIn('wrong')->assertSessionHasErrors(['email' => 'Too many failed attempts from your address. Try again in 30 minutes.']);
        Mail::assertSent(AdminLockout::class, fn (AdminLockout $mail) => $mail->hasTo('owner@example.com') && $mail->ip === '127.0.0.1');

        // Even the right password is refused while locked.
        $this->signIn()->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $this->travel(31)->minutes();
        $this->signIn()->assertRedirect();
        $this->assertAuthenticated('admin');
    }

    public function test_each_repeat_doubles_the_lock(): void
    {
        $guard = app(LoginGuard::class);

        foreach ([30, 60, 120] as $minutes) {
            $guard->fail('203.0.113.5');
            $guard->fail('203.0.113.5');
            $this->assertSame($minutes * 60, $guard->fail('203.0.113.5'));
            $this->travel($minutes + 1)->minutes();
        }
        $this->travel(2)->days();
        $guard->fail('203.0.113.5');
        $guard->fail('203.0.113.5');
        $this->assertSame(30 * 60, $guard->fail('203.0.113.5'));
    }

    public function test_ipv6_addresses_are_locked_by_network(): void
    {
        $guard = app(LoginGuard::class);

        $this->assertSame('2001:db8:1:2::/64', $guard->key('2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
        $this->assertSame('192.0.2.1', $guard->key('::ffff:192.0.2.1'));
        $this->assertSame('192.0.2.1', $guard->key('192.0.2.1'));
    }

    public function test_two_factor_setup_then_sign_in_needs_a_code_that_works_once(): void
    {
        $user = $this->user();
        $totp = new Google2FA();

        $this->actingAs($user, 'admin')->post('/admin/security/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/admin/security/two-factor', ['current_password' => self::PASSWORD])->assertRedirect('/admin/security');
        $secret = $user->fresh()->two_factor_secret;
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->get('/admin/security')->assertOk()->assertSee('<svg', false);

        $this->post('/admin/security/two-factor/confirm', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->post('/admin/security/two-factor/confirm', ['code' => $totp->getCurrentOtp($secret)])->assertSessionHas('recovery_codes');
        $codes = session('recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->assertNotContains($codes[0], $user->fresh()->two_factor_recovery_codes); // only hashes are kept

        $this->post('/admin/logout');
        $this->signIn()->assertRedirect('/admin/login/code');
        $this->assertGuest('admin');
        $this->get('/admin')->assertRedirect('/admin/login');

        // The code used to confirm cannot be used again; a recovery code works once.
        $this->post('/admin/login/code', ['code' => $totp->getCurrentOtp($secret)])->assertSessionHasErrors('code');
        $this->post('/admin/login/code', ['code' => $codes[0]])->assertRedirect();
        $this->assertAuthenticated('admin');

        $this->post('/admin/logout');
        $this->signIn();
        $this->post('/admin/login/code', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_wrong_codes_count_towards_the_lock_out(): void
    {
        $user = $this->user();
        $user->forceFill(['two_factor_secret' => (new Google2FA())->generateSecretKey(32), 'two_factor_confirmed_at' => now()])->save();

        $this->signIn();
        foreach (range(1, 3) as $i) {
            $this->post('/admin/login/code', ['code' => 'nope']);
        }
        $this->assertGreaterThan(0, app(LoginGuard::class)->lockedFor('127.0.0.1'));
        $this->post('/admin/login/code', ['code' => (new Google2FA())->getCurrentOtp($user->two_factor_secret)])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_a_passkey_can_be_registered_and_used_to_sign_in(): void
    {
        $user = $this->user();
        $device = new FakeAuthenticator();

        $this->actingAs($user, 'admin')->postJson('/admin/security/passkeys/options', ['current_password' => 'wrong'])->assertStatus(422);
        $options = $this->postJson('/admin/security/passkeys/options', ['current_password' => self::PASSWORD])->assertOk()->json('publicKey');
        $this->postJson('/admin/security/passkeys', ['name' => 'Work laptop'] + $device->create($options))->assertOk();
        $this->assertSame('Work laptop', AdminPasskey::first()->name);
        $this->get('/admin/security')->assertSee('Work laptop');

        $this->post('/admin/logout');
        $options = $this->postJson('/admin/login/passkey/options')->assertOk()->json('publicKey');
        $assertion = $device->get($options);
        $this->postJson('/admin/login/passkey', $assertion)->assertOk()->assertJsonStructure(['redirect']);
        $this->assertAuthenticatedAs($user, 'admin');

        // The same answer cannot be replayed.
        $this->post('/admin/logout');
        $this->postJson('/admin/login/passkey', $assertion)->assertStatus(422);
        $this->assertGuest('admin');

        // A device that did not check its owner (no PIN or biometric) is refused.
        $options = $this->postJson('/admin/login/passkey/options')->json('publicKey');
        $this->postJson('/admin/login/passkey', $device->get($options, userVerified: false))->assertStatus(422);
        $this->assertGuest('admin');
    }

    public function test_login_security_is_for_administrators_and_my_security_for_everyone(): void
    {
        $editor = $this->user('editor');
        $this->actingAs($editor, 'admin')->get('/admin/security')->assertOk();
        $this->actingAs($editor, 'admin')->get('/admin/login-security')->assertForbidden();

        $admin = $this->user();
        $this->actingAs($admin, 'admin')->get('/admin/login-security')->assertOk()->assertSee('Brute-force protection');
        $this->put('/admin/login-security', ['lockout_max_attempts' => 5, 'lockout_minutes' => 10, 'lockout_alert_emails' => 'a@example.com, bad'])->assertSessionHasErrors('lockout_alert_emails');
        $this->put('/admin/login-security', ['lockout_max_attempts' => 5, 'lockout_minutes' => 10, 'lockout_alert_emails' => 'a@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(5, app(LoginGuard::class)->maxAttempts());

        $row = LoginLockout::create(['ip' => '203.0.113.9', 'locked_until' => now()->addHour()]);
        $this->get('/admin/login-security')->assertSee('203.0.113.9');
        $this->delete("/admin/login-security/{$row->id}")->assertSessionHas('status', '203.0.113.9 can sign in again.');
        $this->assertSame(0, LoginLockout::count());
    }

    public function test_an_administrator_can_reset_a_colleague_and_so_can_the_command_line(): void
    {
        $editor = $this->user('editor');
        $secure = function () use ($editor) {
            $editor->forceFill(['two_factor_secret' => 'ABCDEFGHIJKLMNOP', 'two_factor_confirmed_at' => now()])->save();
            AdminPasskey::create(['admin_user_id' => $editor->id, 'name' => 'Phone', 'credential_id' => 'abc', 'credential_hash' => hash('sha256', 'abc'), 'public_key' => 'x']);
        };

        $secure();
        $this->actingAs($this->user(), 'admin')->delete("/admin/users/{$editor->id}/security")->assertRedirect();
        $this->assertFalse($editor->fresh()->hasTwoFactor());
        $this->assertSame(0, AdminPasskey::count());

        $secure();
        $this->artisan('admin:reset-security', ['email' => $editor->email])->assertSuccessful();
        $this->assertFalse($editor->fresh()->hasTwoFactor());
        $this->assertSame(0, AdminPasskey::count());
    }
}

/** A software stand-in for a fingerprint reader: real ES256 keys, real WebAuthn byte layout. */
class FakeAuthenticator
{
    private $key;

    private string $credentialId;

    private int $counter = 0;

    public function __construct()
    {
        $config = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        // XAMPP on Windows needs to be told where openssl.cnf is.
        if (PHP_OS_FAMILY === 'Windows' && is_file($cnf = dirname(PHP_BINARY).'\\extras\\ssl\\openssl.cnf')) {
            $config['config'] = $cnf;
        }
        $this->key = openssl_pkey_new($config);
        $this->credentialId = random_bytes(32);
    }

    public function create(array $options): array
    {
        $point = openssl_pkey_get_details($this->key)['ec'];
        $cose = "\xa5\x01\x02\x03\x26\x20\x01\x21".$this->bytes(str_pad($point['x'], 32, "\0", STR_PAD_LEFT))
            ."\x22".$this->bytes(str_pad($point['y'], 32, "\0", STR_PAD_LEFT));
        $authData = hash('sha256', $options['rp']['id'], true)."\x45".pack('N', 0) // present + verified + credential
            .str_repeat("\0", 16).pack('n', strlen($this->credentialId)).$this->credentialId.$cose;
        $attestation = "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData".$this->bytes($authData);

        return [
            'clientDataJSON' => Passkeys::encode($this->clientData('webauthn.create', $options['challenge'])),
            'attestationObject' => Passkeys::encode($attestation),
        ];
    }

    public function get(array $options, bool $userVerified = true): array
    {
        $authData = hash('sha256', $options['rpId'], true).($userVerified ? "\x05" : "\x01").pack('N', ++$this->counter);
        $client = $this->clientData('webauthn.get', $options['challenge']);
        openssl_sign($authData.hash('sha256', $client, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return [
            'id' => Passkeys::encode($this->credentialId),
            'clientDataJSON' => Passkeys::encode($client),
            'authenticatorData' => Passkeys::encode($authData),
            'signature' => Passkeys::encode($signature),
        ];
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => 'http://localhost'], JSON_UNESCAPED_SLASHES);
    }

    /** CBOR byte string. */
    private function bytes(string $value): string
    {
        $length = strlen($value);

        return ($length < 256 ? "\x58".chr($length) : "\x59".pack('n', $length)).$value;
    }
}
