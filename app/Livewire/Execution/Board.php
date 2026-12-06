<?php

declare(strict_types=1);

namespace App\Livewire\Execution;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\ContractEvent;
use App\Models\Outcome;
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

    public ?int $editingId = null;

    public string|int|null $outcomeId = null;

    public string $title = '';

    public string $kind = 'contrat';

    public ?string $dueOn = null;

    public string|int|null $amount = null;

    public string $note = '';

    public ?string $doneOn = null;

    public function mount(): void
    {
        $this->openFromQuery('etape', fn (int $id) => ContractEvent::query()->whereKey($id)->exists() ? $this->edit($id) : null);
    }

    public function create(): void
    {
        Gate::authorize('execution.ecrire');
        $this->reset('editingId', 'outcomeId', 'title', 'dueOn', 'amount', 'note', 'doneOn', 'linked', 'related');
        $this->kind = 'contrat';
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $eventId): void
    {
        Gate::authorize('execution.ecrire');
        $event = ContractEvent::query()->findOrFail($eventId);
        $this->editingId = $event->id;
        $this->outcomeId = $event->outcome_id;
        $this->title = $event->title;
        $this->kind = $event->kind;
        $this->dueOn = $event->due_on?->toDateString();
        $this->amount = $event->amount;
        $this->note = (string) $event->note;
        $this->doneOn = $event->done_on?->toDateString();
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeEvent', [
            'event_id' => $this->editingId,
            'outcome_id' => $this->outcomeId,
            'title' => $this->title,
            'kind' => $this->kind,
            'due_on' => $this->dueOn,
            'amount' => $this->amount,
            'note' => $this->note,
            'done_on' => $this->doneOn,
        ]);

        if ($this->editingId === null) {
            $this->editingId = ContractEvent::query()->latest('id')->value('id');
        }
    }

    public function delete(int $eventId): void
    {
        Gate::authorize('execution.supprimer');
        ContractEvent::query()->whereKey($eventId)->delete();
        $this->status = 'L’étape est supprimée.';

        if ($this->editingId === $eventId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * Re-renders the steps once their outcome was saved from the linked drawer.
     */
    #[On('outcome-saved')]
    public function refreshOutcome(): void {}

    public function render(): View
    {
        return view('livewire.execution.board', [
            'events' => ContractEvent::query()->latest('id')->paginate($this->perPageFor('etapes'), pageName: 'etapes'),
            'outcomes' => Outcome::query()->where('result', 'attribue')->latest('id')->get(),
            'linkedOutcome' => $this->outcomeId ? Outcome::query()->find($this->outcomeId) : null,
        ]);
    }
}
