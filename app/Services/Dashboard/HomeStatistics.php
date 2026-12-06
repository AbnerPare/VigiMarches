<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Alert;
use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\NoticeSighting;
use App\Models\Outcome;
use App\Models\Qualification;
use App\Models\Review;
use App\Models\Source;
use App\Support\CollectionLabels;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Figures and chart series shown on the home dashboard.
 *
 * Every method takes "today" in the platform timezone so results are reproducible in tests.
 */
final class HomeStatistics
{
    /** @var array<string, string> */
    public const PERIODS = ['30j' => '30 jours', '90j' => '90 jours', '12m' => '12 mois', 'tout' => 'Tout'];

    /** @var array<string, string> */
    public const DIMENSIONS = ['type' => 'Type d’avis', 'procedure' => 'Procédure', 'source' => 'Source', 'acheteur' => 'Acheteur'];

    /** @var array<string, string> */
    public const SORTS = ['desc' => 'Plus fréquents', 'asc' => 'Moins fréquents', 'alpha' => 'A → Z'];

    /** Rows drawn in the breakdown chart before the rest is grouped under "Autres". */
    public const BREAKDOWN_LIMIT = 8;

    /**
     * Headline figures for the cards at the top of the page.
     *
     * @return array{notices: int, recent: int, previous: int, trend: ?int, open: int, dueSoon: int, sources: int, activeSources: int, failingSources: int, lastCollectedAt: ?CarbonImmutable}
     */
    public function headline(CarbonImmutable $today): array
    {
        $recentStart = $today->subDays(29);
        $previousStart = $today->subDays(59);

        $recent = Notice::query()->whereBetween('published_on', [$recentStart->toDateString(), $today->toDateString()])->count();
        $previous = Notice::query()->whereBetween('published_on', [$previousStart->toDateString(), $recentStart->subDay()->toDateString()])->count();
        $lastCollectedAt = Source::query()->max('last_collected_at');

        return [
            'notices' => Notice::query()->count(),
            'recent' => $recent,
            'previous' => $previous,
            'trend' => $previous > 0 ? (int) round(($recent - $previous) / $previous * 100) : null,
            'open' => Notice::query()->where('deadline_on', '>=', $today->toDateString())->count(),
            'dueSoon' => Notice::query()->whereBetween('deadline_on', [$today->toDateString(), $today->addDays(7)->toDateString()])->count(),
            'sources' => Source::query()->count(),
            'activeSources' => Source::query()->where('active', true)->count(),
            'failingSources' => Source::query()->where('active', true)->whereNotNull('last_error')->where('last_error', '!=', '')->count(),
            'lastCollectedAt' => $lastCollectedAt === null ? null : CarbonImmutable::parse($lastCollectedAt)->timezone($today->getTimezone()),
        ];
    }

    /**
     * Today's review and reminders for one company.
     *
     * @return array{status: ?string, reminders: int}
     */
    public function review(int $companyId, CarbonImmutable $today): array
    {
        return [
            'status' => Review::query()->where('company_id', $companyId)->whereDate('review_on', $today->toDateString())->value('status'),
            'reminders' => Alert::query()->where('company_id', $companyId)->whereDate('remind_on', $today->toDateString())->count(),
        ];
    }

    /**
     * Notices published per day, week, month or quarter over the period.
     *
     * @return array{unit: string, buckets: list<array{label: string, short: string, count: int}>, total: int, max: int}
     */
    public function timeline(string $period, CarbonImmutable $today): array
    {
        $start = $this->periodStart($period, $today) ?? $this->firstPublication($today);
        $unit = match (true) {
            $period === '30j' => 'day',
            $period === '90j' => 'week',
            $start->diffInMonths($today) <= 24 => 'month',
            default => 'quarter',
        };
        $start = match ($unit) {
            'week' => $start->startOfWeek(CarbonInterface::MONDAY),
            'month' => $start->startOfMonth(),
            'quarter' => $start->startOfQuarter(),
            default => $start,
        };

        $perDay = Notice::query()
            ->whereNotNull('published_on')
            ->whereBetween('published_on', [$start->toDateString(), $today->toDateString()])
            ->selectRaw('published_on as day, count(*) as total')
            ->groupBy('published_on')
            ->pluck('total', 'day');

        $buckets = [];
        for ($cursor = $start; $cursor->lessThanOrEqualTo($today); $cursor = $this->nextBucket($cursor, $unit)) {
            $buckets[$this->bucketKey($cursor, $unit)] = ['label' => $this->bucketLabel($cursor, $unit), 'short' => $this->bucketShort($cursor, $unit), 'count' => 0];
        }

        foreach ($perDay as $day => $total) {
            $key = $this->bucketKey(CarbonImmutable::parse(substr((string) $day, 0, 10), $today->getTimezone()), $unit);
            if (isset($buckets[$key])) {
                $buckets[$key]['count'] += (int) $total;
            }
        }

        $counts = array_column($buckets, 'count');

        return [
            'unit' => $unit,
            'buckets' => array_values($buckets),
            'total' => array_sum($counts),
            'max' => $counts === [] ? 0 : max($counts),
        ];
    }

    /**
     * Notices of the period split by type, procedure, source or buyer, sorted as asked.
     *
     * @return array{rows: list<array{label: string, count: int, share: float, other: bool}>, total: int, distinct: int, missing: int}
     */
    public function breakdown(string $dimension, string $sort, string $period, CarbonImmutable $today): array
    {
        if (! array_key_exists($dimension, self::DIMENSIONS) || ! array_key_exists($sort, self::SORTS)) {
            throw new InvalidArgumentException('Unknown breakdown dimension or sort.');
        }

        $start = $this->periodStart($period, $today);
        $notices = fn (): Builder => Notice::query()->when($start !== null, fn (Builder $query) => $query
            ->whereBetween('published_on', [$start->toDateString(), $today->toDateString()]));

        $missing = 0;
        $raw = match ($dimension) {
            'type' => $notices()->selectRaw('kind as name, count(*) as total')->groupBy('kind')->pluck('total', 'name')
                ->mapWithKeys(fn ($total, $kind) => [CollectionLabels::kind((string) $kind)[0] => (int) $total])->all(),
            'procedure' => $notices()->selectRaw('procedure_type as name, count(*) as total')->groupBy('procedure_type')->pluck('total', 'name')->all(),
            'acheteur' => $notices()->selectRaw('authority as name, count(*) as total')->groupBy('authority')->pluck('total', 'name')->all(),
            'source' => NoticeSighting::query()
                ->join('sources', 'sources.id', '=', 'notice_sightings.source_id')
                ->whereIn('notice_sightings.notice_id', $notices()->select('id'))
                ->selectRaw('sources.name as name, count(distinct notice_sightings.notice_id) as total')
                ->groupBy('sources.name')
                ->pluck('total', 'name')
                ->all(),
        };

        $groups = [];
        foreach ($raw as $name => $total) {
            $label = trim((string) $name);
            if ($label === '') {
                if ($dimension === 'acheteur') {
                    $missing += (int) $total;

                    continue;
                }
                $label = 'Non précisé';
            }

            if ($dimension === 'procedure') {
                $label = Str::ucfirst(str_replace('’', "'", Str::lower($label)));
            }

            $key = $this->groupKey($label);
            $groups[$key] ??= ['label' => $label, 'count' => 0];
            $groups[$key]['count'] += (int) $total;
            if (Str::upper($groups[$key]['label']) === $groups[$key]['label'] && Str::upper($label) !== $label) {
                $groups[$key]['label'] = $label;
            }
        }

        $rows = array_values($groups);
        usort($rows, match ($sort) {
            'asc' => fn (array $a, array $b): int => [$a['count'], $this->groupKey($a['label'])] <=> [$b['count'], $this->groupKey($b['label'])],
            'alpha' => fn (array $a, array $b): int => $this->groupKey($a['label']) <=> $this->groupKey($b['label']),
            default => fn (array $a, array $b): int => [$b['count'], $this->groupKey($a['label'])] <=> [$a['count'], $this->groupKey($b['label'])],
        });

        $total = array_sum(array_column($rows, 'count'));
        $shown = array_slice($rows, 0, self::BREAKDOWN_LIMIT);
        $rest = array_sum(array_column(array_slice($rows, self::BREAKDOWN_LIMIT), 'count'));
        $shown = array_map(fn (array $row): array => $row + ['other' => false], $shown);
        if ($rest > 0) {
            $shown[] = ['label' => 'Autres ('.(count($rows) - self::BREAKDOWN_LIMIT).')', 'count' => $rest, 'other' => true];
        }

        return [
            'rows' => array_map(fn (array $row): array => [
                'label' => $row['label'],
                'count' => $row['count'],
                'share' => $total > 0 ? round($row['count'] / $total * 100, 1) : 0.0,
                'other' => $row['other'],
            ], $shown),
            'total' => $total,
            'distinct' => count($rows),
            'missing' => $missing,
        ];
    }

    /**
     * Notices with a written deadline, by time left.
     *
     * @return array{segments: list<array{key: string, label: string, count: int}>, total: int}
     */
    public function deadlines(CarbonImmutable $today): array
    {
        $day = $today->toDateString();
        $in7 = $today->addDays(7)->toDateString();
        $in30 = $today->addDays(30)->toDateString();

        $segments = [
            ['key' => 'week', 'label' => 'Sous 7 jours', 'count' => Notice::query()->whereBetween('deadline_on', [$day, $in7])->count()],
            ['key' => 'month', 'label' => '8 à 30 jours', 'count' => Notice::query()->where('deadline_on', '>', $in7)->where('deadline_on', '<=', $in30)->count()],
            ['key' => 'later', 'label' => 'Plus de 30 jours', 'count' => Notice::query()->where('deadline_on', '>', $in30)->count()],
            ['key' => 'past', 'label' => 'Passées', 'count' => Notice::query()->where('deadline_on', '<', $day)->count()],
        ];

        return ['segments' => $segments, 'total' => array_sum(array_column($segments, 'count'))];
    }

    /**
     * Next notices to close, nearest first.
     *
     * @return list<array{id: int, object: string, authority: ?string, kind: string, deadline: string, daysLeft: int}>
     */
    public function upcoming(CarbonImmutable $today, int $limit = 6): array
    {
        return Notice::query()
            ->where('deadline_on', '>=', $today->toDateString())
            ->orderBy('deadline_on')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get(['id', 'object', 'authority', 'kind', 'deadline_on'])
            ->map(function (Notice $notice) use ($today): array {
                $deadline = CarbonImmutable::parse($notice->deadline_on, $today->getTimezone())->startOfDay();

                return [
                    'id' => $notice->id,
                    'object' => Str::limit(Str::squish((string) $notice->object), 140),
                    'authority' => filled($notice->authority) ? Str::squish((string) $notice->authority) : null,
                    'kind' => CollectionLabels::kind((string) $notice->kind)[0],
                    'deadline' => $deadline->locale(app()->getLocale())->isoFormat('D MMM YYYY'),
                    'daysLeft' => (int) $today->startOfDay()->diffInDays($deadline),
                ];
            })
            ->all();
    }

    /**
     * From read notices to won contracts, for one company.
     *
     * @return array{notices: int, qualified: int, decided: int, responses: int, won: int}
     */
    public function pipeline(int $companyId): array
    {
        return [
            'notices' => Notice::query()->count(),
            'qualified' => Qualification::query()->where('company_id', $companyId)->where('score', '>', 0)->where('status', '!=', 'ecarte')->count(),
            'decided' => Decision::query()->where('company_id', $companyId)->where('choice', 'repondre')->count(),
            'responses' => BidResponse::query()->where('company_id', $companyId)->count(),
            'won' => Outcome::query()->where('company_id', $companyId)->where('result', 'attribue')->count(),
        ];
    }

    /**
     * First day of the period, or null for the whole history.
     */
    public function periodStart(string $period, CarbonImmutable $today): ?CarbonImmutable
    {
        return match ($period) {
            '30j' => $today->subDays(29)->startOfDay(),
            '90j' => $today->subDays(89)->startOfDay(),
            '12m' => $today->startOfMonth()->subMonths(11),
            'tout' => null,
            default => throw new InvalidArgumentException('Unknown period.'),
        };
    }

    private function firstPublication(CarbonImmutable $today): CarbonImmutable
    {
        $first = Notice::query()->where('published_on', '<=', $today->toDateString())->min('published_on');

        return $first === null
            ? $today->startOfMonth()->subMonths(11)
            : CarbonImmutable::parse(substr((string) $first, 0, 10), $today->getTimezone());
    }

    private function nextBucket(CarbonImmutable $cursor, string $unit): CarbonImmutable
    {
        return match ($unit) {
            'day' => $cursor->addDay(),
            'week' => $cursor->addWeek(),
            'month' => $cursor->addMonthNoOverflow(),
            default => $cursor->addMonthsNoOverflow(3),
        };
    }

    private function bucketKey(CarbonImmutable $day, string $unit): string
    {
        return match ($unit) {
            'day' => $day->toDateString(),
            'week' => $day->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
            'month' => $day->format('Y-m'),
            default => $day->year.'-T'.$day->quarter,
        };
    }

    private function bucketLabel(CarbonImmutable $start, string $unit): string
    {
        $local = $start->locale(app()->getLocale());

        return match ($unit) {
            'day' => $local->isoFormat('dddd D MMMM'),
            'week' => __('Semaine du :date', ['date' => $local->isoFormat('D MMMM')]),
            'month' => Str::ucfirst($local->isoFormat('MMMM YYYY')),
            default => __(':quarterᵉ trimestre :year', ['quarter' => $start->quarter, 'year' => $start->year]),
        };
    }

    private function bucketShort(CarbonImmutable $start, string $unit): string
    {
        $local = $start->locale(app()->getLocale());

        return match ($unit) {
            'day', 'week' => $local->isoFormat('D MMM'),
            'month' => $local->isoFormat('MMM YY'),
            default => __('T:quarter :year', ['quarter' => $start->quarter, 'year' => $start->format('y')]),
        };
    }

    private function groupKey(string $label): string
    {
        return Str::lower(Str::ascii(str_replace('’', "'", $label)));
    }
}
