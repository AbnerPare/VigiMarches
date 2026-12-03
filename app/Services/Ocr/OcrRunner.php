<?php

namespace App\Services\Ocr;

use App\Services\Binaries;
use App\Services\Collection\PdfText;
use Symfony\Component\Process\Process;

class OcrRunner
{
    public function tesseract(): ?string
    {
        return Binaries::resolve(config('vigimarches.ocr.tesseract'), [
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
        ], 'tesseract');
    }

    public function ocrmypdf(): ?string
    {
        return Binaries::resolve(config('vigimarches.ocr.ocrmypdf'), [
            getenv('LOCALAPPDATA').'\\Programs\\Python\\Python312\\Scripts\\ocrmypdf.exe',
        ], 'ocrmypdf');
    }

    public function recognizeImage(string $imagePath): string
    {
        $binary = $this->tesseract();

        if ($binary === null) {
            throw new \RuntimeException('Tesseract est introuvable.');
        }

        $process = new Process([
            $binary,
            $imagePath,
            'stdout',
            '-l',
            (string) config('vigimarches.ocr.language', 'fra'),
        ]);
        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];
        $environment['TESSDATA_PREFIX'] = (string) config('vigimarches.ocr.tessdata');
        $process->setEnv($environment);
        $process->setTimeout(120);
        $process->mustRun();

        return $process->getOutput();
    }

    public function recognizePdf(string $bytes): ?string
    {
        $binary = $this->ocrmypdf();

        if ($binary === null) {
            return null;
        }

        $input = tempnam(sys_get_temp_dir(), 'vigimarches-');
        $output = tempnam(sys_get_temp_dir(), 'vigimarches-ocr-');

        if ($input === false || $output === false) {
            return null;
        }

        $pdf = $input.'.pdf';
        $recognized = $output.'.pdf';
        rename($input, $pdf);
        rename($output, $recognized);

        try {
            file_put_contents($pdf, $bytes);
            $process = new Process([
                $binary,
                '--skip-text',
                '-l',
                (string) config('vigimarches.ocr.language', 'fra'),
                $pdf,
                $recognized,
            ]);
            $process->setTimeout(180);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($recognized)) {
                return null;
            }

            return (new PdfText)->read((string) file_get_contents($recognized));
        } finally {
            @unlink($pdf);
            @unlink($recognized);
        }
    }
}
