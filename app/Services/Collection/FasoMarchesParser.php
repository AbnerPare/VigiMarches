<?php

namespace App\Services\Collection;

class FasoMarchesParser
{
    /**
     * @return list<CollectedNotice>
     */
    public function notices(string $html, string $pageUrl): array
    {
        $parts = preg_split('/<div class="marche-card">/u', $html) ?: [];
        $notices = [];

        foreach (array_slice($parts, 1) as $part) {
            $title = $this->capture($part, '/class="marche-card-title">(.*?)<\/div>/isu');
            $authority = $this->capture($part, '/class="marche-card-autorite">(.*?)<\/div>/isu');
            $reference = $this->capture($part, '/fa-hashtag.*?<span[^>]*>(.*?)<\/span>/isu');
            $quotidien = $this->capture($part, '/fa-newspaper.*?<span[^>]*>(.*?)<\/span>/isu');
            $badge = $this->capture($part, '/class="badge badge-orange">(.*?)<\/span>/isu');
            $date = $this->capture($part, '/class="badge badge-date">(.*?)<\/span>/isu');
            $href = null;

            if (preg_match('/href="(\/marches\/\d+\/)"/u', $part, $match) === 1) {
                $href = Text::absoluteUrl($pageUrl, $match[1]);
            }

            if ($title === null || $href === null) {
                continue;
            }

            $label = trim(($badge ?? '').' '.$title);

            $notices[] = new CollectedNotice(
                object: $title,
                url: $href,
                kind: Text::kind($label),
                reference: $reference,
                authority: $authority,
                procedureType: $badge,
                quotidienNumber: $quotidien !== null ? Text::issueNumber($quotidien) : null,
                publishedOn: $date !== null ? Text::frenchDate($date) : null,
            );
        }

        return $notices;
    }

    public function fullText(string $html): ?string
    {
        if (preg_match('/white-space:\s*pre-wrap[^>]*>(.*?)<\/div>/isu', $html, $match) !== 1) {
            return null;
        }

        $text = Text::plain($match[1]);

        return $text === '' ? null : $text;
    }

    private function capture(string $html, string $pattern): ?string
    {
        if (preg_match($pattern, $html, $match) !== 1) {
            return null;
        }

        $text = Text::plain(strip_tags($match[1]));

        return $text === '' ? null : $text;
    }
}
