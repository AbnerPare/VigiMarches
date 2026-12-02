<?php

declare(strict_types=1);

namespace App\Services\Collection;

final class EditionReading
{
    public function __construct(
        public ?string $text,
        public string $status,
        public ?string $note,
    ) {}
}
