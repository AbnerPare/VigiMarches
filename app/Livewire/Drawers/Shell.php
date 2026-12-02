<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\BidResponse;
use App\Models\Company;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\SubscriberAlert;
use App\Models\WorkTask;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Notice and company drawers available on every screen.
 */
class Shell extends Component
{
    public ?int $noticeId = null;

    public ?int $companyId = null;

    /** @var list<string> */
    public array $noticeLinked = [];

    public function mount(): void
    {
        if (! auth()->check()) {
            return;
        }

        $noticeId = request()->integer('avis');

        if ($noticeId > 0 && Notice::query()->whereKey($noticeId)->exists()) {
            $this->noticeId = $noticeId;
        }

        $companyId = request()->integer('entreprise');

        if ($companyId > 0 && Company::query()->whereKey($companyId)->exists()) {
            $this->companyId = $companyId;
        }
    }

    #[On('open-notice')]
    public function openNotice(int $id): void
    {
        if (! Notice::query()->whereKey($id)->exists()) {
            return;
        }

        $this->noticeId = $id;
        $this->noticeLinked = [];
    }

    #[On('open-company')]
    public function openCompany(int $id): void
    {
        if (! Company::query()->whereKey($id)->exists()) {
            return;
        }

        $this->companyId = $id;
    }

    public function closeNotice(): void
    {
        $this->noticeId = null;
        $this->noticeLinked = [];
    }

    public function closeCompany(): void
    {
        $this->companyId = null;
    }

    public function toggleNoticeLinked(string $panel): void
    {
        if (! in_array($panel, ['qualification', 'decision', 'response', 'registration', 'tasks', 'alerts'], true)) {
            return;
        }

        if (in_array($panel, $this->noticeLinked, true)) {
            $this->noticeLinked = array_values(array_filter(
                $this->noticeLinked,
                static fn (string $open): bool => $open !== $panel,
            ));

            return;
        }

        $this->noticeLinked[] = $panel;
    }

    public function render(): View
    {
        $notice = $this->noticeId === null
            ? null
            : Notice::query()->with('sightings.source')->find($this->noticeId);

        if ($notice === null) {
            $this->noticeId = null;
        }

        $company = $this->companyId === null
            ? null
            : Company::query()->with('users')->find($this->companyId);

        if ($company === null) {
            $this->companyId = null;
        }

        $relations = $notice === null ? [] : [
            'qualifications' => Qualification::query()->where('notice_id', $notice->id)->get(),
            'decisions' => Decision::query()->where('notice_id', $notice->id)->get(),
            'responses' => BidResponse::query()->where('notice_id', $notice->id)->get(),
            'registrations' => Registration::query()->where('notice_id', $notice->id)->get(),
            'tasks' => WorkTask::query()->where('notice_id', $notice->id)->orderBy('due_on')->get(),
            'alerts' => SubscriberAlert::query()->where('notice_id', $notice->id)->with('subscriber')->get(),
        ];

        return view('livewire.drawers.shell', [
            'notice' => $notice,
            'company' => $company,
            'relations' => $relations,
            'canOpenUsers' => Gate::allows('comptes.lire'),
        ]);
    }
}
