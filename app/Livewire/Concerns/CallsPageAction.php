<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Http\Controllers\NoticeController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\RevueController;
use App\Http\Controllers\VersionFourController;
use App\Http\Controllers\VersionThreeController;
use App\Http\Controllers\VersionTwoController;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use ReflectionMethod;

trait CallsPageAction
{
    public ?string $status = null;

    /**
     * Rejoue l'action déjà écrite dans le contrôleur, pour que l'écran
     * Livewire et la route POST appliquent la même règle.
     *
     * @param  class-string  $controller
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $parameters
     */
    protected function run(string $controller, string $method, array $input = [], array $parameters = []): void
    {
        Gate::authorize($this->abilityFor($controller, $method));

        $request = request();

        foreach ($input as $key => $value) {
            if ($value instanceof TemporaryUploadedFile) {
                $request->files->set($key, $value);
                unset($input[$key]);

                continue;
            }

            if ($value === '') {
                $input[$key] = null;
            }
        }

        $request->merge($input);

        $redirector = app('redirect');
        $plain = new Redirector(app('url'));
        $plain->setSession(app('session.store'));
        app()->instance('redirect', $plain);

        $reflection = new ReflectionMethod($controller, $method);
        $names = array_map(
            static fn ($parameter) => $parameter->getName(),
            $reflection->getParameters(),
        );

        if (in_array('request', $names, true)) {
            $parameters['request'] = $request;
        }

        try {
            app()->call([app($controller), $method], $parameters);
        } finally {
            app()->instance('redirect', $redirector);
        }

        $this->status = session()->pull('status');
    }

    /**
     * @param  class-string  $controller
     */
    private function abilityFor(string $controller, string $method): string
    {
        $action = $controller.'@'.$method;

        $abilities = [
            NoticeController::class.'@collect' => 'avis.ecrire',
            NoticeController::class.'@store' => 'avis.ecrire',
            QualificationController::class.'@profile' => 'qualification.ecrire',
            QualificationController::class.'@propose' => 'qualification.ecrire',
            QualificationController::class.'@decide' => 'qualification.valider',
            RevueController::class.'@prepare' => 'revue.ecrire',
            RevueController::class.'@validateReview' => 'revue.valider',
            VersionTwoController::class.'@storeVault' => 'coffre.ecrire',
            VersionTwoController::class.'@storeResponse' => 'reponses.ecrire',
            VersionTwoController::class.'@prepareRegistration' => 'reponses.ecrire',
            VersionTwoController::class.'@updateRegistration' => 'reponses.ecrire',
            VersionTwoController::class.'@validateResponse' => 'reponses.valider',
            VersionTwoController::class.'@plan' => 'travail.ecrire',
            VersionTwoController::class.'@completeTask' => 'travail.ecrire',
            VersionTwoController::class.'@storeRegulation' => 'textes.ecrire',
            VersionTwoController::class.'@validateRegulation' => 'textes.valider',
            VersionTwoController::class.'@storeDecision' => 'decision.valider',
            VersionThreeController::class.'@storeOutcome' => 'resultats.ecrire',
            VersionThreeController::class.'@storeEvent' => 'execution.ecrire',
            VersionThreeController::class.'@storeSubscriber' => 'abonnes.ecrire',
            VersionThreeController::class.'@prepareSubscriberAlert' => 'abonnes.ecrire',
            VersionThreeController::class.'@validateSubscriber' => 'abonnes.valider',
            VersionThreeController::class.'@releaseSubscriberAlert' => 'abonnes.valider',
            VersionFourController::class.'@storeParticipation' => 'concurrents.ecrire',
            VersionFourController::class.'@syncBuyers' => 'acheteurs.ecrire',
            VersionFourController::class.'@storeTouch' => 'acheteurs.ecrire',
            VersionFourController::class.'@storeAppeal' => 'conformite.valider',
            VersionFourController::class.'@validateRelais' => 'relais.valider',
            VersionFourController::class.'@rejectRelais' => 'relais.valider',
            VersionFourController::class.'@deleteRelais' => 'relais.supprimer',
        ];

        return $abilities[$action] ?? 'parametres.ecrire';
    }
}
