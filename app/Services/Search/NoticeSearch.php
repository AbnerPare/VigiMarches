<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\Notice;
use App\Support\EmbeddingCatalog;
use Illuminate\Database\Eloquent\Collection;

/**
 * Notice search: words written in the notice first, then notices close in meaning (pgvector).
 * Without embeddings, only the written words count.
 */
final class NoticeSearch
{
    public function __construct(private SemanticIndex $index) {}

    /**
     * @return Collection<int, Notice>
     */
    public function search(string $term, int $limit = 8): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < 2 || $limit < 1) {
            return new Collection;
        }

        $matches = $this->textMatches($term, $limit);

        if ($matches->count() >= $limit || ! $this->index->enabled(EmbeddingCatalog::NOTICE)) {
            return $matches;
        }

        $close = $this->index->search(EmbeddingCatalog::NOTICE, $term, $limit - $matches->count(), excluded: $matches->modelKeys());

        return $matches->concat($close)->values();
    }

    /**
     * Notices close to this one, from the vector already stored: no call to the AI service.
     * Null when the notice has no vector yet.
     *
     * @return Collection<int, Notice>|null
     */
    public function similar(Notice $notice, int $limit = 5): ?Collection
    {
        return $this->index->similar($notice, EmbeddingCatalog::NOTICE, $limit);
    }

    /**
     * @return Collection<int, Notice>
     */
    private function textMatches(string $term, int $limit): Collection
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return Notice::query()
            ->where(function ($query) use ($like): void {
                $query->where('object', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('authority', 'like', $like);
            })
            ->orderByDesc('published_on')
            ->limit($limit)
            ->get();
    }
}
