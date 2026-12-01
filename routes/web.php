<?php

use App\Http\Controllers\NoticeController;
use App\Http\Controllers\RelaisController;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\Source;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $ready = Schema::hasTable('notices');

    return view('welcome', [
        'noticeCount' => $ready ? Notice::query()->count() : 0,
        'editionCount' => $ready ? Edition::query()->count() : 0,
        'sourceCount' => $ready ? Source::query()->count() : 0,
        'lastCollectedAt' => $ready ? Source::query()->max('last_collected_at') : null,
        'today' => now()->timezone(config('vigimarches.timezone'))->locale('fr')->isoFormat('dddd D MMMM YYYY'),
    ]);
});

Route::get('/relais', [RelaisController::class, 'create']);
Route::post('/relais', [RelaisController::class, 'store']);

Route::get('/avis', [NoticeController::class, 'index']);
Route::post('/avis/collecte', [NoticeController::class, 'collect']);
Route::post('/avis/sources', [NoticeController::class, 'store']);
