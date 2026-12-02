<?php

namespace Tests\Feature;

use App\Models\BidResponse;
use App\Models\Buyer;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use App\Models\VaultItem;
use App\Models\VaultReminder;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAdministrator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class LaterVersionsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_two_companies_cannot_both_answer_without_direction(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:DOUBLE',
            'kind' => 'avis',
            'object' => 'Campagne de communication institutionnelle',
        ]);
        $other = Company::query()->create([
            'name' => 'Autre maison',
            'slug' => 'autre',
            'schema_name' => 'autre',
        ]);
        Decision::query()->create([
            'company_id' => $other->id,
            'notice_id' => $notice->id,
            'choice' => 'repondre',
            'motive' => 'Intérêt écrit',
            'author_name' => 'Awa',
        ]);

        $this->post('/decision', $this->decisionPayload($notice->id))->assertRedirect('/decision');

        $blocked = Decision::query()->where('notice_id', $notice->id)->where('choice', 'bloque')->first();
        $this->assertNotNull($blocked);
        $this->assertSame('Deux entreprises s’apprêtent à répondre séparément. La direction doit valider.', $blocked->blocked_reason);

        $this->post('/decision', $this->decisionPayload($notice->id, true))->assertRedirect('/decision');
        $this->assertSame('repondre', $blocked->fresh()->choice);
        $this->assertNull($blocked->fresh()->blocked_reason);
    }

    public function test_a_response_lists_missing_pieces_and_does_not_invent_a_price(): void
    {
        Storage::fake('local');

        $this->post('/reponses', [
            'title' => 'Campagne presse',
            'source_text' => 'Pièces à fournir : - Agrément de communication audiovisuelle exigé.',
        ])->assertRedirect('/reponses');

        $response = BidResponse::query()->first();
        $this->assertNotNull($response);
        $this->assertTrue(collect($response->gaps)->contains(fn ($gap) => str_contains($gap, 'Agrément')));
        $this->assertContains('Grille tarifaire non enregistrée.', $response->gaps);

        $xml = $this->documentXml(Storage::disk('local')->path($response->document_path));
        $this->assertStringContainsString('TVA non applicable', $xml);
        $this->assertStringNotContainsString('FCFA', $xml);
        $this->assertStringContainsString('Aucune expérience', $xml);

        $this->post('/reponses/'.$response->id.'/valider')->assertRedirect('/reponses');
        $this->assertSame('proposee', $response->fresh()->status);
    }

    public function test_the_retroplan_uses_the_written_deadline(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:PLAN',
            'kind' => 'avis',
            'object' => 'Impression de supports de communication',
            'deadline_on' => '2026-12-20',
        ]);
        $this->post('/decision', $this->decisionPayload($notice->id))->assertRedirect('/decision');
        $this->post('/travail/plan/'.$notice->id)->assertRedirect('/travail');

        $this->assertSame('2026-12-05', WorkTask::query()->where('label', 'Achat du dossier')->first()->due_on->toDateString());
        $this->assertSame('2026-12-20', WorkTask::query()->where('label', 'Dépôt')->first()->due_on->toDateString());
        $this->post('/travail/plan/'.$notice->id)->assertRedirect('/travail');
        $this->assertSame(5, WorkTask::query()->count());
    }

    public function test_a_buyer_keeps_an_empty_phone_and_copies_the_written_place(): void
    {
        Notice::query()->create([
            'fingerprint' => 'ref:ACHETEUR',
            'kind' => 'avis',
            'object' => 'Appel à manifestation pour une campagne',
            'authority' => 'Mairie de Ouagadougou',
            'details' => ['withdrawal_place' => 'Service des marchés publics'],
        ]);

        $this->post('/acheteurs/synchroniser')->assertRedirect('/acheteurs');

        $buyer = Buyer::query()->where('name', 'Mairie de Ouagadougou')->first();
        $this->assertNull($buyer->phone);
        $this->assertSame('Service des marchés publics', $buyer->withdrawal_place);
    }

    public function test_a_subscriber_alert_stays_pending_until_a_second_validation(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:ABONNE',
            'kind' => 'avis',
            'object' => 'Campagne de communication',
            'deadline_on' => '2026-12-20',
        ]);
        $this->post('/abonnes', [
            'name' => 'Presse locale',
            'email' => 'presse@example.test',
        ])->assertRedirect('/abonnes');

        $subscriber = Subscriber::query()->first();
        $this->assertSame('en_attente', $subscriber->status);

        $this->post('/abonnes/'.$subscriber->id.'/valider')->assertRedirect('/abonnes');
        $this->post('/abonnes/alerte', [
            'subscriber_id' => $subscriber->id,
            'notice_id' => $notice->id,
        ])->assertRedirect('/abonnes');

        $alert = SubscriberAlert::query()->first();
        $this->assertSame('en_attente', $alert->status);
        $this->assertStringContainsString('Campagne de communication', $alert->body);
        $this->assertStringNotContainsString('pièce', mb_strtolower($alert->body));
    }

    public function test_an_appeal_date_is_computed_only_when_the_delay_is_written(): void
    {
        $this->post('/resultats', [
            'object' => 'Résultat sans délai',
            'published_on' => '2026-12-01',
            'source_text' => 'Attribué au soumissionnaire retenu.',
        ])->assertRedirect('/resultats');
        $this->assertNull(Outcome::query()->where('object', 'Résultat sans délai')->value('appeal_on'));

        $this->post('/resultats', [
            'object' => 'Résultat avec délai',
            'published_on' => '2026-12-01',
            'source_text' => 'Le délai de 5 jours est ouvert.',
        ])->assertRedirect('/resultats');
        $this->assertSame('2026-12-06', Outcome::query()->where('object', 'Résultat avec délai')->first()->appeal_on->toDateString());
    }

    public function test_competitor_stats_do_not_conclude_below_three_participations(): void
    {
        $this->post('/concurrents', ['name' => 'Maison A', 'object' => 'Campagne une'])->assertRedirect('/concurrents');
        $this->post('/concurrents', ['name' => 'Maison A', 'object' => 'Campagne deux'])->assertRedirect('/concurrents');

        $this->get('/concurrents')
            ->assertOk()
            ->assertSee('Pas assez de résultats publiés pour conclure.')
            ->assertSee('Les marchés peu concurrentiels');
    }

    public function test_vault_reminders_are_created_once(): void
    {
        $company = Company::query()->create([
            'name' => 'Filinfo',
            'slug' => 'filinfo',
            'schema_name' => 'filinfo',
        ]);
        VaultItem::query()->create([
            'company_id' => $company->id,
            'kind' => 'piece',
            'label' => 'Agrément',
            'expires_on' => now()->timezone(config('vigimarches.timezone'))->addDays(20)->toDateString(),
        ]);

        $this->artisan('vigimarches:coffre')->assertSuccessful();
        $this->artisan('vigimarches:coffre')->assertSuccessful();
        $this->assertSame(1, VaultReminder::query()->count());
    }

    private function decisionPayload(int $noticeId, bool $direction = false): array
    {
        return [
            'notice_id' => $noticeId,
            'choice' => 'repondre',
            'motive' => 'Le domaine est écrit dans l’avis.',
            'author_name' => 'Abner',
            'direction' => $direction ? '1' : '0',
        ];
    }

    private function documentXml(string $path): string
    {
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return $xml;
    }
}
