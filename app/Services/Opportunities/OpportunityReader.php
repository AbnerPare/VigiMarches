<?php

declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Models\Buyer;
use App\Models\Company;
use App\Models\ContractEvent;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Participation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Concurrence observée sur six mois, à partir des participations et des résultats enregistrés.
 * Un nombre qui n'est pas écrit reste non calculé.
 */
class OpportunityReader
{
    /** @var array<int, array{public: array<string, mixed>, markets: list<array<string, mixed>>, constraints: list<array<string, mixed>>}> */
    private array $cache = [];

    /**
     * @return array<string, mixed>
     */
    public function report(Company $company, ?Carbon $today = null): array
    {
        return $this->built($company, $today)['public'];
    }

    /**
     * @return array{score: int, reason: string}|null
     */
    public function chance(Notice $notice, Company $company, ?Carbon $today = null): ?array
    {
        $built = $this->built($company, $today);
        $authorityKey = $this->fold((string) $notice->authority);
        $domainKey = $this->domainKey($this->noticeText($notice), $this->domainLines($company));
        $pool = $authorityKey !== ''
            ? array_values(array_filter($built['markets'], fn (array $market): bool => $market['authority_key'] === $authorityKey))
            : [];
        $scope = 'cet acheteur';

        if ($this->informative($pool) === []) {
            $pool = $domainKey === null
                ? []
                : array_values(array_filter($built['markets'], fn (array $market): bool => $market['domain_key'] === $domainKey));
            $scope = 'ce domaine';
        }

        $pool = $this->informative($pool);

        if ($pool === []) {
            return null;
        }

        $counts = array_values(array_filter(
            array_map(fn (array $market): ?int => $market['candidates'], $pool),
            fn (?int $count): bool => $count !== null,
        ));

        if ($counts !== []) {
            $average = array_sum($counts) / count($counts);
            $score = match (true) {
                $average <= 1 => 80,
                $average <= 2 => 60,
                $average <= 3 => 40,
                default => 25,
            };
            $reasons = [$this->competitionSentence($average, $scope)];
        } elseif (collect($pool)->contains(fn (array $market): bool => $market['fruitless'])) {
            $score = 70;
            $reasons = ['Résultat infructueux enregistré pour '.$scope.', sans nombre de soumissionnaires.'];
        } else {
            $score = 65;
            $reasons = ['Relance écrite pour '.$scope.', sans nombre de soumissionnaires.'];
        }

        $profile = is_array($company->profile) ? $company->profile : [];
        $profileRegions = $this->lines($profile['regions'] ?? []);
        $region = $this->regionName($this->noticeText($notice), $profileRegions);

        if ($region !== null && $profileRegions !== [] && ! $this->listed($region, $profileRegions)) {
            $score -= 10;
            $reasons[] = 'La région '.$region.' est hors du profil.';
        }

        if ($authorityKey !== '' && collect($built['constraints'])->contains(fn (array $constraint): bool => $constraint['key'] === $authorityKey)) {
            $score -= 15;
            $reasons[] = 'Retard de paiement écrit pour cet acheteur.';
        }

        if (preg_match('/insecurite|zone rouge|situation securitaire/u', $this->fold($this->noticeText($notice))) === 1) {
            $score -= 10;
            $reasons[] = 'Une contrainte de sécurité est écrite dans l’avis.';
        }

        return [
            'score' => max(0, min(100, $score)),
            'reason' => implode(' ', $reasons),
        ];
    }

    /**
     * @return array{public: array<string, mixed>, markets: list<array<string, mixed>>, constraints: list<array<string, mixed>>}
     */
    private function built(Company $company, ?Carbon $today): array
    {
        $day = ($today ?? now())->timezone(config('vigimarches.timezone'))->toDateString();

        if (isset($this->cache[$company->id]) && $this->cache[$company->id]['public']['to'] === $day) {
            return $this->cache[$company->id];
        }

        return $this->cache[$company->id] = $this->build($company, $today);
    }

    /**
     * @return array{public: array<string, mixed>, markets: list<array<string, mixed>>, constraints: list<array<string, mixed>>}
     */
    private function build(Company $company, ?Carbon $today): array
    {
        $today = ($today ?? now())->timezone(config('vigimarches.timezone'))->startOfDay();
        $from = $today->copy()->subMonths(6);
        $planFrom = $today->copy()->subMonths(12)->toDateString();
        $fromDay = $from->toDateString();
        $toDay = $today->toDateString();
        $profile = is_array($company->profile) ? $company->profile : [];
        $profileLines = $this->profileLines($profile);
        $domainLines = $this->domainLines($company);
        $profileRegions = $this->lines($profile['regions'] ?? []);
        $profileApprovals = $this->lines($profile['approvals'] ?? []);
        $notices = Notice::query()->orderBy('id')->get();
        $noticesByKey = [];

        foreach ($notices as $notice) {
            $noticesByKey[$this->key($notice->authority, $notice->object)][] = $notice;
        }

        $buyers = Buyer::query()->get()->keyBy(fn (Buyer $buyer): string => $this->fold($buyer->name));
        $markets = $this->markets($company, $notices, $noticesByKey, $buyers, $profileRegions, $domainLines);
        $window = array_values(array_filter(
            $markets,
            fn (array $market): bool => $this->inWindow($market['date'], $fromDay, $toDay),
        ));
        $thin = array_values(array_filter($window, fn (array $market): bool => $this->isThin($market)));
        $constraints = $this->constraints($company, $toDay);
        $open = $this->openNotices($notices, $profileLines, $toDay);
        $upcoming = $this->upcoming($notices, $window, $profileLines, $planFrom, $fromDay, $toDay);
        $axes = $this->axes($thin, $domainLines, $profileRegions, $profileApprovals);
        $suggestions = $this->suggestions($thin, $upcoming, $profileLines);

        $public = [
            'from' => $fromDay,
            'to' => $toDay,
            'period' => $from->locale(app()->getLocale())->isoFormat('D MMMM YYYY').' — '.$today->locale(app()->getLocale())->isoFormat('D MMMM YYYY'),
            'markets_label' => (string) count($window),
            'average_label' => $this->averageLabel($window),
            'fruitless_label' => $this->shareLabel($window, fn (array $market): bool => $market['fruitless']),
            'single_label' => $this->singleLabel($window),
            'relaunched_label' => $this->shareLabel($window, fn (array $market): bool => $market['relaunched']),
            'concentration' => $this->concentration($window),
            'thin' => array_map(fn (array $market): array => $this->thinItem($market), $thin),
            'open' => $open,
            'upcoming' => $upcoming,
            'axes' => $axes,
            'suggestions' => $suggestions,
            'buyers' => $this->buckets($window, 'authority', 'Autorité non écrite'),
            'domains' => $this->buckets($window, 'domain_label', 'Domaine non écrit'),
            'regions' => $this->buckets($window, 'region', 'Territoire non écrit'),
            'constraints' => $constraints,
            'empty_thin' => 'Aucun marché à faible concurrence sur les six derniers mois.',
            'empty_open' => $profileLines === []
                ? 'Le profil n’a aucune ligne : aucun avis ouvert n’est proposé.'
                : 'Aucun avis ouvert n’écrit une ligne du profil.',
            'empty_upcoming' => 'Aucun plan de passation et aucun acheteur récurrent sur la période.',
            'empty_axes' => 'Aucun axe justifié par les données enregistrées.',
            'empty_constraints' => 'Aucun retard de paiement enregistré.',
            'empty_indicators' => 'Aucun marché sur la période.',
        ];

        return [
            'public' => $public,
            'markets' => $window,
            'constraints' => $constraints,
        ];
    }

    /**
     * @param  iterable<int, Notice>  $notices
     * @param  array<string, list<Notice>>  $noticesByKey
     * @param  Collection<string, Buyer>  $buyers
     * @param  list<string>  $profileRegions
     * @param  list<string>  $domainLines
     * @return list<array<string, mixed>>
     */
    private function markets(Company $company, iterable $notices, array $noticesByKey, $buyers, array $profileRegions, array $domainLines): array
    {
        $markets = [];

        foreach (Participation::query()->with('competitor')->orderBy('id')->get() as $participation) {
            $key = $this->key($participation->authority, $participation->object);
            $market = $markets[$key] ?? $this->blank($participation->authority, $participation->object);
            $name = $participation->competitor?->name;
            $market['competitors'][(string) $participation->competitor_id] = is_string($name) && $name !== '' ? $name : null;

            if ($participation->won && $market['winner'] === null && is_string($name) && $name !== '') {
                $market['winner'] = $name;
            }

            if (filled($participation->grouping)) {
                $market['groupings'][$this->fold($participation->grouping)] = $participation->grouping;
            }

            if ($market['amount'] === null) {
                $market['amount'] = $participation->forecast_amount ?? $participation->read_amount ?? $participation->corrected_amount;
            }

            if ($this->textSaysRelaunch($participation->object.' '.$participation->motive)) {
                $market['relaunched'] = true;
            }

            $markets[$key] = $this->withDate($market, $this->day($participation->created_at), false);
        }

        foreach (Outcome::query()->where('company_id', $company->id)->orderBy('id')->get() as $outcome) {
            $key = $this->key($outcome->authority, $outcome->object);
            $market = $markets[$key] ?? $this->blank($outcome->authority, $outcome->object);
            $market['fruitless'] = $market['fruitless'] || $outcome->result === 'infructueux';

            if ($market['winner'] === null && $outcome->result === 'attribue' && filled($outcome->winner_name)) {
                $market['winner'] = $outcome->winner_name;
            }

            if ($this->textSaysRelaunch($outcome->object.' '.$outcome->source_text)) {
                $market['relaunched'] = true;
            }

            $published = $this->day($outcome->published_on);
            $market = $this->withDate($market, $published ?? $this->day($outcome->created_at), $published !== null);

            if ($published !== null && ($market['outcome_on'] === null || $published > $market['outcome_on'])) {
                $market['outcome_on'] = $published;
            }

            $markets[$key] = $market;
        }

        foreach ($markets as $key => $market) {
            $market['candidates'] = $market['competitors'] === [] ? null : count($market['competitors']);

            foreach ($noticesByKey[$key] ?? [] as $notice) {
                $market = $this->absorbNotice($market, $notice);
            }

            $markets[$key] = $market;
        }

        foreach ($notices as $notice) {
            if (! $this->textSaysRelaunch($notice->object.' '.$notice->procedure_type)) {
                continue;
            }

            $key = $this->key($notice->authority, $notice->object);
            $market = $markets[$key] ?? $this->blank($notice->authority, $notice->object);
            $market['relaunched'] = true;
            $markets[$key] = $this->absorbNotice($market, $notice);
        }

        foreach ($markets as $key => $market) {
            if ($market['fruitless'] && $market['outcome_on'] !== null) {
                foreach ($noticesByKey[$key] ?? [] as $notice) {
                    $published = $this->day($notice->published_on);

                    if ($published !== null && $published > $market['outcome_on'] && in_array($notice->kind, ['avis', 'report', 'rectificatif'], true)) {
                        $market['relaunched'] = true;
                    }
                }
            }

            $buyer = $buyers->get($market['authority_key']);

            if ($buyer !== null) {
                $market['text'] = trim($market['text'].' '.$buyer->address.' '.$buyer->name);
            }

            if ($market['region'] === null) {
                $market['region'] = $this->regionName($market['text'], $profileRegions);
            }

            $market['domain_key'] = $this->domainKey($market['text'], $domainLines);
            $market['domain_label'] = $this->domainLabel($market['text'], $domainLines);
            $markets[$key] = $market;
        }

        return array_values($markets);
    }

    /**
     * @param  array<string, mixed>  $market
     * @return array<string, mixed>
     */
    private function absorbNotice(array $market, Notice $notice): array
    {
        $market['notice_id'] ??= $notice->id;
        $published = $this->day($notice->published_on);
        $market = $this->withDate($market, $published ?? $this->day($notice->created_at), $published !== null);

        if ($market['amount'] === null) {
            $market['amount'] = $this->money($notice->details['estimated_amount'] ?? null);
        }

        foreach ($notice->requirements ?? [] as $item) {
            $label = is_array($item) ? trim((string) ($item['label'] ?? '')) : '';

            if ($label !== '') {
                $market['requirements'][$this->fold($label)] = $label;
            }
        }

        $details = is_array($notice->details) ? $notice->details : [];
        $market['text'] = trim($market['text'].' '.$notice->object.' '.$notice->authority.' '.$notice->procedure_type.' '.($details['conditions'] ?? '').' '.implode(' ', $market['requirements']));

        if ($this->textSaysRelaunch($notice->object.' '.$notice->procedure_type)) {
            $market['relaunched'] = true;
        }

        return $market;
    }

    /**
     * @param  list<array<string, mixed>>  $pool
     * @return list<array<string, mixed>>
     */
    private function informative(array $pool): array
    {
        return array_values(array_filter(
            $pool,
            fn (array $market): bool => $market['candidates'] !== null || $market['fruitless'] || $market['relaunched'],
        ));
    }

    /**
     * @param  array<string, mixed>  $market
     */
    private function isThin(array $market): bool
    {
        return $market['candidates'] === 1 || $market['fruitless'] || $market['relaunched'];
    }

    /**
     * @param  array<string, mixed>  $market
     * @return array{title: string, authority: string, when: string, amount: string, basis: string, text: string}
     */
    private function thinItem(array $market): array
    {
        $parts = [];

        if ($market['candidates'] !== null) {
            $parts[] = $market['candidates'] === 1
                ? '1 soumissionnaire enregistré.'
                : $market['candidates'].' soumissionnaires enregistrés.';
        }

        if ($market['fruitless']) {
            $parts[] = 'Résultat infructueux enregistré.';
        }

        if ($market['relaunched']) {
            $parts[] = 'Relance écrite.';
        }

        return [
            'title' => $market['object'] !== '' ? $market['object'] : 'Objet non écrit',
            'authority' => $market['authority'] ?? 'Autorité non écrite',
            'when' => $this->frenchDay($market['date']),
            'amount' => $market['amount'] === null ? 'montant non écrit' : number_format((int) $market['amount'], 0, ',', ' ').' FCFA',
            'basis' => implode(' ', $parts),
            'text' => $market['text'],
            'notice_id' => $market['notice_id'],
            'candidates' => $market['candidates'],
            'flags' => array_values(array_filter([
                $market['candidates'] === 1 ? 'Candidat unique' : null,
                $market['fruitless'] ? 'Infructueux' : null,
                $market['relaunched'] ? 'Relancé' : null,
            ])),
            'competitors' => array_values(array_filter($market['competitors'])),
            'winner' => $market['winner'],
            'region' => $market['region'],
            'domain' => $market['domain_label'],
        ];
    }

    /**
     * @param  iterable<int, Notice>  $notices
     * @param  list<string>  $profileLines
     * @return list<array{title: string, authority: string, when: string, basis: string, text: string}>
     */
    private function openNotices(iterable $notices, array $profileLines, string $today): array
    {
        $items = [];

        foreach ($notices as $notice) {
            if (! in_array($notice->kind, ['avis', 'report', 'rectificatif'], true)) {
                continue;
            }

            $deadline = $this->day($notice->deadline_on);

            if ($deadline === null || $deadline < $today) {
                continue;
            }

            $found = $this->foundLines($this->noticeText($notice), $profileLines);

            if ($found === []) {
                continue;
            }

            $items[] = [
                'title' => $notice->object,
                'authority' => $notice->authority ?: 'Autorité non écrite',
                'when' => $this->frenchDay($deadline),
                'basis' => 'Lignes du profil écrites dans l’avis : '.implode(', ', $found).'.',
                'text' => $this->noticeText($notice),
                'notice_id' => $notice->id,
                'found' => array_values($found),
                'days_left' => (int) Carbon::parse($today)->diffInDays(Carbon::parse($deadline)),
            ];
        }

        return $items;
    }

    /**
     * @param  iterable<int, Notice>  $notices
     * @param  list<array<string, mixed>>  $window
     * @param  list<string>  $profileLines
     * @return list<array{title: string, basis: string, text: string}>
     */
    private function upcoming(iterable $notices, array $window, array $profileLines, string $planFrom, string $fromDay, string $today): array
    {
        $items = [];

        foreach ($notices as $notice) {
            if ($notice->kind !== 'plan') {
                continue;
            }

            $published = $this->day($notice->published_on) ?? $this->day($notice->created_at);
            $deadline = $this->day($notice->deadline_on);

            if ($published !== null && $published < $planFrom && ($deadline === null || $deadline < $today)) {
                continue;
            }

            $found = $this->foundLines($this->noticeText($notice), $profileLines);
            $basis = 'Plan de passation enregistré.';

            if ($found !== []) {
                $basis .= ' Lignes du profil écrites : '.implode(', ', $found).'.';
            }

            $items[] = [
                'title' => $notice->object,
                'authority' => $notice->authority ?: null,
                'when' => $published === null ? null : $this->frenchDay($published),
                'basis' => $basis,
                'text' => $this->noticeText($notice),
                'notice_id' => $notice->id,
                'found' => array_values($found),
                'kind' => 'plan',
            ];
        }

        $perAuthority = [];

        foreach ($window as $market) {
            if ($market['authority_key'] === '') {
                continue;
            }

            $perAuthority[$market['authority_key']]['name'] = $market['authority'];
            $perAuthority[$market['authority_key']]['keys'][$market['key']] = true;
        }

        foreach ($notices as $notice) {
            if (! in_array($notice->kind, ['avis', 'plan', 'report', 'rectificatif'], true)) {
                continue;
            }

            $published = $this->day($notice->published_on) ?? $this->day($notice->created_at);

            if (! $this->inWindow($published, $fromDay, $today)) {
                continue;
            }

            $authorityKey = $this->fold((string) $notice->authority);

            if ($authorityKey === '') {
                continue;
            }

            $perAuthority[$authorityKey]['name'] = $notice->authority;
            $perAuthority[$authorityKey]['keys'][$this->key($notice->authority, $notice->object)] = true;
        }

        foreach ($perAuthority as $row) {
            $count = count($row['keys']);

            if ($count < 2) {
                continue;
            }

            $items[] = [
                'title' => $row['name'],
                'basis' => $count.' marchés enregistrés pour cet acheteur sur six mois.',
                'text' => $row['name'],
                'kind' => 'buyer',
                'markets' => $count,
            ];
        }

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $thin
     * @param  list<string>  $domainLines
     * @param  list<string>  $profileRegions
     * @param  list<string>  $profileApprovals
     * @return list<array{title: string, basis: string}>
     */
    private function axes(array $thin, array $domainLines, array $profileRegions, array $profileApprovals): array
    {
        $axes = [];
        $regions = [];

        foreach ($thin as $market) {
            if ($market['region'] === null || $this->listed($market['region'], $profileRegions)) {
                continue;
            }

            $key = $this->fold($market['region']);
            $regions[$key]['label'] = $market['region'];
            $regions[$key]['count'] = ($regions[$key]['count'] ?? 0) + 1;
        }

        foreach (array_slice($regions, 0, 5) as $region) {
            $word = $region['count'] > 1 ? 'marchés peu concurrentiels' : 'marché peu concurrentiel';
            $axes[] = [
                'title' => 'Région',
                'basis' => 'La région '.$region['label'].' est écrite sur '.$region['count'].' '.$word.' et n’est pas dans le profil.',
            ];
        }

        $approvals = [];

        foreach ($thin as $market) {
            foreach ($market['requirements'] as $label) {
                if (! $this->isApproval($label) || $this->listed($label, $profileApprovals)) {
                    continue;
                }

                $approvals[$this->fold($label)] = $label;
            }
        }

        foreach (array_slice($approvals, 0, 5) as $label) {
            $axes[] = [
                'title' => 'Agrément',
                'basis' => 'Pièce écrite « '.$label.' », absente des agréments du profil.',
            ];
        }

        $counts = [];
        $display = [];

        foreach ($thin as $market) {
            $seen = [];

            foreach (preg_split('/[^\p{L}]+/u', (string) $market['object']) ?: [] as $token) {
                $word = $this->fold($token);

                if (mb_strlen($word) < 6 || isset($seen[$word]) || isset($this->stops()[$word])) {
                    continue;
                }

                if ($this->listed($token, $domainLines) || isset($this->regions()[$word]) || $this->listed($token, $profileRegions)) {
                    continue;
                }

                $seen[$word] = true;
                $counts[$word] = ($counts[$word] ?? 0) + 1;
                $display[$word] ??= $token;
            }
        }

        arsort($counts);
        $added = 0;

        foreach ($counts as $word => $count) {
            if ($count < 2 || $added >= 3) {
                break;
            }

            $axes[] = [
                'title' => 'Domaine',
                'basis' => 'Le mot « '.$display[$word].' » est écrit sur '.$count.' marchés peu concurrentiels et n’est pas dans le profil.',
            ];
            $added++;
        }

        $groupings = [];

        foreach ($thin as $market) {
            foreach ($market['groupings'] as $name) {
                $groupings[$this->fold($name)] = [$name, $market['object']];
            }
        }

        foreach (array_slice($groupings, 0, 5) as [$name, $object]) {
            $axes[] = [
                'title' => 'Groupement',
                'basis' => 'Groupement écrit « '.$name.' » sur « '.$object.' ».',
            ];
        }

        return $axes;
    }

    /**
     * @param  list<array<string, mixed>>  $thin
     * @param  list<array{title: string, basis: string, text: string}>  $upcoming
     * @param  list<string>  $profileLines
     * @return list<array{title: string, basis: string}>
     */
    private function suggestions(array $thin, array $upcoming, array $profileLines): array
    {
        $items = [];

        foreach ($this->thinItems($thin) as $item) {
            if ($profileLines !== [] && $this->foundLines($item['text'], $profileLines) !== []) {
                $items[] = ['title' => $item['title'], 'basis' => $item['basis']];
            }
        }

        foreach ($upcoming as $item) {
            if ($profileLines !== [] && $this->foundLines($item['text'], $profileLines) !== [] && count($items) < 12) {
                $items[] = ['title' => $item['title'], 'basis' => $item['basis']];
            }
        }

        return array_slice($items, 0, 12);
    }

    /**
     * @param  list<array<string, mixed>>  $thin
     * @return list<array{title: string, authority: string, when: string, amount: string, basis: string, text: string}>
     */
    private function thinItems(array $thin): array
    {
        return array_map(fn (array $market): array => $this->thinItem($market), $thin);
    }

    /**
     * @return list<array{title: string, basis: string, key: string}>
     */
    private function constraints(Company $company, string $today): array
    {
        $outcomes = Outcome::query()->where('company_id', $company->id)->get()->keyBy('id');
        $items = [];

        foreach (ContractEvent::query()->where('company_id', $company->id)->where('kind', 'paiement')->whereNotNull('due_on')->get() as $event) {
            $due = $this->day($event->due_on);
            $done = $this->day($event->done_on);

            if ($due === null) {
                continue;
            }

            $late = $done !== null ? $done > $due : $due < $today;

            if (! $late) {
                continue;
            }

            $buyer = trim((string) $outcomes->get($event->outcome_id)?->authority);

            if ($buyer === '') {
                continue;
            }

            $basis = $done !== null
                ? 'Échéance '.$this->frenchDay($due).', paiement enregistré le '.$this->frenchDay($done).'.'
                : 'Échéance '.$this->frenchDay($due).', paiement non enregistré.';
            $items[$buyer.'|'.$basis] = [
                'title' => $buyer,
                'basis' => $basis,
                'key' => $this->fold($buyer),
            ];
        }

        return array_values($items);
    }

    /**
     * @param  list<array<string, mixed>>  $markets
     * @return list<array{label: string, markets: string, candidates: string, fruitless: string, single: string, relaunched: string, amount: string}>
     */
    private function buckets(array $markets, string $field, string $missing): array
    {
        $groups = [];

        foreach ($markets as $market) {
            $label = $market[$field] ?: $missing;
            $groups[$label][] = $market;
        }

        ksort($groups);
        $rows = [];

        foreach ($groups as $label => $items) {
            $known = array_values(array_filter(
                array_map(fn (array $market): ?int => $market['candidates'], $items),
                fn (?int $count): bool => $count !== null,
            ));
            $amounts = array_values(array_filter(
                array_map(fn (array $market): ?int => $market['amount'] === null ? null : (int) $market['amount'], $items),
                fn (?int $amount): bool => $amount !== null,
            ));
            $rows[] = [
                'label' => $label,
                'markets' => (string) count($items),
                'candidates' => $known === [] ? 'non écrit' : $this->formatAverage(array_sum($known) / count($known)),
                'fruitless' => (string) count(array_filter($items, fn (array $market): bool => $market['fruitless'])),
                'single' => (string) count(array_filter($items, fn (array $market): bool => $market['candidates'] === 1)),
                'relaunched' => (string) count(array_filter($items, fn (array $market): bool => $market['relaunched'])),
                'amount' => $amounts === [] ? 'non écrit' : number_format(array_sum($amounts), 0, ',', ' ').' FCFA',
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $markets
     */
    private function averageLabel(array $markets): string
    {
        $known = array_values(array_filter(
            array_map(fn (array $market): ?int => $market['candidates'], $markets),
            fn (?int $count): bool => $count !== null,
        ));

        if ($known === []) {
            return 'non calculé';
        }

        return $this->formatAverage(array_sum($known) / count($known));
    }

    /**
     * @param  list<array<string, mixed>>  $markets
     */
    private function singleLabel(array $markets): string
    {
        $known = array_values(array_filter($markets, fn (array $market): bool => $market['candidates'] !== null));

        if ($known === []) {
            return 'non calculé';
        }

        $single = count(array_filter($known, fn (array $market): bool => $market['candidates'] === 1));

        return $this->percent($single / count($known));
    }

    /**
     * @param  list<array<string, mixed>>  $markets
     * @param  callable(array<string, mixed>): bool  $match
     */
    private function shareLabel(array $markets, callable $match): string
    {
        if ($markets === []) {
            return 'non calculé';
        }

        return $this->percent(count(array_filter($markets, $match)) / count($markets));
    }

    /**
     * @param  list<array<string, mixed>>  $markets
     */
    private function concentration(array $markets): string
    {
        $wins = [];

        foreach ($markets as $market) {
            if (! is_string($market['winner']) || $market['winner'] === '') {
                continue;
            }

            $key = $this->fold($market['winner']);
            $wins[$key]['name'] = $market['winner'];
            $wins[$key]['count'] = ($wins[$key]['count'] ?? 0) + 1;
        }

        $total = array_sum(array_map(fn (array $row): int => $row['count'], $wins));

        if ($total < 2) {
            return 'Concentration non calculée : moins de deux attributions enregistrées.';
        }

        uasort($wins, fn (array $left, array $right): int => $right['count'] <=> $left['count']);
        $top = array_values($wins)[0];
        $word = $top['count'] > 1 ? 'attributions' : 'attribution';

        return $top['name'].' concentre '.$top['count'].' '.$word.' sur '.$total.'.';
    }

    /**
     * @return array<string, mixed>
     */
    private function blank(?string $authority, ?string $object): array
    {
        $authority = trim((string) $authority);
        $object = trim((string) $object);

        return [
            'authority' => $authority !== '' ? $authority : null,
            'authority_key' => $this->fold($authority),
            'object' => $object,
            'key' => $this->key($authority, $object),
            'competitors' => [],
            'candidates' => null,
            'fruitless' => false,
            'relaunched' => false,
            'winner' => null,
            'amount' => null,
            'date' => null,
            'date_is_publication' => false,
            'outcome_on' => null,
            'region' => null,
            'requirements' => [],
            'groupings' => [],
            'text' => trim($authority.' '.$object),
            'domain_key' => null,
            'domain_label' => null,
            'notice_id' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $market
     * @return array<string, mixed>
     */
    private function withDate(array $market, ?string $day, bool $publication): array
    {
        if ($day === null) {
            return $market;
        }

        if ($market['date'] === null || ($publication && ! $market['date_is_publication']) || ($publication === $market['date_is_publication'] && $day > $market['date'])) {
            $market['date'] = $day;
            $market['date_is_publication'] = $publication;
        }

        return $market;
    }

    private function competitionSentence(float $average, string $scope): string
    {
        $word = abs($average - 1) >= 0.05 ? 'soumissionnaires enregistrés' : 'soumissionnaire enregistré';

        return 'Concurrence observée pour '.$scope.' : '.$this->formatAverage($average).' '.$word.'.';
    }

    private function formatAverage(float $value): string
    {
        $decimals = abs($value - round($value)) < 0.05 ? 0 : 1;

        return number_format($value, $decimals, ',', ' ');
    }

    private function percent(float $ratio): string
    {
        return number_format($ratio * 100, 0, ',', ' ').' %';
    }

    private function frenchDay(?string $day): string
    {
        if ($day === null) {
            return 'date non écrite';
        }

        return Carbon::parse($day)->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
    }

    private function inWindow(?string $day, string $from, string $to): bool
    {
        return $day !== null && $day >= $from && $day <= $to;
    }

    private function key(?string $authority, ?string $object): string
    {
        return $this->fold((string) $authority).'|'.$this->fold((string) $object);
    }

    private function day(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->timezone(config('vigimarches.timezone'))->toDateString();
        }

        if (! is_string($value)) {
            return null;
        }

        return Carbon::parse($value)->timezone(config('vigimarches.timezone'))->toDateString();
    }

    private function money(mixed $raw): ?int
    {
        if (! is_scalar($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw);

        if ($digits === null || $digits === '') {
            return null;
        }

        return (int) $digits;
    }

    private function textSaysRelaunch(string $text): bool
    {
        return str_contains($this->fold($text), 'relance');
    }

    private function isApproval(string $label): bool
    {
        return preg_match('/agr[eé]ment|licence|autorisation/iu', $label) === 1;
    }

    private function noticeText(Notice $notice): string
    {
        $details = is_array($notice->details) ? $notice->details : [];
        $labels = [];

        foreach ($notice->requirements ?? [] as $item) {
            if (is_array($item) && filled($item['label'] ?? null)) {
                $labels[] = $item['label'];
            }
        }

        return trim(implode(' ', array_filter([
            $notice->object,
            $notice->authority,
            $notice->procedure_type,
            $details['conditions'] ?? null,
            implode(' ', $labels),
        ])));
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return list<string>
     */
    private function profileLines(array $profile): array
    {
        $lines = [];

        foreach (['domains', 'keywords', 'regions', 'approvals'] as $key) {
            foreach ($this->lines($profile[$key] ?? []) as $line) {
                $lines[$this->fold($line)] ??= $line;
            }
        }

        return array_values($lines);
    }

    /**
     * @return list<string>
     */
    private function domainLines(Company $company): array
    {
        $profile = is_array($company->profile) ? $company->profile : [];
        $lines = [];

        foreach (['domains', 'keywords'] as $key) {
            foreach ($this->lines($profile[$key] ?? []) as $line) {
                $lines[$this->fold($line)] ??= $line;
            }
        }

        return array_values($lines);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function foundLines(string $text, array $lines): array
    {
        $folded = $this->fold($text);
        $found = [];

        foreach ($lines as $line) {
            $needle = $this->fold($line);

            if (mb_strlen($needle) < 3 || ! $this->containsTerm($folded, $needle)) {
                continue;
            }

            $found[] = $line;
        }

        return $found;
    }

    /**
     * @param  list<string>  $lines
     */
    private function domainKey(string $text, array $lines): ?string
    {
        $best = null;

        foreach ($this->foundLines($text, $lines) as $line) {
            $needle = $this->fold($line);

            if ($best === null || mb_strlen($needle) > mb_strlen($best)) {
                $best = $needle;
            }
        }

        return $best;
    }

    /**
     * @param  list<string>  $lines
     */
    private function domainLabel(string $text, array $lines): ?string
    {
        $best = null;
        $label = null;

        foreach ($this->foundLines($text, $lines) as $line) {
            $needle = $this->fold($line);

            if ($best === null || mb_strlen($needle) > mb_strlen($best)) {
                $best = $needle;
                $label = $line;
            }
        }

        return $label;
    }

    /**
     * @param  list<string>  $known
     */
    private function listed(string $label, array $known): bool
    {
        $folded = $this->fold($label);

        foreach ($known as $line) {
            $needle = $this->fold($line);

            if ($needle === '' || mb_strlen($needle) < 3) {
                continue;
            }

            if ($folded === $needle || $this->containsTerm($folded, $needle) || $this->containsTerm($needle, $folded)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $profileRegions
     */
    private function regionName(string $text, array $profileRegions): ?string
    {
        if (preg_match('/r[eé]gion\s+(?:de\s+l[\'’]|de\s+la\s+|du\s+|des\s+|de\s+)([A-Za-zÀ-ÿ][A-Za-zÀ-ÿ \-]{2,40})/u', $text, $match) === 1) {
            $name = trim(preg_split('/[,;.]/u', $match[1])[0] ?? $match[1]);
            $name = trim(preg_replace('/\s+(et|pour|dans|au|aux)\b.*$/iu', '', $name) ?? $name);

            if ($name !== '') {
                return $this->canonicalRegion($name);
            }
        }

        $folded = $this->fold($text);
        $catalog = $this->regions();
        uksort($catalog, fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        foreach ($catalog as $key => $label) {
            if ($this->containsTerm($folded, $key)) {
                return $label;
            }
        }

        foreach ($profileRegions as $region) {
            if ($this->containsTerm($folded, $this->fold($region))) {
                return $region;
            }
        }

        return null;
    }

    private function canonicalRegion(string $name): string
    {
        $folded = $this->fold($name);
        $spaced = str_replace('-', ' ', $folded);
        $hyphen = str_replace(' ', '-', $folded);

        foreach ($this->regions() as $key => $label) {
            if ($folded === $key || $spaced === str_replace('-', ' ', $key) || $hyphen === $key) {
                return $label;
            }
        }

        return trim($name);
    }

    /**
     * @return array<string, string>
     */
    private function regions(): array
    {
        return [
            'boucle du mouhoun' => 'Boucle du Mouhoun',
            'hauts-bassins' => 'Hauts-Bassins',
            'hauts bassins' => 'Hauts-Bassins',
            'plateau-central' => 'Plateau-Central',
            'plateau central' => 'Plateau-Central',
            'centre-est' => 'Centre-Est',
            'centre est' => 'Centre-Est',
            'centre-nord' => 'Centre-Nord',
            'centre nord' => 'Centre-Nord',
            'centre-ouest' => 'Centre-Ouest',
            'centre ouest' => 'Centre-Ouest',
            'centre-sud' => 'Centre-Sud',
            'centre sud' => 'Centre-Sud',
            'sud-ouest' => 'Sud-Ouest',
            'sud ouest' => 'Sud-Ouest',
            'cascades' => 'Cascades',
            'sahel' => 'Sahel',
        ];
    }

    /**
     * @return array<string, true>
     */
    private function stops(): array
    {
        $words = [
            'campagne', 'campagnes', 'marches', 'marche', 'publics', 'public', 'publique', 'services', 'service',
            'fournitures', 'fourniture', 'nationale', 'national', 'ministere', 'direction', 'regionale', 'region',
            'commune', 'province', 'autorite', 'dossier', 'soumission', 'candidat', 'candidats', 'resultat',
            'resultats', 'travaux', 'prestation', 'prestations', 'acquisition', 'projet', 'projets', 'relatif',
            'relative', 'concernant', 'objet', 'objets', 'bureaux', 'bureau', 'general', 'generale', 'burkina',
            'ouagadougou', 'appel', 'offres', 'offre', 'avis', 'toutes', 'autres', 'comme', 'depuis', 'pendant',
            'chaque', 'notre', 'votre', 'leurs', 'cette', 'aussi', 'alors', 'apres', 'avant', 'encore', 'toujours',
            'jamais', 'plusieurs', 'quelques', 'seulement', 'notamment', 'egalement',
        ];

        return array_fill_keys($words, true);
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, fn ($line): bool => is_string($line) && trim($line) !== ''));
    }

    private function containsTerm(string $haystack, string $needle): bool
    {
        $pattern = '/(^|[^\p{L}\p{N}])'.preg_quote($needle, '/').'($|[^\p{L}\p{N}])/u';

        return preg_match($pattern, $haystack) === 1;
    }

    private function fold(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
            '’' => '\'',
        ]);
    }
}
