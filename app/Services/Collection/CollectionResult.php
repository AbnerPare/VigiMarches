<?php

namespace App\Services\Collection;

class CollectionResult
{
    /**
     * @param  list<CollectedEdition>  $editions
     * @param  list<CollectedNotice>  $notices
     */
    public function __construct(
        public array $editions = [],
        public array $notices = [],
    ) {}
}
