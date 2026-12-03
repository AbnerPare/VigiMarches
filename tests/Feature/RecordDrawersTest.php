<?php

namespace Tests\Feature;

use App\Livewire\Buyers\Board as BuyersBoard;
use App\Livewire\Competitors\Board as CompetitorsBoard;
use App\Livewire\Compliance\Board as ComplianceBoard;
use App\Livewire\Drawers\NoticePanel;
use App\Livewire\Drawers\Shell;
use App\Livewire\Execution\Board as ExecutionBoard;
use App\Livewire\Outcomes\Board as OutcomesBoard;
use App\Livewire\Regulations\Board as RegulationsBoard;
use App\Livewire\Subscribers\Board as SubscribersBoard;
use App\Models\Appeal;
use App\Models\Buyer;
use App\Models\BuyerTouch;
use App\Models\Company;
use App\Models\Competitor;
use App\Models\ContractEvent;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Regulation;
use App\Models\Subscriber;
use App\Models\SubscriberAlert;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Qualification\CompanyDirectory;
use App\Support\GroupGrants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class RecordDrawersTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_validation_errors_are_french(): void
    {
        Livewire::test(SubscribersBoard::class)
            ->call('create')
            ->set('name', '')
            ->set('email', 'pas-un-courriel')
            ->call('save')
            ->assertHasErrors(['name', 'email'])
            ->assertSee('Le champ nom est requis.')
            ->assertSee('Le champ courriel n’est pas une adresse courriel valable.');
    }

    public function test_a_competitor_can_be_edited_deleted_and_opened_by_link(): void
    {
        Livewire::test(CompetitorsBoard::class)
            ->set('name', 'Maison B')
            ->set('object', 'Lot unique')
            ->call('save')
            ->assertSee('La participation publiée est enregistrée.');

        $competitor = Competitor::query()->where('name', 'Maison B')->firstOrFail();

        Livewire::test(CompetitorsBoard::class)
            ->call('edit', $competitor->id)
            ->set('name', 'Maison C')
            ->set('object', '')
            ->call('save')
            ->assertSee('Le concurrent est enregistré.');

        $this->assertSame('Maison C', $competitor->fresh()->name);

        Livewire::withQueryParams(['concurrent' => $competitor->id])
            ->test(CompetitorsBoard::class)
            ->assertSet('drawer', true)
            ->assertSet('name', 'Maison C')
            ->call('delete', $competitor->id);

        $this->assertNull(Competitor::query()->find($competitor->id));
    }

    public function test_an_outcome_opens_its_execution_step(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:RESULTAT',
            'kind' => 'avis',
            'object' => 'Fourniture de papier',
        ]);

        Livewire::test(OutcomesBoard::class)
            ->set('noticeId', $notice->id)
            ->set('object', 'Fourniture de papier')
            ->set('result', 'attribue')
            ->call('save')
            ->assertSee('Le résultat est enregistré.');

        $outcome = Outcome::query()->firstOrFail();

        Livewire::test(ExecutionBoard::class)
            ->set('outcomeId', $outcome->id)
            ->set('title', 'Signature du contrat')
            ->call('save')
            ->assertSee('L’étape d’exécution est enregistrée.');

        $event = ContractEvent::query()->firstOrFail();

        Livewire::withQueryParams(['resultat' => $outcome->id])
            ->test(OutcomesBoard::class)
            ->assertSet('drawer', true)
            ->call('toggleLinked', 'steps')
            ->assertSee('Signature du contrat');

        Livewire::withQueryParams(['etape' => $event->id])
            ->test(ExecutionBoard::class)
            ->assertSet('drawer', true)
            ->call('toggleLinked', 'outcome')
            ->assertSee('Fourniture de papier')
            ->call('delete', $event->id);

        $this->assertNull(ContractEvent::query()->find($event->id));
    }

    public function test_a_regulation_can_be_updated_and_removed(): void
    {
        Livewire::test(RegulationsBoard::class)
            ->call('create')
            ->set('title', 'Décret local')
            ->call('save')
            ->assertSee('après validation');

        $text = Regulation::query()->firstOrFail();

        Livewire::withQueryParams(['texte' => $text->id])
            ->test(RegulationsBoard::class)
            ->assertSet('drawer', true)
            ->set('title', 'Décret relu')
            ->call('save');

        $this->assertSame('Décret relu', $text->fresh()->title);

        Livewire::test(RegulationsBoard::class)->call('delete', $text->id);

        $this->assertNull(Regulation::query()->find($text->id));
    }

    public function test_a_buyer_sheet_records_and_removes_a_contact(): void
    {
        $buyer = Buyer::query()->create(['name' => 'Mairie de Ouaga']);

        Livewire::withQueryParams(['acheteur' => $buyer->id])
            ->test(BuyersBoard::class)
            ->assertSet('drawer', true)
            ->set('note', 'Appel du 2 décembre')
            ->call('save')
            ->assertSee('La relation est notée.')
            ->assertSee('Appel du 2 décembre');

        $touch = BuyerTouch::query()->firstOrFail();

        Livewire::test(BuyersBoard::class)
            ->call('edit', $buyer->id)
            ->call('deleteTouch', $touch->id);

        $this->assertNull(BuyerTouch::query()->find($touch->id));
    }

    public function test_a_subscriber_sheet_prepares_and_releases_an_alert(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:ALERTE',
            'kind' => 'avis',
            'object' => 'Campagne radio',
            'deadline_on' => '2026-12-20',
        ]);

        Livewire::test(SubscribersBoard::class)
            ->call('create')
            ->set('name', 'Awa')
            ->set('email', 'awa@example.test')
            ->call('save')
            ->assertSee('en attente de validation');

        $subscriber = Subscriber::query()->where('email', 'awa@example.test')->firstOrFail();

        Livewire::test(SubscribersBoard::class)
            ->call('edit', $subscriber->id)
            ->call('validateSubscriber', $subscriber->id)
            ->set('noticeId', $notice->id)
            ->call('toggleLinked', 'alerts')
            ->call('prepareAlert')
            ->assertSee('Campagne radio');

        $alert = SubscriberAlert::query()->firstOrFail();

        Livewire::withQueryParams(['abonne' => $subscriber->id])
            ->test(SubscribersBoard::class)
            ->assertSet('drawer', true)
            ->call('releaseAlert', $alert->id)
            ->call('deleteAlert', $alert->id)
            ->call('delete', $subscriber->id);

        $this->assertNull(SubscriberAlert::query()->find($alert->id));
        $this->assertNull(Subscriber::query()->find($subscriber->id));
    }

    public function test_an_appeal_keeps_its_proof_and_can_be_removed(): void
    {
        Livewire::test(ComplianceBoard::class)
            ->call('create')
            ->set('title', 'Recours interne')
            ->set('proof', 'Le procès-verbal ne cite pas le critère')
            ->call('save')
            ->assertSee('n’est pas déposé');

        $appeal = Appeal::query()->firstOrFail();

        Livewire::withQueryParams(['recours' => $appeal->id])
            ->test(ComplianceBoard::class)
            ->assertSet('drawer', true)
            ->assertSet('proof', 'Le procès-verbal ne cite pas le critère')
            ->call('toggleLinked', 'proofs')
            ->assertSee('Le procès-verbal ne cite pas le critère')
            ->call('delete', $appeal->id);

        $this->assertNull(Appeal::query()->find($appeal->id));
    }

    public function test_the_notice_and_company_drawers_open_from_any_screen(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:CENTRE',
            'kind' => 'avis',
            'object' => 'Avis au centre du tiroir',
        ]);
        $company = app(CompanyDirectory::class)->filinfo();
        User::factory()->create([
            'company_id' => $company->id,
            'name' => 'Awa Diallo',
        ]);

        $this->get('/avis?avis='.$notice->id)
            ->assertOk()
            ->assertSee('Avis au centre du tiroir')
            ->assertSee('toggleNoticeLinked', false);

        $this->get('/concurrents?entreprise='.$company->id)
            ->assertOk()
            ->assertSee('Awa Diallo')
            ->assertSee('Utilisateurs');

        Livewire::test(Shell::class)
            ->dispatch('open-notice', id: $notice->id)
            ->assertSet('noticeId', $notice->id)
            ->call('toggleNoticeLinked', 'decision')
            ->assertSee('Décision')
            ->assertSee('Aucune décision pour cet avis.')
            ->assertDontSee('Aucune tâche pour cet avis.')
            ->call('toggleNoticeLinked', 'tasks')
            ->assertSee('Aucune tâche pour cet avis.')
            ->assertDontSee('Aucune alerte envoyée pour cet avis.')
            ->call('toggleNoticeLinked', 'alerts')
            ->assertSet('noticeLinked', ['tasks', 'alerts'])
            ->assertSee('data-drawer-resize', false);

        $this->assertInstanceOf(Company::class, $company);
    }

    public function test_modules_without_permission_stay_hidden(): void
    {
        $notice = Notice::query()->create([
            'fingerprint' => 'ref:CACHE',
            'kind' => 'avis',
            'object' => 'Avis réservé à la veille',
        ]);
        $group = UserGroup::query()->create(['name' => 'Concurrents seuls', 'slug' => 'concurrents-seuls']);
        GroupGrants::save($group, ['concurrents' => ['lire' => true]]);
        $this->actingAs(User::factory()->create(['group_id' => $group->id]));

        $this->get('/concurrents?avis='.$notice->id)
            ->assertOk()
            ->assertDontSee('Avis réservé à la veille')
            ->assertDontSee('id="header-search"', false)
            ->assertDontSee('wire:click="create"', false);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Avis en base')
            ->assertDontSee('Ouvrir la qualification')
            ->assertDontSee('Ouvrir la revue');

        $this->get('/avis')->assertForbidden();

        Livewire::test(Shell::class)
            ->dispatch('open-notice', id: $notice->id)
            ->assertSet('noticeId', null);

        Livewire::test(NoticePanel::class, ['noticeId' => $notice->id])
            ->assertForbidden();
    }
}
