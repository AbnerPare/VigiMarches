<?php

namespace App\Services\Collection;

class DgcmefListingParser
{
    /**
     * @return list<CollectedEdition>
     */
    public function editions(string $html, string $pageUrl): array
    {
        $editions = [];

        if (preg_match_all('/<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/isu', $html, $matches, PREG_SET_ORDER) !== false) {
            foreach ($matches as $match) {
                $url = Text::absoluteUrl($pageUrl, $match[1]);
                $title = Text::plain($match[2]);

                if ($url === null || ! str_contains(strtolower($url), '.pdf')) {
                    continue;
                }

                if (Text::issueNumber($title.' '.$url) === null && ! str_contains(mb_strtolower($title.' '.$url), 'quotidien')) {
                    continue;
                }

                $number = Text::issueNumber($title) ?? Text::issueNumber(urldecode($url));

                $editions[] = new CollectedEdition(
                    key: sha1($url),
                    title: $title !== '' ? $title : 'Quotidien'.($number ? ' n°'.$number : ''),
                    documentUrl: $url,
                    number: $number,
                    publishedOn: Text::frenchDate($title),
                );
            }
        }

        return $editions;
    }
}
