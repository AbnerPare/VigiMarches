<?php

namespace App\Services\Documents;

use App\Services\Binaries;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Symfony\Component\Process\Process;

class OfficeConverter
{
    public function libreOffice(): ?string
    {
        return Binaries::resolve(config('vigimarches.documents.libreoffice'), [
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
        ], 'soffice');
    }

    public function writeDocx(PhpWord $document, string $path): void
    {
        IOFactory::createWriter($document, 'Word2007')->save($path);
    }

    public function convertToPdf(string $docxPath, string $outputDirectory): string
    {
        $soffice = $this->libreOffice();

        if ($soffice === null) {
            throw new \RuntimeException('LibreOffice est introuvable.');
        }

        $process = new Process([
            $soffice,
            '--headless',
            '--convert-to',
            'pdf',
            '--outdir',
            $outputDirectory,
            $docxPath,
        ]);
        $process->setTimeout(180);
        $process->mustRun();

        return $outputDirectory.DIRECTORY_SEPARATOR.pathinfo($docxPath, PATHINFO_FILENAME).'.pdf';
    }
}
