<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\ContractEvent;
use App\Models\Outcome;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Execution steps of one outcome beside the outcome drawer: listed, edited and added in place.
 */
class OutcomeStepsPanel extends Component
{
    use CallsPageAction;

    #[Locked]
    public int $outcomeId;

    /** Livewire expression run by the close button of the panel. */
    #[Locked]
    public string $close = '';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $kind = 'contrat';

    public ?string $dueOn = null;

    public string|int|null $amount = null;

    public string $note = '';

    public ?string $doneOn = null;

    public function mount(int $outcomeId, string $close = ''): void
    {
        Gate::authorize('execution.ecrire');

        $this->outcomeId = Outcome::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->whereKey($outcomeId)
            ->value('id') ?? abort(404);
        $this->close = $close;
    }

    public function create(): void
    {
        $this->reset('editingId', 'title', 'kind', 'dueOn', 'amount', 'note', 'doneOn');
        $this->showForm = true;
        $this->resetValidation();
    }

    public function edit(int $stepId): void
    {
        $step = $this->ownSteps()->findOrFail($stepId);
        $this->editingId = $step->id;
        $this->title = (string) $step->title;
        $this->kind = (string) $step->kind;
        $this->dueOn = $step->due_on?->toDateString();
        $this->amount = $step->amount;
        $this->note = (string) $step->note;
        $this->doneOn = $step->done_on?->toDateString();
        $this->showForm = true;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'title', 'kind', 'dueOn', 'amount', 'note', 'doneOn', 'showForm');
        $this->resetValidation();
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

        $this->reset('editingId', 'title', 'kind', 'dueOn', 'amount', 'note', 'doneOn', 'showForm');
        $this->dispatch('steps-saved', outcomeId: $this->outcomeId);
    }

    public function delete(int $stepId): void
    {
        Gate::authorize('execution.supprimer');

        $this->ownSteps()->findOrFail($stepId)->delete();
        $this->status = 'L’étape est supprimée.';

        if ($this->editingId === $stepId) {
            $this->cancel();
        }

        $this->dispatch('steps-saved', outcomeId: $this->outcomeId);
    }

    /**
     * @return Builder<ContractEvent>
     */
    private function ownSteps(): Builder
    {
        return ContractEvent::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->where('outcome_id', $this->outcomeId);
    }

    public function render(): View
    {
        Gate::authorize('execution.ecrire');

        return view('livewire.drawers.outcome-steps-panel', [
            'steps' => $this->ownSteps()->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')->get(),
        ]);
    }
}
