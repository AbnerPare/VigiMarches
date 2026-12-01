<?php

namespace App\Services\Suite;

use App\Services\Collection\Text;
use Illuminate\Support\Carbon;

class Rules
{
    public static function blockReason(bool $otherCompanyAlreadyBidding, bool $directionAllows): ?string
    {
        if (! $otherCompanyAlreadyBidding || $directionAllows) {
            return null;
        }

        return 'Deux entreprises s’apprêtent à répondre séparément. La direction doit valider.';
    }

    /**
     * @return array<string, string>
     */
    public static function retroDates(string $deadline): array
    {
        $day = Carbon::parse($deadline)->startOfDay();

        return [
            'Achat du dossier' => $day->copy()->subDays(15)->toDateString(),
            'Caution' => $day->copy()->subDays(10)->toDateString(),
            'Rédaction' => $day->copy()->subDays(7)->toDateString(),
            'Signatures' => $day->copy()->subDays(2)->toDateString(),
            'Dépôt' => $day->toDateString(),
        ];
    }

    public static function appealDate(?string $publishedOn, string $text): ?string
    {
        if ($publishedOn === null || preg_match('/d[eé]lai de\s+(\d{1,3})\s+jours/iu', $text, $match) !== 1) {
            return null;
        }

        return Carbon::parse($publishedOn)->addDays((int) $match[1])->toDateString();
    }

    /**
     * @param  list<array{kind?: string, label?: string}>  $requirements
     * @param  list<string>  $vaultLabels
     * @return list<string>
     */
    public static function gaps(array $requirements, array $vaultLabels, bool $hasTariff): array
    {
        $gaps = [];
        $known = array_map(fn (string $label) => self::fold($label), $vaultLabels);

        foreach ($requirements as $item) {
            if (($item['kind'] ?? null) !== 'remettre' || ! is_string($item['label'] ?? null)) {
                continue;
            }

            $wanted = self::fold($item['label']);
            $found = false;

            foreach ($known as $label) {
                if ($label !== '' && (str_contains($wanted, $label) || str_contains($label, $wanted))) {
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $gaps[] = $item['label'];
            }
        }

        if (! $hasTariff) {
            $gaps[] = 'Grille tarifaire non enregistrée.';
        }

        return $gaps;
    }

    /**
     * @param  array<string, ?string>  $existing
     * @param  array<string, ?string>  $incoming
     * @return array<string, ?string>
     */
    public static function buyerFill(array $existing, array $incoming): array
    {
        foreach (['contact_name', 'function_name', 'address', 'phone', 'email', 'withdrawal_place', 'submission_place'] as $field) {
            if (blank($existing[$field] ?? null) && filled($incoming[$field] ?? null)) {
                $existing[$field] = $incoming[$field];
            }
        }

        return $existing;
    }

    /**
     * @param  list<string>  $domains
     * @return list<string>
     */
    public static function matchingDomains(array $domains, string $noticeText): array
    {
        $haystack = self::fold($noticeText);
        $found = [];

        foreach ($domains as $domain) {
            $needle = self::fold($domain);

            if (mb_strlen($needle) >= 4 && str_contains($haystack, $needle)) {
                $found[] = $domain;
            }
        }

        return $found;
    }

    public static function registrationNotice(string $object): bool
    {
        $text = mb_strtolower($object);

        return str_contains($text, 'base de donn')
            || str_contains($text, 'répertoire')
            || str_contains($text, 'repertoire')
            || str_contains($text, 'inscription');
    }

    public static function fold(string $value): string
    {
        $value = mb_strtolower(Text::plain($value));

        return strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }
}
