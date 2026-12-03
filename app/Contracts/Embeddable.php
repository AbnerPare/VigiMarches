<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * A record whose text can be turned into a vector and searched by meaning.
 */
interface Embeddable
{
    /**
     * The text sent to the embedding model. An empty text means nothing to embed.
     */
    public function embeddingText(): string;

    /**
     * The company the record belongs to, or null when it is shared by every company.
     */
    public function embeddingCompanyId(): ?int;
}
