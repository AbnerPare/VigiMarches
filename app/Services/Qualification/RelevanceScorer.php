<?php

namespace App\Services\Qualification;

use App\Models\Company;
use App\Models\Notice;
use App\Models\Qualification;

class RelevanceScorer
{
    public function propose(Notice $notice, Company $company): Qualification
    {
        $existing = Qualification::query()
            ->where('company_id', $company->id)
            ->where('notice_id', $notice->id)
            ->first();

        if ($existing !== null && $existing->status !== 'proposee') {
            return $existing;
        }

        $keywords = $this->lines($company->profile['keywords'] ?? []);
        $found = $this->found($notice, $keywords);
        $score = $keywords === [] ? null : min(100, count($found) * 25);
        $justification = match (true) {
            $keywords === [] => 'Le profil de l’entreprise ne contient aucun mot-clé.',
            $found === [] => 'Aucun mot du profil n’est écrit dans l’avis.',
            default => 'Mots du profil écrits dans l’avis : '.implode(', ', $found).'.',
        };

        return Qualification::query()->updateOrCreate(
            ['company_id' => $company->id, 'notice_id' => $notice->id],
            [
                'score' => $score,
                'justification' => $justification,
                'opportunity' => null,
                'status' => 'proposee',
            ],
        );
    }

    /**
     * @param  list<string>  $keywords
     * @return list<string>
     */
    private function found(Notice $notice, array $keywords): array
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

        foreach ($keywords as $keyword) {
            $needle = $this->fold($keyword);

            if (mb_strlen($needle) < 3 || ! str_contains($haystack, $needle)) {
                continue;
            }

            $found[] = $keyword;
        }

        return $found;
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
        $value = mb_strtolower($value);

        return strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }
}
