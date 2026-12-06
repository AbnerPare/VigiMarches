<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\BidResponse;
use App\Models\Decision;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Qualification;
use App\Models\VaultItem;
use App\Models\WorkTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Management figures of one company: funnel, success, monthly trend and pending work.
 * Every figure is counted from recorded rows; a rate without a base stays null.
 */
final class SteeringStatistics
{
    public const PERIODS = HomeStatistics::PERIODS;

    public const DEFAULT_PERIOD = '90j';

    /** Months shown by the trend chart. */
    private const TREND_MONTHS = 12;

    private const DEADLINE_DAYS = 7;

    private const VAULT_DAYS = 30;

    private const LIST_LIMIT = 5;

    private const MOTIVE_LIMIT = 5;

    /** @var array<string, string> */
    public const DECISION_LABELS = [
        'repondre' => 'Répondre',
        'groupement' => 'Groupement',
        'sous_traitance' => 'Sous-traitance',
        'attendre' => 'Attendre',
        'renoncer' => 'Renoncer',
        'bloque' => 'Bloquée (pièce manquante)',
    ];

    public function __construct(private HomeStatistics $home) {}

    /**
     * The date window of a period, and the window of the same length just before it.
     *
     * @return array{start: ?CarbonImmutable, end: CarbonImmutable, previousStart: ?CarbonImmutable, previousEnd: ?CarbonImmutable, label: string}
     */
    public function window(string $period, CarbonImmutable $today): array
    {
        if (! array_key_exists($period, self::PERIODS)) {
            throw new InvalidArgumentException('Unknown period.');
        }

        $end = $today->endOfDay();
        $start = $this->home->periodStart($period, $today);

        if ($start === null) {
            return ['start' => null, 'end' => $end, 'previousStart' => null, 'previousEnd' => null, 'label' => 'Depuis le début'];
        }

        $previousEnd = $start->subDay()->endOfDay();
        $previousStart = $period === '12m'
            ? $start->subMonths(12)
            : $start->subDays($start->diffInDays($today) + 1)->startOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'previousStart' => $previousStart,
            'previousEnd' => $previousEnd,
            'label' => $start->locale(app()->getLocale())->isoFormat('D MMM YYYY').' — '.$today->locale(app()->getLocale())->isoFormat('D MMM YYYY'),
        ];
    }

    /**
     * Each stage of the funnel, its value on the previous period and its rate from the stage before.
     *
     * @return list<array{key: string, label: string, count: int, previous: ?int, delta: ?int, rate: ?int}>
     */
    public function funnel(int $companyId, string $period, CarbonImmutable $today): array
    {
        $window = $this->window($period, $today);
        $stages = [
            'notices' => 'Avis publiés',
            'qualified' => 'Avis retenus',
            'decided' => 'Décisions de répondre',
            'responses' => 'Réponses préparées',
            'won' => 'Marchés gagnés',
        ];
        $rows = [];
        $before = null;

        foreach ($stages as $key => $label) {
            $count = $this->stageCount($key, $companyId, $window['start'], $window['end']);
            $previous = $window['previousStart'] === null
                ? null
                : $this->stageCount($key, $companyId, $window['previousStart'], $window['previousEnd']);

            $rows[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'previous' => $previous,
                'delta' => $previous === null ? null : $count - $previous,
                'rate' => $before === null ? null : $this->percent($count, $before),
            ];
            $before = $count;
        }

        return $rows;
    }

    /**
     * Results of the period: won, lost, fruitless, the success rate and the most written rejection motives.
     *
     * @return array{won: int, lost: int, fruitless: int, decided: int, rate: ?int, previousRate: ?int, motives: list<array{label: string, count: int, share: int, other: bool}>}
     */
    public function success(int $companyId, string $period, CarbonImmutable $today): array
    {
        $window = $this->window($period, $today);
        $counts = $this->resultCounts($companyId, $window['start'], $window['end']);
        $previous = $window['previousStart'] === null
            ? null
            : $this->resultCounts($companyId, $window['previousStart'], $window['previousEnd']);

        return [
            ...$counts,
            'decided' => $counts['won'] + $counts['lost'],
            'rate' => $this->percent($counts['won'], $counts['won'] + $counts['lost']),
            'previousRate' => $previous === null ? null : $this->percent($previous['won'], $previous['won'] + $previous['lost']),
            'motives' => $this->motives($companyId, $window['start'], $window['end']),
        ];
    }

    /**
     * Decisions of the period by choice, in the order of DECISION_LABELS.
     *
     * @return list<array{label: string, count: int, share: int, other: bool}>
     */
    public function decisions(int $companyId, string $period, CarbonImmutable $today): array
    {
        $window = $this->window($period, $today);
        $counts = $this->between(
            Decision::query()->where('company_id', $companyId),
            'coalesce(decided_at, created_at)',
            $window['start'],
            $window['end'],
        )
            ->selectRaw('choice, count(*) as total')
            ->groupBy('choice')
            ->pluck('total', 'choice');
        $total = max(1, (int) $counts->sum());
        $rows = [];

        foreach (self::DECISION_LABELS as $choice => $label) {
            $count = (int) ($counts[$choice] ?? 0);

            if ($count > 0) {
                $rows[] = ['label' => $label, 'count' => $count, 'share' => (int) round($count / $total * 100), 'other' => false];
            }
        }

        return $rows;
    }

    /**
     * Responses, decisions to respond and won markets per month, over the last twelve months.
     *
     * @return array{months: list<array{label: string, short: string, values: array<string, int>}>, series: array<string, string>, max: int}
     */
    public function trend(int $companyId, CarbonImmutable $today): array
    {
        $start = $today->startOfMonth()->subMonths(self::TREND_MONTHS - 1);
        $series = ['decided' => 'Décisions de répondre', 'responses' => 'Réponses préparées', 'won' => 'Marchés gagnés'];
        $months = [];

        for ($cursor = $start; $cursor->lessThanOrEqualTo($today); $cursor = $cursor->addMonthNoOverflow()) {
            $months[$cursor->format('Y-m')] = [
                'label' => ucfirst($cursor->locale(app()->getLocale())->isoFormat('MMMM YYYY')),
                'short' => ucfirst($cursor->locale(app()->getLocale())->isoFormat('MMM')),
                'values' => array_fill_keys(array_keys($series), 0),
            ];
        }

        $rows = [
            'decided' => [$this->decidedQuery($companyId), 'coalesce(decided_at, created_at)'],
            'responses' => [BidResponse::query()->where('company_id', $companyId), 'created_at'],
            'won' => [Outcome::query()->where('company_id', $companyId)->where('result', 'attribue'), 'coalesce(published_on, created_at)'],
        ];

        foreach ($rows as $serie => [$query, $column]) {
            $dates = $this->between($query, $column, $start, $today->endOfDay())
                ->selectRaw($column.' as happened_on')
                ->pluck('happened_on');

            foreach ($dates as $date) {
                $key = substr((string) $date, 0, 7);

                if (isset($months[$key])) {
                    $months[$key]['values'][$serie]++;
                }
            }
        }

        $max = 0;

        foreach ($months as $month) {
            $max = max($max, ...array_values($month['values']));
        }

        return ['months' => array_values($months), 'series' => $series, 'max' => $max];
    }

    /**
     * Work waiting today, whatever the period: late tasks, responses to validate, close deadlines, vault pieces.
     *
     * @return array{lateTasks: int, tasks: list<array{label: string, due: string, notice: ?string}>, toValidate: int, deadlines: list<array{id: int, object: string, authority: ?string, deadline: string, daysLeft: int}>, deadlineCount: int, vaultExpired: int, vaultSoon: int, vault: list<array{label: string, expires: string, expired: bool}>}
     */
    public function pending(int $companyId, CarbonImmutable $today): array
    {
        $day = $today->toDateString();
        $late = WorkTask::query()
            ->where('company_id', $companyId)
            ->where('status', 'a_faire')
            ->whereDate('due_on', '<', $day);
        $deadlines = Notice::query()
            ->whereBetween('deadline_on', [$day, $today->addDays(self::DEADLINE_DAYS)->toDateString()])
            ->where(fn (Builder $followed) => $followed
                ->whereIn('id', Qualification::query()->select('notice_id')->where('company_id', $companyId)->where('status', 'retenu'))
                ->orWhereIn('id', $this->decidedQuery($companyId)->select('notice_id')));
        $vault = VaultItem::query()
            ->where('company_id', $companyId)
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', $today->addDays(self::VAULT_DAYS)->toDateString());

        return [
            'lateTasks' => (clone $late)->count(),
            'tasks' => (clone $late)->with('notice:id,object')->orderBy('due_on')->limit(self::LIST_LIMIT)->get()
                ->map(fn (WorkTask $task): array => [
                    'label' => (string) $task->label,
                    'due' => $task->due_on?->locale(app()->getLocale())->isoFormat('D MMM') ?? '',
                    'notice' => $task->notice?->object,
                ])->all(),
            'toValidate' => BidResponse::query()->where('company_id', $companyId)->where('status', 'proposee')->count(),
            'deadlineCount' => (clone $deadlines)->count(),
            'deadlines' => (clone $deadlines)->orderBy('deadline_on')->limit(self::LIST_LIMIT)->get(['id', 'object', 'authority', 'deadline_on'])
                ->map(fn (Notice $notice): array => [
                    'id' => (int) $notice->id,
                    'object' => (string) $notice->object,
                    'authority' => $notice->authority ?: null,
                    'deadline' => $notice->deadline_on->locale(app()->getLocale())->isoFormat('D MMM'),
                    'daysLeft' => (int) $today->diffInDays($notice->deadline_on),
                ])->all(),
            'vaultExpired' => (clone $vault)->whereDate('expires_on', '<', $day)->count(),
            'vaultSoon' => (clone $vault)->whereDate('expires_on', '>=', $day)->count(),
            'vault' => (clone $vault)->orderBy('expires_on')->limit(self::LIST_LIMIT)->get(['label', 'expires_on'])
                ->map(fn (VaultItem $item): array => [
                    'label' => (string) $item->label,
                    'expires' => $item->expires_on->locale(app()->getLocale())->isoFormat('D MMM YYYY'),
                    'expired' => $item->expires_on->lt($today),
                ])->all(),
        ];
    }

    private function stageCount(string $stage, int $companyId, ?CarbonImmutable $start, CarbonImmutable $end): int
    {
        [$query, $column] = match ($stage) {
            'notices' => [Notice::query(), 'published_on'],
            'qualified' => [Qualification::query()->where('company_id', $companyId)->where('status', 'retenu'), 'coalesce(validated_at, updated_at)'],
            'decided' => [$this->decidedQuery($companyId), 'coalesce(decided_at, created_at)'],
            'responses' => [BidResponse::query()->where('company_id', $companyId), 'created_at'],
            'won' => [Outcome::query()->where('company_id', $companyId)->where('result', 'attribue'), 'coalesce(published_on, created_at)'],
            default => throw new InvalidArgumentException('Unknown stage.'),
        };

        return $this->between($query, $column, $start, $end)->count();
    }

    /**
     * Decisions to bid, alone or with partners.
     */
    private function decidedQuery(int $companyId): Builder
    {
        return Decision::query()
            ->where('company_id', $companyId)
            ->whereIn('choice', ['repondre', 'groupement', 'sous_traitance']);
    }

    /**
     * @return array{won: int, lost: int, fruitless: int}
     */
    private function resultCounts(int $companyId, ?CarbonImmutable $start, CarbonImmutable $end): array
    {
        $counts = $this->between(Outcome::query()->where('company_id', $companyId), 'coalesce(published_on, created_at)', $start, $end)
            ->selectRaw('result, count(*) as total')
            ->groupBy('result')
            ->pluck('total', 'result');

        return [
            'won' => (int) ($counts['attribue'] ?? 0),
            'lost' => (int) ($counts['rejete'] ?? 0),
            'fruitless' => (int) ($counts['infructueux'] ?? 0),
        ];
    }

    /**
     * Rejection motives written on lost results, grouped regardless of case and spacing.
     *
     * @return list<array{label: string, count: int, share: int, other: bool}>
     */
    private function motives(int $companyId, ?CarbonImmutable $start, CarbonImmutable $end): array
    {
        $motives = $this->between(
            Outcome::query()->where('company_id', $companyId)->where('result', 'rejete')->whereNotNull('motive'),
            'coalesce(published_on, created_at)',
            $start,
            $end,
        )->pluck('motive');
        $groups = [];

        foreach ($motives as $motive) {
            $label = trim((string) preg_replace('/\s+/u', ' ', (string) $motive), " \t.");

            if ($label === '') {
                continue;
            }

            $key = mb_strtolower($label);
            $groups[$key] ??= ['label' => mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1), 'count' => 0];
            $groups[$key]['count']++;
        }

        uasort($groups, fn (array $left, array $right): int => [$right['count'], $left['label']] <=> [$left['count'], $right['label']]);
        $total = max(1, array_sum(array_column($groups, 'count')));
        $rows = array_map(
            fn (array $group): array => [...$group, 'share' => (int) round($group['count'] / $total * 100), 'other' => false],
            array_slice(array_values($groups), 0, self::MOTIVE_LIMIT),
        );
        $rest = array_sum(array_column(array_slice(array_values($groups), self::MOTIVE_LIMIT), 'count'));

        if ($rest > 0) {
            $rows[] = ['label' => 'Autres motifs', 'count' => $rest, 'share' => (int) round($rest / $total * 100), 'other' => true];
        }

        return $rows;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function between(Builder $query, string $column, ?CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        $expression = str_contains($column, '(') ? $column : $query->getModel()->getTable().'.'.$column;

        // A bare date as lower bound keeps the first day in SQLite, where dates compare as text.
        if ($start !== null) {
            $query->whereRaw($expression.' >= ?', [$start->toDateString()]);
        }

        return $query->whereRaw($expression.' <= ?', [$end->toDateTimeString()]);
    }

    private function percent(int $part, int $base): ?int
    {
        return $base > 0 ? (int) round($part / $base * 100) : null;
    }
}
