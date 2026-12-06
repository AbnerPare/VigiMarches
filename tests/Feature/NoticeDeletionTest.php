<?php

namespace Tests\Feature;

use App\Enums\SourceCategory;
use App\Enums\UserRole;
use App\Livewire\Notices\Board as NoticesBoard;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\Qualification;
use App\Models\RelaisReport;
use App\Models\Source;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Relais\RelaisPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Only a notice entered by mistake from a field relay, with no follow-up, can be deleted.
 */
class NoticeDeletionTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_a_relais_notice_without_follow_up_is_deleted_and_its_photo_returns_to_the_queue(): void
    {
        [$notice, $report] = $this->relaisNotice();
        Qualification::query()->create([
            'company_id' => app(CompanyDirectory::class)->filinfo()->id,
            'notice_id' => $notice->id,
            'justification' => 'Proposée par le profil.',
            'status' => 'proposee',
        ]);

        Livewire::test(NoticesBoard::class)
            ->assertSeeHtml('wire:click="deleteNotice('.$notice->id.')"')
            ->call('deleteNotice', $notice->id)
            ->assertSet('status', 'L’avis est supprimé. La photo du relais revient dans les relais à traiter.');

        $this->assertModelMissing($notice);
        $this->assertSame(0, NoticeSighting::query()->where('notice_id', $notice->id)->count());
        $this->assertSame(0, Qualification::acrossCompanies()->where('notice_id', $notice->id)->count());

        $report->refresh();
        $this->assertSame(RelaisReport::RECEIVED, $report->status);
        $this->assertNull($report->notice_id);
        $this->assertNull($report->reviewed_at);
        $this->assertTrue($report->isPending());
    }

    public function test_a_collected_notice_cannot_be_deleted(): void
    {
        $source = Source::query()->create([
            'code' => 'dgcmef', 'name' => 'Quotidien', 'category' => SourceCategory::Etat,
            'url' => 'https://dgcmef.test', 'collector' => 'html', 'official' => true,
        ]);
        $notice = Notice::query()->create(['fingerprint' => 'ref:2026-020/MC', 'kind' => 'avis', 'reference' => '2026-020/MC', 'object' => 'Production de spots']);
        NoticeSighting::query()->create(['notice_id' => $notice->id, 'source_id' => $source->id, 'url' => 'https://dgcmef.test/2', 'retrieved_at' => now()]);

        Livewire::test(NoticesBoard::class)
            ->assertDontSeeHtml('wire:click="deleteNotice('.$notice->id.')"')
            ->call('deleteNotice', $notice->id)
            ->assertSet('status', 'L’avis vient de la collecte : il reste dans l’historique. Écartez-le dans Qualification s’il ne sert pas.');

        $this->assertModelExists($notice);
    }

    public function test_a_relais_notice_with_a_decision_in_another_company_is_kept(): void
    {
        [$notice] = $this->relaisNotice();
        $other = Company::query()->create(['name' => 'Autre entreprise', 'slug' => 'autre', 'schema_name' => 'autre']);
        Decision::acrossCompanies()->create([
            'company_id' => $other->id,
            'notice_id' => $notice->id,
            'choice' => 'repondre',
            'motive' => 'Dans le domaine.',
            'decided_at' => now(),
        ]);

        Livewire::test(NoticesBoard::class)
            ->assertDontSeeHtml('wire:click="deleteNotice('.$notice->id.')"')
            ->call('deleteNotice', $notice->id)
            ->assertSet('status', 'L’avis a déjà une suite : une décision.');

        $this->assertModelExists($notice);
    }

    public function test_deleting_a_notice_requires_the_permission(): void
    {
        [$notice] = $this->relaisNotice();
        $this->actingAs(User::factory()->create(['group_id' => UserGroup::idFor(UserRole::Responsable)]));

        Livewire::test(NoticesBoard::class)
            ->assertDontSeeHtml('wire:click="deleteNotice(')
            ->call('deleteNotice', $notice->id)
            ->assertForbidden();

        $this->assertModelExists($notice);
    }

    /**
     * @return array{0: Notice, 1: RelaisReport}
     */
    private function relaisNotice(): array
    {
        $report = RelaisReport::query()->create([
            'path' => UploadedFile::fake()->image('affiche.png', 20, 20)->store('relais', 'local'),
            'place' => 'Mairie de Kaya',
            'note' => 'Affiche saisie par erreur',
            'status' => RelaisReport::RECEIVED,
        ]);

        $notice = app(RelaisPublisher::class)->publish($report, ['object' => 'Avis saisi par erreur', 'authority' => 'Mairie de Kaya']);

        return [$notice, $report->refresh()];
    }
}
