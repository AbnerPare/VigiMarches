<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\Notice;
use App\Services\Qualification\CompanyDirectory;
use App\Support\NoticeRelations;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Notice opened beside another drawer. The same notice, alone, is the shell drawer.
 */
class NoticePanel extends Component
{
    #[Locked]
    public int $noticeId;

    public function mount(int $noticeId): void
    {
        Gate::authorize('avis.lire');

        $this->noticeId = Notice::query()->whereKey($noticeId)->value('id')
            ?? abort(404);
    }

    public function render(CompanyDirectory $companies): View
    {
        Gate::authorize('avis.lire');

        $notice = Notice::query()->with('sightings.source')->findOrFail($this->noticeId);

        return view('livewire.drawers.notice-panel', [
            'notice' => $notice,
            ...NoticeRelations::load($notice->id, $companies->current()->id),
        ]);
    }
}
