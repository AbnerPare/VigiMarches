<?php

namespace Tests\Feature;

use App\Livewire\Steering\Board;
use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\WorkTask;
use App\Services\Dashboard\SteeringStatistics;
use App\Services\Qualification\CompanyDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

class SteeringTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    private CarbonImmutable $today;

    private int $companyId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->today = CarbonImmutable::parse('2026-12-03', config('vigimarches.timezone'))->startOfDay();
        $this->travelTo($this->today->setTime(12, 0));
        $this->companyId = (int) app(CompanyDirectory::class)->filinfo()->id;
    }

    public function test_the_funnel_counts_the_period_and_compares_with_the_previous_one(): void
    {
        $notice = $this->notice('A', '2026-11-20');
        $this->notice('B', '2026-11-25');
        $this->notice('C', '2026-08-01');
        Decision::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'choice' => 'repondre', 'decided_at' => '2026-11-26 10:00:00']);
        BidResponse::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'title' => 'Offre A', 'status' => 'proposee']);

        $funnel = collect(app(SteeringStatistics::class)->funnel($this->companyId, '30j', $this->today))->keyBy('key');

        $this->assertSame(2, $funnel['notices']['count']);
        $this->assertSame(0, $funnel['notices']['previous']);
        $this->assertNull($funnel['notices']['rate']);
        $this->assertSame(1, $funnel['decided']['count']);
        $this->assertSame(1, $funnel['responses']['count']);
        $this->assertSame(100, $funnel['responses']['rate']);
        $this->assertSame(0, $funnel['won']['previous']);
        $this->assertSame(0, $funnel['won']['rate']);
    }

    public function test_success_rate_ignores_fruitless_results_and_groups_motives(): void
    {
        foreach ([['attribue', null], ['rejete', 'Offre trop chère.'], ['rejete', 'offre trop chère'], ['rejete', 'Pièce manquante'], ['infructueux', null]] as [$result, $motive]) {
            Outcome::query()->create(['company_id' => $this->companyId, 'object' => 'Marché', 'result' => $result, 'motive' => $motive, 'published_on' => '2026-11-15']);
        }

        $success = app(SteeringStatistics::class)->success($this->companyId, '90j', $this->today);

        $this->assertSame([1, 3, 1], [$success['won'], $success['lost'], $success['fruitless']]);
        $this->assertSame(25, $success['rate']);
        $this->assertSame('Offre trop chère', $success['motives'][0]['label']);
        $this->assertSame(2, $success['motives'][0]['count']);
    }

    public function test_the_whole_history_has_no_previous_period(): void
    {
        $window = app(SteeringStatistics::class)->window('tout', $this->today);

        $this->assertNull($window['start']);
        $this->assertNull($window['previousStart']);
        $this->assertNull(app(SteeringStatistics::class)->funnel($this->companyId, 'tout', $this->today)[0]['delta']);
    }

    public function test_pending_work_lists_late_tasks_only(): void
    {
        $notice = $this->notice('T', '2026-11-01');

        foreach ([['Caution', '2026-11-30', 'a_faire'], ['Plus tard', '2026-12-20', 'a_faire'], ['Faite', '2026-11-01', 'faite']] as [$label, $due, $status]) {
            WorkTask::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'label' => $label, 'due_on' => $due, 'status' => $status]);
        }

        $pending = app(SteeringStatistics::class)->pending($this->companyId, $this->today);

        $this->assertSame(1, $pending['lateTasks']);
        $this->assertSame('Caution', $pending['tasks'][0]['label']);
    }

    public function test_the_page_switches_period_and_rejects_unknown_ones(): void
    {
        $this->get('/pilotage')->assertOk()->assertSee('Entonnoir commercial')->assertSee('À traiter maintenant');

        Livewire::test(Board::class)
            ->assertSet('period', '90j')
            ->set('period', '12m')
            ->assertSet('period', '12m')
            ->set('period', 'n-importe')
            ->assertSet('period', '90j');
    }

    public function test_the_page_draws_charts_and_pending_work_when_data_exists(): void
    {
        $notice = $this->notice('D', now()->subDays(3)->toDateString());
        $notice->update(['deadline_on' => now()->addDays(4)->toDateString()]);
        Decision::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'choice' => 'repondre', 'decided_at' => now()->subDays(2)]);
        BidResponse::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'title' => 'Offre D', 'status' => 'proposee']);
        Outcome::query()->create(['company_id' => $this->companyId, 'object' => 'Marché D', 'result' => 'rejete', 'motive' => 'Offre trop chère', 'published_on' => now()->subDay()->toDateString()]);
        WorkTask::query()->create(['company_id' => $this->companyId, 'notice_id' => $notice->id, 'label' => 'Déposer la caution', 'due_on' => now()->subDay()->toDateString(), 'status' => 'a_faire']);

        $this->get('/pilotage')
            ->assertOk()
            ->assertSee('Offre trop chère')
            ->assertSee('Répondre')
            ->assertSee('Déposer la caution')
            ->assertSee('Réponses à valider')
            ->assertSee('Avis D')
            ->assertSee('J-4');

        $this->get('/pilotage/export?periode=tout')->assertOk();
    }

    public function test_the_export_is_a_word_report(): void
    {
        $response = $this->get('/pilotage/export?periode=30j');

        $response->assertOk();
        $this->assertStringContainsString('.docx', (string) $response->headers->get('content-disposition'));
    }

    private function notice(string $key, string $publishedOn): Notice
    {
        return Notice::query()->create(['fingerprint' => 'ref:'.$key, 'kind' => 'avis', 'object' => 'Avis '.$key, 'published_on' => $publishedOn]);
    }
}
