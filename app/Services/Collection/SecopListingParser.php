<?php

namespace App\Services\Collection;

class SecopListingParser
{
    /**
     * @param  array<string, mixed>  $payload
     * @return list<CollectedEdition>
     */
    public function editions(array $payload): array
    {
        $editions = [];

        foreach ($payload['content'] ?? [] as $item) {
            if (! is_array($item) || ! isset($item['id'], $item['titre'])) {
                continue;
            }

            $title = Text::plain((string) $item['titre']);
            $rank = (int) ($item['pdfs'][0]['rang'] ?? 1);
            $published = Text::frenchDate($title) ?? Text::frenchDate((string) ($item['datePublication'] ?? ''));

            $editions[] = new CollectedEdition(
                key: (string) $item['id'],
                title: $title,
                documentUrl: sprintf(
                    'https://secop-gateway.finances.bf/api/revue/publications/quotidiens/%d/pdfs/%d?service=revue-ms',
                    (int) $item['id'],
                    max(1, $rank),
                ),
                number: Text::issueNumber($title),
                publishedOn: $published,
            );
        }

        return $editions;
    }
}
