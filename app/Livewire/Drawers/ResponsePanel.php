<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\BidResponse;
use App\Models\Notice;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Responses prepared beside a drawer: the responses of one notice, or one response opened on its own.
 */
class ResponsePanel extends Component
{
    use CallsPageAction;
    use WithFileUploads;

    /** Notice whose responses are listed; null when one response is opened on its own. */
    #[Locked]
    public ?int $noticeId = null;

    /** Livewire expression run by the close button of the panel. */
    #[Locked]
    public string $close = '';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $sourceText = '';

    public mixed $file = null;

    public function mount(?int $noticeId = null, ?int $responseId = null, string $close = ''): void
    {
        Gate::authorize('reponses.ecrire');

        $this->close = $close;

        if ($responseId !== null) {
            $this->edit($responseId);

            return;
        }

        $this->noticeId = Notice::query()->whereKey((int) $noticeId)->value('id') ?? abort(404);

        if (! $this->ownResponses()->exists()) {
            $this->create();
        }
    }

    public function create(): void
    {
        abort_if($this->noticeId === null, 404);

        $this->reset('editingId', 'sourceText', 'file');
        $this->title = 'Réponse — '.str((string) Notice::query()->whereKey($this->noticeId)->value('object'))->limit(150, '');
        $this->showForm = true;
        $this->resetValidation();
    }

    public function edit(int $responseId): void
    {
        $response = $this->ownResponses(withNotice: false)->findOrFail($responseId);
        $this->editingId = $response->id;
        $this->title = $response->title;
        $this->sourceText = (string) $response->source_text;
        $this->file = null;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        abort_if($this->noticeId === null, 404);

        $this->reset('editingId', 'title', 'sourceText', 'file', 'showForm');
        $this->resetValidation();
    }

    public function save(): void
    {
        $noticeId = $this->editingId !== null
            ? $this->ownResponses(withNotice: false)->whereKey($this->editingId)->value('notice_id')
            : $this->noticeId;

        $this->run(VersionTwoController::class, 'storeResponse', [
            'response_id' => $this->editingId,
            'notice_id' => $noticeId,
            'title' => $this->title,
            'source_text' => $this->sourceText,
            'file' => $this->file,
        ]);

        $this->file = null;
        $this->editingId ??= $this->ownResponses()->latest('id')->value('id');
        $this->dispatch('response-saved', noticeId: $noticeId);
    }

    public function validateResponse(int $responseId): void
    {
        $response = $this->ownResponses(withNotice: false)->findOrFail($responseId);

        $this->run(VersionTwoController::class, 'validateResponse', [], ['response' => $response]);
        $this->dispatch('response-saved', noticeId: $response->notice_id);
    }

    public function delete(int $responseId): void
    {
        Gate::authorize('reponses.supprimer');

        $response = $this->ownResponses(withNotice: false)->findOrFail($responseId);
        $response->delete();
        $this->status = 'La réponse est supprimée.';

        if ($this->editingId === $responseId) {
            $this->reset('editingId', 'title', 'sourceText', 'file', 'showForm');
        }

        $this->dispatch('response-saved', noticeId: $response->notice_id);
    }

    /**
     * Responses of the current company, limited to the listed notice when there is one.
     *
     * @return Builder<BidResponse>
     */
    private function ownResponses(bool $withNotice = true): Builder
    {
        return BidResponse::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->when($withNotice && $this->noticeId !== null, fn (Builder $query) => $query->where('notice_id', $this->noticeId));
    }

    public function render(): View
    {
        Gate::authorize('reponses.ecrire');

        $editing = $this->editingId === null ? null : $this->ownResponses(withNotice: false)->with('notice')->find($this->editingId);

        return view('livewire.drawers.response-panel', [
            'responses' => $this->noticeId === null ? collect() : $this->ownResponses()->latest('id')->get(),
            'editing' => $editing,
        ]);
    }
}
