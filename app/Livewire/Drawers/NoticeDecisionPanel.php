<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\VersionTwoController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\VaultItem;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Decision of the current company on one notice, edited beside the notice drawer
 * (Performerp linked panel): the list stays where it is.
 */
class NoticeDecisionPanel extends Component
{
    use CallsPageAction;

    #[Locked]
    public int $noticeId;

    #[Locked]
    public ?int $decisionId = null;

    public string $interest = '';

    public string $capacity = '';

    public string $piecesNote = '';

    public string $partners = '';

    public string $risks = '';

    public string $choice = 'repondre';

    public string $motive = '';

    public string $authorName = '';

    public bool $direction = false;

    public function mount(int $noticeId): void
    {
        Gate::authorize('decision.valider');

        $this->noticeId = Notice::query()->whereKey($noticeId)->value('id') ?? abort(404);
        $this->loadDecision();
    }

    public function save(): void
    {
        $this->run(VersionTwoController::class, 'storeDecision', [
            'decision_id' => $this->decisionId,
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

        $this->decisionId = $this->ownDecision()->value('id');
        $this->dispatch('decision-saved', noticeId: $this->noticeId);
    }

    public function delete(): void
    {
        Gate::authorize('decision.supprimer');

        $this->ownDecision()->delete();
        $this->reset('decisionId', 'interest', 'capacity', 'piecesNote', 'partners', 'risks', 'motive', 'direction');
        $this->choice = 'repondre';
        $this->resetValidation();
        $this->status = 'La décision est supprimée.';
        $this->dispatch('decision-saved', noticeId: $this->noticeId);
    }

    /**
     * Decision of the current company on this notice; other companies stay out of reach.
     *
     * @return Builder<Decision>
     */
    private function ownDecision(): Builder
    {
        return Decision::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->where('notice_id', $this->noticeId)
            ->latest('id');
    }

    private function loadDecision(): void
    {
        $decision = $this->ownDecision()->first();
        $this->authorName = (string) (auth()->user()?->name ?? '');

        if ($decision === null) {
            return;
        }

        $this->decisionId = $decision->id;
        $this->interest = (string) $decision->interest;
        $this->capacity = (string) $decision->capacity;
        $this->piecesNote = (string) $decision->pieces_note;
        $this->partners = (string) $decision->partners;
        $this->risks = (string) $decision->risks;
        $this->choice = $decision->choice === 'bloque' ? 'repondre' : $decision->choice;
        $this->motive = $decision->motive;
        $this->authorName = (string) ($decision->author_name ?: $this->authorName);
        $this->direction = $decision->blocked_reason === null && $decision->choice === 'repondre';
    }

    public function render(CompanyDirectory $companies): View
    {
        Gate::authorize('decision.valider');

        $notice = Notice::query()->findOrFail($this->noticeId);
        $details = is_array($notice->details) ? $notice->details : [];

        return view('livewire.drawers.notice-decision-panel', [
            'decision' => $this->decisionId === null ? null : Decision::query()->find($this->decisionId),
            'deadline' => $notice->deadline_on?->locale(app()->getLocale())->isoFormat('D MMMM YYYY'),
            'deadlineTime' => $details['deadline_time'] ?? null,
            'pieces' => VaultItem::query()->where('company_id', $companies->current()->id)->where('kind', 'piece')->orderBy('label')->pluck('label'),
        ]);
    }
}
