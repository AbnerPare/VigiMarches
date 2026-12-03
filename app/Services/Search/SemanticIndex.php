<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Contracts\Embeddable;
use App\Models\Embedding;
use App\Services\Ai\Embedder;
use App\Support\EmbeddingCatalog;
use App\Support\Vectors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Pgvector\Laravel\Distance;
use Pgvector\Laravel\Vector;
use Throwable;

/**
 * Vectors of every searchable record in one table: computing them, and finding the closest records.
 * Records that belong to a company are only compared within that company.
 */
final class SemanticIndex
{
    /** Types shared by every company: the others always need a company. */
    private const SHARED = [EmbeddingCatalog::NOTICE];

    private const MAX_CANDIDATES = 200;

    public function __construct(private Embedder $embedder) {}

    /**
     * The embedder is configured and this type may be searched.
     */
    public function enabled(string $type): bool
    {
        return $this->embedder->enabled() && EmbeddingCatalog::isEnabled($type);
    }

    /**
     * Computes the vectors of new or modified records of one type, and drops the stale ones.
     *
     * @return array{done: int, failed: int, removed: int}
     */
    public function sync(string $type, bool $all = false, int $limit = 0): array
    {
        $class = EmbeddingCatalog::modelClass($type);
        $model = (string) $this->embedder->model();
        $batch = max(1, (int) config('vigimarches.ai.embedding_batch', 32));
        $result = ['done' => 0, 'failed' => 0, 'removed' => $this->removeOrphans($type, (new $class)->getTable())];

        $records = method_exists($class, 'acrossCompanies') ? $class::acrossCompanies() : $class::query();

        $records->chunkById($batch, function (Collection $records) use ($type, $model, $all, $limit, &$result): bool {
            $existing = Embedding::query()
                ->where('embeddable_type', $type)
                ->whereIn('embeddable_id', $records->modelKeys())
                ->get(['id', 'embeddable_id', 'company_id', 'model', 'content_hash'])
                ->keyBy('embeddable_id');
            $pending = [];

            foreach ($records as $record) {
                $text = $record->embeddingText();
                $stored = $existing->get($record->getKey());

                if ($text === '') {
                    $result['removed'] += $stored?->delete() ? 1 : 0;

                    continue;
                }

                $hash = hash('sha256', $text);

                if (! $all && $stored !== null && $stored->model === $model && $stored->content_hash === $hash) {
                    $owner = $record->embeddingCompanyId();

                    if ($stored->company_id !== $owner) {
                        $stored->forceFill(['company_id' => $owner])->save();
                    }

                    continue;
                }

                $pending[] = ['record' => $record, 'text' => $text, 'hash' => $hash];
            }

            if ($limit > 0) {
                $pending = array_slice($pending, 0, max(0, $limit - $result['done'] - $result['failed']));
            }

            if ($pending !== []) {
                $this->store($type, $model, $pending, $result);
            }

            return $limit === 0 || $limit > $result['done'] + $result['failed'];
        });

        return $result;
    }

    /**
     * Removes every vector of a type, for instance when a private type is switched off.
     */
    public function forget(string $type): int
    {
        EmbeddingCatalog::modelClass($type);

        return Embedding::query()->where('embeddable_type', $type)->delete();
    }

    public function has(Model&Embeddable $record): bool
    {
        return $this->vectorOf($record) !== null;
    }

    /**
     * The stored vector of a record, computed with the current model.
     */
    public function vectorOf(Model&Embeddable $record): ?Vector
    {
        $type = EmbeddingCatalog::typeOf($record);

        if (! $this->enabled($type) || ! Vectors::available()) {
            return null;
        }

        $embedding = Embedding::query()
            ->where('embeddable_type', $type)
            ->where('embeddable_id', $record->getKey())
            ->where('model', (string) $this->embedder->model())
            ->first(['id', 'embedding']);

        return $embedding?->embedding;
    }

    /**
     * Records of a type close to another record, or null when that record has no vector yet.
     *
     * @param  (callable(Builder): void)|null  $scope
     * @return Collection<int, Model>|null
     */
    public function similar(Model&Embeddable $record, string $type, int $limit, ?int $companyId = null, ?callable $scope = null): ?Collection
    {
        $vector = $this->vectorOf($record);

        if ($vector === null || ! $this->enabled($type)) {
            return null;
        }

        $excluded = EmbeddingCatalog::typeOf($record) === $type ? [(int) $record->getKey()] : [];

        return $this->nearest($type, $vector, $limit, $companyId, $excluded, $scope);
    }

    /**
     * Records of a type close in meaning to words typed by the user.
     *
     * @param  list<int>  $excluded
     * @return Collection<int, Model>
     */
    public function search(string $type, string $term, int $limit, ?int $companyId = null, array $excluded = []): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < 2 || $limit < 1 || ! $this->enabled($type) || ! Vectors::available()) {
            return new Collection;
        }

        $vector = $this->queryVector($term);

        return $vector === null ? new Collection : $this->nearest($type, $vector, $limit, $companyId, $excluded);
    }

    /**
     * Closest records first, each with its cosine distance in neighbor_distance.
     *
     * @param  Vector|list<float>  $vector
     * @param  list<int>  $excluded
     * @param  (callable(Builder): void)|null  $scope
     * @return Collection<int, Model>
     */
    public function nearest(string $type, Vector|array $vector, int $limit, ?int $companyId = null, array $excluded = [], ?callable $scope = null): Collection
    {
        if (! in_array($type, self::SHARED, true) && $companyId === null) {
            throw new InvalidArgumentException('Les vecteurs de type '.$type.' se comparent dans une seule entreprise.');
        }

        if ($limit < 1 || ! $this->enabled($type) || ! Vectors::available()) {
            return new Collection;
        }

        $maxDistance = (float) config('vigimarches.ai.embedding_max_distance', 0.5);
        $candidates = $scope === null ? $limit : min(self::MAX_CANDIDATES, $limit * 5);
        $neighbors = Embedding::query()
            ->select(['embeddable_id'])
            ->where('embeddable_type', $type)
            ->where('model', (string) $this->embedder->model())
            ->when($companyId !== null && ! in_array($type, self::SHARED, true), fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($excluded !== [], fn (Builder $query) => $query->whereNotIn('embeddable_id', $excluded))
            ->nearestNeighbors('embedding', $vector, Distance::Cosine)
            ->limit($candidates)
            ->get()
            ->filter(static fn (Embedding $neighbor): bool => (float) $neighbor->neighbor_distance <= $maxDistance);

        if ($neighbors->isEmpty()) {
            return new Collection;
        }

        $class = EmbeddingCatalog::modelClass($type);
        $records = $class::query()
            ->whereKey($neighbors->pluck('embeddable_id')->all())
            ->when($scope !== null, fn (Builder $query) => $scope($query))
            ->get()
            ->keyBy(fn (Model $record): int => (int) $record->getKey());
        $ordered = new Collection;

        foreach ($neighbors as $neighbor) {
            $record = $records->get($neighbor->embeddable_id);

            if ($record === null) {
                continue;
            }

            $record->setAttribute('neighbor_distance', (float) $neighbor->neighbor_distance);
            $ordered->push($record);

            if ($ordered->count() >= $limit) {
                break;
            }
        }

        return $ordered;
    }

    /**
     * Closeness between two records in percent, or null when one of them has no vector.
     */
    public function proximity(Model&Embeddable $left, Model&Embeddable $right): ?int
    {
        $a = $this->vectorOf($left)?->toArray();
        $b = $this->vectorOf($right)?->toArray();

        if ($a === null || $b === null || count($a) !== count($b) || $a === []) {
            return null;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $position => $value) {
            $dot += $value * $b[$position];
            $normA += $value * $value;
            $normB += $b[$position] * $b[$position];
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return null;
        }

        return self::score(1 - $dot / (sqrt($normA) * sqrt($normB)));
    }

    /**
     * A cosine distance shown as a closeness percentage.
     */
    public static function score(float $distance): int
    {
        return max(0, min(100, (int) round((1 - $distance) * 100)));
    }

    /**
     * @param  list<array{record: Model&Embeddable, text: string, hash: string}>  $pending
     * @param  array{done: int, failed: int, removed: int}  $result
     */
    private function store(string $type, string $model, array $pending, array &$result): void
    {
        try {
            $vectors = $this->embedder->embed(array_column($pending, 'text'));
        } catch (Throwable $exception) {
            $result['failed'] += count($pending);
            Log::warning('Embeddings non calculés.', [
                'type' => $type,
                'ids' => array_map(static fn (array $row): mixed => $row['record']->getKey(), $pending),
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        foreach ($pending as $position => $row) {
            Embedding::query()->updateOrCreate(
                ['embeddable_type' => $type, 'embeddable_id' => $row['record']->getKey()],
                [
                    'company_id' => $row['record']->embeddingCompanyId(),
                    'embedding' => new Vector($vectors[$position]),
                    'model' => $model,
                    'content_hash' => $row['hash'],
                    'embedded_at' => now(),
                ],
            );
            $result['done']++;
        }
    }

    private function removeOrphans(string $type, string $table): int
    {
        return Embedding::query()
            ->where('embeddable_type', $type)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from($table)->whereColumn($table.'.id', 'embeddings.embeddable_id'))
            ->delete();
    }

    /**
     * The same words typed again do not call the service a second time.
     *
     * @return list<float>|null
     */
    private function queryVector(string $term): ?array
    {
        $model = (string) $this->embedder->model();
        $key = 'semantic-search:'.sha1($model."\n".mb_strtolower($term));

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
