<?php

namespace Tests\Feature;

use App\Livewire\Compliance\Board as ComplianceBoard;
use App\Livewire\Execution\Board as ExecutionBoard;
use App\Livewire\Outcomes\Board as OutcomesBoard;
use App\Livewire\Regulations\Board as RegulationsBoard;
use App\Models\Appeal;
use App\Models\Company;
use App\Models\ContractEvent;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Qualification;
use App\Models\Regulation;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Checks that a record of one company can neither be listed, opened nor changed from another.
 */
class CompanyIsolationTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_new_records_take_the_current_company(): void
    {
        $outcome = Outcome::query()->create(['object' => 'Captation du conseil municipal', 'result' => 'gagne']);

        $this->assertSame(app(CompanyDirectory::class)->filinfo()->id, $outcome->company_id);
    }

    public function test_lists_only_show_the_current_company(): void
    {
        $foreign = $this->foreignRecords();

        $this->get('/resultats')->assertOk()->assertDontSee('Résultat de la maison voisine');
        $this->get('/execution')->assertOk()->assertDontSee('Étape de la maison voisine');
        $this->get('/conformite')->assertOk()->assertDontSee('Recours de la maison voisine');
        $this->get('/reglementation')->assertOk()->assertDontSee('Texte de la maison voisine');

        $this->assertNull(Outcome::query()->find($foreign['outcome']->id));
        $this->assertSame(1, Outcome::acrossCompanies()->whereKey($foreign['outcome']->id)->count());
    }

    public function test_a_record_of_another_company_answers_not_found(): void
    {
        $foreign = $this->foreignRecords();

        $this->get('/conformite/'.$foreign['appeal']->id.'/document')->assertNotFound();
        $this->post('/reglementation/'.$foreign['regulation']->id.'/valider')->assertNotFound();
        $this->post('/qualification/'.$foreign['qualification']->id, ['status' => 'retenu'])->assertNotFound();

        $this->assertSame('a_valider', Regulation::acrossCompanies()->find($foreign['regulation']->id)->status);
        $this->assertSame('propose', Qualification::acrossCompanies()->find($foreign['qualification']->id)->status);
    }

    public function test_the_boards_refuse_to_open_or_delete_another_company_record(): void
    {
        $foreign = $this->foreignRecords();
        $attempts = [
            [OutcomesBoard::class, $foreign['outcome']->id],
            [ExecutionBoard::class, $foreign['event']->id],
            [ComplianceBoard::class, $foreign['appeal']->id],
            [RegulationsBoard::class, $foreign['regulation']->id],
        ];

        foreach ($attempts as [$board, $id]) {
            Livewire::test($board)->call('edit', $id)->assertNotFound()->assertSet('editingId', null);
            Livewire::test($board)->call('delete', $id);
        }

        $this->assertTrue(Outcome::acrossCompanies()->whereKey($foreign['outcome']->id)->exists());
        $this->assertTrue(ContractEvent::acrossCompanies()->whereKey($foreign['event']->id)->exists());
        $this->assertTrue(Appeal::acrossCompanies()->whereKey($foreign['appeal']->id)->exists());
        $this->assertTrue(Regulation::acrossCompanies()->whereKey($foreign['regulation']->id)->exists());
    }

    public function test_an_event_cannot_be_attached_to_another_company_result(): void
    {
        $foreign = $this->foreignRecords();

        $this->post('/execution', [
            'outcome_id' => $foreign['outcome']->id,
            'title' => 'Signature du contrat',
            'kind' => 'contrat',
        ])->assertSessionHasErrors('outcome_id');

        $this->assertSame(0, ContractEvent::query()->count());
    }

    /**
     * @return array{company: Company, outcome: Outcome, event: ContractEvent, appeal: Appeal, regulation: Regulation, qualification: Qualification}
     */
    private function foreignRecords(): array
    {
        $company = Company::query()->create(['name' => 'Maison voisine', 'slug' => 'voisine', 'schema_name' => 'voisine']);
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:VOISINE-1',
            'kind' => 'avis',
            'object' => 'Production audiovisuelle institutionnelle',
        ]);
        $outcome = Outcome::query()->create([
            'company_id' => $company->id,
            'object' => 'Résultat de la maison voisine',
            'result' => 'perdu',
        ]);

        return [
            'company' => $company,
            'outcome' => $outcome,
            'event' => ContractEvent::query()->create([
                'company_id' => $company->id,
                'outcome_id' => $outcome->id,
                'title' => 'Étape de la maison voisine',
                'kind' => 'contrat',
            ]),
            'appeal' => Appeal::query()->create([
                'company_id' => $company->id,
                'outcome_id' => $outcome->id,
                'title' => 'Recours de la maison voisine',
                'status' => 'interne',
                'document_path' => 'dossiers/voisine.docx',
            ]),
            'regulation' => Regulation::query()->create([
                'company_id' => $company->id,
                'title' => 'Texte de la maison voisine',
                'status' => 'a_valider',
            ]),
            'qualification' => Qualification::query()->create([
                'company_id' => $company->id,
                'notice_id' => $notice->id,
                'justification' => 'Domaine écrit dans l’avis.',
                'status' => 'propose',
            ]),
        ];
    }
}
