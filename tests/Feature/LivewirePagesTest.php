<?php

namespace Tests\Feature;

use App\Livewire\Accounts\Board as AccountsBoard;
use App\Livewire\Competitors\Board as CompetitorsBoard;
use App\Livewire\Drawers\GroupPanel;
use App\Livewire\Drawers\UserPanel;
use App\Livewire\Settings\Board as SettingsBoard;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Access;
use App\Livewire\Notices\Board as NoticesBoard;
use App\Livewire\OrganizationSelect;
use App\Livewire\Qualification\Board as QualificationBoard;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Qualification;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAdministrator;
use Livewire\Livewire;
use Tests\TestCase;

class LivewirePagesTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_the_screens_render_livewire_and_alpine(): void
    {
        $this->get('/avis')->assertOk()->assertSee('wire:click="collect"', false)->assertSee('x-model="q"', false)->assertSee('js-select2', false);
        $this->get('/qualification')->assertOk()->assertSee('wire:click="propose"', false)->assertSee('Chercher dans la liste')->assertSee('Indisponible')->assertSee('js-select2', false);
        $this->get('/revue')->assertOk()->assertSee('Préparer la revue')->assertSee('Rappels')->assertSee('avant 05:00');
        $this->get('/decision')->assertOk()->assertSee('Enregistrer une décision')->assertSee('La direction doit autoriser')->assertSee('js-select2', false);
        $this->get('/coffre')->assertOk()->assertSee('Ajouter au coffre')->assertSee('30 jours')->assertSee('TVA non applicable')->assertSee('js-select2', false);
        $this->get('/reponses')->assertOk()->assertSee('Préparer une réponse')->assertSee('bloque la validation')->assertSee('js-select2', false);
        $this->get('/travail')->assertOk()->assertSee('15 jours')->assertSee('décision de répondre')->assertSee('js-select2', false);
        $this->get('/parametres')->assertOk()->assertSee('Groupes')->assertSee('Administrateur')->assertSee('Lire');
        $this->get('/concurrents')->assertOk()->assertSee('Les marchés peu concurrentiels');
        $this->get('/opportunites')->assertOk()->assertSee('Aucun marché à faible concurrence')->assertSee('non calculé');
        $this->get('/')->assertOk()
            ->assertSee('x-on:click="open = ! open"', false)
            ->assertSee('headerOrganizationSelector', false)
            ->assertSee('Rechercher')
            ->assertSee('Profil')
            ->assertSee('Déconnexion')
            ->assertSee('fi-theme-switcher', false)
            ->assertSee('aria-label="Clair"', false)
            ->assertSee('aria-label="Sombre"', false)
            ->assertSee('aria-label="Système"', false)
            ->assertDontSee('aria-label="Chat"', false);
        $this->get('/relais')->assertOk()->assertSee('navigator.onLine', false);
    }

    public function test_a_livewire_decision_keeps_or_drops_a_notice(): void
    {
        Notice::query()->create([
            'fingerprint' => 'ref:LIVEWIRE',
            'kind' => 'avis',
            'object' => 'Production audiovisuelle d’une campagne de communication',
        ]);

        Livewire::test(QualificationBoard::class)
            ->call('propose')
            ->assertSee('Production audiovisuelle');

        $qualification = Qualification::query()->first();
        $this->assertGreaterThan(0, $qualification->score);

        Livewire::test(QualificationBoard::class)
            ->call('decide', $qualification->id, 'retenu')
            ->assertSee('Retenu');

        $this->assertSame('retenu', $qualification->fresh()->status);
    }

    public function test_a_livewire_participation_is_stored(): void
    {
        Livewire::test(CompetitorsBoard::class)
            ->set('name', 'Maison A')
            ->set('object', 'Campagne une')
            ->call('save')
            ->assertSee('Pas assez de résultats publiés pour conclure.');
    }

    public function test_an_administrator_creates_and_removes_a_group(): void
    {
        Livewire::test(SettingsBoard::class)
            ->set('name', 'Cellule offre')
            ->call('saveGroup')
            ->assertSee('Le groupe est créé.');

        $group = UserGroup::query()->where('slug', 'cellule-offre')->first();
        $this->assertNotNull($group);

        Livewire::test(SettingsBoard::class)
            ->call('selectGroup', $group->id)
            ->set('grants.avis.lire', true)
            ->set('grants.coffre.lire', false)
            ->call('savePermissions')
            ->assertSee('Les permissions sont enregistrées.');

        $admin = auth()->user();
        $user = User::factory()->create(['role' => $group->slug]);

        $this->assertTrue(Access::allows($user, 'avis.lire'));
        $this->assertFalse(Access::allows($user, 'coffre.lire'));
        $this->actingAs($user)->get('/avis')->assertOk();
        $this->actingAs($user)->get('/coffre')->assertForbidden();
        $this->actingAs($admin);

        Livewire::test(SettingsBoard::class)
            ->call('deleteGroup', UserGroup::query()->where('slug', 'administrateur')->value('id'))
            ->assertSee('ne peut pas être supprimé');

        $user->delete();

        Livewire::test(SettingsBoard::class)->call('deleteGroup', $group->id);

        $this->assertNull($group->fresh());
    }

    public function test_an_administrator_creates_a_user_and_the_list_is_paginated(): void
    {
        Livewire::test(AccountsBoard::class)
            ->set('name', 'Awa Kaboré')
            ->set('email', 'awa@filinfo.test')
            ->set('password', 'motdepasse')
            ->set('role', 'lecteur')
            ->call('save')
            ->assertSee('L’utilisateur est créé.');

        $this->assertDatabaseHas('users', [
            'email' => 'awa@filinfo.test',
            'role' => 'lecteur',
        ]);

        User::factory()->count(15)->create();

        $this->get('/comptes')->assertOk()->assertSee('Page suivante', false)->assertSee('Chercher dans la liste');
    }

    public function test_related_drawers_edit_a_member_and_a_group(): void
    {
        $reader = UserGroup::query()->where('slug', 'lecteur')->firstOrFail();
        $member = User::factory()->create(['role' => $reader->slug, 'group_id' => $reader->id]);

        Livewire::test(SettingsBoard::class)
            ->call('showMembers', $reader->id)
            ->call('openRelated', 'user', $member->id)
            ->assertSet('related', ['type' => 'user', 'id' => $member->id])
            ->call('closeLinked', 'users')
            ->assertSet('related', null);

        Livewire::test(UserPanel::class, ['userId' => $member->id])
            ->set('name', 'Membre renommé')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('related-saved')
            ->assertSee('L’utilisateur est enregistré.');

        $this->assertSame('Membre renommé', $member->fresh()->name);

        Livewire::test(AccountsBoard::class)
            ->call('edit', $member->id)
            ->call('toggleLinked', 'group')
            ->call('openRelated', 'group', $reader->id)
            ->assertSet('related', ['type' => 'group', 'id' => $reader->id])
            ->call('openRelated', 'group', 999999)
            ->assertSet('related', ['type' => 'group', 'id' => $reader->id]);

        Livewire::test(GroupPanel::class, ['groupId' => $reader->id])
            ->set('grants.coffre.lire', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('related-saved');

        $this->assertTrue(Access::allows($member->fresh(), 'coffre.lire'));

        $this->get('/comptes?compte='.$member->id)->assertOk()->assertSee('Membre renommé');
    }

    public function test_the_notice_board_mounts(): void
    {
        Notice::query()->create([
            'fingerprint' => 'ref:M1-BOARD',
            'kind' => 'avis',
            'object' => 'Campaign film',
            'authority' => 'Ministry of communication',
        ]);

        Livewire::test(NoticesBoard::class)
            ->assertSee('Avis')
            ->assertSee('Collecter')
            ->assertSee('Campaign film')
            ->assertSee('Non écrit')
            ->assertSee('SECOP');
    }

    public function test_the_organization_select_changes_the_current_company(): void
    {
        $directory = app(CompanyDirectory::class);
        $filinfo = $directory->filinfo();
        $other = Company::query()->create([
            'name' => 'Partenaire',
            'slug' => 'partenaire',
            'schema_name' => 'partenaire',
        ]);

        Livewire::test(OrganizationSelect::class)
            ->set('companyId', $other->id);

        $this->assertSame($other->id, $directory->current()->id);
        $this->assertNotSame($filinfo->id, $other->id);
    }
}
