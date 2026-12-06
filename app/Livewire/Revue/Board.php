<?php

declare(strict_types=1);

namespace App\Livewire\Revue;

use App\Http\Controllers\RevueController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Alert;
use App\Models\Qualification;
use App\Models\Review;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithResponsiveLists;

    public function prepare(): void
    {
        $this->run(RevueController::class, 'prepare');
    }

    public function validateReview(): void
    {
        $this->run(RevueController::class, 'validateReview');
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('revue', [
                'notice' => ['label' => __('ui.notices'), 'min' => 18, 'grow' => 3],
                'score' => ['label' => 'Note', 'min' => 5, 'grow' => null],
                'decision' => ['label' => 'Décision', 'min' => 7, 'grow' => null],
                'deadline' => ['label' => __('ui.deadline'), 'min' => 7, 'grow' => null],
            ]),
            ListLayout::make('revue-reminders', [
                'offset' => ['label' => 'Échéance', 'min' => 5, 'grow' => null, 'primary' => true],
                'notice' => ['label' => __('ui.notices'), 'min' => 18, 'grow' => 3, 'primary' => true],
                'channel' => ['label' => 'Canal', 'min' => 7],
                'status' => ['label' => __('ui.status'), 'min' => 8],
            ]),
        ];
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'));

        return view('livewire.revue.board', [
            'company' => $company,
            'today' => $today->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY'),
            'review' => Review::query()
                ->where('company_id', $company->id)
                ->whereDate('review_on', $today->toDateString())
                ->first(),
            'reminders' => Alert::query()
                ->where('company_id', $company->id)
                ->whereDate('remind_on', $today->toDateString())
                ->with('notice')
                ->orderBy('offset_days')
                ->paginate($this->perPageFor('rappels'), pageName: 'rappels'),
            'proposed' => Qualification::query()
                ->where('company_id', $company->id)
                ->where('status', '!=', 'ecarte')
                ->where(function ($query) {
                    $query->where('status', 'retenu')->orWhere('score', '>', 0);
                })
                ->with('notice')
                ->orderByDesc('score')
                ->paginate($this->perPageFor('avis_page'), pageName: 'avis_page'),
        ]);
    }
}
