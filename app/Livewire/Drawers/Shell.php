<?php

declare(strict_types=1);

namespace App\Livewire\Drawers;

use App\Models\BidResponse;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Outcome;
use App\Services\Qualification\CompanyDirectory;
use App\Services\Search\NoticeSearch;
use App\Services\Search\SemanticIndex;
use App\Support\DrawerStack;
use App\Support\EmbeddingCatalog;
use App\Support\NoticeRelations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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

    private const SIMILAR_OUTCOMES = 'similar_outcomes';

    private const SIMILAR_RESPONSES = 'similar_responses';

    private const CLOSE_PANELS = [self::SIMILAR, self::SIMILAR_OUTCOMES, self::SIMILAR_RESPONSES];

    private const CLOSE_LIMIT = 8;

    /** Records opened beside a "close" panel: type => [close panel, ability to edit it]. */
    private const RELATED = [
        'outcome' => [self::SIMILAR_OUTCOMES, 'resultats.ecrire'],
        'response' => [self::SIMILAR_RESPONSES, 'reponses.ecrire'],
    ];

    public ?int $noticeId = null;

    public ?int $companyId = null;

    /** @var list<string> */
    public array $noticeLinked = [];

    /**
     * Record opened from a "close" panel, shown left of the linked panels.
     *
     * @var array{type: string, id: int}|null
     */
    public ?array $noticeRelated = null;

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
        $this->noticeRelated = null;
    }

    /**
     * Opens the notice with its decision form beside it, without leaving the current list.
     */
    #[On('open-notice-decision')]
    public function openNoticeDecision(int $id): void
    {
        if (! Gate::allows('decision.valider')) {
            return;
        }

        $this->openNotice($id);

        if ($this->noticeId === $id) {
            $this->openNoticeLinked('decision');
        }
    }

    /**
     * Opens a linked panel and leaves it open when it already is.
     */
    public function openNoticeLinked(string $panel): void
    {
        if (! in_array($panel, $this->noticeLinked, true)) {
            $this->toggleNoticeLinked($panel);
        }
    }

    /**
     * Re-renders the rail counts and the decision card once a side panel saved.
     */
    #[On('decision-saved')]
    #[On('qualification-saved')]
    #[On('response-saved')]
    #[On('tasks-saved')]
    #[On('outcome-saved')]
    public function refreshDecision(): void {}

    /**
     * Opens a close outcome or response beside its list, to read or edit it in place.
     */
    public function openNoticeRelated(string $type, int $id): void
    {
        if ($this->noticeId === null || ! array_key_exists($type, self::RELATED) || $id < 1) {
            return;
        }

        [$from, $ability] = self::RELATED[$type];

        if (! Gate::allows($ability)) {
            return;
        }

        $this->noticeRelated = ['type' => $type, 'id' => $id];
        $this->noticeLinked = DrawerStack::trim(
            in_array($from, $this->noticeLinked, true) ? $this->noticeLinked : [...$this->noticeLinked, $from],
            1,
            [$from],
        );
    }

    public function closeNoticeRelated(): void
    {
        $this->noticeRelated = null;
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
        $this->noticeRelated = null;
    }

    public function closeCompany(): void
    {
        $this->companyId = null;
    }

    public function toggleNoticeLinked(string $panel): void
    {
        if (! in_array($panel, self::CLOSE_PANELS, true) && ! array_key_exists($panel, NoticeRelations::panels())) {
            return;
        }

        if (in_array($panel, $this->noticeLinked, true)) {
            $this->noticeLinked = array_values(array_filter(
                $this->noticeLinked,
                static fn (string $open): bool => $open !== $panel,
            ));
            $this->forgetClosedRelated();

            return;
        }

        $relatedFrom = $this->relatedFrom();
        $this->noticeLinked = DrawerStack::open(
            $this->noticeLinked,
            $panel,
            $relatedFrom === null ? 0 : 1,
            $relatedFrom === null ? [] : [$relatedFrom],
        );
    }

    private function relatedFrom(): ?string
    {
        return $this->noticeRelated === null ? null : (self::RELATED[$this->noticeRelated['type']][0] ?? null);
    }

    private function forgetClosedRelated(): void
    {
        $from = $this->relatedFrom();

        if ($from === null || ! in_array($from, $this->noticeLinked, true)) {
            $this->noticeRelated = null;
        }
    }

    public function render(NoticeSearch $search, SemanticIndex $index, CompanyDirectory $companies): View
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
        $close = $notice === null ? [] : $this->closeRecords($search, $index, $companies, $notice);
        $this->noticeLinked = array_values(array_filter(
            $this->noticeLinked,
            static fn (string $open): bool => array_key_exists($open, $panels) || ($close[$open] ?? null) !== null,
        ));
        $this->forgetClosedRelated();

        if ($this->noticeRelated !== null && ! $this->relatedExists($this->noticeRelated, (int) $companies->current()->id)) {
            $this->noticeRelated = null;
        }

        return view('livewire.drawers.shell', [
            'notice' => $notice,
            'company' => $company,
            'panels' => $panels,
            'close' => $close,
            'relations' => $notice === null ? [] : NoticeRelations::load($notice->id, $companies->current()->id),
            'canOpenUsers' => Gate::allows('comptes.lire'),
            'livePanels' => [
                'decision' => Gate::allows('decision.valider'),
                'qualification' => Gate::allows('qualification.lire'),
                'response' => Gate::allows('reponses.ecrire'),
                'tasks' => Gate::allows('travail.ecrire'),
            ],
            'canEditOutcome' => Gate::allows('resultats.ecrire'),
            'canEditResponse' => Gate::allows('reponses.ecrire'),
        ]);
    }

    /**
     * @param  array{type: string, id: int}  $related
     */
    private function relatedExists(array $related, int $companyId): bool
    {
        $model = match ($related['type']) {
            'outcome' => Outcome::class,
            'response' => BidResponse::class,
            default => null,
        };

        return $model !== null && $model::query()->where('company_id', $companyId)->whereKey($related['id'])->exists();
    }

    /**
     * Records close in meaning to the notice, per panel. A null panel is not offered:
     * no vector yet, type switched off, or no permission to read it.
     *
     * @return array<string, Collection<int, Model>|null>
     */
    private function closeRecords(NoticeSearch $search, SemanticIndex $index, CompanyDirectory $companies, Notice $notice): array
    {
        if (! $index->has($notice)) {
            return [];
        }

        $companyId = (int) $companies->current()->id;

        return [
            self::SIMILAR => $search->similar($notice, self::CLOSE_LIMIT),
            self::SIMILAR_OUTCOMES => Gate::allows('resultats.lire')
                ? $index->similar($notice, EmbeddingCatalog::OUTCOME, self::CLOSE_LIMIT, $companyId)
                : null,
            self::SIMILAR_RESPONSES => Gate::allows('reponses.lire')
                ? $index->similar($notice, EmbeddingCatalog::RESPONSE, self::CLOSE_LIMIT, $companyId, fn (Builder $query) => $query->with('notice'))
                : null,
        ];
    }
}
