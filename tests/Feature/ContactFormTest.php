<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['vigimarches.contact.to' => 'equipe@vigimarches.test']);
        Mail::fake();
    }

    public function test_the_home_page_shows_the_contact_form_and_the_map(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="contact"', false)
            ->assertSee(route('contact.store'), false)
            ->assertSee('openstreetmap.org/export/embed.html', false)
            ->assertSee('Envoyer le message');
    }

    public function test_a_valid_message_is_mailed(): void
    {
        $this->from(route('home').'#contact')
            ->post(route('contact.store'), [
                'name' => 'Aïcha Ouédraogo',
                'email' => 'aicha@example.bf',
                'subject' => 'Demande d’accès',
                'message' => 'Bonjour, nous souhaitons un accès pour notre équipe.',
                'website' => '',
            ])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHas('contact_status');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            return $mail->hasTo('equipe@vigimarches.test')
                && $mail->payload['email'] === 'aicha@example.bf'
                && $mail->payload['subject'] === 'Demande d’accès';
        });
    }

    public function test_an_incomplete_message_is_refused(): void
    {
        $this->from(route('home').'#contact')
            ->post(route('contact.store'), [
                'name' => '',
                'email' => 'pas-un-courriel',
                'subject' => '',
                'message' => '',
            ])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_a_filled_honeypot_is_refused(): void
    {
        $this->from(route('home').'#contact')
            ->post(route('contact.store'), [
                'name' => 'Bot',
                'email' => 'bot@example.com',
                'subject' => 'Spam',
                'message' => 'Spam',
                'website' => 'https://spam.example',
            ])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHasErrors('website');

        Mail::assertNothingSent();
    }
}
