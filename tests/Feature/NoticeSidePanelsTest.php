<?php

namespace Tests\Feature;

use App\Livewire\Drawers\NoticeQualificationPanel;
use App\Livewire\Drawers\NoticeTasksPanel;
use App\Livewire\Drawers\OutcomePanel;
use App\Livewire\Drawers\OutcomeStepsPanel;
use App\Livewire\Drawers\ResponsePanel;
use App\Livewire\Drawers\Shell;
use App\Livewire\Execution\Board as ExecutionBoard;
use App\Livewire\Outcomes\Board as OutcomesBoard;
use App\Models\BidResponse;
use App\Models\Company;
use App\Models\ContractEvent;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Qualification;
use App\Models\User;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Qualification, response, tasks, outcome and execution steps are handled in a side drawer, without leaving the list.
 */
class NoticeSidePanelsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_the_notice_drawer_opens_its_panels_in_place(): void
    {
        $notice = $this->notice();

        Livewire::test(Shell::class)
            ->call('openNotice', $notice->id)
            ->call('toggleNoticeLinked', 'qualification')
            ->assertSeeLivewire(NoticeQualificationPanel::class)
            ->call('toggleNoticeLinked', 'response')
            ->assertSeeLivewire(ResponsePanel::class)
            ->call('toggleNoticeLinked', 'tasks')
            ->assertSeeLivewire(NoticeTasksPanel::class)
            ->assertSet('noticeLinked', ['response', 'tasks']);
    }

    public function test_the_qualification_panel_keeps_or_sets_aside_the_notice(): void
    {
        $notice = $this->notice();
        $qualification = Qualification::query()->create([
            'company_id' => $this->companyId(),
            'notice_id' => $notice->id,
            'score' => 60,
            'justification' => 'Le domaine audiovisuel est écrit dans l’avis.',
            'status' => 'proposee',
        ]);

        Livewire::test(NoticeQualificationPanel::class, ['noticeId' => $notice->id])
            ->assertSee('Le domaine audiovisuel est écrit dans l’avis.')
            ->call('decide', 'retenu')
            ->assertDispatched('qualification-saved');

        $this->assertSame('retenu', $qualification->fresh()->status);
        $this->assertNotNull($qualification->fresh()->validated_at);
    }

    public function test_the_qualification_panel_ignores_another_company(): void
    {
        $notice = $this->notice();
        Qualification::query()->create([
            'company_id' => $this->otherCompany()->id,
            'notice_id' => $notice->id,
            'score' => 90,
            'justification' => 'Note d’une autre maison.',
            'status' => 'proposee',
        ]);

        Livewire::test(NoticeQualificationPanel::class, ['noticeId' => $notice->id])
            ->assertDontSee('Note d’une autre maison.')
            ->assertSee(__('drawer.qualification_empty'))
            ->call('decide', 'retenu')
            ->assertNotFound();
    }

    public function test_the_response_panel_prepares_validates_and_deletes_a_response_of_the_notice(): void
    {
        $notice = $this->notice(['requirements' => [['kind' => 'remettre', 'label' => 'Attestation fiscale']]]);

        $panel = Livewire::test(ResponsePanel::class, ['noticeId' => $notice->id, 'close' => "\$parent.toggleNoticeLinked('response')"])
            ->assertSet('showForm', true)
            ->assertSet('title', 'Réponse — '.$notice->object)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('response-saved');

        $response = BidResponse::query()->sole();
        $this->assertSame($notice->id, $response->notice_id);
        $this->assertSame($this->companyId(), $response->company_id);
        $panel->assertSet('editingId', $response->id);

        $panel->set('title', 'Offre spots radio')->call('save');
        $this->assertSame('Offre spots radio', $response->fresh()->title);
        $this->assertSame(1, BidResponse::query()->count());

        $response->forceFill(['gaps' => []])->save();
        $panel->call('validateResponse', $response->id);
        $this->assertSame('validee', $response->fresh()->status);

        $panel->call('delete', $response->id)->assertSet('editingId', null);
        $this->assertModelMissing($response);
    }

    public function test_the_response_panel_refuses_a_response_of_another_company(): void
    {
        $notice = $this->notice();
        $foreign = BidResponse::query()->create([
            'company_id' => $this->otherCompany()->id,
            'notice_id' => $notice->id,
            'title' => 'Réponse étrangère',
            'status' => 'proposee',
        ]);

        Livewire::test(ResponsePanel::class, ['responseId' => $foreign->id])->assertNotFound();
        Livewire::test(ResponsePanel::class, ['noticeId' => $notice->id])
            ->assertDontSee('Réponse étrangère')
            ->call('edit', $foreign->id)
            ->assertNotFound();
    }

    public function test_the_tasks_panel_plans_after_a_decision_to_respond_and_ticks_tasks_off(): void
    {
        $notice = $this->notice(['deadline_on' => now()->addDays(30)->toDateString()]);

        $panel = Livewire::test(NoticeTasksPanel::class, ['noticeId' => $notice->id])
            ->call('plan')
            ->assertSet('status', 'Le rétroplanning est proposé après une décision de répondre.');
        $this->assertSame(0, WorkTask::query()->count());

        Decision::query()->create([
            'company_id' => $this->companyId(),
            'notice_id' => $notice->id,
            'choice' => 'repondre',
            'motive' => 'Dans le domaine.',
            'decided_at' => now(),
        ]);

        $panel->call('plan')->assertDispatched('tasks-saved');
        $task = WorkTask::query()->where('notice_id', $notice->id)->firstOrFail();

        $panel->call('complete', $task->id);
        $this->assertSame('faite', $task->fresh()->status);
    }

    public function test_the_outcome_panel_edits_the_outcome_in_place(): void
    {
        $outcome = Outcome::query()->create(['company_id' => $this->companyId(), 'object' => 'Spots radio']);

        Livewire::test(OutcomePanel::class, ['outcomeId' => $outcome->id, 'close' => "\$parent.closeLinked('outcome')"])
            ->set('result', 'attribue')
            ->set('winnerName', 'Studio Lumière')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('outcome-saved');

        $this->assertSame('attribue', $outcome->fresh()->result);
        $this->assertSame('Studio Lumière', $outcome->fresh()->winner_name);

        $foreign = Outcome::query()->create(['company_id' => $this->otherCompany()->id, 'object' => 'Autre']);
        Livewire::test(OutcomePanel::class, ['outcomeId' => $foreign->id])->assertNotFound();
    }

    public function test_the_steps_panel_adds_edits_and_deletes_steps_of_the_outcome(): void
    {
        $outcome = Outcome::query()->create(['company_id' => $this->companyId(), 'object' => 'Spots radio', 'result' => 'attribue']);

        $panel = Livewire::test(OutcomeStepsPanel::class, ['outcomeId' => $outcome->id])
            ->call('create')
            ->set('title', 'Signature du contrat')
            ->set('kind', 'contrat')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertDispatched('steps-saved');

        $step = ContractEvent::query()->sole();
        $this->assertSame($outcome->id, $step->outcome_id);

        $panel->call('edit', $step->id)->set('doneOn', '2026-12-01')->call('save');
        $this->assertSame('2026-12-01', $step->fresh()->done_on->toDateString());

        $panel->call('delete', $step->id);
        $this->assertModelMissing($step);
    }

    public function test_outcomes_and_execution_open_each_other_in_place(): void
    {
        $outcome = Outcome::query()->create(['company_id' => $this->companyId(), 'object' => 'Spots radio', 'result' => 'attribue']);
        $step = ContractEvent::query()->create([
            'company_id' => $this->companyId(),
            'outcome_id' => $outcome->id,
            'title' => 'Signature du contrat',
            'kind' => 'contrat',
        ]);

        Livewire::test(OutcomesBoard::class)
            ->call('edit', $outcome->id)
            ->call('toggleLinked', 'steps')
            ->assertSeeLivewire(OutcomeStepsPanel::class)
            ->assertDontSee('/execution?etape='.$step->id.'"', false);

        Livewire::test(ExecutionBoard::class)
            ->call('edit', $step->id)
            ->call('toggleLinked', 'outcome')
            ->assertSeeLivewire(OutcomePanel::class);
    }

    public function test_a_close_record_opens_in_place_for_whoever_may_edit_it(): void
    {
        $outcome = Outcome::query()->create(['company_id' => $this->companyId(), 'object' => 'Spots radio']);
        $outcome->setAttribute('neighbor_distance', 0.1);
        $response = BidResponse::query()->create(['company_id' => $this->companyId(), 'title' => 'Offre radio', 'status' => 'proposee']);
        $response->setAttribute('neighbor_distance', 0.1);

        $this->view('livewire.drawers.notice-similar-outcomes', ['outcomes' => collect([$outcome]), 'inPlace' => true, 'openId' => $outcome->id])
            ->assertSee("openNoticeRelated('outcome', {$outcome->id})", false)
            ->assertSee('vm-drawer__relation--active', false);
        $this->view('livewire.drawers.notice-similar-outcomes', ['outcomes' => collect([$outcome])])
            ->assertSee('/resultats?resultat='.$outcome->id, false)
            ->assertDontSee('openNoticeRelated', false);
        $this->view('livewire.drawers.notice-similar-responses', ['responses' => collect([$response]), 'inPlace' => true])
            ->assertSee("openNoticeRelated('response', {$response->id})", false);
    }

    public function test_the_notice_drawer_refuses_unknown_or_foreign_close_records(): void
    {
        $notice = $this->notice();
        $foreign = Outcome::query()->create(['company_id' => $this->otherCompany()->id, 'object' => 'Autre']);

        Livewire::test(Shell::class)
            ->call('openNotice', $notice->id)
            ->call('openNoticeRelated', 'outcome', $foreign->id)
            ->assertSet('noticeRelated', null)
            ->call('openNoticeRelated', 'unknown', $foreign->id)
            ->assertSet('noticeRelated', null)
            ->assertDontSeeLivewire(OutcomePanel::class);
    }

    public function test_the_panels_require_their_rights(): void
    {
        $notice = $this->notice();
        $outcome = Outcome::query()->create(['company_id' => $this->companyId(), 'object' => 'Spots radio']);
        $this->actingAs(User::factory()->create());

        Livewire::test(NoticeQualificationPanel::class, ['noticeId' => $notice->id])
            ->assertDontSee('wire:click="decide(', false)
            ->assertDontSee('wire:click="score"', false);
        Livewire::test(ResponsePanel::class, ['noticeId' => $notice->id])->assertForbidden();
        Livewire::test(NoticeTasksPanel::class, ['noticeId' => $notice->id])->assertForbidden();
        Livewire::test(OutcomePanel::class, ['outcomeId' => $outcome->id])->assertForbidden();
        Livewire::test(OutcomeStepsPanel::class, ['outcomeId' => $outcome->id])->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function notice(array $attributes = []): Notice
    {
        return Notice::query()->create([
            'fingerprint' => 'ref:PANELS-1',
            'kind' => 'avis',
            'object' => 'Production de spots radio de sensibilisation',
            ...$attributes,
        ]);
    }

    private function companyId(): int
    {
        return (int) app(CompanyDirectory::class)->filinfo()->id;
    }

    private function otherCompany(): Company
    {
        return Company::query()->create(['name' => 'Autre maison', 'slug' => 'autre', 'schema_name' => 'autre']);
    }
}
