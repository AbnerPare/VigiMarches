<?php

declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Models\Company;
use App\Models\Notice;
use App\Services\Search\SemanticIndex;
use App\Support\EmbeddingCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Open notices closest in meaning to the company profile, even when they share no word with it.
 */
final class ProfileMatches
{
    private const KINDS = ['avis', 'report', 'rectificatif'];

    /** A notice without a written deadline stays proposed for this many days after publication. */
    private const UNDATED_DAYS = 30;

    public function __construct(private SemanticIndex $index) {}

    /**
     * Null when the comparison is unavailable: embeddings off, or no vector yet for the profile.
     *
     * @return list<array{title: string, authority: ?string, when: string, basis: string, notice_id: int, flags: list<string>, days_left: ?int, score: int}>|null
     */
    public function forCompany(Company $company, int $limit = 12, ?Carbon $today = null): ?array
    {
        if ($limit < 1 || ! $this->index->enabled(EmbeddingCatalog::NOTICE) || ! $this->index->enabled(EmbeddingCatalog::COMPANY)) {
            return null;
        }

        $today = ($today ?? now())->timezone(config('vigimarches.timezone'))->startOfDay();
        $day = $today->toDateString();
        $undatedFrom = $today->copy()->subDays(self::UNDATED_DAYS)->toDateString();
        $notices = $this->index->similar($company, EmbeddingCatalog::NOTICE, $limit, scope: fn (Builder $query) => $query
            ->whereIn('kind', self::KINDS)
            ->where(fn (Builder $open) => $open
                ->whereDate('deadline_on', '>=', $day)
                ->orWhere(fn (Builder $undated) => $undated->whereNull('deadline_on')->whereDate('published_on', '>=', $undatedFrom))));

        if ($notices === null) {
            return null;
        }

        return $notices->map(function (Notice $notice) use ($today): array {
            $score = SemanticIndex::score((float) $notice->neighbor_distance);

            return [
                'title' => (string) $notice->object,
                'authority' => $notice->authority ?: null,
                'when' => $notice->deadline_on === null
                    ? 'date limite non écrite'
                    : $notice->deadline_on->locale(app()->getLocale())->isoFormat('D MMMM YYYY'),
                'basis' => 'Proche du profil par le sens : '.$score.' %. Aucun mot du profil n’est exigé.',
                'notice_id' => (int) $notice->id,
                'flags' => ['Proche du métier'],
                'days_left' => $notice->deadline_on === null ? null : (int) $today->diffInDays($notice->deadline_on, false),
                'score' => $score,
            ];
        })->values()->all();
    }
}
