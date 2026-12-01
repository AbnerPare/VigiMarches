<?php

namespace App\Services\Collection;

use Smalot\PdfParser\Parser;
use Throwable;

class PdfText
{
    public function read(string $bytes): ?string
    {
        if (! str_starts_with($bytes, '%PDF')) {
            return null;
        }

        try {
            $text = trim((new Parser)->parseContent($bytes)->getText());
        } catch (Throwable) {
            return null;
        }

        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;

        return trim($text) === '' ? null : trim($text);
    }
}
