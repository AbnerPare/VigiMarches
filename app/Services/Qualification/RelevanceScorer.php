<?php

declare(strict_types=1);

namespace App\Services\Qualification;

use App\Models\Company;
use App\Models\Notice;
use App\Models\Qualification;
use App\Services\Opportunities\OpportunityReader;
use App\Services\Search\SemanticIndex;

class RelevanceScorer
{
    public function __construct(
        private OpportunityReader $opportunities,
        private SemanticIndex $index,
    ) {}

    public function propose(Notice $notice, Company $company): Qualification
    {
        $existing = Qualification::query()
            ->where('company_id', $company->id)
            ->where('notice_id', $notice->id)
            ->first();

        if ($existing !== null && $existing->status !== 'proposee') {
            return $existing;
        }

        $profile = is_array($company->profile) ? $company->profile : [];
        $lines = $this->profileLines($profile);
        $found = $this->found($notice, $lines);
        $amount = $this->amountNote($notice, $profile);

        $score = match (true) {
            $lines === [] => null,
            $found === [] => 0,
            default => min(100, count($found) * 20 + ($amount['inside'] ? 20 : 0)),
        };

        $justification = match (true) {
            $lines === [] => 'Le profil de l’entreprise n’a aucune ligne.',
            $found === [] => 'Aucune ligne du profil n’est écrite dans l’avis.',
            default => 'Lignes du profil écrites dans l’avis : '.implode(', ', $found).'.',
        };

        if ($amount['text'] !== null) {
            $justification .= ' '.$amount['text'];
        }

        $proximity = $this->index->proximity($notice, $company);

        if ($proximity !== null) {
            $justification .= ' Proximité de sens avec le profil : '.$proximity.' %.';
        }

        $chance = $this->opportunities->chance($notice, $company);

        if ($chance !== null) {
            $justification .= ' '.$chance['reason'];
        }

        return Qualification::query()->updateOrCreate(
            ['company_id' => $company->id, 'notice_id' => $notice->id],
            [
                'score' => $score,
                'justification' => $justification,
                'opportunity' => $chance['score'] ?? null,
                'status' => 'proposee',
            ],
        );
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
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function found(Notice $notice, array $lines): array
    {
        $haystack = $this->fold(implode(' ', array_filter([
            $notice->object,
            $notice->authority,
            $notice->procedure_type,
            $notice->reference,
            json_encode($notice->details, JSON_UNESCAPED_UNICODE),
            json_encode($notice->requirements, JSON_UNESCAPED_UNICODE),
        ])));

        $found = [];

        foreach ($lines as $line) {
            $needle = $this->fold($line);

            if (mb_strlen($needle) < 3 || ! $this->containsTerm($haystack, $needle)) {
                continue;
            }

            $found[] = $line;
        }

        return $found;
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array{inside: bool, text: ?string}
     */
    private function amountNote(Notice $notice, array $profile): array
    {
        $min = $profile['amount_min'] ?? null;
        $max = $profile['amount_max'] ?? null;

        if ($min === null && $max === null) {
            return ['inside' => false, 'text' => null];
        }

        $amount = $this->amount($notice);

        if ($amount === null) {
            return ['inside' => false, 'text' => null];
        }

        $below = $min !== null && $amount < (int) $min;
        $above = $max !== null && $amount > (int) $max;

        if ($below || $above) {
            return ['inside' => false, 'text' => 'Le montant prévisionnel est en dehors de la fourchette du profil.'];
        }

        return ['inside' => true, 'text' => 'Le montant prévisionnel est dans la fourchette du profil.'];
    }

    private function amount(Notice $notice): ?int
    {
        $raw = $notice->details['estimated_amount'] ?? null;

        if (! is_scalar($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw);

        if ($digits === null || $digits === '') {
            return null;
        }

        return (int) $digits;
    }

    private function containsTerm(string $haystack, string $needle): bool
    {
        $pattern = '/(^|[^\p{L}\p{N}])'.preg_quote($needle, '/').'($|[^\p{L}\p{N}])/u';

        return preg_match($pattern, $haystack) === 1;
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, fn ($line) => is_string($line) && trim($line) !== ''));
    }

    private function fold(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }
}
