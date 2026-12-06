<?php

namespace Tests\Feature;

use App\Enums\SourceCategory;
use App\Enums\UserRole;
use App\Livewire\Notices\Board as NoticesBoard;
use App\Livewire\Relais\Queue;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\RelaisReport;
use App\Models\Source;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Relais\RelaisPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Field photos: a list with actions, and a validation that turns the photo into a notice.
 */
class RelaisQueueTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_the_list_shows_pending_photos_with_their_actions(): void
    {
        $pending = $this->report(['place' => 'Mairie de Koudougou', 'note' => 'Avis de construction d’un marché']);
        $this->report(['place' => 'Préfecture de Kaya', 'status' => RelaisReport::REJECTED]);

        Livewire::test(Queue::class)
            ->assertSee('Mairie de Koudougou')
            ->assertSee('Valider et créer l’avis')
            ->assertSee('Rejeter')
            ->assertSee('Supprimer')
            ->assertDontSee('Préfecture de Kaya')
            ->set('state', '')
            ->assertSee('Préfecture de Kaya')
            ->set('search', 'kaya')
            ->assertDontSee('Mairie de Koudougou');

        $this->assertTrue($pending->isPending());
    }

    public function test_the_menu_leads_validators_to_the_list_and_correspondents_to_the_form(): void
    {
        $this->get('/avis')->assertSee('href="'.url('/relais/suivi').'"', false);
        $this->get('/relais/suivi')->assertSee('Transmettre un avis');

        $relay = User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Relais)]);
        $this->actingAs($relay)->get('/relais')
            ->assertOk()
            ->assertSee('href="'.url('/relais').'"', false)
            ->assertDontSee('href="'.url('/relais/suivi').'"', false);
    }

    public function test_the_add_button_opens_a_drawer_that_stores_the_photo(): void
    {
        $queue = Livewire::test(Queue::class)
            ->call('create')
            ->assertSet('drawer', true)
            ->assertSee('Transmettre un avis')
            ->call('save')
            ->assertHasErrors(['photo' => 'required'])
            ->set('photo', UploadedFile::fake()->create('piege.html', 1, 'text/html'))
            ->call('save')
            ->assertHasErrors('photo')
            ->set('photo', UploadedFile::fake()->image('affiche.jpg', 40, 40))
            ->set('place', 'Mairie de Kaya')
            ->set('note', 'Avis de recrutement d’une agence')
            ->call('save')
            ->assertHasNoErrors();

        $report = RelaisReport::query()->sole();
        $this->assertSame('Mairie de Kaya', $report->place);
        $this->assertSame(RelaisReport::RECEIVED, $report->status);
        Storage::disk('local')->assertExists($report->path);
        $queue->assertSet('editingId', $report->id)
            ->assertSet('object', 'Avis de recrutement d’une agence')
            ->assertSee('Relais enregistré. Complétez l’avis pour le valider');
    }

    public function test_the_mobile_form_refuses_a_file_that_is_not_a_photo(): void
    {
        $this->postJson('/relais', ['photo' => UploadedFile::fake()->create('piege.svg', 1, 'image/svg+xml')])
            ->assertJsonValidationErrors('photo');
        $this->postJson('/relais', ['photo' => UploadedFile::fake()->image('affiche.png'), 'place' => 'Dori'])
            ->assertOk()
            ->assertJson(['stored' => true]);

        $this->assertSame('Dori', RelaisReport::query()->sole()->place);
    }

    public function test_a_link_opens_the_relais_even_when_it_is_already_handled(): void
    {
        $reports = collect(range(1, 3))->map(fn (int $i) => $this->report(['place' => 'Lieu '.$i, 'status' => RelaisReport::REJECTED]));

        $this->get('/relais/suivi?relais='.$reports[2]->id)
            ->assertOk()
            ->assertSee('Lieu 1')
            ->assertSee('Photo envoyée par le relais');
    }

    public function test_validating_creates_a_notice_marked_as_relais(): void
    {
        $report = $this->report(['place' => 'Mairie de Koudougou', 'note' => 'Construction d’un marché à bétail']);

        Livewire::test(Queue::class)
            ->call('open', $report->id)
            ->assertSet('object', 'Construction d’un marché à bétail')
            ->set('object', '')
            ->call('save')
            ->assertHasErrors('object')
            ->set('object', 'Construction d’un marché à bétail à Koudougou')
            ->set('authority', 'Mairie de Koudougou')
            ->set('deadlineOn', '2027-01-15')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('status', 'Relais validé. L’avis est ajouté à la liste des avis.');

        $report->refresh();
        $notice = Notice::query()->sole();
        $this->assertSame(RelaisReport::VALIDATED, $report->status);
        $this->assertSame($notice->id, $report->notice_id);
        $this->assertSame('Mairie de Koudougou', $notice->authority);
        $this->assertSame('2027-01-15', $notice->deadline_on->toDateString());
        $this->assertSame('Relais terrain', $notice->sightings()->sole()->source->name);
        $this->assertFalse(Source::query()->where('code', RelaisPublisher::SOURCE_CODE)->sole()->active);

        Livewire::test(NoticesBoard::class)
            ->assertSee('Signalé par un relais terrain', false)
            ->assertSee('Relais terrain');
    }

    public function test_a_photo_with_a_known_reference_joins_the_collected_notice(): void
    {
        $source = Source::query()->create([
            'code' => 'dgcmef', 'name' => 'Quotidien', 'category' => SourceCategory::Etat,
            'url' => 'https://dgcmef.test', 'collector' => 'html', 'official' => true,
        ]);
        $notice = Notice::query()->create(['fingerprint' => 'ref:2026-014/MAT', 'kind' => 'avis', 'reference' => '2026-014/MAT', 'object' => 'Fournitures de bureau']);
        NoticeSighting::query()->create(['notice_id' => $notice->id, 'source_id' => $source->id, 'url' => 'https://dgcmef.test/1', 'retrieved_at' => now()]);
        $report = $this->report();

        Livewire::test(Queue::class)
            ->call('open', $report->id)
            ->set('object', 'Fournitures de bureau (affiche)')
            ->set('reference', ' 2026-014/mat ')
            ->call('save')
            ->assertSet('status', 'Relais validé. L’avis existait déjà : la photo du relais y est ajoutée comme source.');

        $this->assertSame(1, Notice::query()->count());
        $this->assertSame('Fournitures de bureau', $notice->fresh()->object);
        $this->assertSame(2, $notice->sightings()->count());
    }

    public function test_a_duplicate_reuses_the_notice_of_the_first_photo(): void
    {
        $first = $this->report(['place' => 'Mairie', 'note' => 'Avis pistes rurales']);
        app(RelaisPublisher::class)->publish($first, ['object' => 'Réhabilitation de pistes rurales', 'authority' => 'Mairie de Réo']);
        $copy = $this->report(['place' => 'Mairie', 'note' => 'Avis pistes rurales', 'status' => RelaisReport::DUPLICATE, 'duplicate_of' => $first->id]);

        Livewire::test(Queue::class)
            ->assertSee('Doublon possible')
            ->call('open', $copy->id)
            ->assertSet('object', 'Réhabilitation de pistes rurales')
            ->assertSee('valider ajoute cette photo au même avis')
            ->call('save');

        $this->assertSame(1, Notice::query()->count());
        $this->assertSame($first->fresh()->notice_id, $copy->fresh()->notice_id);
    }

    public function test_rejecting_keeps_the_photo_without_notice(): void
    {
        $report = $this->report();

        Livewire::test(Queue::class)->call('reject', $report->id)->assertSet('status', 'Relais rejeté. Aucun avis n’est créé.');

        $this->assertSame(RelaisReport::REJECTED, $report->fresh()->status);
        $this->assertSame(0, Notice::query()->count());

        Livewire::test(Queue::class)->call('reject', $report->id)->assertSet('status', 'Ce relais est déjà traité.');
    }

    public function test_deleting_removes_the_photo_and_the_relais_source_but_keeps_the_notice(): void
    {
        $report = $this->report();
        $notice = app(RelaisPublisher::class)->publish($report, ['object' => 'Travaux de forage']);

        Livewire::test(Queue::class)->call('open', $report->id)->call('delete', $report->id)->assertSet('drawer', false);

        $this->assertModelMissing($report);
        Storage::disk('local')->assertMissing($report->path);
        $this->assertModelExists($notice);
        $this->assertSame(0, $notice->sightings()->count());
    }

    public function test_the_photo_is_served_only_as_an_image_to_validators(): void
    {
        $report = $this->report();
        $script = $this->report(['path' => 'relais/piege.html']);
        Storage::disk('local')->put('relais/piege.html', '<script>alert(1)</script>');

        $this->get(route('relais.photo', $report))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('relais.photo', $script))->assertNotFound();

        $relay = User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Relais)]);
        $this->actingAs($relay)->get(route('relais.photo', $report))->assertForbidden();
        $this->actingAs($relay)->get('/relais/suivi')->assertForbidden();
        $this->actingAs($relay)->delete('/relais/suivi/'.$report->id)->assertForbidden();
        $this->assertModelExists($report);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function report(array $attributes = []): RelaisReport
    {
        $path = $attributes['path'] ?? UploadedFile::fake()->image('affiche.png', 20, 20)->store('relais', 'local');

        return RelaisReport::query()->create([
            'path' => $path,
            'place' => 'Mairie',
            'note' => 'Avis affiché',
            'status' => RelaisReport::RECEIVED,
            ...$attributes,
        ]);
    }
}
