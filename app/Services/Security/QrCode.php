<?php

declare(strict_types=1);

namespace App\Services\Security;

use InvalidArgumentException;

/**
 * Minimal QR code encoder (ISO/IEC 18004): byte mode, error correction level M, versions 1 to 10.
 * Enough for an otpauth:// link; rendered as SVG so no image library is needed.
 */
final class QrCode
{
    /** Per version: [EC codewords per block, blocks in group 1, data codewords per block in group 1, blocks in group 2, data codewords per block in group 2]. */
    private const BLOCKS_M = [
        1 => [10, 1, 16, 0, 0],
        2 => [16, 1, 28, 0, 0],
        3 => [26, 1, 44, 0, 0],
        4 => [18, 2, 32, 0, 0],
        5 => [24, 2, 43, 0, 0],
        6 => [16, 4, 27, 0, 0],
        7 => [18, 4, 31, 0, 0],
        8 => [22, 2, 38, 2, 39],
        9 => [22, 3, 36, 2, 37],
        10 => [26, 4, 43, 1, 44],
    ];

    private const ALIGNMENT = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** Format bits of level M. */
    private const LEVEL_M = 0;

    private int $version;

    private int $size;

    /** @var list<list<bool>> */
    private array $modules = [];

    /** @var list<list<bool>> */
    private array $isFunction = [];

    private function __construct(string $data)
    {
        $this->version = self::versionFor(strlen($data));
        $this->size = $this->version * 4 + 17;
        $row = array_fill(0, $this->size, false);
        $this->modules = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);

        $this->drawFunctionPatterns();
        $this->drawCodewords($this->addErrorCorrection($this->dataCodewords($data)));
        $this->applyBestMask();
    }

    /**
     * Module matrix of the code, rows of booleans (true = dark).
     *
     * @return list<list<bool>>
     */
    public static function matrix(string $data): array
    {
        return (new self($data))->modules;
    }

    /**
     * SVG drawing of the code with its quiet zone, dark on white whatever the page theme.
     */
    public static function svg(string $data, string $label, int $pixels = 200): string
    {
        $modules = self::matrix($data);
        $quiet = 4;
        $size = count($modules) + $quiet * 2;
        $path = '';

        foreach ($modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M'.($x + $quiet).' '.($y + $quiet).'h1v1h-1z';
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" aria-label="%3$s" shape-rendering="crispEdges"><rect width="%1$d" height="%1$d" fill="#fff"/><path d="%4$s" fill="#000"/></svg>',
            $size,
            $pixels,
            htmlspecialchars($label, ENT_QUOTES),
            $path,
        );
    }

    private static function versionFor(int $length): int
    {
        foreach (self::BLOCKS_M as $version => [$ec, $blocks1, $data1, $blocks2, $data2]) {
            $capacityBits = ($blocks1 * $data1 + $blocks2 * $data2) * 8;
            $countBits = $version < 10 ? 8 : 16;

            if (4 + $countBits + $length * 8 <= $capacityBits) {
                return $version;
            }
        }

        throw new InvalidArgumentException('Texte trop long pour le code QR.');
    }

    /**
     * @return list<int>
     */
    private function dataCodewords(string $data): array
    {
        [, $blocks1, $data1, $blocks2, $data2] = self::BLOCKS_M[$this->version];
        $capacity = ($blocks1 * $data1 + $blocks2 * $data2) * 8;
        $bits = '0100'.str_pad(decbin(strlen($data)), $this->version < 10 ? 8 : 16, '0', STR_PAD_LEFT);

        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $bits .= str_repeat('0', min(4, $capacity - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        for ($pad = 0xEC; strlen($bits) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $bits .= str_pad(decbin($pad), 8, '0', STR_PAD_LEFT);
        }

        return array_map('bindec', str_split($bits, 8));
    }

    /**
     * Splits the data into blocks, appends their Reed-Solomon codewords and interleaves them.
     *
     * @param  list<int>  $data
     * @return list<int>
     */
    private function addErrorCorrection(array $data): array
    {
        [$ecLength, $blocks1, $data1, $blocks2, $data2] = self::BLOCKS_M[$this->version];
        $generator = self::generator($ecLength);
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        foreach ([[$blocks1, $data1], [$blocks2, $data2]] as [$count, $length]) {
            for ($block = 0; $block < $count; $block++) {
                $chunk = array_slice($data, $offset, $length);
                $offset += $length;
                $dataBlocks[] = $chunk;
                $ecBlocks[] = self::remainder($chunk, $generator);
            }
        }

        $result = [];
        $longest = max($data1, $data2);

        for ($i = 0; $i < $longest; $i++) {
            foreach ($dataBlocks as $block) {
                if ($i < count($block)) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecLength; $i++) {
            foreach ($ecBlocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    /**
     * Reed-Solomon generator polynomial of the given degree, highest coefficient first (leading 1 dropped).
     *
     * @return list<int>
     */
    private static function generator(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root);

                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }

            $root = self::multiply($root, 0x02);
        }

        return $result;
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $generator
     * @return list<int>
     */
    private static function remainder(array $data, array $generator): array
    {
        $result = array_fill(0, count($generator), 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;

            foreach ($generator as $i => $coefficient) {
                $result[$i] ^= self::multiply($coefficient, $factor);
            }
        }

        return $result;
    }

    private static function multiply(int $x, int $y): int
    {
        $z = 0;

        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z & 0xFF;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }

        $this->drawFinder(3, 3);
        $this->drawFinder($this->size - 4, 3);
        $this->drawFinder(3, $this->size - 4);

        $positions = self::ALIGNMENT[$this->version];
        $last = count($positions) - 1;

        foreach ($positions as $i => $x) {
            foreach ($positions as $j => $y) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }

                $this->drawAlignment($x, $y);
            }
        }

        $this->drawFormatBits(0);
        $this->drawVersion();
    }

    private function drawFinder(int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $distance = max(abs($dx), abs($dy));
                $xx = $x + $dx;
                $yy = $y + $dy;

                if ($xx >= 0 && $xx < $this->size && $yy >= 0 && $yy < $this->size) {
                    $this->setFunction($xx, $yy, $distance !== 2 && $distance !== 4);
                }
            }
        }
    }

    private function drawAlignment(int $x, int $y): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $this->setFunction($x + $dx, $y + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = self::LEVEL_M << 3 | $mask;
        $remainder = $data;

        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ (($remainder >> 9) * 0x537);
        }

        $bits = ($data << 10 | $remainder) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, self::bit($bits, $i));
        }

        $this->setFunction(8, 7, self::bit($bits, 6));
        $this->setFunction(8, 8, self::bit($bits, 7));
        $this->setFunction(7, 8, self::bit($bits, 8));

        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, self::bit($bits, $i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($this->size - 1 - $i, 8, self::bit($bits, $i));
        }

        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $this->size - 15 + $i, self::bit($bits, $i));
        }

        $this->setFunction(8, $this->size - 8, true);
    }

    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }

        $remainder = $this->version;

        for ($i = 0; $i < 12; $i++) {
            $remainder = ($remainder << 1) ^ (($remainder >> 11) * 0x1F25);
        }

        $bits = $this->version << 12 | $remainder;

        for ($i = 0; $i < 18; $i++) {
            $dark = self::bit($bits, $i);
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->setFunction($a, $b, $dark);
            $this->setFunction($b, $a, $dark);
        }
    }

    /**
     * @param  list<int>  $codewords
     */
    private function drawCodewords(array $codewords): void
    {
        $total = count($codewords) * 8;
        $index = 0;

        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vertical = 0; $vertical < $this->size; $vertical++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vertical : $vertical;

                    if (! $this->isFunction[$y][$x] && $index < $total) {
                        $this->modules[$y][$x] = self::bit($codewords[$index >> 3], 7 - ($index & 7));
                        $index++;
                    }
                }
            }
        }
    }

    private function applyBestMask(): void
    {
        $best = 0;
        $lowest = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $penalty = $this->penalty();

            if ($penalty < $lowest) {
                $best = $mask;
                $lowest = $penalty;
            }

            $this->applyMask($mask);
        }

        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }

                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };

                if ($invert) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    /**
     * Penalty score of the current matrix (runs, 2x2 blocks, finder-like patterns, dark balance).
     */
    private function penalty(): int
    {
        $score = 0;
        $lines = [];

        for ($i = 0; $i < $this->size; $i++) {
            $lines[] = $this->modules[$i];
            $lines[] = array_column($this->modules, $i);
        }

        foreach ($lines as $line) {
            $run = 1;

            for ($i = 1; $i <= $this->size; $i++) {
                if ($i < $this->size && $line[$i] === $line[$i - 1]) {
                    $run++;

                    continue;
                }

                if ($run >= 5) {
                    $score += $run - 2;
                }

                $run = 1;
            }

            $text = implode('', array_map(static fn (bool $dark): string => $dark ? '1' : '0', $line));
            $score += 40 * (substr_count($text, '10111010000') + substr_count($text, '00001011101'));
        }

        $dark = 0;

        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $dark += (int) $this->modules[$y][$x];

                if ($x + 1 < $this->size && $y + 1 < $this->size) {
                    $color = $this->modules[$y][$x];

                    if ($color === $this->modules[$y][$x + 1] && $color === $this->modules[$y + 1][$x] && $color === $this->modules[$y + 1][$x + 1]) {
                        $score += 3;
                    }
                }
            }
        }

        $total = $this->size ** 2;
        $score += intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) * 10;

        return $score;
    }

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private static function bit(int $value, int $index): bool
    {
        return (($value >> $index) & 1) !== 0;
    }
}
