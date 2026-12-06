<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\VersionThreeController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Outcome;
use App\Services\Qualification\CompanyDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One outcome of the current company, edited beside another drawer (execution step, appeal, notice).
 */
class OutcomePanel extends Component
{
    use CallsPageAction;

    #[Locked]
    public int $outcomeId;

    /** Livewire expression run by the close button of the panel. */
    #[Locked]
    public string $close = '';

    public string $authority = '';

    public string $object = '';

    public string $result = '';

    public string|int|null $rank = null;

    public string $motive = '';

    public ?string $publishedOn = null;

    public string $winnerName = '';

    public string $sourceText = '';

    public function mount(int $outcomeId, string $close = ''): void
    {
        Gate::authorize('resultats.ecrire');

        $outcome = $this->ownOutcomes()->findOrFail($outcomeId);
        $this->outcomeId = $outcome->id;
        $this->close = $close;
        $this->authority = (string) $outcome->authority;
        $this->object = (string) $outcome->object;
        $this->result = (string) $outcome->result;
        $this->rank = $outcome->rank;
        $this->motive = (string) $outcome->motive;
        $this->publishedOn = $outcome->published_on?->toDateString();
        $this->winnerName = (string) $outcome->winner_name;
        $this->sourceText = (string) $outcome->source_text;
    }

    public function save(): void
    {
        $this->run(VersionThreeController::class, 'storeOutcome', [
            'outcome_id' => $this->outcomeId,
            'notice_id' => $this->ownOutcomes()->whereKey($this->outcomeId)->value('notice_id'),
            'authority' => $this->authority,
            'object' => $this->object,
            'result' => $this->result,
            'rank' => $this->rank,
            'motive' => $this->motive,
            'published_on' => $this->publishedOn,
            'winner_name' => $this->winnerName,
            'source_text' => $this->sourceText,
        ]);
        $this->dispatch('outcome-saved', outcomeId: $this->outcomeId);
    }

    /**
     * @return Builder<Outcome>
     */
    private function ownOutcomes(): Builder
    {
        return Outcome::query()->where('company_id', app(CompanyDirectory::class)->current()->id);
    }

    public function render(): View
    {
        Gate::authorize('resultats.ecrire');

        return view('livewire.drawers.outcome-panel', [
            'outcome' => $this->ownOutcomes()->findOrFail($this->outcomeId),
        ]);
    }
}
