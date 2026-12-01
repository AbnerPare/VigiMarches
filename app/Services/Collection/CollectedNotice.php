<?php

namespace App\Services\Collection;

class CollectedNotice
{
    public function __construct(
        public string $object,
        public string $url,
        public string $kind = 'avis',
        public ?string $reference = null,
        public ?string $authority = null,
        public ?string $procedureType = null,
        public ?int $quotidienNumber = null,
        public ?string $publishedOn = null,
        public ?string $deadlineOn = null,
        public bool $requirementsRead = false,
        public array $requirements = [],
        public bool $detailsRead = false,
        public array $details = [],
    ) {}

    public function fingerprint(): string
    {
        $reference = $this->normalizedReference();

        if ($reference !== '') {
            return 'ref:'.$reference;
        }

        return 'txt:'.sha1(mb_strtolower(trim($this->object).'|'.trim((string) $this->authority)));
    }

    public function normalizedReference(): string
    {
        $value = mb_strtoupper(trim((string) $this->reference));

        return preg_replace('/\s+/u', ' ', $value) ?? '';
    }
}
