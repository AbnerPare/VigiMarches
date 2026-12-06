<?php

declare(strict_types=1);

namespace App\Livewire\Compliance;

use App\Http\Controllers\VersionFourController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Appeal;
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

    public string $article = '';

    public string $proof = '';

    public string $source = '';

    public function mount(): void
    {
        $this->openFromQuery('recours', fn (int $id) => Appeal::query()->whereKey($id)->exists() ? $this->edit($id) : null);
    }

    public function create(): void
    {
        Gate::authorize('conformite.valider');
        $this->reset('editingId', 'outcomeId', 'title', 'article', 'proof', 'source', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $appealId): void
    {
        Gate::authorize('conformite.valider');
        $appeal = Appeal::query()->findOrFail($appealId);
        $this->editingId = $appeal->id;
        $this->outcomeId = $appeal->outcome_id;
        $this->title = $appeal->title;
        $this->article = (string) $appeal->article;
        $this->proof = (string) $appeal->proof;
        $this->source = (string) $appeal->source;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionFourController::class, 'storeAppeal', [
            'appeal_id' => $this->editingId,
            'outcome_id' => $this->outcomeId,
            'title' => $this->title,
            'article' => $this->article,
            'proof' => $this->proof,
            'source' => $this->source,
        ]);

        if ($this->editingId === null && $this->getErrorBag()->isEmpty()) {
            $this->editingId = Appeal::query()->latest('id')->value('id');
        }
    }

    public function delete(int $appealId): void
    {
        Gate::authorize('conformite.supprimer');
        Appeal::query()->whereKey($appealId)->delete();
        $this->status = 'Le projet de recours est supprimé.';

        if ($this->editingId === $appealId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    /**
     * Re-renders the appeals once their outcome was saved from the linked drawer.
     */
    #[On('outcome-saved')]
    public function refreshOutcome(): void {}

    public function render(): View
    {
        return view('livewire.compliance.board', [
            'appeals' => Appeal::query()->latest('id')->paginate($this->perPageFor('recours'), pageName: 'recours'),
            'outcomes' => Outcome::query()->latest('id')->get(),
            'linkedOutcome' => $this->outcomeId ? Outcome::query()->find($this->outcomeId) : null,
        ]);
    }
}
