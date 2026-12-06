<?php

declare(strict_types=1);

namespace App\Livewire\Outcomes;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\ContractEvent;
use App\Models\Notice;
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

    public string|int|null $noticeId = null;

    public string $authority = '';

    public string $object = '';

    public string $result = '';

    public string|int|null $rank = null;

    public string $motive = '';

    public ?string $publishedOn = null;

    public string $winnerName = '';

    public string $sourceText = '';

    public function mount(): void
    {
        $this->openFromQuery('resultat', fn (int $id) => Outcome::query()->whereKey($id)->exists() ? $this->edit($id) : null);
    }

    public function create(): void
    {
        Gate::authorize('resultats.ecrire');
        $this->reset('editingId', 'noticeId', 'authority', 'object', 'result', 'rank', 'motive', 'publishedOn', 'winnerName', 'sourceText', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $outcomeId): void
    {
        Gate::authorize('resultats.ecrire');
        $outcome = Outcome::query()->findOrFail($outcomeId);
        $this->editingId = $outcome->id;
        $this->noticeId = $outcome->notice_id;
        $this->authority = (string) $outcome->authority;
        $this->object = $outcome->object;
        $this->result = (string) $outcome->result;
        $this->rank = $outcome->rank;
        $this->motive = (string) $outcome->motive;
        $this->publishedOn = $outcome->published_on?->toDateString();
        $this->winnerName = (string) $outcome->winner_name;
        $this->sourceText = (string) $outcome->source_text;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeOutcome', [
            'outcome_id' => $this->editingId,
            'notice_id' => $this->noticeId,
            'authority' => $this->authority,
            'object' => $this->object,
            'result' => $this->result,
            'rank' => $this->rank,
            'motive' => $this->motive,
            'published_on' => $this->publishedOn,
            'winner_name' => $this->winnerName,
            'source_text' => $this->sourceText,
        ]);

        if ($this->editingId === null) {
            $this->editingId = Outcome::query()->latest('id')->value('id');
        }
    }

    public function delete(int $outcomeId): void
    {
        Gate::authorize('resultats.supprimer');
        Outcome::query()->whereKey($outcomeId)->delete();
        $this->status = 'Le résultat est supprimé.';

        if ($this->editingId === $outcomeId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * Re-renders the outcomes once one of them or its steps were saved from a linked drawer.
     */
    #[On('steps-saved')]
    #[On('outcome-saved')]
    public function refreshOutcomes(): void {}

    public function render(): View
    {
        return view('livewire.outcomes.board', [
            'outcomes' => Outcome::query()->latest('id')->paginate($this->perPageFor('resultats'), pageName: 'resultats'),
            'notices' => Notice::query()->latest('id')->limit(80)->get(),
            'steps' => $this->editingId ? ContractEvent::query()->where('outcome_id', $this->editingId)->latest('id')->get() : collect(),
        ]);
    }
}
