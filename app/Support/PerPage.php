<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Allowed "rows per page" choices shared by WithPerPage and x-ui.pagination.
 */
final class PerPage
{
    /** @var list<int> */
    public const OPTIONS = [10, 15, 25, 50, 100];

    public const DEFAULT = 15;

    /**
     * Any submitted value becomes an allowed size; unknown values fall back to the default.
     */
    public static function normalize(mixed $value): int
    {
        $size = is_numeric($value) ? (int) $value : self::DEFAULT;

        return in_array($size, self::OPTIONS, true) ? $size : self::DEFAULT;
    }

    /**
     * Whether the string can name a paginator (and therefore a perPage key).
     */
    public static function isPageName(mixed $name): bool
    {
        return is_string($name) && preg_match('/^[a-z][a-z0-9_-]*$/', $name) === 1;
    }
}
