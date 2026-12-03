<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Home\Dashboard;
use App\Models\Notice;
use App\Services\Dashboard\HomeStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministrator;
use Tests\TestCase;

/**
 * Home dashboard: headline cards, timeline, sortable breakdown and deadlines.
 */
class HomeDashboardTest extends TestCase
{
    use ActsAsAdministrator;
    use RefreshDatabase;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();

        $this->today = CarbonImmutable::parse('2026-12-03', config('vigimarches.timezone'));
        $this->notice('a', 'avis', '2026-12-01', 'Demande de prix', '2026-12-05', 'Mairie de Nanoro');
        $this->notice('b', 'avis', '2026-11-20', 'Appel d’offres', '2026-12-20', 'MAIRIE DE NANORO');
        $this->notice('c', 'resultat', '2026-11-20', "Appel d'Offres", '2026-11-01', null);
        $this->notice('d', 'plan', '2026-06-15', null, null, 'ARCOP');
    }

    public function test_timeline_buckets_follow_the_period(): void
    {
        $statistics = new HomeStatistics;

        $days = $statistics->timeline('30j', $this->today);
        $this->assertSame('day', $days['unit']);
        $this->assertCount(30, $days['buckets']);
        $this->assertSame(3, $days['total']);
        $this->assertSame(2, $days['max']);

        $months = $statistics->timeline('12m', $this->today);
        $this->assertSame('month', $months['unit']);
        $this->assertCount(12, $months['buckets']);
        $this->assertSame(4, $months['total']);
        $this->assertSame('Décembre 2026', end($months['buckets'])['label']);
    }

    public function test_breakdown_merges_spellings_and_sorts(): void
    {
        $statistics = new HomeStatistics;

        $byProcedure = $statistics->breakdown('procedure', 'desc', 'tout', $this->today);
        $this->assertSame(["Appel d'offres", 'Demande de prix', 'Non précisé'], array_column($byProcedure['rows'], 'label'));
        $this->assertSame([2, 1, 1], array_column($byProcedure['rows'], 'count'));
        $this->assertSame(50.0, $byProcedure['rows'][0]['share']);

        $ascending = $statistics->breakdown('type', 'asc', 'tout', $this->today);
        $this->assertSame(['Plan', 'Résultat', 'Avis'], array_column($ascending['rows'], 'label'));

        $alphabetical = $statistics->breakdown('type', 'alpha', '30j', $this->today);
        $this->assertSame(['Avis', 'Résultat'], array_column($alphabetical['rows'], 'label'));

        $buyers = $statistics->breakdown('acheteur', 'desc', 'tout', $this->today);
        $this->assertSame(['Mairie de Nanoro', 'ARCOP'], array_column($buyers['rows'], 'label'));
        $this->assertSame(1, $buyers['missing']);
    }

    public function test_breakdown_groups_the_tail_under_others(): void
    {
        foreach (range(1, HomeStatistics::BREAKDOWN_LIMIT + 2) as $index) {
            $this->notice('tail-'.$index, 'avis', '2026-12-02', null, null, 'Acheteur '.$index);
        }

        $rows = (new HomeStatistics)->breakdown('acheteur', 'desc', 'tout', $this->today)['rows'];

        $this->assertCount(HomeStatistics::BREAKDOWN_LIMIT + 1, $rows);
        $this->assertTrue(end($rows)['other']);
    }

    public function test_unknown_breakdown_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new HomeStatistics)->breakdown('montant', 'desc', 'tout', $this->today);
    }

    public function test_deadlines_and_upcoming_notices(): void
    {
        $statistics = new HomeStatistics;

        $segments = collect($statistics->deadlines($this->today)['segments'])->pluck('count', 'key');
        $this->assertSame(['week' => 1, 'month' => 1, 'later' => 0, 'past' => 1], $segments->all());

        $upcoming = $statistics->upcoming($this->today);
        $this->assertSame([2, 17], array_column($upcoming, 'daysLeft'));

        $headline = $statistics->headline($this->today);
        $this->assertSame(4, $headline['notices']);
        $this->assertSame(2, $headline['open']);
        $this->assertSame(1, $headline['dueSoon']);
    }

    public function test_dashboard_renders_and_ignores_unknown_filters(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Analyse des avis')
            ->assertSee('Avis en base')
            ->assertSee('Prochaines échéances');

        Livewire::test(Dashboard::class)
            ->set('dimension', 'procedure')
            ->set('sort', 'alpha')
            ->assertSee('Répartition par procédure')
            ->set('period', 'siecle')
            ->assertSet('period', '90j')
            ->set('dimension', 'montant')
            ->assertSet('dimension', 'type');
    }

    private function notice(string $key, string $kind, ?string $published, ?string $procedure, ?string $deadline, ?string $authority): void
    {
        Notice::query()->create([
            'fingerprint' => 'home:'.$key,
            'kind' => $kind,
            'object' => 'Avis de test '.$key,
            'procedure_type' => $procedure,
            'published_on' => $published,
            'deadline_on' => $deadline,
            'authority' => $authority,
        ]);
    }
}
