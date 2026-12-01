<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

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

        return response()->json(['stored' => true]);
    }
}
