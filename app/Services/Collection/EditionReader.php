<?php

declare(strict_types=1);

namespace App\Services\Collection;

use App\Services\Ocr\OcrRunner;

final class EditionReader
{
    public function __construct(
        private PdfText $pdf,
        private OcrRunner $ocr,
    ) {}

    public function read(string $bytes): EditionReading
    {
        $text = $this->pdf->read($bytes);

        if ($text !== null) {
            return new EditionReading($text, 'lu', null);
        }

        if (! str_starts_with($bytes, '%PDF')) {
            return new EditionReading(null, 'illisible', 'Le fichier n’est pas un PDF.');
        }

        if ($this->ocr->ocrmypdf() === null) {
            return new EditionReading(null, 'illisible', 'Le PDF n’a pas de couche de texte, et l’OCR n’est pas installé.');
        }

        $recognized = $this->ocr->recognizePdf($bytes);

        if ($recognized === null || trim($recognized) === '') {
            return new EditionReading(null, 'illisible', 'L’OCR n’a pas livré de texte.');
        }

        return new EditionReading($recognized, 'lu', null);
    }
}
