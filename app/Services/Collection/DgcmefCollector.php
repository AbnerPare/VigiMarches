<?php

namespace App\Services\Collection;

use App\Models\Source;
use Illuminate\Support\Facades\Http;

class DgcmefCollector
{
    public function __construct(private DgcmefListingParser $parser) {}

    public function collect(Source $source): CollectionResult
    {
        $response = Http::timeout(20)
            ->withHeaders(['User-Agent' => 'VigiMarches/1.0'])
            ->get($source->url);
        $response->throw();

        return new CollectionResult($this->parser->editions($response->body(), $source->url));
    }
}
