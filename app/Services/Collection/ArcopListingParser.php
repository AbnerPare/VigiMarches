<?php

namespace App\Services\Collection;

class ArcopListingParser
{
    /**
     * @return list<CollectedNotice>
     */
    public function notices(string $html, string $pageUrl): array
    {
        $notices = [];

        if (preg_match_all('/<h[23]\b[^>]*>\s*<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/isu', $html, $matches, PREG_SET_ORDER) === false) {
            return [];
        }

        foreach ($matches as $match) {
            $url = Text::absoluteUrl($pageUrl, $match[1]);
            $title = Text::plain($match[2]);

            if ($url === null || $title === '') {
                continue;
            }

            $notices[] = new CollectedNotice(
                object: $title,
                url: $url,
                kind: Text::kind($title),
                reference: $this->reference($title),
                authority: 'ARCOP',
                publishedOn: Text::frenchDate($title),
            );
        }

        return $notices;
    }

    private function reference(string $title): ?string
    {
        if (preg_match('/n\s*[°º]\s*[0-9][0-9A-Z\/\-.]*/iu', $title, $match) !== 1) {
            return null;
        }

        return Text::plain($match[0]);
    }
}
