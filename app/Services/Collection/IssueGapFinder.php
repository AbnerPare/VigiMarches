<?php

namespace App\Services\Collection;

class IssueGapFinder
{
    /**
     * @param  iterable<int|null>  $numbers
     * @return list<int>
     */
    public function missing(iterable $numbers): array
    {
        $present = [];

        foreach ($numbers as $number) {
            if (is_int($number) && $number > 0) {
                $present[$number] = true;
            }
        }

        if ($present === []) {
            return [];
        }

        $keys = array_keys($present);
        $gaps = [];

        for ($number = min($keys); $number <= max($keys); $number++) {
            if (! isset($present[$number])) {
                $gaps[] = $number;
            }
        }

        return $gaps;
    }
}
