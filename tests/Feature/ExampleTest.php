<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('La veille des marchés publics, lue sur les sources officielles.');
        $response->assertSee(route('login'), false);
        $response->assertSee('id="locale"', false);
        $response->assertSee('>FR</option>', false);
        $response->assertSee('>EN</option>', false);
        $response->assertSee('Envoyer le message');
        $response->assertDontSee('Créer un accès');
    }
}
