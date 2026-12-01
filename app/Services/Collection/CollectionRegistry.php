<?php

namespace App\Services\Collection;

use App\Models\Source;
use RuntimeException;

class CollectionRegistry
{
    public function collect(Source $source): CollectionResult
    {
        return match ($source->collector) {
            'secop' => app(SecopCollector::class)->collect($source),
            'dgcmef' => app(DgcmefCollector::class)->collect($source),
            'arcop' => app(ArcopCollector::class)->collect($source),
            'fasomarches' => app(FasoMarchesCollector::class)->collect($source),
            'html' => app(HtmlPageCollector::class)->collect($source),
            default => throw new RuntimeException('Collecteur inconnu : '.$source->collector),
        };
    }
}
