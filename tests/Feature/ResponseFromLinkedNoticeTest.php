<?php

namespace Tests\Feature;

use App\Models\BidResponse;
use App\Models\Notice;
use App\Models\VaultItem;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Without pasted text or file, a response checks the pieces already read on its linked notice.
 */
class ResponseFromLinkedNoticeTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_the_pieces_of_the_linked_notice_are_checked_against_the_vault(): void
    {
        $notice = $this->notice([
            ['kind' => 'remettre', 'label' => 'Attestation de situation fiscale'],
            ['kind' => 'remettre', 'label' => 'Liste du personnel clé avec CV'],
            ['kind' => 'retirer', 'label' => 'Dossier d’appel d’offres'],
        ]);
        $this->vault('piece', 'Attestation de situation fiscale');
        $this->vault('tarif', 'Grille 2026');

        $this->post('/reponses', ['notice_id' => $notice->id, 'title' => 'Offre spots radio'])->assertRedirect('/reponses');

        $this->assertSame(['Liste du personnel clé avec CV'], BidResponse::query()->sole()->gaps);
    }

    public function test_a_linked_notice_whose_pieces_were_not_read_is_a_gap(): void
    {
        $notice = $this->notice(null);
        $this->vault('tarif', 'Grille 2026');

        $this->post('/reponses', ['notice_id' => $notice->id, 'title' => 'Offre spots radio'])->assertRedirect('/reponses');

        $this->assertSame(
            ['Les pièces de l’avis lié ne sont pas lues : coller le texte ou déposer le PDF.'],
            BidResponse::query()->sole()->gaps,
        );
    }

    public function test_pasted_text_takes_precedence_over_the_linked_notice(): void
    {
        $notice = $this->notice([['kind' => 'remettre', 'label' => 'Liste du personnel clé avec CV']]);
        $this->vault('tarif', 'Grille 2026');

        $this->post('/reponses', [
            'notice_id' => $notice->id,
            'title' => 'Offre spots radio',
            'source_text' => 'Pièces à fournir : - Agrément de communication audiovisuelle exigé.',
        ])->assertRedirect('/reponses');

        $gaps = BidResponse::query()->sole()->gaps;
        $this->assertNotContains('Liste du personnel clé avec CV', $gaps);
        $this->assertTrue(collect($gaps)->contains(fn (string $gap): bool => str_contains($gap, 'Agrément')));
    }

    /**
     * @param  list<array{kind: string, label: string}>|null  $requirements
     */
    private function notice(?array $requirements): Notice
    {
        return Notice::query()->create([
            'fingerprint' => 'ref:LINKED-RESPONSE',
            'kind' => 'avis',
            'object' => 'Conception de spots radio de sensibilisation',
            'requirements' => $requirements,
        ]);
    }

    private function vault(string $kind, string $label): void
    {
        VaultItem::query()->create([
            'company_id' => app(CompanyDirectory::class)->filinfo()->id,
            'kind' => $kind,
            'label' => $label,
        ]);
    }
}
