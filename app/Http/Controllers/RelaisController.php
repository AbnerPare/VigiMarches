<?php

namespace App\Http\Controllers;

use App\Services\Relais\RelaisInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RelaisController extends Controller
{
    public function create(): View
    {
        return view('relais');
    }

    public function store(Request $request, RelaisInbox $inbox): JsonResponse
    {
        $data = $request->validate([
            'photo' => RelaisInbox::PHOTO_RULES,
            'place' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'captured_at' => ['nullable', 'date'],
        ]);

        $inbox->receive($request->file('photo'), $data['place'] ?? null, $data['note'] ?? null, $data['captured_at'] ?? null);

        return response()->json(['stored' => true]);
    }
}
