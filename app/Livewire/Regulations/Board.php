<?php

declare(strict_types=1);

namespace App\Livewire\Regulations;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Livewire\Concerns\WithPerPage;
use App\Livewire\Concerns\WithRecordDrawer;
use App\Models\Regulation;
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

    public ?int $editingId = null;

    public string $title = '';

    public string $source = '';

    public ?string $publishedOn = null;

    public string $summary = '';

    public string $obligations = '';

    public string $body = '';

    public function mount(): void
    {
        $this->openFromQuery('texte', fn (int $id) => Regulation::query()->whereKey($id)->exists() ? $this->edit($id) : null);
    }

    public function create(): void
    {
        Gate::authorize('textes.ecrire');
        $this->reset('editingId', 'title', 'source', 'publishedOn', 'summary', 'obligations', 'body', 'linked', 'related');
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function edit(int $regulationId): void
    {
        Gate::authorize('textes.ecrire');
        $text = Regulation::query()->findOrFail($regulationId);
        $this->editingId = $text->id;
        $this->title = $text->title;
        $this->source = (string) $text->source;
        $this->publishedOn = $text->published_on?->toDateString();
        $this->summary = (string) $text->summary;
        $this->obligations = (string) $text->obligations;
        $this->body = (string) $text->body;
        $this->linked = [];
        $this->related = null;
        $this->resetValidation();
        $this->drawer = true;
        $this->status = null;
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeRegulation', [
            'regulation_id' => $this->editingId,
            'title' => $this->title,
            'source' => $this->source,
            'published_on' => $this->publishedOn,
            'summary' => $this->summary,
            'obligations' => $this->obligations,
            'body' => $this->body,
        ]);

        if ($this->editingId === null) {
            $this->editingId = Regulation::query()->latest('id')->value('id');
        }
    }

    public function delete(int $regulationId): void
    {
        Gate::authorize('textes.supprimer');
        Regulation::query()->whereKey($regulationId)->delete();
        $this->status = 'Le texte est supprimé.';

        if ($this->editingId === $regulationId) {
            $this->editingId = null;
            $this->closeDrawer();
        }
    }

    public function validateRegulation(int $regulationId): void
    {
        $this->run(VersionTwoController::class, 'validateRegulation', [], [
            'regulation' => Regulation::query()->findOrFail($regulationId),
        ]);
    }

    public function render(): View
    {
        return view('livewire.regulations.board', [
            'texts' => Regulation::query()->latest('id')->paginate($this->perPageFor('textes'), pageName: 'textes'),
        ]);
    }
}
