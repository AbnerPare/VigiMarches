<?php

declare(strict_types=1);

namespace App\Livewire\Qualification;

use App\Http\Controllers\QualificationController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Decision;
use App\Models\Qualification;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

    public string $domains = '';

    public string $keywords = '';

    public string $regions = '';

    public string $approvals = '';

    public string|int|null $amountMin = null;

    public string|int|null $amountMax = null;

    public function mount(CompanyDirectory $companies): void
    {
        $profile = $companies->current()->profile ?? [];
        $this->domains = implode("\n", $profile['domains'] ?? []);
        $this->keywords = implode("\n", $profile['keywords'] ?? []);
        $this->regions = implode("\n", $profile['regions'] ?? []);
        $this->approvals = implode("\n", $profile['approvals'] ?? []);
        $this->amountMin = $profile['amount_min'] ?? null;
        $this->amountMax = $profile['amount_max'] ?? null;

        if (request()->boolean('profil')) {
            $this->drawer = true;
        }
    }

    public function openProfile(): void
    {
        Gate::authorize('qualification.ecrire');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function saveProfile(): void
    {
        $this->run(QualificationController::class, 'profile', [
            'domains' => $this->domains,
            'keywords' => $this->keywords,
            'regions' => $this->regions,
            'approvals' => $this->approvals,
            'amount_min' => $this->amountMin,
            'amount_max' => $this->amountMax,
        ]);
    }

    public function propose(): void
    {
        $this->run(QualificationController::class, 'propose');
    }

    /**
     * Re-renders the rows once a decision or a qualification was saved from the notice drawer.
     */
    #[On('decision-saved')]
    #[On('qualification-saved')]
    public function refreshDecisions(): void {}

    public function decide(int $qualificationId, string $status): void
    {
        $this->run(QualificationController::class, 'decide', [
            'status' => $status,
        ], [
            'qualification' => Qualification::query()->findOrFail($qualificationId),
        ]);
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('qualifications', [
                'notice' => ['label' => __('ui.notices'), 'min' => 18, 'grow' => 3],
                'score' => ['label' => 'Note', 'min' => 5, 'grow' => null],
                'opportunity' => ['label' => 'Opportunité', 'min' => 7, 'grow' => null],
                'decision' => ['label' => 'Décision', 'min' => 6, 'grow' => null],
            ], actions: Gate::allows('qualification.valider') || Gate::allows('decision.valider')),
        ];
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $query = Qualification::query()->where('company_id', $company->id);

        return view('livewire.qualification.board', [
            'company' => $company,
            'qualifications' => (clone $query)->with('notice')->orderByDesc('score')->orderByDesc('id')->paginate($this->perPageFor('notes'), pageName: 'notes'),
            'recordCount' => (clone $query)->count(),
            'proposedCount' => (clone $query)->where('status', 'proposee')->count(),
            'retainedCount' => (clone $query)->where('status', 'retenu')->count(),
            'setAsideCount' => (clone $query)->where('status', 'ecarte')->count(),
            'opportunityCount' => (clone $query)->whereNotNull('opportunity')->count(),
            'decidedNotices' => Decision::query()->where('company_id', $company->id)->pluck('choice', 'notice_id'),
        ]);
    }
}
