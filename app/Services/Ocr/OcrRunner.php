<?php

namespace App\Services\Ocr;

use App\Services\Binaries;
use Symfony\Component\Process\Process;

class OcrRunner
{
    public function tesseract(): ?string
    {
        return Binaries::resolve(config('vigimarches.ocr.tesseract'), [
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
        ]);
    }

    public function ocrmypdf(): ?string
    {
        return Binaries::resolve(config('vigimarches.ocr.ocrmypdf'), [
            getenv('LOCALAPPDATA').'\\Programs\\Python\\Python312\\Scripts\\ocrmypdf.exe',
        ]);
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
}
