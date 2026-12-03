<?php

namespace Tests\Feature;

use App\Livewire\Intelligence\Board;
use App\Models\AiCall;
use App\Models\AiProposal;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Qualification;
use App\Services\Ai\NoticePrequalifier;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class AiWorkshopTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    private const QUOTE = 'Production de films institutionnels pour la commune';

    protected function setUp(): void
    {
        parent::setUp();

        config(['vigimarches.ai.flash.key' => 'cle-de-test', 'vigimarches.ai.monthly_usd' => 40, 'vigimarches.ai.flash.daily_calls' => 200]);
        app(CompanyDirectory::class)->saveProfile($this->company(), [
            'domains' => ['Audiovisuel'],
            'keywords' => ['films institutionnels'],
            'regions' => [],
            'approvals' => [],
            'amount_min' => 1000000,
            'amount_max' => 90000000,
        ]);
    }

    public function test_a_quoted_answer_becomes_a_pending_proposal_and_its_cost_is_logged(): void
    {
        $notice = $this->notice();
        $this->fakeGemini(['verdict' => 'retenir', 'confiance' => 82, 'motif' => 'Le domaine audiovisuel est celui du profil.', 'citation' => self::QUOTE]);

        $result = app(NoticePrequalifier::class)->run($this->company());

        $this->assertSame(['proposed' => 1, 'dropped' => 0, 'stopped' => null], $result);
        $proposal = AiProposal::query()->sole();
        $this->assertSame($notice->id, $proposal->notice_id);
        $this->assertSame('retenir', $proposal->verdict);
        $this->assertSame(82, $proposal->confidence);
        $this->assertSame(AiProposal::PENDING, $proposal->status);
        $this->assertSame([1200, 90], [$proposal->call->input_tokens, $proposal->call->output_tokens]);
        $this->assertNull(Qualification::query()->first());

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return $request->hasHeader('x-goog-api-key', 'cle-de-test')
                && ! str_contains($request->url(), 'cle-de-test')
                && str_contains($body, 'films institutionnels')
                && ! str_contains($body, '90000000');
        });
    }

    public function test_an_answer_quoting_nothing_written_in_the_notice_is_dropped(): void
    {
        $this->notice();
        $this->fakeGemini(['verdict' => 'retenir', 'confiance' => 95, 'motif' => 'Marché idéal.', 'citation' => 'Le budget est de cinq cents millions']);

        $result = app(NoticePrequalifier::class)->run($this->company());

        $this->assertSame(1, $result['dropped']);
        $this->assertSame(0, AiProposal::query()->count());
        $this->assertSame(1, AiCall::query()->count());
    }

    public function test_nothing_is_sent_past_the_monthly_ceiling_or_the_daily_limit(): void
    {
        $this->notice();
        Http::fake();
        $spent = AiCall::query()->create([
            'company_id' => $this->company()->id, 'task' => 'revue', 'lane' => 'haiku', 'model' => 'claude-haiku-5-5',
            'cost_millionths' => 40_000_000, 'outcome' => AiCall::SUCCEEDED,
        ]);

        $result = app(NoticePrequalifier::class)->run($this->company());
        $this->assertSame(__('intelligence.reason_ceiling'), $result['stopped']);

        $spent->delete();
        config(['vigimarches.ai.flash.daily_calls' => 0]);
        $result = app(NoticePrequalifier::class)->run($this->company());
        $this->assertSame(__('intelligence.reason_daily'), $result['stopped']);

        Http::assertNothingSent();
    }

    public function test_accepting_writes_the_qualification_and_rejecting_writes_nothing(): void
    {
        $kept = $this->proposal($this->notice(), 'retenir');
        $dropped = $this->proposal($this->notice('ref:IA-DEUX'), 'ecarter');

        Livewire::test(Board::class)
            ->call('accept', $kept->id)
            ->assertSee('retenu dans Qualification')
            ->call('reject', $dropped->id);

        $qualification = Qualification::query()->where('notice_id', $kept->notice_id)->sole();
        $this->assertSame('retenu', $qualification->status);
        $this->assertNotNull($qualification->validated_at);
        $this->assertStringContainsString(self::QUOTE, $qualification->justification);
        $this->assertSame(AiProposal::ACCEPTED, $kept->fresh()->status);
        $this->assertSame(auth()->id(), $kept->fresh()->decided_by);
        $this->assertSame(AiProposal::REJECTED, $dropped->fresh()->status);
        $this->assertFalse(Qualification::query()->where('notice_id', $dropped->notice_id)->exists());

        Livewire::test(Board::class)->call('accept', $kept->id)->assertNotFound();
    }

    public function test_a_proposal_of_another_company_cannot_be_seen_or_decided(): void
    {
        $other = Company::query()->create(['name' => 'Maison voisine', 'slug' => 'voisine', 'schema_name' => 'voisine']);
        $foreign = AiProposal::query()->create([
            'company_id' => $other->id, 'notice_id' => $this->notice()->id, 'task' => 'qualification',
            'verdict' => 'retenir', 'motive' => 'Motif de la maison voisine', 'quote' => self::QUOTE,
        ]);

        Livewire::test(Board::class)
            ->assertDontSee('Motif de la maison voisine')
            ->call('accept', $foreign->id)
            ->assertNotFound();

        $this->assertSame(AiProposal::PENDING, AiProposal::acrossCompanies()->find($foreign->id)->status);
    }

    public function test_the_workshop_shows_proposals_and_the_command_runs_without_a_session(): void
    {
        $this->proposal($this->notice(), 'retenir');

        $this->get('/intelligence')
            ->assertOk()
            ->assertSee('Atelier IA')
            ->assertSee('1 à valider')
            ->assertSee(self::QUOTE);

        auth()->logout();
        $this->fakeGemini(['verdict' => 'ecarter', 'confiance' => 40, 'motif' => 'Hors domaine.', 'citation' => 'Fourniture de mobilier de bureau']);
        $this->notice('ref:IA-MOBILIER', 'Fourniture de mobilier de bureau');

        $this->artisan('vigimarches:ia-qualifier')->assertSuccessful();

        $this->assertSame(2, AiProposal::query()->count());
    }

    private function company(): Company
    {
        return app(CompanyDirectory::class)->filinfo();
    }

    private function notice(string $fingerprint = 'ref:IA-UN', string $object = self::QUOTE.' de Koudougou'): Notice
    {
        return Notice::query()->create([
            'fingerprint' => $fingerprint,
            'kind' => 'avis',
            'object' => $object,
            'authority' => 'Commune de Koudougou',
            'deadline_on' => now()->addDays(10)->toDateString(),
        ]);
    }

    private function proposal(Notice $notice, string $verdict): AiProposal
    {
        return AiProposal::query()->create([
            'company_id' => $this->company()->id,
            'notice_id' => $notice->id,
            'task' => 'qualification',
            'verdict' => $verdict,
            'confidence' => 70,
            'motive' => 'Motif proposé.',
            'quote' => self::QUOTE,
        ]);
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private function fakeGemini(array $answer): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode($answer, JSON_UNESCAPED_UNICODE)]]]]],
                'usageMetadata' => ['promptTokenCount' => 1200, 'candidatesTokenCount' => 90],
            ]),
        ]);
    }
}
