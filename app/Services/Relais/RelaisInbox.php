<?php

declare(strict_types=1);

namespace App\Services\Relais;

use App\Models\RelaisReport;
use App\Services\Ocr\OcrRunner;
use App\Services\Suite\Rules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Receives a field photo: stores it, reads its text when OCR is installed and flags a possible duplicate.
 */
class RelaisInbox
{
    /** Formats accepted for a relais photo; phones may send HEIC. */
    public const PHOTO_RULES = ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,heic,heif', 'max:15360'];

    public function __construct(private readonly OcrRunner $ocr) {}

    public function receive(UploadedFile $photo, ?string $place, ?string $note, ?string $capturedAt = null): RelaisReport
    {
        $place = filled($place) ? trim($place) : null;
        $note = filled($note) ? trim($note) : null;
        $path = $photo->store('relais', 'local');

        Storage::disk('local')->put($path.'.json', json_encode([
            'place' => $place,
            'note' => $note,
            'captured_at' => $capturedAt,
            'received_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $key = Rules::fold(trim(($place ?? '').' '.($note ?? '')));
        $duplicate = $key === '' ? null : RelaisReport::query()->get()->first(
            fn (RelaisReport $report) => Rules::fold(trim($report->place.' '.$report->note)) === $key,
        );

        return RelaisReport::query()->create([
            'path' => $path,
            'place' => $place,
            'note' => $note,
            'read_text' => $this->read($path),
            'captured_at' => $capturedAt,
            'status' => $duplicate === null ? RelaisReport::RECEIVED : RelaisReport::DUPLICATE,
            'duplicate_of' => $duplicate?->id,
        ]);
    }

    private function read(string $path): ?string
    {
        if ($this->ocr->tesseract() === null) {
            return null;
        }

        try {
            $text = trim($this->ocr->recognizeImage(Storage::disk('local')->path($path)));
        } catch (Throwable) {
            return null;
        }

        return $text === '' ? null : $text;
    }
}
