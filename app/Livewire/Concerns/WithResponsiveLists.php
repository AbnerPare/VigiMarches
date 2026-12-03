<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Support\ListLayout;
use InvalidArgumentException;
use Livewire\Attributes\Computed;

/**
 * Exposes the responsive lists of a board to its view as $this->lists['name'].
 *
 * Layouts are rebuilt on every render, so a column that depends on a
 * permission or on the current filters moves the breakpoint with it.
 */
trait WithResponsiveLists
{
    /**
     * @return list<ListLayout>
     */
    abstract protected function listLayouts(): array;

    /**
     * @return array<string, ListLayout>
     */
    #[Computed]
    public function lists(): array
    {
        $lists = [];

        foreach ($this->listLayouts() as $layout) {
            if (isset($lists[$layout->name])) {
                throw new InvalidArgumentException("Duplicate list name [{$layout->name}] in ".static::class.'.');
            }

            $lists[$layout->name] = $layout;
        }

        return $lists;
    }
}
