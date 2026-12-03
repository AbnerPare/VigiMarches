<?php

namespace Tests\Feature;

use App\Livewire\Drawers\Shell;
use App\Livewire\HeaderSearch;
use App\Models\Notice;
use App\Services\Ai\Embedder;
use App\Services\Search\NoticeSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenAI\Contracts\ClientContract;
use OpenAI\Resources\Embeddings;
use OpenAI\Responses\Embeddings\CreateResponse;
use OpenAI\Testing\ClientFake;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class NoticeEmbeddingsTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_the_command_explains_why_embeddings_are_off(): void
    {
        config(['vigimarches.ai.embedding_model' => null]);

        $this->artisan('vigimarches:embeddings')
            ->expectsOutputToContain('INFOMANIAK_AI_EMBEDDING_MODEL')
            ->assertSuccessful();

        config(['vigimarches.ai.embedding_model' => 'bge', 'openai.api_key' => 'cle']);

        $this->artisan('vigimarches:embeddings')
            ->expectsOutputToContain('pgvector')
            ->assertSuccessful();
    }

    public function test_the_embedder_sends_public_text_and_keeps_the_order(): void
    {
        config(['vigimarches.ai.embedding_model' => 'bge']);
        $client = new ClientFake([
            CreateResponse::fake(['data' => [
                ['object' => 'embedding', 'index' => 1, 'embedding' => [0.0, 1.0]],
                ['object' => 'embedding', 'index' => 0, 'embedding' => [1.0, 0.0]],
            ]]),
        ]);
        $this->app->instance(ClientContract::class, $client);

        $vectors = app(Embedder::class)->embed(['gardiennage', 'mobilier']);

        $this->assertSame([[1.0, 0.0], [0.0, 1.0]], $vectors);
        $client->assertSent(Embeddings::class, fn (string $method, array $parameters): bool => $method === 'create'
            && $parameters['model'] === 'bge'
            && $parameters['input'] === ['gardiennage', 'mobilier']);
    }

    public function test_the_notice_text_holds_only_public_fields(): void
    {
        $notice = new Notice([
            'object' => 'Gardiennage des locaux',
            'authority' => 'ENSP',
            'reference' => '2027-01/MS',
            'requirements' => ['Agrément', 'Attestation fiscale'],
        ]);

        $this->assertSame(
            "Gardiennage des locaux\nAutorité contractante : ENSP\nRéférence : 2027-01/MS\nExigences : Agrément ; Attestation fiscale",
            Embedder::text($notice),
        );
    }

    public function test_search_falls_back_to_written_words_without_vectors(): void
    {
        config(['vigimarches.ai.embedding_model' => 'bge', 'openai.api_key' => 'cle']);
        $client = new ClientFake();
        $this->app->instance(ClientContract::class, $client);

        Notice::query()->create(['fingerprint' => 'ref:A', 'kind' => 'avis', 'object' => 'Gardiennage des locaux']);
        Notice::query()->create(['fingerprint' => 'ref:B', 'kind' => 'avis', 'object' => 'Mobilier de bureau']);

        $found = app(NoticeSearch::class)->search('gardiennage');

        $this->assertSame(['Gardiennage des locaux'], $found->pluck('object')->all());
        $client->assertNothingSent();

        Livewire::test(HeaderSearch::class)
            ->set('q', 'mobilier')
            ->assertSee('Mobilier de bureau')
            ->assertDontSee('Gardiennage des locaux');
    }

    public function test_the_similar_panel_is_offered_only_with_vectors(): void
    {
        $notice = Notice::query()->create(['fingerprint' => 'ref:C', 'kind' => 'avis', 'object' => 'Avis sans vecteur']);

        Livewire::test(Shell::class)
            ->dispatch('open-notice', id: $notice->id)
            ->assertSet('noticeId', $notice->id)
            ->assertDontSee(__('drawer.similar'))
            ->call('toggleNoticeLinked', 'similar')
            ->assertSet('noticeLinked', []);
    }
}
