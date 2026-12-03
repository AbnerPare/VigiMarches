<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Page numbers shown by x-ui.pagination: first, last, and the current page with its neighbours.
 *
 * Example for page 5 of 20: [1, null, 4, 5, 6, null, 20], where null is an ellipsis.
 */
final class PageWindow
{
    /**
     * @return list<int|null>
     */
    public static function make(int $current, int $last, int $around = 1): array
    {
        if ($last < 1 || $around < 0) {
            throw new InvalidArgumentException('A page window needs at least one page and a positive radius.');
        }

        $current = max(1, min($current, $last));
        $start = max(1, min($current - $around, $last - 2 * $around));
        $end = min($last, $start + 2 * $around);
        $pages = array_unique([1, $last, ...range($start, $end)]);
        sort($pages);

        $window = [];
        $previous = 0;
        foreach ($pages as $page) {
            if ($page - $previous === 2) {
                $window[] = $page - 1;
            } elseif ($page - $previous > 2) {
                $window[] = null;
            }
            $window[] = $page;
            $previous = $page;
        }

        return $window;
    }
}
