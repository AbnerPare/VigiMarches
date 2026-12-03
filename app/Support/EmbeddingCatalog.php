<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\Embeddable;
use App\Models\BidResponse;
use App\Models\Company;
use App\Models\Notice;
use App\Models\Outcome;
use App\Models\Regulation;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The record types that get a vector, under a short stable key stored in the embeddings table.
 */
final class EmbeddingCatalog
{
    public const NOTICE = 'notice';

    public const REGULATION = 'regulation';

    public const OUTCOME = 'outcome';

    public const RESPONSE = 'response';

    public const COMPANY = 'company';

    /** @var array<string, class-string<Model&Embeddable>> */
    private const TYPES = [
        self::NOTICE => Notice::class,
        self::REGULATION => Regulation::class,
        self::OUTCOME => Outcome::class,
        self::RESPONSE => BidResponse::class,
        self::COMPANY => Company::class,
    ];

    /**
     * Company work that leaves the server only when explicitly allowed (local model).
     *
     * @var list<string>
     */
    private const PRIVATE = [self::RESPONSE];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::TYPES);
    }

    /**
     * The types the command computes and the searches may use.
     *
     * @return list<string>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(self::all(), self::isEnabled(...)));
    }

    public static function isEnabled(string $type): bool
    {
        if (! isset(self::TYPES[$type])) {
            return false;
        }

        return ! in_array($type, self::PRIVATE, true) || (bool) config('vigimarches.ai.embedding_private', false);
    }

    public static function isPrivate(string $type): bool
    {
        return in_array($type, self::PRIVATE, true);
    }

    /**
     * @return class-string<Model&Embeddable>
     */
    public static function modelClass(string $type): string
    {
        return self::TYPES[$type] ?? throw new InvalidArgumentException('Type d’embedding inconnu : '.$type);
    }

    public static function typeOf(Model&Embeddable $record): string
    {
        $type = array_search($record::class, self::TYPES, true);

        if (! is_string($type)) {
            throw new InvalidArgumentException('Ce modèle n’a pas d’embedding : '.$record::class);
        }

        return $type;
    }
}
