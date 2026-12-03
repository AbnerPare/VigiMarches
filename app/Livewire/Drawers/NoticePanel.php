<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\SubscriberAlert;
use App\Models\WorkTask;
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
        $this->noticeId = Notice::query()->whereKey($noticeId)->value('id')
            ?? abort(404);
    }

    public function render(): View
    {
        $notice = Notice::query()->with('sightings.source')->findOrFail($this->noticeId);

        return view('livewire.drawers.notice-panel', [
            'notice' => $notice,
            'qualifications' => Qualification::query()->where('notice_id', $notice->id)->get(),
            'decisions' => Decision::query()->where('notice_id', $notice->id)->get(),
            'responses' => BidResponse::query()->where('notice_id', $notice->id)->get(),
            'registrations' => Registration::query()->where('notice_id', $notice->id)->get(),
            'tasks' => WorkTask::query()->where('notice_id', $notice->id)->orderBy('due_on')->get(),
            'alerts' => SubscriberAlert::query()->where('notice_id', $notice->id)->with('subscriber')->get(),
        ]);
    }
}
