<?php

namespace App\Services\Collection;

class CollectedEdition
{
    public function __construct(
        public string $key,
        public string $title,
        public string $documentUrl,
        public ?int $number = null,
        public ?string $publishedOn = null,
        public ?string $textStatus = null,
        public ?string $textNote = null,
    ) {}
}
