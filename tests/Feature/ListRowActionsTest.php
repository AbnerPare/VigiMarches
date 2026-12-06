<?php

namespace Tests\Feature;

use App\Livewire\Notices\Board as NoticesBoard;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Source;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Each row of a list carries its own actions, without opening the drawer first.
 */
class ListRowActionsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_each_notice_of_the_list_can_be_decided(): void
    {
        $notice = $this->notice();

        $this->get('/avis')->assertOk()->assertSee("open-notice-decision', { id: {$notice->id} }", false);
    }

    public function test_the_notice_query_parameter_does_not_move_the_list_page(): void
    {
        $notice = $this->notice();

        Livewire::withQueryParams(['avis' => $notice->id])
            ->test(NoticesBoard::class)
            ->assertSee($notice->object)
            ->assertDontSee('Aucun avis pour le moment.');
    }

    public function test_each_decision_of_the_list_can_be_edited_and_deleted(): void
    {
        $notice = $this->notice();
        $decision = Decision::query()->create([
            'company_id' => app(CompanyDirectory::class)->filinfo()->id,
            'notice_id' => $notice->id,
            'choice' => 'attendre',
            'motive' => 'Attendre le rectificatif.',
            'decided_at' => now(),
        ]);

        $this->get('/decision')
            ->assertOk()
            ->assertSee('wire:click="edit('.$decision->id.')"', false)
            ->assertSee('wire:click="delete('.$decision->id.')"', false);
    }

    public function test_a_manual_source_is_deleted_from_its_row(): void
    {
        $source = Source::query()->create([
            'code' => 'mairie-test',
            'name' => 'Page de la mairie',
            'url' => 'https://mairie.example.test/avis',
            'category' => 'presse',
            'official' => false,
            'collector' => 'html',
        ]);

        Livewire::test(NoticesBoard::class)
            ->assertSee('wire:click="delete('.$source->id.')"', false)
            ->call('delete', $source->id);

        $this->assertModelMissing($source);
    }

    private function notice(): Notice
    {
        return Notice::query()->create([
            'fingerprint' => 'ref:ROW-ACTIONS-1',
            'kind' => 'avis',
            'object' => 'Impression des supports de la campagne',
            'published_on' => now()->toDateString(),
        ]);
    }
}
