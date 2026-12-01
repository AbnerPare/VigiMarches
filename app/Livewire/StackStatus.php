<?php

namespace App\Livewire;

use App\Services\Documents\OfficeConverter;
use App\Services\Ocr\OcrRunner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Livewire\Component;
use Throwable;

class StackStatus extends Component
{
    public function render()
    {
        return view('livewire.stack-status', [
            'checks' => $this->checks(),
        ]);
    }

    /**
     * @return list<array{label: string, ok: bool, detail: string}>
     */
    private function checks(): array
    {
        $ocr = app(OcrRunner::class);
        $office = app(OfficeConverter::class);

        return [
            $this->row('PHP', PHP_VERSION, PHP_VERSION_ID >= 80300),
            $this->row('pdo_pgsql', extension_loaded('pdo_pgsql') ? 'chargé' : 'absent', extension_loaded('pdo_pgsql')),
            $this->row('intl', extension_loaded('intl') ? 'chargé' : 'absent', extension_loaded('intl')),
            $this->row('gd', extension_loaded('gd') ? 'chargé' : 'absent', extension_loaded('gd')),
            $this->database(),
            $this->redis(),
            $this->row('Tesseract', $ocr->tesseract() ?? 'absent', $ocr->tesseract() !== null),
            $this->row('OCRmyPDF', $ocr->ocrmypdf() ?? 'absent', $ocr->ocrmypdf() !== null),
            $this->row('LibreOffice', $office->libreOffice() ?? 'absent', $office->libreOffice() !== null),
            $this->row('Livewire', \Livewire\Component::class, class_exists(\Livewire\Component::class)),
            $this->row('Horizon', \Laravel\Horizon\Horizon::class, class_exists(\Laravel\Horizon\Horizon::class)),
            $this->row('PHPWord', \PhpOffice\PhpWord\PhpWord::class, class_exists(\PhpOffice\PhpWord\PhpWord::class)),
            $this->row('pgvector', \Pgvector\Vector::class, class_exists(\Pgvector\Vector::class)),
        ];
    }

    /**
     * @return array{label: string, ok: bool, detail: string}
     */
    private function database(): array
    {
        try {
            $name = DB::connection()->getDriverName();
            DB::select('select 1');

            return $this->row('PostgreSQL', $name, $name === 'pgsql');
        } catch (Throwable $exception) {
            return $this->row('PostgreSQL', $exception->getMessage(), false);
        }
    }

    /**
     * @return array{label: string, ok: bool, detail: string}
     */
    private function redis(): array
    {
        try {
            $pong = Redis::connection()->ping();

            return $this->row('Redis', is_string($pong) ? $pong : 'joignable', true);
        } catch (Throwable $exception) {
            return $this->row('Redis', $exception->getMessage(), false);
        }
    }

    /**
     * @return array{label: string, ok: bool, detail: string}
     */
    private function row(string $label, string $detail, bool $ok): array
    {
        return compact('label', 'detail', 'ok');
    }
}
