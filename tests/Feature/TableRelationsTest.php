<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Decisions\Board as DecisionsBoard;
use App\Livewire\Drawers\Shell;
use App\Livewire\Settings\Board as SettingsBoard;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\WorkTask;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Review\ReminderDispatcher;
use App\Support\Access;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class TableRelationsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_each_company_keeps_its_own_retroplan(): void
    {
        $notice = $this->notice('ref:PLAN-DEUX', '2026-12-20');
        $other = $this->otherCompany();
        WorkTask::query()->create([
            'company_id' => $other->id,
            'notice_id' => $notice->id,
            'label' => 'Dépôt',
            'due_on' => '2026-12-20',
            'status' => 'a_faire',
        ]);
        $company = app(CompanyDirectory::class)->filinfo();
        Decision::query()->create([
            'company_id' => $company->id,
            'notice_id' => $notice->id,
            'choice' => 'repondre',
            'motive' => 'Domaine écrit dans l’avis.',
            'author_name' => 'Abner',
        ]);

        $this->post('/travail/plan/'.$notice->id)->assertRedirect('/travail');

        $this->assertSame(5, WorkTask::query()->where('company_id', $company->id)->count());
        $this->assertSame(1, WorkTask::acrossCompanies()->where('company_id', $other->id)->count());
        $this->assertSame(0, WorkTask::query()->where('company_id', $other->id)->count());
        $this->assertSame($company->id, $company->tasks()->where('label', 'Dépôt')->value('company_id'));
    }

    public function test_deadline_reminders_are_stored_for_each_company(): void
    {
        $day = Carbon::parse('2026-12-10');
        $notice = $this->notice('ref:RAPPEL-DEUX', $day->copy()->addDays(10)->toDateString());
        $company = app(CompanyDirectory::class)->filinfo();
        $other = $this->otherCompany();

        foreach ([$company, $other] as $owner) {
            Qualification::query()->create([
                'company_id' => $owner->id,
                'notice_id' => $notice->id,
                'justification' => 'Domaine écrit dans l’avis.',
                'status' => 'retenu',
            ]);
        }

        auth()->logout();
        $dispatcher = app(ReminderDispatcher::class);

        $this->assertSame(3, $dispatcher->dispatch($company, $day));
        $this->assertSame(3, $dispatcher->dispatch($other, $day));
        $this->assertSame(0, $dispatcher->dispatch($other, $day));
        $this->assertSame(3, Alert::query()->where('company_id', $other->id)->count());
        $this->assertSame(6, $notice->alerts()->count());
    }

    public function test_the_notice_drawer_and_the_decision_board_ignore_other_companies(): void
    {
        $notice = $this->notice('ref:AUTRE-SOCIETE', null);
        $other = $this->otherCompany();
        $foreign = Decision::query()->create([
            'company_id' => $other->id,
            'notice_id' => $notice->id,
            'choice' => 'renoncer',
            'motive' => 'Motif propre à une autre société',
            'author_name' => 'Awa',
        ]);

        Livewire::test(Shell::class)
            ->dispatch('open-notice', id: $notice->id)
            ->call('toggleNoticeLinked', 'decision')
            ->assertSee('Aucune décision pour cet avis.')
            ->assertDontSee('Motif propre à une autre société');

        Livewire::test(DecisionsBoard::class)
            ->call('delete', $foreign->id);

        $this->assertTrue(Decision::acrossCompanies()->whereKey($foreign->id)->exists());
        $this->assertSame($other->id, $foreign->company->id);
        $this->assertSame([], $notice->decisions()->pluck('id')->all());
        $this->assertNull(Decision::query()->find($foreign->id));
    }

    public function test_the_group_alone_carries_the_permissions_of_an_account(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'));

        $user = User::factory()->create();
        $this->assertSame('lecteur', $user->roleSlug());
        $this->assertFalse(Access::allows($user, 'avis.ecrire'));

        $user->group_id = UserGroup::idFor(UserRole::Responsable);
        $this->assertSame('responsable', $user->roleSlug());
        $this->assertSame('Responsable', $user->roleLabel());

        Livewire::test(SettingsBoard::class)
            ->call('deleteGroup', UserGroup::idFor(UserRole::Lecteur))
            ->assertSee('Le groupe Lecteur reçoit les inscriptions publiques');

        $this->expectException(QueryException::class);
        UserGroup::query()->whereKey(UserGroup::idFor(UserRole::Lecteur))->delete();
    }

    private function notice(string $fingerprint, ?string $deadline): Notice
    {
        return Notice::query()->create([
            'fingerprint' => $fingerprint,
            'kind' => 'avis',
            'object' => 'Production audiovisuelle institutionnelle',
            'deadline_on' => $deadline,
        ]);
    }

    private function otherCompany(): Company
    {
        return Company::query()->create([
            'name' => 'Autre maison',
            'slug' => 'autre',
            'schema_name' => 'autre',
        ]);
    }
}
