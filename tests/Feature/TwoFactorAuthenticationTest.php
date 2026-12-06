<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Accounts\Board as AccountsBoard;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Security\QrCode;
use App\Services\Security\Totp;
use App\Services\Security\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Second factor: authenticator app first, SMS through the company gateway as a fallback, recovery codes.
 */
class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_codes_follow_rfc_6238(): void
    {
        $this->assertSame('12345678901234567890', Totp::base32Decode(self::RFC_SECRET));
        $this->assertSame('287082', Totp::code(self::RFC_SECRET, Totp::step(59)));
        $this->assertSame('081804', Totp::code(self::RFC_SECRET, Totp::step(1111111109)));
        $this->assertSame('050471', Totp::code(self::RFC_SECRET, Totp::step(1111111111)));
    }

    public function test_a_code_is_accepted_once_with_one_step_of_drift(): void
    {
        $now = 1_700_000_000;
        $previous = Totp::code(self::RFC_SECRET, Totp::step($now) - 1);

        $step = Totp::verify(self::RFC_SECRET, $previous, null, $now);
        $this->assertSame(Totp::step($now) - 1, $step);
        $this->assertNull(Totp::verify(self::RFC_SECRET, $previous, $step, $now));
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, Totp::step($now) - 3), null, $now));
        $this->assertNull(Totp::verify(self::RFC_SECRET, '12345', null, $now));
    }

    public function test_the_qr_code_carries_the_finder_patterns_and_grows_with_the_text(): void
    {
        $small = QrCode::matrix('hello');
        $uri = QrCode::matrix(Totp::uri(Totp::generateSecret(), 'responsable@filinfo.bf', 'VigiMarchés'));

        $this->assertCount(21, $small);
        $this->assertGreaterThan(21, count($uri));

        foreach ([[0, 0], [0, count($uri) - 7], [count($uri) - 7, 0]] as [$top, $left]) {
            $this->assertTrue($uri[$top][$left]);
            $this->assertTrue($uri[$top + 3][$left + 3]);
            $this->assertFalse($uri[$top + 1][$left + 1]);
        }

        $this->assertStringStartsWith('<svg', QrCode::svg('hello', 'Code'));
    }

    public function test_an_account_without_second_factor_signs_in_directly(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_password_alone_leads_to_the_code_and_the_code_signs_in(): void
    {
        $user = $this->protectedUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('Double authentification');

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('two-factor.verify'), ['code' => Totp::code(self::RFC_SECRET, Totp::step())])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->two_factor_last_step);
    }

    public function test_the_challenge_is_refused_without_a_password_first(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
        $this->post(route('two-factor.verify'), ['code' => '123456'])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_attempts_are_limited(): void
    {
        $user = $this->protectedUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '000000']);
        }

        $this->post(route('two-factor.verify'), ['code' => Totp::code(self::RFC_SECRET, Totp::step())])
            ->assertSessionHasErrors(['code' => 'Trop d’essais. Réessayez dans 60 secondes.']);
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->protectedUser();
        [$code] = app(TwoFactor::class)->regenerateRecoveryCodes($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => strtoupper($code)])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(7, app(TwoFactor::class)->remainingRecoveryCodes($user->fresh()));

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_trusted_device_skips_the_code_until_the_factor_is_reset(): void
    {
        $user = $this->protectedUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $response = $this->post(route('two-factor.verify'), [
            'code' => Totp::code(self::RFC_SECRET, Totp::step()),
            'trust' => '1',
        ]);
        $cookie = $response->getCookie(TwoFactor::TRUST_COOKIE, false);
        $this->assertNotNull($cookie);
        $this->post('/logout');

        $this->withUnencryptedCookie(TwoFactor::TRUST_COOKIE, $cookie->getValue())
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        app(TwoFactor::class)->disable($user);
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();

        $this->withUnencryptedCookie(TwoFactor::TRUST_COOKIE, $cookie->getValue())
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
    }

    public function test_no_account_is_forced_to_set_up_the_factor(): void
    {
        $admin = User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Administrateur)]);

        $this->actingAs($admin)->get('/avis')->assertOk();
        $this->get(route('security.show'))->assertOk()->assertSee('Désactivée')->assertDontSee('Obligatoire');
    }

    public function test_the_app_is_set_up_with_a_qr_code_and_a_first_code(): void
    {
        $user = User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Administrateur)]);

        $this->actingAs($user)->post(route('security.begin'))->assertRedirect(route('security.show'));
        $secret = (string) $user->fresh()->two_factor_secret;
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->get(route('security.show'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee(trim(chunk_split($secret, 4, ' ')));

        $this->post(route('security.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');

        $this->post(route('security.confirm'), ['code' => Totp::code($secret, Totp::step())])
            ->assertRedirect(route('security.show'))
            ->assertSessionHas('two_factor.recovery_codes', fn (array $codes): bool => count($codes) === 8);

        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->get('/avis')->assertOk();
    }

    public function test_disabling_asks_for_the_password(): void
    {
        $user = $this->protectedUser();

        $this->actingAs($user)->delete(route('security.disable'), ['password' => 'mauvais'])
            ->assertSessionHasErrorsIn('disable', 'password');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        $this->delete(route('security.disable'), ['password' => 'password'])->assertRedirect(route('security.show'));
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_the_phone_is_confirmed_by_sms_and_then_receives_login_codes(): void
    {
        config([
            'vigimarches.sms.url' => 'https://sms.filinfo.test/send',
            'vigimarches.sms.token' => 'cle-secrete',
        ]);
        Http::fake(['sms.filinfo.test/*' => Http::response(['ok' => true])]);
        $user = $this->protectedUser();

        $this->actingAs($user)->post(route('security.phone'), ['phone' => '+226 70 11 22 33'])
            ->assertRedirect(route('security.show'));
        $code = $this->lastSmsCode();
        Http::assertSent(fn (HttpRequest $request): bool => $request['to'] === '+22670112233'
            && $request->hasHeader('Authorization', 'Bearer cle-secrete'));

        $this->post(route('security.phone.confirm'), ['phone_code' => '000000'])->assertSessionHasErrors('phone_code');
        $this->post(route('security.phone.confirm'), ['phone_code' => $code])->assertRedirect(route('security.show'));
        $this->assertTrue($user->fresh()->canReceiveSmsCodes());

        $this->post('/logout');
        $this->travel(2)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get(route('two-factor.challenge'))->assertSee('Recevoir un code par SMS au •• •• 33');
        $this->post(route('two-factor.sms'))->assertSessionHas('status');
        $this->post(route('two-factor.verify'), ['code' => $this->lastSmsCode()])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_no_sms_leaves_without_a_gateway(): void
    {
        Http::fake();
        $user = $this->protectedUser();

        $this->actingAs($user)->post(route('security.phone'), ['phone' => '+226 70 11 22 33'])
            ->assertSessionHasErrors(['phone' => 'L’envoi de SMS n’est pas encore configuré sur le serveur.']);
        Http::assertNothingSent();
    }

    public function test_an_administrator_resets_the_factor_of_a_lost_phone(): void
    {
        $admin = User::factory()->withTwoFactor()->create(['group_id' => UserGroup::idFor(UserRole::Administrateur)]);
        $user = $this->protectedUser();

        Livewire::actingAs($admin)
            ->test(AccountsBoard::class)
            ->call('edit', $user->id)
            ->assertSee('Réinitialiser la double authentification')
            ->call('resetTwoFactor', $user->id)
            ->assertSet('status', 'La double authentification de '.$user->name.' est réinitialisée. Elle sera configurée à nouveau à la prochaine connexion.');

        $this->assertFalse($user->fresh()->hasTwoFactor());

        Livewire::actingAs($admin)->test(AccountsBoard::class)->call('resetTwoFactor', $admin->id);
        $this->assertTrue($admin->fresh()->hasTwoFactor());
    }

    private function protectedUser(): User
    {
        return User::factory()->withTwoFactor(self::RFC_SECRET)->create();
    }

    private function lastSmsCode(): string
    {
        $recorded = Http::recorded();
        $message = (string) $recorded->last()[0]['message'];
        preg_match('/\b(\d{6})\b/', $message, $match);

        return $match[1];
    }
}
