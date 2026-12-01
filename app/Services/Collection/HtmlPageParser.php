<?php

namespace App\Services\Collection;

class HtmlPageParser
{
    /**
     * @return list<CollectedNotice>
     */
    public function notices(string $html, string $pageUrl): array
    {
        if (preg_match_all('/<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/isu', $html, $matches, PREG_SET_ORDER) === false) {
            return [];
        }

        $notices = [];
        $seen = [];

        foreach ($matches as $match) {
            $url = Text::absoluteUrl($pageUrl, $match[1]);
            $title = Text::plain($match[2]);

            if ($url === null || mb_strlen($title) < 12 || isset($seen[$url])) {
                continue;
            }

            if (preg_match('/appel|march[eé]|avis|offre|d[eé]cret|manifestation|cotation|passation|soumission|prestataire/iu', $title) !== 1) {
                continue;
            }

            $seen[$url] = true;
            $notices[] = new CollectedNotice(
                object: $title,
                url: $url,
                kind: Text::kind($title),
                reference: Text::issueNumber($title) ? 'n°'.Text::issueNumber($title) : null,
                publishedOn: Text::frenchDate($title),
            );

            if (count($notices) >= 40) {
                break;
            }
        }

        return $notices;
    }
}
