<?php

namespace Tests\Feature;

use App\Livewire\Decisions\Board as DecisionsBoard;
use App\Livewire\Drawers\NoticeDecisionPanel;
use App\Livewire\Drawers\Shell;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\User;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * A notice is decided from its own drawer or from Qualification, through the Décision form.
 */
class DecisionFromNoticeTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_a_notice_without_decision_opens_a_new_decision_on_that_notice(): void
    {
        $notice = $this->notice();

        Livewire::withQueryParams(['decider' => $notice->id])
            ->test(DecisionsBoard::class)
            ->assertSet('drawer', true)
            ->assertSet('editingId', null)
            ->assertSet('noticeId', $notice->id)
            ->assertSee($notice->object);
    }

    public function test_a_notice_already_decided_opens_its_decision(): void
    {
        $notice = $this->notice();
        $decision = Decision::query()->create([
            'company_id' => app(CompanyDirectory::class)->filinfo()->id,
            'notice_id' => $notice->id,
            'choice' => 'renoncer',
            'motive' => 'Caution trop élevée.',
            'decided_at' => now(),
        ]);

        Livewire::withQueryParams(['decider' => $notice->id])
            ->test(DecisionsBoard::class)
            ->assertSet('editingId', $decision->id)
            ->assertSet('choice', 'renoncer');
    }

    public function test_an_unknown_notice_opens_nothing(): void
    {
        Livewire::withQueryParams(['decider' => 999999])
            ->test(DecisionsBoard::class)
            ->assertSet('drawer', false);
    }

    public function test_the_notice_drawer_offers_to_decide(): void
    {
        $notice = $this->notice();

        Livewire::test(Shell::class)
            ->call('openNotice', $notice->id)
            ->assertSee(__('drawer.decision_empty'))
            ->assertSee('wire:click="openNoticeLinked(\'decision\')"', false)
            ->call('openNoticeLinked', 'decision')
            ->assertSet('noticeLinked', ['decision'])
            ->call('openNoticeLinked', 'decision')
            ->assertSet('noticeLinked', ['decision']);
    }

    public function test_a_list_row_opens_the_notice_with_its_decision_beside_it(): void
    {
        $notice = $this->notice();

        Livewire::test(Shell::class)
            ->dispatch('open-notice-decision', id: $notice->id)
            ->assertSet('noticeId', $notice->id)
            ->assertSet('noticeLinked', ['decision'])
            ->assertSeeLivewire(NoticeDecisionPanel::class);
    }

    public function test_the_side_panel_records_edits_and_deletes_the_decision(): void
    {
        $notice = $this->notice();

        $panel = Livewire::test(NoticeDecisionPanel::class, ['noticeId' => $notice->id])
            ->assertSet('decisionId', null)
            ->set('choice', 'attendre')
            ->set('motive', 'Attendre le rectificatif du dossier.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('decision-saved');

        $decision = Decision::query()->sole();
        $this->assertSame('attendre', $decision->choice);
        $this->assertSame(app(CompanyDirectory::class)->filinfo()->id, $decision->company_id);
        $panel->assertSet('decisionId', $decision->id);

        $panel->set('choice', 'renoncer')->call('save');
        $this->assertSame('renoncer', $decision->fresh()->choice);
        $this->assertSame(1, Decision::query()->count());

        Livewire::test(NoticeDecisionPanel::class, ['noticeId' => $notice->id])
            ->assertSet('decisionId', $decision->id)
            ->assertSet('motive', 'Attendre le rectificatif du dossier.')
            ->call('delete')
            ->assertSet('decisionId', null);

        $this->assertModelMissing($decision);
    }

    public function test_the_side_panel_ignores_the_decision_of_another_company(): void
    {
        $notice = $this->notice();
        $other = Company::query()->create(['name' => 'Autre maison', 'slug' => 'autre', 'schema_name' => 'autre']);
        Decision::query()->create([
            'company_id' => $other->id,
            'notice_id' => $notice->id,
            'choice' => 'renoncer',
            'motive' => 'Hors domaine.',
            'decided_at' => now(),
        ]);

        Livewire::test(NoticeDecisionPanel::class, ['noticeId' => $notice->id])
            ->assertSet('decisionId', null)
            ->assertSet('motive', '');
    }

    public function test_the_side_panel_requires_the_right_to_decide(): void
    {
        $notice = $this->notice();
        $this->actingAs(User::factory()->create());

        Livewire::test(NoticeDecisionPanel::class, ['noticeId' => $notice->id])->assertForbidden();
    }

    public function test_a_retained_notice_links_to_its_decision_in_qualification(): void
    {
        $notice = $this->notice();
        Qualification::query()->create([
            'company_id' => app(CompanyDirectory::class)->filinfo()->id,
            'notice_id' => $notice->id,
            'score' => 80,
            'justification' => 'Le domaine audiovisuel du profil est écrit dans l’avis.',
            'status' => 'retenu',
        ]);

        $this->get('/qualification')->assertOk()->assertSee("open-notice-decision', { id: {$notice->id} }", false);
    }

    private function notice(): Notice
    {
        return Notice::query()->create([
            'fingerprint' => 'ref:DECISION-1',
            'kind' => 'avis',
            'object' => 'Production de spots radio de sensibilisation',
        ]);
    }
}
