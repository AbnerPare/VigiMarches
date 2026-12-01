<?php

namespace App\Services\Collection;

use App\Models\Source;
use Illuminate\Support\Facades\Http;

class SecopCollector
{
    public function __construct(private SecopListingParser $parser) {}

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

        return new CollectionResult($editions);
    }

    private function http()
    {
        return Http::timeout(20)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'VigiMarches/1.0']);
    }
}
