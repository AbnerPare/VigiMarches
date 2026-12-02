<?php

declare(strict_types=1);

namespace App\Livewire\Execution;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\ContractEvent;
use App\Models\Outcome;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Board extends Component
{
    use CallsPageAction;
    use WithPagination;

    public string|int|null $outcomeId = null;

    public string $title = '';

    public string $kind = 'contrat';

    public ?string $dueOn = null;

    public string|int|null $amount = null;

    public string $note = '';

    public ?string $doneOn = null;

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeEvent', [
            'outcome_id' => $this->outcomeId,
            'title' => $this->title,
            'kind' => $this->kind,
            'due_on' => $this->dueOn,
            'amount' => $this->amount,
            'note' => $this->note,
            'done_on' => $this->doneOn,
        ]);

        $this->reset('outcomeId', 'title', 'dueOn', 'amount', 'note', 'doneOn');
        $this->kind = 'contrat';
    }

    public function render(): View
    {
        return view('livewire.execution.board', [
            'events' => ContractEvent::query()->latest('id')->paginate(15, pageName: 'etapes'),
            'outcomes' => Outcome::query()->where('result', 'attribue')->latest('id')->get(),
        ]);
    }
}
