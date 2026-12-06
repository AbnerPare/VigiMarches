<?php

declare(strict_types=1);

namespace App\Livewire\Decisions;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Livewire\Concerns\WithResponsiveLists;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\VaultItem;
use App\Services\Qualification\CompanyDirectory;
use App\Support\ListLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;
    use WithPerPage;
    use WithRecordDrawer;
    use WithResponsiveLists;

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
            if ($this->ownDecisions()->whereKey($id)->exists()) {
                $this->edit($id);
            }
        });
        $this->openFromQuery('decider', function (int $noticeId): void {
            $this->decideNotice($noticeId);
        });
    }

    /**
     * Opens the decision of a notice: the existing one of the current company, or a new one on that notice.
     */
    public function decideNotice(int $noticeId): void
    {
        if (! Notice::query()->whereKey($noticeId)->exists()) {
            return;
        }

        $decisionId = $this->ownDecisions()->where('notice_id', $noticeId)->latest('id')->value('id');

        if ($decisionId !== null) {
            $this->edit((int) $decisionId);

            return;
        }

        $this->create();
        $this->noticeId = $noticeId;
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
        $decision = $this->ownDecisions()->findOrFail($decisionId);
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
            $this->editingId = $this->ownDecisions()->where('notice_id', $this->noticeId)->latest('id')->value('id');
        }
    }

    public function delete(int $decisionId): void
    {
        Gate::authorize('decision.supprimer');
        $this->ownDecisions()->whereKey($decisionId)->delete();
        $this->status = 'La décision est supprimée.';

        if ($this->editingId === $decisionId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * @return list<ListLayout>
     */
    protected function listLayouts(): array
    {
        return [
            ListLayout::make('decisions', [
                'notice' => ['label' => __('ui.notices'), 'min' => 18, 'grow' => 3],
                'choice' => ['label' => 'Choix', 'min' => 7, 'grow' => null],
                'author' => ['label' => 'Auteur', 'min' => 8],
                'decided' => ['label' => 'Enregistré', 'min' => 9, 'grow' => null],
                'deadline' => ['label' => __('ui.deadline'), 'min' => 8, 'grow' => null],
            ], actions: Gate::any(['decision.valider', 'decision.supprimer'])),
        ];
    }

    /**
     * Decisions of the current company: records of other companies stay out of reach.
     *
     * @return Builder<Decision>
     */
    private function ownDecisions(): Builder
    {
        return Decision::query()->where('company_id', app(CompanyDirectory::class)->current()->id);
    }

    public function render(CompanyDirectory $companies): View
    {
        $company = $companies->current();
        $ids = Qualification::query()->where('status', '!=', 'ecarte')->pluck('notice_id');
        $decisions = Decision::query()->where('company_id', $company->id);
        $notices = Notice::query()
            ->when($ids->isNotEmpty(), fn ($query) => $query->whereIn('id', $ids))
            ->orderByDesc('id')
            ->limit(80)
            ->get();
        $selectedId = (int) $this->noticeId;

        if ($selectedId > 0 && ! $notices->contains('id', $selectedId) && ($selected = Notice::query()->find($selectedId)) !== null) {
            $notices->prepend($selected);
        }

        return view('livewire.decisions.board', [
            'company' => $company,
            'notices' => $notices,
            'decisions' => (clone $decisions)->with('notice')->latest('id')->paginate($this->perPageFor('fiches'), pageName: 'fiches'),
            'recordCount' => (clone $decisions)->count(),
            'respondCount' => (clone $decisions)->where('choice', 'repondre')->count(),
            'waitCount' => (clone $decisions)->where('choice', 'attendre')->count(),
            'declineCount' => (clone $decisions)->where('choice', 'renoncer')->count(),
            'blockedCount' => (clone $decisions)->where('choice', 'bloque')->count(),
            'pieces' => VaultItem::query()->where('company_id', $company->id)->where('kind', 'piece')->orderBy('label')->get(),
        ]);
    }
}
