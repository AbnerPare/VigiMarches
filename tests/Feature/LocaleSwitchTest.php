<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Header language switch: French by default, English on request, remembered across requests.
 */
class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_header_offers_the_languages_before_the_profile_menu(): void
    {
        $html = $this->actingAs($this->administrator())->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="fr">', $html);
        $this->assertStringContainsString(route('locale.switch', 'en'), $html);
        $this->assertStringContainsString('English', $html);
        $this->assertLessThan(strrpos($html, route('profile.edit')), strpos($html, 'locale-switcher'));
    }

    public function test_choosing_english_translates_the_interface_and_is_remembered(): void
    {
        $this->actingAs($this->administrator());

        $this->from('/avis')->post(route('locale.switch', 'en'))
            ->assertRedirect('/avis')
            ->assertSessionHas(SetLocale::SESSION_KEY, 'en')
            ->assertCookie(SetLocale::COOKIE, 'en');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Change language')
            ->assertSee('Key indicators')
            ->assertDontSee('Indicateurs clés');
    }

    public function test_the_cookie_restores_the_language_after_the_session_ends(): void
    {
        $this->withCookie(SetLocale::COOKIE, 'en')
            ->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Remember me');
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->post(route('locale.switch', 'de'))->assertNotFound();
        $this->post('/langue/..%2Fen')->assertNotFound();

        $this->get(route('login'))->assertSee('<html lang="fr">', false);
    }

    public function test_a_forged_cookie_falls_back_to_french(): void
    {
        $this->withCookie(SetLocale::COOKIE, '../../etc')
            ->get(route('login'))
            ->assertSee('<html lang="fr">', false)
            ->assertSee('Se souvenir de moi');
    }

    private function administrator(): User
    {
        return User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Administrateur)]);
    }
}
