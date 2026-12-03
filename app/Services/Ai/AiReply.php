<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiCall;

/**
 * Answer of a language model, or the reason why nothing was sent.
 */
final readonly class AiReply
{
    public function __construct(
        public string $lane,
        public bool $called,
        public string $reason,
        public ?string $text = null,
        public ?AiCall $call = null,
    ) {}

    public function succeeded(): bool
    {
        return $this->called && $this->text !== null && $this->call?->outcome === AiCall::SUCCEEDED;
    }
}
