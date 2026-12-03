<?php

namespace Tests\Feature;

use App\Livewire\Drawers\Shell;
use App\Livewire\HeaderSearch;
use App\Models\BidResponse;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Regulation;
use App\Services\Ai\Embedder;
use App\Services\Search\NoticeSearch;
use App\Services\Search\SemanticIndex;
use App\Support\EmbeddingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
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
        $client = new ClientFake;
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

    public function test_each_record_type_sends_only_its_describing_fields(): void
    {
        $regulation = new Regulation(['title' => 'Code des marchés', 'source' => 'ARCOP', 'summary' => 'Délais de recours', 'body' => 'Article 1']);
        $outcome = new Outcome(['object' => 'Gardiennage', 'authority' => 'ENSP', 'winner_name' => 'SOGES', 'result' => 'attribue']);
        $response = new BidResponse(['title' => 'Offre gardiennage', 'source_text' => 'Texte de l’avis', 'document_path' => 'reponses/secret.pdf']);
        $company = new Company(['name' => 'Filinfo', 'profile' => ['domains' => ['communication'], 'keywords' => ['radio', ''], 'regions' => ['Centre']]]);

        $this->assertSame("Code des marchés\nSource : ARCOP\nRésumé : Délais de recours\nArticle 1", $regulation->embeddingText());
        $this->assertSame("Gardiennage\nAutorité contractante : ENSP\nAttributaire : SOGES", $outcome->embeddingText());
        $this->assertSame("Offre gardiennage\nTexte de l’avis", $response->embeddingText());
        $this->assertStringNotContainsString('secret', $response->embeddingText());
        $this->assertSame("Domaines : communication\nMots-clés : radio", $company->embeddingText());
        $this->assertSame('', (new Regulation)->embeddingText());
    }

    public function test_responses_are_embedded_only_when_allowed(): void
    {
        config(['vigimarches.ai.embedding_private' => false]);

        $this->assertNotContains(EmbeddingCatalog::RESPONSE, EmbeddingCatalog::enabled());
        $this->assertContains(EmbeddingCatalog::NOTICE, EmbeddingCatalog::enabled());
        $this->assertTrue(EmbeddingCatalog::isPrivate(EmbeddingCatalog::RESPONSE));

        config(['vigimarches.ai.embedding_private' => true]);

        $this->assertSame(EmbeddingCatalog::all(), EmbeddingCatalog::enabled());
        $this->assertSame(EmbeddingCatalog::OUTCOME, EmbeddingCatalog::typeOf(new Outcome));
    }

    public function test_the_command_refuses_an_unknown_type(): void
    {
        $this->artisan('vigimarches:embeddings', ['--type' => ['notice', 'cv']])
            ->expectsOutputToContain('Type inconnu : cv')
            ->assertExitCode(2);
    }

    public function test_company_records_are_never_compared_across_companies(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(SemanticIndex::class)->nearest(EmbeddingCatalog::OUTCOME, [1.0, 0.0], 5);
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
