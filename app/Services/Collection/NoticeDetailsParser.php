<?php

namespace App\Services\Collection;

class NoticeDetailsParser
{
    /**
     * Champs écrits dans le texte. Une clé absente n'a pas été lue.
     *
     * @return array<string, mixed>
     */
    public function read(string $text): array
    {
        $plain = Text::plain($text);
        $details = [];

        $amount = $this->amount($plain);

        if ($amount !== null) {
            $details['estimated_amount'] = $amount;
        }

        $price = $this->after($plain, '/montant non remboursable de\s+([^.]{6,160})/iu');

        if ($price !== null) {
            $details['dossier_price'] = preg_replace('/\s+au\s+.*$/iu', '', $price) ?? $price;
        }

        $guarantee = $this->after($plain, '/(garantie de soumission[^.]{0,200})/iu');

        if ($guarantee !== null) {
            $details['guarantee'] = mb_strtoupper(mb_substr($guarantee, 0, 1)).mb_substr($guarantee, 1);
        }

        $deadline = $this->deadline($plain);

        if (isset($deadline['deadline_on'])) {
            $details['deadline_on'] = $deadline['deadline_on'];
        }

        if (isset($deadline['deadline_time'])) {
            $details['deadline_time'] = $deadline['deadline_time'];
        }

        $withdrawal = $this->after($plain, '/retrait du dossier[^.]{0,80}?\b(?:au|à|auprès de)\s+([^.]{6,140})/iu');

        if ($withdrawal !== null) {
            $details['withdrawal_place'] = $withdrawal;
        }

        $submission = $this->after($plain, '/d[eé]p[oô]t des offres[^.]{0,80}?\b(?:au|à|auprès de)\s+([^.]{6,140})/iu');

        if ($submission !== null) {
            $details['submission_place'] = $submission;
        }

        $conditions = $this->after($plain, '/conditions particuli[eè]res\s*:?\s*([^.]{6,180})/iu');

        if ($conditions !== null) {
            $details['conditions'] = $conditions;
        }

        $page = $this->sourcePage($plain);

        if ($page !== null) {
            $details['source_page'] = $page;
        }

        $lots = $this->lots($plain);

        if ($lots !== []) {
            $details['lots'] = $lots;
        }

        return $details;
    }

    private function amount(string $text): ?string
    {
        if (preg_match('/montant pr[eé]visionnel[^.]{0,160}/iu', $text, $sentence) !== 1) {
            return null;
        }

        $words = 'un|une|deux|trois|quatre|cinq|six|sept|huit|neuf|dix|onze|douze|treize|quatorze|quinze|seize|vingt|trente|quarante|cinquante|soixante|cent|cents|mille|million|millions|milliard|milliards|et';

        if (preg_match('/(?:(?:'.$words.')\s+){1,8}\([^)]{2,40}\)\s*FCFA|\d[\d\s]{2,}\s*FCFA/iu', $sentence[0], $match) === 1) {
            return trim($match[0]);
        }

        return null;
    }

    private function deadline(string $text): array
    {
        if (preg_match('/(?:date limite|au plus tard).{0,140}/iu', $text, $window) !== 1) {
            return [];
        }

        $found = [];
        $date = Text::frenchDate($window[0]);

        if ($date !== null) {
            $found['deadline_on'] = $date;
        }

        if (preg_match('/\bà\s+(\d{1,2}\s*h(?:eures?)?(?:\s*\d{1,2})?)/iu', $window[0], $time) === 1) {
            $found['deadline_time'] = trim($time[1]);
        }

        return $found;
    }

    private function sourcePage(string $text): ?string
    {
        if (preg_match('/quotidien.{0,80}\bpage\s+(\d{1,3})\b/iu', $text, $match) === 1) {
            return $match[1];
        }

        if (preg_match('/\bpage\s+(\d{1,3})\b.{0,40}quotidien/iu', $text, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function lots(string $text): array
    {
        if (preg_match_all('/\blot\s*(\d+)\s*[:\-–]\s*([^.]{4,120})/iu', $text, $matches, PREG_SET_ORDER) === false) {
            return [];
        }

        $lots = [];

        foreach (array_slice($matches, 0, 12) as $match) {
            $lots[] = 'Lot '.$match[1].' : '.trim($match[2]);
        }

        return $lots;
    }

    private function after(string $text, string $pattern): ?string
    {
        if (preg_match($pattern, $text, $match) !== 1) {
            return null;
        }

        $value = trim($match[1], " \t\n\r\0\x0B,;:");

        return $value === '' ? null : $value;
    }
}
