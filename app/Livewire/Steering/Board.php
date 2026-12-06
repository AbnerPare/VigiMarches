<?php

declare(strict_types=1);

namespace App\Livewire\Steering;

use App\Services\Dashboard\SteeringStatistics;
use App\Services\Qualification\CompanyDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Management view: funnel with rates, success, monthly trend and the work waiting today.
 */
class Board extends Component
{
    /** Key of SteeringStatistics::PERIODS. */
    #[Url(as: 'periode', except: SteeringStatistics::DEFAULT_PERIOD)]
    public string $period = SteeringStatistics::DEFAULT_PERIOD;

    public function mount(): void
    {
        $this->normalizePeriod();
    }

    public function updatedPeriod(): void
    {
        $this->normalizePeriod();
    }

    public function render(SteeringStatistics $statistics, CompanyDirectory $companies): View
    {
        Gate::authorize('pilotage.lire');

        $today = CarbonImmutable::now(config('vigimarches.timezone'))->startOfDay();
        $company = $companies->current();
        $companyId = (int) $company->id;

        return view('livewire.steering.board', [
            'today' => $today,
            'company' => $company,
            'periods' => array_map(static fn (string $label): string => __($label), SteeringStatistics::PERIODS),
            'window' => $statistics->window($this->period, $today),
            'funnel' => $statistics->funnel($companyId, $this->period, $today),
            'success' => $statistics->success($companyId, $this->period, $today),
            'decisions' => $statistics->decisions($companyId, $this->period, $today),
            'trend' => $statistics->trend($companyId, $today),
            'pending' => $statistics->pending($companyId, $today),
            'can' => [
                'tasks' => Gate::allows('travail.lire'),
                'responses' => Gate::allows('reponses.lire'),
                'notices' => Gate::allows('avis.lire'),
                'vault' => Gate::allows('coffre.lire'),
                'outcomes' => Gate::allows('resultats.lire'),
            ],
        ]);
    }

    private function normalizePeriod(): void
    {
        if (! array_key_exists($this->period, SteeringStatistics::PERIODS)) {
            $this->period = SteeringStatistics::DEFAULT_PERIOD;
        }
    }
}
