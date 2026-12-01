<?php

namespace App\Services\Collection;

class QuotidienNoticeParser
{
    public function __construct(
        private NoticeDetailsParser $details,
        private RequiredDocumentsParser $documents,
    ) {}

    /**
     * @return list<CollectedNotice>
     */
    public function notices(string $text, CollectedEdition $edition): array
    {
        $parts = preg_split(
            '/(?=(?:AVIS\s+D[\'’]|AVIS\s+À|AVIS\s+A\s|DEMANDE\s+DE\s+PRIX|RECTIFICATIF|AVIS\s+DE\s+REPORT|R[ÉE]SULTATS?\s+D[\'’]))/iu',
            $text,
        ) ?: [];

        $notices = [];

        foreach ($parts as $part) {
            $plain = trim(preg_replace('/\s+/u', ' ', $part) ?? '');

            if (preg_match('/^(AVIS\s|DEMANDE\s+DE\s+PRIX|RECTIFICATIF|R[ÉE]SULTAT)/iu', $plain) !== 1) {
                continue;
            }

            if (mb_strlen($plain) < 40) {
                continue;
            }

            $object = mb_substr($plain, 0, 240);
            $read = $this->details->read($plain);
            $deadline = $read['deadline_on'] ?? null;
            unset($read['deadline_on']);

            $notices[] = new CollectedNotice(
                object: $object,
                url: $edition->documentUrl.'#avis-'.(count($notices) + 1),
                kind: Text::kind($plain),
                reference: $this->reference($plain),
                authority: $this->authority($plain),
                procedureType: Text::procedure($plain),
                quotidienNumber: $edition->number,
                publishedOn: $edition->publishedOn,
                deadlineOn: is_string($deadline) ? $deadline : null,
                requirementsRead: true,
                requirements: $this->documents->read($plain),
                detailsRead: true,
                details: $read,
            );

            if (count($notices) >= 40) {
                break;
            }
        }

        return $notices;
    }

    private function reference(string $text): ?string
    {
        if (preg_match_all('/n\s*[°º]\s*([A-Z0-9][A-Z0-9\/-]{2,40})/iu', $text, $matches) === false) {
            return null;
        }

        foreach ($matches[1] as $candidate) {
            if (preg_match('/^\d{3,5}$/', $candidate) === 1) {
                continue;
            }

            return 'N° '.$candidate;
        }

        return null;
    }

    private function authority(string $text): ?string
    {
        if (preg_match('/autorit[eé] contractante\s*:?\s*([^.]{4,140})/iu', $text, $match) !== 1) {
            return null;
        }

        return trim($match[1]);
    }
}
