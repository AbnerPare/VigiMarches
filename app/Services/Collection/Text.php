<?php

namespace App\Services\Collection;

class Text
{
    public static function plain(string $value): string
    {
        $text = strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function kind(string $value): string
    {
        $text = mb_strtolower($value);

        return match (true) {
            str_contains($text, 'rectificatif') => 'rectificatif',
            str_contains($text, 'annulation') => 'annulation',
            str_contains($text, 'prorog') || str_contains($text, 'reporté') || str_contains($text, 'reporte') || str_contains($text, 'report de') => 'report',
            str_contains($text, 'décret') || str_contains($text, 'decret') || preg_match('/\bloi\b/u', $text) === 1 => 'texte',
            str_contains($text, 'résultat') || str_contains($text, 'resultat') || str_contains($text, 'attribut') => 'resultat',
            str_contains($text, 'plan de passation') => 'plan',
            default => 'avis',
        };
    }

    public static function procedure(string $value): ?string
    {
        $text = mb_strtolower($value);

        return match (true) {
            str_contains($text, 'demande de prix') || str_contains($text, 'demande de cotation') => 'Demande de prix',
            str_contains($text, 'manifestation') => 'Avis à manifestation d’intérêt',
            str_contains($text, 'appel d’offres') || str_contains($text, "appel d'offres") => 'Appel d’offres',
            str_contains($text, 'consultation') => 'Consultation',
            default => null,
        };
    }

    public static function issueNumber(string $value): ?int
    {
        if (preg_match('/n\s*[°ºo]\s*(\d{3,5})/iu', $value, $match) !== 1) {
            return null;
        }

        return (int) $match[1];
    }

    public static function frenchDate(string $value): ?string
    {
        $months = [
            'janvier' => 1,
            'février' => 2,
            'fevrier' => 2,
            'mars' => 3,
            'avril' => 4,
            'mai' => 5,
            'juin' => 6,
            'juillet' => 7,
            'août' => 8,
            'aout' => 8,
            'septembre' => 9,
            'octobre' => 10,
            'novembre' => 11,
            'décembre' => 12,
            'decembre' => 12,
        ];

        if (preg_match('/(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})/u', $value, $match) === 1) {
            return sprintf('%04d-%02d-%02d', (int) $match[3], (int) $match[2], (int) $match[1]);
        }

        if (preg_match('/(\d{1,2})\s+([a-zéû]+)\s+(\d{4})/iu', $value, $match) !== 1) {
            return null;
        }

        $month = $months[mb_strtolower($match[2])] ?? null;

        if ($month === null) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', (int) $match[3], $month, (int) $match[1]);
    }

    public static function absoluteUrl(string $base, string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript:') || str_starts_with(strtolower($href), 'mailto:')) {
            return null;
        }

        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }

        $parts = parse_url($base);

        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'];

        if (str_starts_with($href, '//')) {
            return $parts['scheme'].':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $path = $parts['path'] ?? '/';
        $directory = str_ends_with($path, '/') ? $path : preg_replace('#/[^/]*$#', '/', $path);

        return $origin.$directory.$href;
    }
}
