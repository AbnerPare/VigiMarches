<?php

use App\Http\Controllers\CompanyLogoController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\RelaisController;
use App\Http\Controllers\RevueController;
use App\Http\Controllers\VersionFourController;
use App\Http\Controllers\VersionThreeController;
use App\Http\Controllers\VersionTwoController;
use Illuminate\Support\Facades\Route;

Route::post('/langue/{locale}', LocaleController::class)->middleware('throttle:20,1')->name('locale.switch');

Route::get('/', PublicHomeController::class)->name('home');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::view('/mentions-legales', 'public.legal')->name('public.legal');
Route::view('/confidentialite', 'public.privacy')->name('public.privacy');
Route::view('/conditions', 'public.terms')->name('public.terms');
Route::view('/accessibilite', 'public.accessibility')->name('public.accessibility');
Route::view('/cookies', 'public.cookies')->name('public.cookies');

Route::middleware('auth')->group(function () {

    Route::view('/entreprises', 'companies.index')->middleware('can:entreprises.lire')->name('companies');
    Route::get('/entreprises/{company}/logo', CompanyLogoController::class)->name('companies.logo');
    Route::view('/comptes', 'accounts.index')->middleware('can:comptes.lire')->name('accounts');
    Route::view('/parametres', 'settings.index')->middleware('can:parametres.lire')->name('settings');

    Route::get('/relais', [RelaisController::class, 'create'])->middleware('can:relais.lire');
    Route::post('/relais', [RelaisController::class, 'store'])->middleware('can:relais.ecrire');
    Route::get('/relais/suivi', [VersionFourController::class, 'relaisQueue'])->middleware('can:relais.valider');
    Route::post('/relais/suivi/{report}/valider', [VersionFourController::class, 'validateRelais'])->middleware('can:relais.valider');
    Route::post('/relais/suivi/{report}/rejeter', [VersionFourController::class, 'rejectRelais'])->middleware('can:relais.valider');
    Route::delete('/relais/suivi/{report}', [VersionFourController::class, 'deleteRelais'])->middleware('can:relais.supprimer');
    Route::get('/relais/suivi/{report}/photo', [VersionFourController::class, 'relaisPhoto'])->middleware('can:relais.valider')->name('relais.photo');

    Route::get('/qualification', [QualificationController::class, 'index'])->middleware('can:qualification.lire');
    Route::post('/qualification/profil', [QualificationController::class, 'profile'])->middleware('can:qualification.ecrire');
    Route::post('/qualification', [QualificationController::class, 'propose'])->middleware('can:qualification.ecrire');
    Route::post('/qualification/{qualification}', [QualificationController::class, 'decide'])->middleware('can:qualification.valider');

    Route::view('/intelligence', 'suite.intelligence')->middleware('can:intelligence.lire');
    Route::get('/revue', [RevueController::class, 'index'])->middleware('can:revue.lire');
    Route::get('/revue/document', [RevueController::class, 'download'])->middleware('can:revue.lire');
    Route::post('/revue', [RevueController::class, 'prepare'])->middleware('can:revue.ecrire');
    Route::post('/revue/valider', [RevueController::class, 'validateReview'])->middleware('can:revue.valider');

    Route::get('/decision', [VersionTwoController::class, 'decisions'])->middleware('can:decision.lire');
    Route::post('/decision', [VersionTwoController::class, 'storeDecision'])->middleware('can:decision.valider');
    Route::get('/coffre', [VersionTwoController::class, 'vault'])->middleware('can:coffre.lire');
    Route::post('/coffre', [VersionTwoController::class, 'storeVault'])->middleware('can:coffre.ecrire');
    Route::get('/coffre/{item}/fichier', [VersionTwoController::class, 'downloadVault'])->middleware('can:coffre.lire');
    Route::get('/reponses', [VersionTwoController::class, 'responses'])->middleware('can:reponses.lire');
    Route::post('/reponses', [VersionTwoController::class, 'storeResponse'])->middleware('can:reponses.ecrire');
    Route::post('/reponses/inscription/{notice}', [VersionTwoController::class, 'prepareRegistration'])->middleware('can:reponses.ecrire');
    Route::post('/reponses/registre/{registration}', [VersionTwoController::class, 'updateRegistration'])->middleware('can:reponses.ecrire');
    Route::post('/reponses/{response}/valider', [VersionTwoController::class, 'validateResponse'])->middleware('can:reponses.valider');
    Route::get('/reponses/{response}/document', [VersionTwoController::class, 'downloadResponse'])->middleware('can:reponses.lire');
    Route::get('/travail', [VersionTwoController::class, 'work'])->middleware('can:travail.lire');
    Route::post('/travail/plan/{notice}', [VersionTwoController::class, 'plan'])->middleware('can:travail.ecrire');
    Route::post('/travail/{task}/faite', [VersionTwoController::class, 'completeTask'])->middleware('can:travail.ecrire');
    Route::get('/reglementation', [VersionTwoController::class, 'regulations'])->middleware('can:textes.lire');
    Route::post('/reglementation', [VersionTwoController::class, 'storeRegulation'])->middleware('can:textes.ecrire');
    Route::post('/reglementation/{regulation}/valider', [VersionTwoController::class, 'validateRegulation'])->middleware('can:textes.valider');

    Route::get('/resultats', [VersionThreeController::class, 'outcomes'])->middleware('can:resultats.lire');
    Route::post('/resultats', [VersionThreeController::class, 'storeOutcome'])->middleware('can:resultats.ecrire');
    Route::get('/execution', [VersionThreeController::class, 'execution'])->middleware('can:execution.lire');
    Route::post('/execution', [VersionThreeController::class, 'storeEvent'])->middleware('can:execution.ecrire');
    Route::get('/pilotage', [VersionThreeController::class, 'steering'])->middleware('can:pilotage.lire');
    Route::get('/pilotage/export', [VersionThreeController::class, 'exportSteering'])->middleware('can:pilotage.lire');
    Route::get('/abonnes', [VersionThreeController::class, 'subscribers'])->middleware('can:abonnes.lire');
    Route::post('/abonnes', [VersionThreeController::class, 'storeSubscriber'])->middleware('can:abonnes.ecrire');
    Route::post('/abonnes/alerte', [VersionThreeController::class, 'prepareSubscriberAlert'])->middleware('can:abonnes.ecrire');
    Route::post('/abonnes/{subscriber}/valider', [VersionThreeController::class, 'validateSubscriber'])->middleware('can:abonnes.valider');
    Route::post('/abonnes/alertes/{alert}/valider', [VersionThreeController::class, 'releaseSubscriberAlert'])->middleware('can:abonnes.valider');

    Route::get('/concurrents', [VersionFourController::class, 'competitors'])->middleware('can:concurrents.lire');
    Route::get('/opportunites', [OpportunityController::class, 'index'])->middleware('can:opportunites.lire');
    Route::get('/opportunites/rapport', [OpportunityController::class, 'download'])->middleware('can:opportunites.lire');
    Route::post('/concurrents', [VersionFourController::class, 'storeParticipation'])->middleware('can:concurrents.ecrire');
    Route::get('/acheteurs', [VersionFourController::class, 'buyers'])->middleware('can:acheteurs.lire');
    Route::post('/acheteurs/synchroniser', [VersionFourController::class, 'syncBuyers'])->middleware('can:acheteurs.ecrire');
    Route::post('/acheteurs/relation', [VersionFourController::class, 'storeTouch'])->middleware('can:acheteurs.ecrire');
    Route::get('/conformite', [VersionFourController::class, 'compliance'])->middleware('can:conformite.lire');
    Route::post('/conformite', [VersionFourController::class, 'storeAppeal'])->middleware('can:conformite.valider');
    Route::get('/conformite/{appeal}/document', [VersionFourController::class, 'downloadAppeal'])->middleware('can:conformite.lire');
    Route::get('/avis', [NoticeController::class, 'index'])->middleware('can:avis.lire')->name('notices');
    Route::post('/avis/collecte', [NoticeController::class, 'collect'])->middleware('can:avis.ecrire');
    Route::post('/avis/sources', [NoticeController::class, 'store'])->middleware('can:avis.ecrire');
});

require __DIR__.'/auth.php';
