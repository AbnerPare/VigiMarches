<?php

namespace App\Http\Controllers;

use App\Models\RelaisReport;
use App\Services\Ocr\OcrRunner;
use App\Services\Suite\Rules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class RelaisController extends Controller
{
    public function create(): View
    {
        return view('relais');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'photo' => ['required', 'file', 'max:15360'],
            'place' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'captured_at' => ['nullable', 'date'],
        ]);

        $path = $request->file('photo')->store('relais', 'local');

        Storage::disk('local')->put($path.'.json', json_encode([
            'place' => $data['place'] ?? null,
            'note' => $data['note'] ?? null,
            'captured_at' => $data['captured_at'] ?? null,
            'received_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $key = Rules::fold(trim(($data['place'] ?? '').' '.($data['note'] ?? '')));
        $duplicate = $key === '' ? null : RelaisReport::query()->get()->first(
            fn (RelaisReport $report) => Rules::fold(trim($report->place.' '.$report->note)) === $key,
        );

        RelaisReport::query()->create([
            'path' => $path,
            'place' => $data['place'] ?? null,
            'note' => $data['note'] ?? null,
            'read_text' => $this->readPhoto($path),
            'captured_at' => $data['captured_at'] ?? null,
            'status' => $duplicate === null ? 'recu' : 'doublon',
            'duplicate_of' => $duplicate?->id,
        ]);

        return response()->json(['stored' => true]);
    }

    private function readPhoto(string $path): ?string
    {
        $ocr = app(OcrRunner::class);

        if ($ocr->tesseract() === null) {
            return null;
        }

        try {
            $text = trim($ocr->recognizeImage(Storage::disk('local')->path($path)));
        } catch (Throwable) {
            return null;
        }

        return $text === '' ? null : $text;
    }
}
