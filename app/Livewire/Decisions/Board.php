<?php

declare(strict_types=1);

namespace App\Livewire\Decisions;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\VaultItem;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithRecordDrawer;

    public ?int $editingId = null;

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
        $this->openFromQuery('decision', function (int $id): void {
            if (Decision::query()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
    }

    public function create(): void
    {
        Gate::authorize('decision.valider');
        $this->reset('editingId', 'noticeId', 'interest', 'capacity', 'piecesNote', 'partners', 'risks', 'motive', 'direction', 'linked', 'related');
        $this->choice = 'repondre';
        $this->authorName = (string) (auth()->user()?->name ?? '');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $decisionId): void
    {
        Gate::authorize('decision.valider');
        $decision = Decision::query()->findOrFail($decisionId);
        $this->editingId = $decision->id;
        $this->noticeId = $decision->notice_id;
        $this->interest = (string) $decision->interest;
        $this->capacity = (string) $decision->capacity;
        $this->piecesNote = (string) $decision->pieces_note;
        $this->partners = (string) $decision->partners;
        $this->risks = (string) $decision->risks;
        $this->choice = $decision->choice === 'bloque' ? 'repondre' : $decision->choice;
        $this->motive = $decision->motive;
        $this->authorName = (string) $decision->author_name;
        $this->direction = $decision->blocked_reason === null && $decision->choice === 'repondre';
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeDecision', [
            'decision_id' => $this->editingId,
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

        if ($this->editingId === null) {
            $this->editingId = Decision::query()->where('notice_id', $this->noticeId)->latest('id')->value('id');
        }
    }

    public function delete(int $decisionId): void
    {
        Gate::authorize('decision.supprimer');
        Decision::query()->whereKey($decisionId)->delete();
        $this->status = 'La décision est supprimée.';

        if ($this->editingId === $decisionId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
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
