<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Notice;
use App\Support\Vectors;
use OpenAI\Contracts\ClientContract;
use RuntimeException;

/**
 * Turns record text into vectors through the Infomaniak embedding model (OpenAI format).
 * Never the vault, prices or CVs; responses only when embedding_private allows it.
 */
class Embedder
{
    private const MAX_CHARACTERS = 4000;

    public function model(): ?string
    {
        $model = config('vigimarches.ai.embedding_model');

        return is_string($model) && trim($model) !== '' ? trim($model) : null;
    }

    /**
     * Configured, with a key, and the database can store vectors.
     */
    public function enabled(): bool
    {
        $key = config('openai.api_key');

        return $this->model() !== null
            && is_string($key) && trim($key) !== ''
            && Vectors::available();
    }

    /**
     * Why the embeddings are off, or null when they are on.
     */
    public function disabledReason(): ?string
    {
        return match (true) {
            $this->model() === null => 'Le modèle d’embeddings n’est pas renseigné (INFOMANIAK_AI_EMBEDDING_MODEL).',
            ! is_string(config('openai.api_key')) || trim((string) config('openai.api_key')) === '' => 'La clé Infomaniak n’est pas renseignée (OPENAI_API_KEY).',
            ! Vectors::available() => 'La base ne gère pas les vecteurs : pgvector est absent ou la migration n’a pas ajouté la colonne.',
            default => null,
        };
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>> One vector per text, in the same order.
     */
    public function embed(array $texts): array
    {
        $model = $this->model();

        if ($model === null) {
            throw new RuntimeException('Le modèle d’embeddings n’est pas renseigné.');
        }

        if ($texts === []) {
            return [];
        }

        $response = app(ClientContract::class)->embeddings()->create([
            'model' => $model,
            'input' => array_values($texts),
        ]);

        $vectors = [];

        foreach ($response->embeddings as $position => $embedding) {
            $vectors[$embedding->index ?? $position] = array_map('floatval', $embedding->embedding);
        }

        ksort($vectors);

        if (count($vectors) !== count($texts)) {
            throw new RuntimeException('Le service a renvoyé '.count($vectors).' vecteurs pour '.count($texts).' textes.');
        }

        return array_values($vectors);
    }

    /**
     * @return list<float>
     */
    public function embedOne(string $text): array
    {
        return $this->embed([$text])[0];
    }

    /**
     * The public fields that describe a notice, in reading order.
     */
    public static function text(Notice $notice): string
    {
        return $notice->embeddingText();
    }

    /**
     * One line per filled field, cut to the length the model reads.
     *
     * @param  array<int, string|null>  $lines
     */
    public static function compose(array $lines): string
    {
        $lines = array_filter(
            array_map(static fn (?string $line): string => trim((string) $line), $lines),
            static fn (string $line): bool => $line !== '',
        );

        return trim(mb_substr(implode("\n", $lines), 0, self::MAX_CHARACTERS));
    }

    /**
     * A labelled line, or null when the value is empty.
     */
    public static function labelled(string $label, mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $label.' : '.$value;
    }

    /**
     * The written items of a list, joined; nested values are ignored.
     */
    public static function joined(mixed $items, string $key = 'label'): string
    {
        if (! is_array($items)) {
            return '';
        }

        $values = array_map(static function (mixed $item) use ($key): string {
            if (is_array($item)) {
                $item = $item[$key] ?? '';
            }

            return is_scalar($item) ? trim((string) $item) : '';
        }, $items);

        return implode(' ; ', array_filter($values, static fn (string $value): bool => $value !== ''));
    }
}
