<?php

declare(strict_types=1);

namespace App\Livewire\Home;

use App\Services\Dashboard\HomeStatistics;
use App\Services\Qualification\CompanyDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Home dashboard: headline cards, publication timeline, sortable breakdown and deadlines.
 */
class Dashboard extends Component
{
    /** Period of the timeline and the breakdown (key of HomeStatistics::PERIODS). */
    #[Url(as: 'periode', except: '90j')]
    public string $period = '90j';

    /** Breakdown axis (key of HomeStatistics::DIMENSIONS). */
    #[Url(as: 'repartition', except: 'type')]
    public string $dimension = 'type';

    /** Breakdown order (key of HomeStatistics::SORTS). */
    #[Url(as: 'tri', except: 'desc')]
    public string $sort = 'desc';

    public function mount(): void
    {
        $this->normalizeFilters();
    }

    /**
     * Values coming from the URL or the browser are kept only when they are known keys.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['period', 'dimension', 'sort'], true)) {
            $this->normalizeFilters();
        }
    }

    public function render(HomeStatistics $statistics, CompanyDirectory $companies): View
    {
        $today = CarbonImmutable::now(config('vigimarches.timezone'))->startOfDay();
        $user = auth()->user();
        $canNotices = Gate::allows('avis.lire') && Schema::hasTable('notices');
        $company = $companies->current();

        $stages = array_filter([
            'notices' => $canNotices ? ['label' => 'Avis lus', 'href' => url('/avis')] : null,
            'qualified' => Gate::allows('qualification.lire') ? ['label' => 'Avis qualifiés', 'href' => url('/qualification')] : null,
            'decided' => Gate::allows('decision.lire') ? ['label' => 'Décisions de répondre', 'href' => url('/decision')] : null,
            'responses' => Gate::allows('reponses.lire') ? ['label' => 'Réponses préparées', 'href' => url('/reponses')] : null,
            'won' => Gate::allows('resultats.lire') ? ['label' => 'Marchés attribués', 'href' => url('/resultats')] : null,
        ]);

        return view('livewire.home.dashboard', [
            'today' => $today,
            'firstName' => $user === null ? null : strtok((string) $user->name, ' '),
            'company' => $company,
            'canNotices' => $canNotices,
            'headline' => $canNotices ? $statistics->headline($today) : null,
            'timeline' => $canNotices ? $statistics->timeline($this->period, $today) : null,
            'breakdown' => $canNotices ? $statistics->breakdown($this->dimension, $this->sort, $this->period, $today) : null,
            'deadlines' => $canNotices ? $statistics->deadlines($today) : null,
            'upcoming' => $canNotices ? $statistics->upcoming($today, 5) : [],
            'review' => Gate::allows('revue.lire') ? $statistics->review($company->id, $today) : null,
            'stages' => $stages,
            'pipeline' => count($stages) > 1 ? $statistics->pipeline($company->id) : null,
            'periods' => HomeStatistics::PERIODS,
            'dimensions' => HomeStatistics::DIMENSIONS,
            'sorts' => HomeStatistics::SORTS,
        ]);
    }

    private function normalizeFilters(): void
    {
        $this->period = array_key_exists($this->period, HomeStatistics::PERIODS) ? $this->period : '90j';
        $this->dimension = array_key_exists($this->dimension, HomeStatistics::DIMENSIONS) ? $this->dimension : 'type';
        $this->sort = array_key_exists($this->sort, HomeStatistics::SORTS) ? $this->sort : 'desc';
    }
}
