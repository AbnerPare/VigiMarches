<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Keeps at most three drawers open side by side: the main drawer plus its linked drawers.
 * Opening one more closes the oldest linked drawer.
 */
final class DrawerStack
{
    public const MAX = 3;

    /**
     * Add a linked drawer, closing the oldest ones that no longer fit.
     *
     * @param  list<string>  $linked  Open linked drawers, oldest first.
     * @param  int  $extra  Drawers shown beside them that are not in the list (e.g. a related record).
     * @param  list<string>  $keep  Drawers that must stay open.
     * @return list<string>
     */
    public static function open(array $linked, string $panel, int $extra = 0, array $keep = []): array
    {
        $linked = array_values(array_filter($linked, static fn (string $open): bool => $open !== $panel));
        $linked[] = $panel;

        return self::trim($linked, $extra, [...$keep, $panel]);
    }

    /**
     * Close the oldest linked drawers until the main drawer and the others fit.
     *
     * @param  list<string>  $linked
     * @param  list<string>  $keep
     * @return list<string>
     */
    public static function trim(array $linked, int $extra = 0, array $keep = []): array
    {
        $linked = array_values($linked);
        $room = max(0, self::MAX - 1 - max(0, $extra));

        while (count($linked) > $room) {
            $index = self::oldestRemovable($linked, $keep);

            if ($index === null) {
                break;
            }

            array_splice($linked, $index, 1);
        }

        return $linked;
    }

    /**
     * @param  list<string>  $linked
     * @param  list<string>  $keep
     */
    private static function oldestRemovable(array $linked, array $keep): ?int
    {
        foreach ($linked as $index => $open) {
            if (! in_array($open, $keep, true)) {
                return $index;
            }
        }

        return null;
    }
}
