<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Columns of a responsive list.
 *
 * Wide container: one CSS grid row per record, one track per column.
 * Narrow container: each row becomes a card. Primary cells form the title,
 * secondary cells sit below with their label, actions stay on the right.
 * The switch happens where the minimum widths of every column no longer fit,
 * so the list never scrolls horizontally.
 */
final class ListLayout
{
    /** Horizontal padding of one cell in wide mode, in rem. */
    private const CELL_PADDING_REM = 1.5;

    /** Minimum width of the actions track, in rem. */
    private const ACTIONS_REM = 6.5;

    /**
     * @param  array<string, array{label: string, min: float, grow: float|null, primary: bool, align: string}>  $columns
     */
    private function __construct(
        public readonly string $name,
        private readonly array $columns,
        public readonly bool $actions,
    ) {}

    /**
     * Columns take a label, a minimum width in rem (min), a share of the free
     * space (grow, null to size the column to its content), whether the cell
     * belongs to the card title (primary) and an alignment (start or end).
     *
     * @param  string  $name  Unique on the page; becomes the CSS container name.
     * @param  array<string, array{label: string, min?: float|int, grow?: float|int|null, primary?: bool, align?: string}>  $columns
     */
    public static function make(string $name, array $columns, bool $actions = false): self
    {
        if (preg_match('/^[a-z][a-z0-9-]*$/', $name) !== 1) {
            throw new InvalidArgumentException("List name [{$name}] must be lowercase letters, digits and dashes.");
        }

        if ($columns === []) {
            throw new InvalidArgumentException("List [{$name}] needs at least one column.");
        }

        $normalized = [];

        foreach ($columns as $key => $column) {
            $align = $column['align'] ?? 'start';

            if (! in_array($align, ['start', 'end'], true)) {
                throw new InvalidArgumentException("Column [{$key}] of list [{$name}] has an unknown alignment [{$align}].");
            }

            $normalized[$key] = [
                'label' => $column['label'],
                'min' => max(0.0, (float) ($column['min'] ?? 8)),
                'grow' => array_key_exists('grow', $column) && $column['grow'] === null ? null : (float) ($column['grow'] ?? 1),
                'primary' => (bool) ($column['primary'] ?? false),
                'align' => $align,
            ];
        }

        if (! in_array(true, array_column($normalized, 'primary'), true)) {
            $normalized[array_key_first($normalized)]['primary'] = true;
        }

        return new self($name, $normalized, $actions);
    }

    /**
     * Column keys in grid order: primary columns first, then secondary ones.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return [...$this->primaryKeys(), ...$this->secondaryKeys()];
    }

    /** @return list<string> */
    public function primaryKeys(): array
    {
        return array_keys(array_filter($this->columns, fn (array $column): bool => $column['primary']));
    }

    /** @return list<string> */
    public function secondaryKeys(): array
    {
        return array_keys(array_filter($this->columns, fn (array $column): bool => ! $column['primary']));
    }

    public function label(string $key): string
    {
        return $this->column($key)['label'];
    }

    public function align(string $key): string
    {
        return $this->column($key)['align'];
    }

    /**
     * Value of grid-template-columns in wide mode.
     */
    public function gridTemplate(): string
    {
        $tracks = array_map(function (string $key): string {
            $column = $this->columns[$key];
            $min = $this->rem($column['min'] + self::CELL_PADDING_REM);

            return $column['grow'] === null
                ? "minmax({$min}, max-content)"
                : "minmax({$min}, {$this->number($column['grow'])}fr)";
        }, $this->keys());

        if ($this->actions) {
            $tracks[] = 'minmax('.$this->rem(self::ACTIONS_REM).', max-content)';
        }

        return implode(' ', $tracks);
    }

    /**
     * Container width, in rem, from which the wide grid fits.
     */
    public function wideFromRem(): int
    {
        $total = 0.0;

        foreach ($this->columns as $column) {
            $total += $column['min'] + self::CELL_PADDING_REM;
        }

        if ($this->actions) {
            $total += self::ACTIONS_REM;
        }

        return (int) ceil($total);
    }

    /**
     * @return array{label: string, min: float, grow: float|null, primary: bool, align: string}
     */
    private function column(string $key): array
    {
        return $this->columns[$key]
            ?? throw new InvalidArgumentException("List [{$this->name}] has no column [{$key}].");
    }

    private function rem(float $value): string
    {
        return $this->number($value).'rem';
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
