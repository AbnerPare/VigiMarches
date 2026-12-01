<?php

use App\Http\Controllers\IntelligenceController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\RelaisController;
use App\Http\Controllers\RevueController;
use App\Http\Controllers\VersionFourController;
use App\Http\Controllers\VersionThreeController;
use App\Http\Controllers\VersionTwoController;
use App\Models\Alert;
use App\Models\Edition;
use App\Models\Notice;
use App\Models\Qualification;
use App\Models\Review;
use App\Models\Source;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $ready = Schema::hasTable('notices');

    $day = now()->timezone(config('vigimarches.timezone'))->toDateString();
    $qualified = Schema::hasTable('qualifications');

    return view('welcome', [
        'noticeCount' => $ready ? Notice::query()->count() : 0,
        'editionCount' => $ready ? Edition::query()->count() : 0,
        'sourceCount' => $ready ? Source::query()->count() : 0,
        'lastCollectedAt' => $ready ? Source::query()->max('last_collected_at') : null,
        'proposedCount' => $qualified ? Qualification::query()->where('score', '>', 0)->where('status', '!=', 'ecarte')->count() : 0,
        'reviewStatus' => $qualified ? Review::query()->whereDate('review_on', $day)->value('status') : null,
        'reminderCount' => Schema::hasTable('alerts') ? Alert::query()->whereDate('remind_on', $day)->count() : 0,
        'today' => now()->timezone(config('vigimarches.timezone'))->locale('fr')->isoFormat('dddd D MMMM YYYY'),
    ]);
});

Route::get('/qualification', [QualificationController::class, 'index']);
Route::post('/qualification/profil', [QualificationController::class, 'profile']);
Route::post('/qualification', [QualificationController::class, 'propose']);
Route::post('/qualification/{qualification}', [QualificationController::class, 'decide']);

Route::get('/intelligence', [IntelligenceController::class, 'index']);

Route::get('/revue', [RevueController::class, 'index']);
Route::post('/revue', [RevueController::class, 'prepare']);
Route::post('/revue/valider', [RevueController::class, 'validateReview']);
Route::get('/revue/document', [RevueController::class, 'download']);

Route::get('/relais', [RelaisController::class, 'create']);
Route::post('/relais', [RelaisController::class, 'store']);
Route::get('/relais/suivi', [VersionFourController::class, 'relaisQueue']);
Route::post('/relais/suivi/{report}/valider', [VersionFourController::class, 'validateRelais']);

Route::get('/decision', [VersionTwoController::class, 'decisions']);
Route::post('/decision', [VersionTwoController::class, 'storeDecision']);
Route::get('/coffre', [VersionTwoController::class, 'vault']);
Route::post('/coffre', [VersionTwoController::class, 'storeVault']);
Route::get('/reponses', [VersionTwoController::class, 'responses']);
Route::post('/reponses', [VersionTwoController::class, 'storeResponse']);
Route::get('/reponses/{response}/document', [VersionTwoController::class, 'downloadResponse']);
Route::post('/reponses/{response}/valider', [VersionTwoController::class, 'validateResponse']);
Route::post('/reponses/inscription/{notice}', [VersionTwoController::class, 'prepareRegistration']);
Route::post('/reponses/registre/{registration}', [VersionTwoController::class, 'updateRegistration']);
Route::get('/travail', [VersionTwoController::class, 'work']);
Route::post('/travail/plan/{notice}', [VersionTwoController::class, 'plan']);
Route::post('/travail/{task}/faite', [VersionTwoController::class, 'completeTask']);
Route::get('/reglementation', [VersionTwoController::class, 'regulations']);
Route::post('/reglementation', [VersionTwoController::class, 'storeRegulation']);
Route::post('/reglementation/{regulation}/valider', [VersionTwoController::class, 'validateRegulation']);

Route::get('/resultats', [VersionThreeController::class, 'outcomes']);
Route::post('/resultats', [VersionThreeController::class, 'storeOutcome']);
Route::get('/execution', [VersionThreeController::class, 'execution']);
Route::post('/execution', [VersionThreeController::class, 'storeEvent']);
Route::get('/pilotage', [VersionThreeController::class, 'steering']);
Route::get('/pilotage/export', [VersionThreeController::class, 'exportSteering']);
Route::get('/abonnes', [VersionThreeController::class, 'subscribers']);
Route::post('/abonnes', [VersionThreeController::class, 'storeSubscriber']);
Route::post('/abonnes/alerte', [VersionThreeController::class, 'prepareSubscriberAlert']);
Route::post('/abonnes/{subscriber}/valider', [VersionThreeController::class, 'validateSubscriber']);
Route::post('/abonnes/alertes/{alert}/valider', [VersionThreeController::class, 'releaseSubscriberAlert']);

Route::get('/concurrents', [VersionFourController::class, 'competitors']);
Route::post('/concurrents', [VersionFourController::class, 'storeParticipation']);
Route::get('/acheteurs', [VersionFourController::class, 'buyers']);
Route::post('/acheteurs/synchroniser', [VersionFourController::class, 'syncBuyers']);
Route::post('/acheteurs/relation', [VersionFourController::class, 'storeTouch']);
Route::get('/conformite', [VersionFourController::class, 'compliance']);
Route::post('/conformite', [VersionFourController::class, 'storeAppeal']);
Route::get('/conformite/{appeal}/document', [VersionFourController::class, 'downloadAppeal']);

Route::get('/avis', [NoticeController::class, 'index']);
Route::post('/avis/collecte', [NoticeController::class, 'collect']);
Route::post('/avis/sources', [NoticeController::class, 'store']);
