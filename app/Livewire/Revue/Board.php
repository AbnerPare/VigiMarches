<?php

declare(strict_types=1);

namespace App\Livewire\Revue;

use App\Http\Controllers\RevueController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Alert;
use App\Models\Qualification;
use App\Models\Review;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public function prepare(): void
    {
        $this->run(RevueController::class, 'prepare');
    }

    public function validateReview(): void
    {
        $this->run(RevueController::class, 'validateReview');
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $today = now()->timezone(config('vigimarches.timezone'));

        return view('livewire.revue.board', [
            'company' => $company,
            'today' => $today->locale('fr')->isoFormat('dddd D MMMM YYYY'),
            'review' => Review::query()
                ->where('company_id', $company->id)
                ->whereDate('review_on', $today->toDateString())
                ->first(),
            'reminders' => Alert::query()
                ->where('company_id', $company->id)
                ->whereDate('remind_on', $today->toDateString())
                ->with('notice')
                ->orderBy('offset_days')
                ->paginate(15, pageName: 'rappels'),
            'proposed' => Qualification::query()
                ->where('company_id', $company->id)
                ->where('status', '!=', 'ecarte')
                ->where(function ($query) {
                    $query->where('status', 'retenu')->orWhere('score', '>', 0);
                })
                ->with('notice')
                ->orderByDesc('score')
                ->paginate(15, pageName: 'avis'),
        ]);
    }
}
