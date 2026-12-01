<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Services\Ai\HybridBudget;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class IntelligenceController extends Controller
{
    public function index(): View
    {
        $notices = Schema::hasTable('notices') ? Notice::query()->count() : 0;

        return view('suite.intelligence', [
            'projection' => HybridBudget::project($notices),
            'flashReady' => filled(config('vigimarches.ai.flash.key')),
            'haikuReady' => filled(config('vigimarches.ai.haiku.key')),
        ]);
    }
}
