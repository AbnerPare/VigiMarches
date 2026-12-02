<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Competitor;
use App\Models\ContractEvent;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Participation;
use App\Models\Qualification;
use App\Models\Review;
use App\Services\Opportunities\OpportunityReader;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Qualification\RelevanceScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;
use ZipArchive;

class OpportunitiesTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_an_empty_history_does_not_invent_a_niche_or_a_score(): void
    {
        $company = app(CompanyDirectory::class)->filinfo();
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:OUVERT-VIDE',
            'kind' => 'avis',
            'object' => 'Campagne de communication sans historique',
            'authority' => 'Ministère',
        ]);

        $this->assertNull(app(OpportunityReader::class)->chance($notice, $company));

        $this->get('/opportunites')
            ->assertOk()
            ->assertSee('Opportunités')
            ->assertSee('non calculé')
            ->assertSee('Aucun marché à faible concurrence')
            ->assertSee('Aucun axe justifié')
            ->assertSee('moins de deux attributions')
            ->assertDontSee('1 soumissionnaire enregistré');
    }

    public function test_recorded_results_feed_the_low_competition_report(): void
    {
        Storage::fake('local');
        $company = app(CompanyDirectory::class)->filinfo();
        $winner = Competitor::query()->create(['name' => 'Maison A']);
        $cascades = 'Campagne de communication et d’imprimerie, région des Cascades';
        $sahel = 'Supports de communication et d’imprimerie, région du Sahel';

        Notice::query()->create([
            'fingerprint' => 'ref:CASCADES',
            'kind' => 'avis',
            'authority' => 'Mairie de Banfora',
            'object' => $cascades,
            'published_on' => now()->subWeeks(3)->toDateString(),
            'requirements' => [['kind' => 'remettre', 'label' => 'Agrément d’imprimerie']],
        ]);
        Notice::query()->create([
            'fingerprint' => 'ref:SAHEL',
            'kind' => 'avis',
            'authority' => 'Mairie de Banfora',
            'object' => $sahel,
            'published_on' => now()->subWeeks(2)->toDateString(),
        ]);
        Notice::query()->create([
            'fingerprint' => 'ref:RELANCE',
            'kind' => 'avis',
            'authority' => 'Gouvernorat',
            'object' => 'Relance de la campagne de communication',
            'published_on' => now()->subWeek()->toDateString(),
        ]);
        Notice::query()->create([
            'fingerprint' => 'ref:PLAN',
            'kind' => 'plan',
            'authority' => 'ARCOP',
            'object' => 'Plan de passation des marchés de communication 2026',
            'published_on' => now()->subMonths(2)->toDateString(),
        ]);
        Notice::query()->create([
            'fingerprint' => 'ref:OUVERT',
            'kind' => 'avis',
            'authority' => 'Ministère de la Communication',
            'object' => 'Avis ouvert de communication',
            'deadline_on' => now()->addDays(15)->toDateString(),
            'published_on' => now()->subDay()->toDateString(),
        ]);
        Outcome::query()->create([
            'company_id' => $company->id,
            'authority' => 'Ancienne mairie',
            'object' => 'Marché antique de 2024',
            'result' => 'infructueux',
            'published_on' => '2024-01-15',
        ]);
        $other = Company::query()->create([
            'name' => 'Autre maison',
            'slug' => 'autre',
            'schema_name' => 'autre',
        ]);
        Outcome::query()->create([
            'company_id' => $other->id,
            'authority' => 'Autre autorité',
            'object' => 'Dossier secret de l’autre maison',
            'result' => 'infructueux',
            'published_on' => now()->subWeek()->toDateString(),
        ]);

        foreach ([$cascades, $sahel] as $object) {
            Participation::query()->create([
                'competitor_id' => $winner->id,
                'authority' => 'Mairie de Banfora',
                'object' => $object,
                'won' => true,
                'grouping' => $object === $cascades ? 'Atelier local' : null,
            ]);
        }

        $this->get('/opportunites')
            ->assertOk()
            ->assertSee('1 soumissionnaire enregistré')
            ->assertSee('Relance écrite')
            ->assertSee('100 %')
            ->assertSee('33 %')
            ->assertSee('0 %')
            ->assertSee('Maison A concentre 2 attributions sur 2.')
            ->assertSee('La région Cascades')
            ->assertSee('La région Sahel')
            ->assertSee('Agrément d’imprimerie')
            ->assertSee('Le mot « imprimerie » est écrit sur 2 marchés peu concurrentiels')
            ->assertSee('Atelier local')
            ->assertSee('Avis ouvert de communication')
            ->assertSee('Plan de passation des marchés de communication 2026')
            ->assertSee('2 marchés enregistrés pour cet acheteur sur six mois.')
            ->assertDontSee('Marché antique de 2024')
            ->assertDontSee('Dossier secret de l’autre maison')
            ->assertDontSee('moins de deux attributions');

        $this->post('/qualification')->assertRedirect('/qualification');
        $scored = Qualification::query()->whereHas('notice', fn ($query) => $query->where('fingerprint', 'ref:OUVERT'))->first();
        $this->assertSame(80, $scored->opportunity);
        $this->assertStringContainsString('1 soumissionnaire enregistré', $scored->justification);

        $this->post('/revue')->assertRedirect('/revue');
        $review = Review::query()->first();
        $xml = $this->documentXml(Storage::disk('local')->path($review->document_path));
        $this->assertStringContainsString('Note d’opportunité : 80', $xml);
        $this->assertStringContainsString('imprimerie', $xml);

        $this->get('/opportunites/rapport')->assertOk();
        $report = $this->documentXml(Storage::disk('local')->path('opportunites/filinfo-rapport.docx'));
        $this->assertStringContainsString('Rapport trimestriel', $report);
        $this->assertStringContainsString('Cascades', $report);
        $this->assertStringContainsString('Atelier local', $report);
    }

    public function test_a_written_payment_delay_lowers_the_opportunity_score(): void
    {
        $company = app(CompanyDirectory::class)->filinfo();
        $winner = Competitor::query()->create(['name' => 'Maison A']);
        Participation::query()->create([
            'competitor_id' => $winner->id,
            'authority' => 'Ministère',
            'object' => 'Ancien appel de communication',
            'won' => true,
        ]);
        $outcome = Outcome::query()->create([
            'company_id' => $company->id,
            'authority' => 'Ministère',
            'object' => 'Facture ancienne de communication',
            'result' => 'attribue',
            'winner_name' => 'Maison A',
            'published_on' => now()->subMonth()->toDateString(),
        ]);
        ContractEvent::query()->create([
            'company_id' => $company->id,
            'outcome_id' => $outcome->id,
            'title' => 'Paiement',
            'kind' => 'paiement',
            'due_on' => now()->subDays(5)->toDateString(),
        ]);
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:NOUVEAU',
            'kind' => 'avis',
            'authority' => 'Ministère',
            'object' => 'Nouvelle campagne de communication',
        ]);
        $unrelated = Notice::query()->create([
            'fingerprint' => 'ref:PAPIER',
            'kind' => 'avis',
            'authority' => 'Mairie inconnue',
            'object' => 'Fourniture de papier pour les bureaux',
        ]);

        $chance = app(OpportunityReader::class)->chance($notice, $company);
        $this->assertSame(65, $chance['score']);
        $this->assertStringContainsString('Retard de paiement', $chance['reason']);
        $this->assertNull(app(OpportunityReader::class)->chance($unrelated, $company));

        $stored = app(RelevanceScorer::class)->propose($notice, $company);
        $this->assertSame(65, $stored->opportunity);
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
