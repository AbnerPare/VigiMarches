<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Notice;
use App\Support\Vectors;
use OpenAI\Contracts\ClientContract;
use RuntimeException;

/**
 * Turns public notice text into vectors through the Infomaniak embedding model (OpenAI format).
 * Only the public notice text is sent: never the vault, prices or CVs.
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
     * @return list<list<float>>  One vector per text, in the same order.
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
        $requirements = is_array($notice->requirements)
            ? implode(' ; ', array_filter(array_map(
                static fn (mixed $value): string => is_scalar($value) ? (string) $value : '',
                $notice->requirements,
            )))
            : '';

        $text = implode("\n", array_filter([
            $notice->object,
            $notice->authority ? 'Autorité contractante : '.$notice->authority : null,
            $notice->procedure_type ? 'Procédure : '.$notice->procedure_type : null,
            $notice->reference ? 'Référence : '.$notice->reference : null,
            $requirements !== '' ? 'Exigences : '.$requirements : null,
        ]));

        return mb_substr(trim($text), 0, self::MAX_CHARACTERS);
    }
}
