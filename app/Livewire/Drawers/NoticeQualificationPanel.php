<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Http\Controllers\QualificationController;
use App\Livewire\Concerns\CallsPageAction;
use App\Models\Notice;
use App\Models\Qualification;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Qualification\RelevanceScorer;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Qualification of the current company on one notice, kept or set aside beside the notice drawer.
 */
class NoticeQualificationPanel extends Component
{
    use CallsPageAction;

    #[Locked]
    public int $noticeId;

    public function mount(int $noticeId): void
    {
        Gate::authorize('qualification.lire');

        $this->noticeId = Notice::query()->whereKey($noticeId)->value('id') ?? abort(404);
    }

    public function score(RelevanceScorer $scorer, CompanyDirectory $companies): void
    {
        Gate::authorize('qualification.ecrire');

        $scorer->propose(Notice::query()->findOrFail($this->noticeId), $companies->current());
        $this->status = 'La note est proposée à partir du profil.';
        $this->dispatch('qualification-saved', noticeId: $this->noticeId);
    }

    public function decide(string $status): void
    {
        $qualification = $this->qualification() ?? abort(404);

        $this->run(QualificationController::class, 'decide', ['status' => $status], [
            'qualification' => $qualification,
        ]);
        $this->dispatch('qualification-saved', noticeId: $this->noticeId);
    }

    private function qualification(): ?Qualification
    {
        return Qualification::query()
            ->where('company_id', app(CompanyDirectory::class)->current()->id)
            ->where('notice_id', $this->noticeId)
            ->latest('id')
            ->first();
    }

    public function render(): View
    {
        Gate::authorize('qualification.lire');

        return view('livewire.drawers.notice-qualification-panel', [
            'qualification' => $this->qualification(),
        ]);
    }
}
