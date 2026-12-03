<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\Company;
use App\Models\Notice;
use App\Services\Search\NoticeSearch;
use App\Support\NoticeRelations;
use App\Support\Vectors;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Notice and company drawers available on every screen.
 */
class Shell extends Component
{
    private const SIMILAR = 'similar';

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

        if ($noticeId > 0 && NoticeRelations::canView() && Notice::query()->whereKey($noticeId)->exists()) {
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
        if (! NoticeRelations::canView() || ! Notice::query()->whereKey($id)->exists()) {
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
        if ($panel !== self::SIMILAR && ! array_key_exists($panel, NoticeRelations::panels())) {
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

    public function render(NoticeSearch $search): View
    {
        $notice = $this->noticeId === null || ! NoticeRelations::canView()
            ? null
            : Notice::query()->with('sightings.source')->find($this->noticeId);

        if ($notice === null) {
            $this->noticeId = null;
            $this->noticeLinked = [];
        }

        $company = $this->companyId === null
            ? null
            : Company::query()->with('users')->find($this->companyId);

        if ($company === null) {
            $this->companyId = null;
        }

        $panels = $notice === null ? [] : NoticeRelations::panels();
        $similar = $notice === null ? null : $this->similarNotices($search, $notice);
        $this->noticeLinked = array_values(array_filter(
            $this->noticeLinked,
            static fn (string $open): bool => array_key_exists($open, $panels) || ($open === self::SIMILAR && $similar !== null),
        ));

        return view('livewire.drawers.shell', [
            'notice' => $notice,
            'company' => $company,
            'panels' => $panels,
            'similar' => $similar,
            'relations' => $notice === null ? [] : NoticeRelations::load($notice->id),
            'canOpenUsers' => Gate::allows('comptes.lire'),
        ]);
    }

    /**
     * Null when the notice has no vector yet: the panel is then not offered.
     *
     * @return Collection<int, Notice>|null
     */
    private function similarNotices(NoticeSearch $search, Notice $notice): ?Collection
    {
        if (! Vectors::available() || $notice->embedding === null) {
            return null;
        }

        return $search->similar($notice, 8);
    }
}
