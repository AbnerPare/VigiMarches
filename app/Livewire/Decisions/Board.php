<?php

declare(strict_types=1);

namespace App\Livewire\Decisions;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\VaultItem;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string|int|null $noticeId = null;

    public string $interest = '';

    public string $capacity = '';

    public string $piecesNote = '';

    public string $partners = '';

    public string $risks = '';

    public string $choice = 'repondre';

    public string $motive = '';

    public string $authorName = '';

    public bool $direction = false;

    public function mount(): void
    {
        $this->authorName = (string) (auth()->user()?->name ?? '');
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeDecision', [
            'notice_id' => $this->noticeId,
            'interest' => $this->interest,
            'capacity' => $this->capacity,
            'pieces_note' => $this->piecesNote,
            'partners' => $this->partners,
            'risks' => $this->risks,
            'choice' => $this->choice,
            'motive' => $this->motive,
            'author_name' => $this->authorName,
            'direction' => $this->direction,
        ]);

        $this->reset('interest', 'capacity', 'piecesNote', 'partners', 'risks', 'motive', 'direction');
        $this->choice = 'repondre';
        $this->authorName = (string) (auth()->user()?->name ?? '');
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $ids = Qualification::query()->where('status', '!=', 'ecarte')->pluck('notice_id');
        $decisions = Decision::query()->where('company_id', $company->id);

        return view('livewire.decisions.board', [
            'company' => $company,
            'notices' => Notice::query()
                ->when($ids->isNotEmpty(), fn ($query) => $query->whereIn('id', $ids))
                ->orderByDesc('id')
                ->limit(80)
                ->get(),
            'decisions' => (clone $decisions)->with('notice')->latest('id')->paginate(15, pageName: 'fiches'),
            'recordCount' => (clone $decisions)->count(),
            'respondCount' => (clone $decisions)->where('choice', 'repondre')->count(),
            'waitCount' => (clone $decisions)->where('choice', 'attendre')->count(),
            'declineCount' => (clone $decisions)->where('choice', 'renoncer')->count(),
            'blockedCount' => (clone $decisions)->where('choice', 'bloque')->count(),
            'pieces' => VaultItem::query()->where('company_id', $company->id)->where('kind', 'piece')->orderBy('label')->get(),
        ]);
    }
}
