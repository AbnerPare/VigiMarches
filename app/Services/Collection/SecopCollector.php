<?php

namespace App\Services\Collection;

use App\Models\Edition;
use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Throwable;

class SecopCollector
{
    public function __construct(
        private SecopListingParser $parser,
        private PdfText $pdf,
        private QuotidienNoticeParser $notices,
    ) {}

    public function collect(Source $source): CollectionResult
    {
        $editions = [];
        $page = 0;

        do {
            $separator = str_contains($source->url, '?') ? '&' : '?';
            $response = $this->http()->get($source->url.$separator.'page='.$page.'&size=20');
            $response->throw();
            $payload = $response->json();

            if (! is_array($payload)) {
                break;
            }

            $editions = array_merge($editions, $this->parser->editions($payload));
            $page++;
            $last = (bool) ($payload['last'] ?? true);
        } while (! $last && $page < 15);

        $notices = [];

        foreach (array_slice($editions, 0, 4) as $edition) {
            $notices = array_merge($notices, $this->readEdition($source, $edition));
        }

        return new CollectionResult($editions, $notices);
    }

    /**
     * @return list<CollectedNotice>
     */
    private function readEdition(Source $source, CollectedEdition $edition): array
    {
        $stored = Edition::query()
            ->where('source_id', $source->id)
            ->where('external_key', $edition->key)
            ->first();

        if ($stored?->text_status === 'lu') {
            return [];
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders(['User-Agent' => 'VigiMarches/1.0', 'Accept' => 'application/pdf,*/*'])
                ->get($edition->documentUrl);
            $response->throw();
            $text = $this->pdf->read($response->body());
        } catch (Throwable) {
            $edition->textStatus = 'illisible';
            $edition->textNote = 'Le PDF n’a pas pu être lu.';

            return [];
        }

        if ($text === null) {
            $edition->textStatus = 'illisible';
            $edition->textNote = 'Le PDF n’a pas livré de texte.';

            return [];
        }

        $found = $this->notices->notices($text, $edition);
        $edition->textStatus = 'lu';
        $edition->textNote = $found === [] ? 'Le texte a été lu. Aucun avis n’y a été découpé.' : null;

        return $found;
    }

    private function http()
    {
        return Http::timeout(20)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'VigiMarches/1.0']);
    }
}
