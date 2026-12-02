<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Source;
use App\Services\Collection\CollectedNotice;
use App\Services\Collection\CollectionResult;
use App\Services\Collection\EditionReader;
use App\Services\Collection\NoticeStore;
use App\Services\Ocr\OcrRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class CollectSourcesTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    public function test_collection_stores_the_official_edition_and_one_notice_seen_twice(): void
    {
        Http::fake([
            'https://secop-gateway.finances.bf/*' => Http::response([
                'content' => [[
                    'id' => 28,
                    'titre' => 'Quotidien n°4542 – Lundi 30 novembre 2026',
                    'pdfs' => [['rang' => 1]],
                    'datePublication' => '2026-11-30T08:00:00',
                ]],
                'last' => true,
            ]),
            'https://www.dgcmef.gov.bf/*' => Http::response('indisponible', 503),
            'https://www.arcop.bf/*' => Http::response('<h2><a href="https://www.arcop.bf/appels-doffres/plan/">Plan de passation des marchés 2026</a></h2>'),
            'https://www.faso-marches.com.bf/*' => Http::response(<<<'HTML'
                <div class="marche-card">
                  <span class="badge badge-orange">Demande de prix</span>
                  <span class="badge badge-date">30/11/2026</span>
                  <div class="marche-card-title">Acquisition de matériel</div>
                  <div class="marche-card-autorite">COMMUNE DE OUAGADOUGOU</div>
                  <i class="fas fa-hashtag"></i><span>N° 2026-01/CO/PRCP</span>
                  <i class="fas fa-newspaper"></i><span>Quotidien n°4542</span>
                  <a href="/marches/1088/">Voir détail</a>
                </div>
            HTML),
            '*' => Http::response('<html></html>'),
        ]);

        $this->artisan('vigimarches:collect')->assertSuccessful();

        $secop = Source::query()->where('code', 'secop')->first();
        $dgcmef = Source::query()->where('code', 'dgcmef')->first();

        $this->assertNotNull($secop->last_collected_at);
        $this->assertNull($secop->last_error);
        $this->assertNotNull($dgcmef->last_error);
        $this->assertDatabaseHas('editions', [
            'source_id' => $secop->id,
            'number' => 4542,
        ]);

        $notice = Notice::query()->where('reference', 'N° 2026-01/CO/PRCP')->first();
        $this->assertNotNull($notice);
        $this->assertNull($notice->deadline_on);
        $this->assertSame(4542, $notice->quotidien_number);
        $this->assertNotNull($notice->sightings()->where('source_id', Source::query()->where('code', 'fasomarches')->value('id'))->first()->edition_id);
        $this->assertSame(1, Notice::query()->where('reference', 'N° 2026-01/CO/PRCP')->count());
        $this->assertNull($notice->requirements);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'service=revue-ms')
                && str_contains($request->url(), 'page=0');
        });
    }

    public function test_a_different_wording_is_kept_as_a_discrepancy(): void
    {
        $source = Source::query()->create([
            'code' => 'journal',
            'name' => 'Journal',
            'category' => 'presse',
            'url' => 'https://journal.test/avis',
            'collector' => 'html',
            'official' => false,
            'active' => true,
        ]);
        $official = Source::query()->create([
            'code' => 'ministere',
            'name' => 'Ministère',
            'category' => 'etat',
            'url' => 'https://ministere.test/avis',
            'collector' => 'html',
            'official' => true,
            'active' => true,
        ]);

        $store = app(NoticeStore::class);
        $first = new CollectedNotice('Acquisition de matériel', 'https://journal.test/1', reference: 'N° 2026-01/CO/PRCP');
        $second = new CollectedNotice('Achat de fournitures', 'https://ministere.test/1', reference: 'N°  2026-01/CO/PRCP');

        $store->save($source, new CollectionResult([], [$first]));
        $store->save($official, new CollectionResult([], [$second]));

        $notice = Notice::query()->where('fingerprint', $second->fingerprint())->first();
        $this->assertSame('Achat de fournitures', $notice->object);
        $this->assertSame(1, Notice::query()->count());
        $this->assertSame(
            'Cette source diffère de la fiche retenue.',
            $notice->sightings()->where('source_id', $source->id)->value('discrepancy'),
        );
    }

    public function test_a_pdf_without_a_text_layer_stays_empty_until_ocr_is_installed(): void
    {
        if (app(OcrRunner::class)->ocrmypdf() !== null) {
            $this->markTestSkipped('OCR is installed on this machine.');
        }

        $reading = app(EditionReader::class)->read('%PDF-1.4 not a real document');

        $this->assertNull($reading->text);
        $this->assertSame('illisible', $reading->status);
        $this->assertSame('Le PDF n’a pas de couche de texte, et l’OCR n’est pas installé.', $reading->note);
    }

    public function test_a_newspaper_page_can_be_added_and_is_listed(): void
    {
        $this->post('/avis/sources', [
            'name' => 'Sidwaya',
            'url' => 'https://www.sidwaya.info/marches',
            'category' => 'presse',
        ])->assertRedirect('/avis');

        $this->assertDatabaseHas('sources', [
            'name' => 'Sidwaya',
            'collector' => 'html',
            'category' => 'presse',
        ]);
        $this->assertFalse((bool) Source::query()->where('name', 'Sidwaya')->value('official'));

        $this->get('/avis')->assertOk()->assertSee('Sidwaya')->assertSee('SECOP');
    }

    public function test_the_submission_file_written_in_the_notice_is_stored(): void
    {
        Http::fake([
            'https://secop-gateway.finances.bf/*' => Http::response(['content' => [], 'last' => true]),
            'https://www.dgcmef.gov.bf/*' => Http::response('', 200),
            'https://www.arcop.bf/*' => Http::response('<html></html>'),
            'https://www.faso-marches.com.bf/marches/1088/texte/' => Http::response(<<<'HTML'
                <div style="white-space:pre-wrap;">devront produire un dossier composé de :
                a) Une lettre de demande d'inscription adressée au responsable
                b) Une copie du Registre de commerce et de crédit mobilier
                NB : un seul dossier.</div>
            HTML),
            'https://www.faso-marches.com.bf/*' => Http::response(<<<'HTML'
                <div class="marche-card">
                  <span class="badge badge-orange">Avis</span>
                  <div class="marche-card-title">Constitution d'une base</div>
                  <div class="marche-card-autorite">COMMUNE</div>
                  <i class="fas fa-hashtag"></i><span>N° 2026-01/CO/PRCP</span>
                  <a href="/marches/1088/">Voir détail</a>
                </div>
            HTML),
            '*' => Http::response('<html></html>'),
        ]);

        $this->artisan('vigimarches:collect')->assertSuccessful();

        $notice = Notice::query()->where('reference', 'N° 2026-01/CO/PRCP')->first();

        $this->assertSame([
            ['kind' => 'remettre', 'label' => 'Une lettre de demande d\'inscription adressée au responsable'],
            ['kind' => 'remettre', 'label' => 'Une copie du Registre de commerce et de crédit mobilier'],
        ], $notice->requirements);

        $this->get('/avis?avis='.$notice->id)->assertOk()->assertSee('Une lettre de demande d\'inscription adressée au responsable');
    }
}
