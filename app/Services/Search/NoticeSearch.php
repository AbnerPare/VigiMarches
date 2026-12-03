<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\Notice;
use App\Services\Ai\Embedder;
use App\Support\Vectors;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Pgvector\Laravel\Distance;
use Throwable;

/**
 * Notice search: words written in the notice first, then notices close in meaning (pgvector).
 * Without embeddings, only the written words count.
 */
final class NoticeSearch
{
    public function __construct(private Embedder $embedder) {}

    /**
     * @return Collection<int, Notice>
     */
    public function search(string $term, int $limit = 8): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < 2 || $limit < 1) {
            return new Collection();
        }

        $matches = $this->textMatches($term, $limit);

        if ($matches->count() >= $limit || ! $this->embedder->enabled()) {
            return $matches;
        }

        $vector = $this->queryVector($term);

        if ($vector === null) {
            return $matches;
        }

        $close = $this->closest($vector, (string) $this->embedder->model(), $limit - $matches->count(), $matches->modelKeys());

        return $matches->concat($close)->values();
    }

    /**
     * Notices close to this one, from the vector already stored: no call to the AI service.
     *
     * @return Collection<int, Notice>
     */
    public function similar(Notice $notice, int $limit = 5): Collection
    {
        if (! Vectors::available() || $notice->embedding === null || $notice->embedding_model === null) {
            return new Collection();
        }

        return $this->closest($notice->embedding, $notice->embedding_model, $limit, [$notice->id]);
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

    /**
     * @param  \Pgvector\Laravel\Vector|list<float>  $vector
     * @param  list<int>  $excluded
     * @return Collection<int, Notice>
     */
    private function closest(mixed $vector, string $model, int $limit, array $excluded): Collection
    {
        if ($limit < 1) {
            return new Collection();
        }

        $maxDistance = (float) config('vigimarches.ai.embedding_max_distance', 0.5);

        return Notice::query()
            ->where('embedding_model', $model)
            ->whereKeyNot($excluded)
            ->nearestNeighbors('embedding', $vector, Distance::Cosine)
            ->limit($limit)
            ->get()
            ->filter(static fn (Notice $notice): bool => $notice->neighbor_distance <= $maxDistance)
            ->values();
    }

    /**
     * The same words typed again do not call the service a second time.
     *
     * @return list<float>|null
     */
    private function queryVector(string $term): ?array
    {
        $model = (string) $this->embedder->model();
        $key = 'notice-search:'.sha1($model."\n".mb_strtolower($term));

        try {
            return Cache::remember($key, now()->addDay(), fn (): array => $this->embedder->embedOne($term));
        } catch (Throwable $exception) {
            Log::warning('Recherche par embeddings indisponible, repli sur le texte.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
