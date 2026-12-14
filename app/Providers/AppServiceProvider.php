<?php

namespace App\Providers;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\Access;
use App\Support\CurrentCompany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Pgvector\Laravel\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentCompany::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Schema::register();

        $this->app['router']->pushMiddlewareToGroup('web', SetLocale::class);

        foreach (Access::modules() as $module => $label) {
            foreach (Access::actions() as $action => $actionLabel) {
                $ability = $module.'.'.$action;
                Gate::define($ability, fn (User $user): bool => Access::allows($user, $ability));
            }
        }

        foreach (['administrer', 'valider', 'contribuer', 'relais', 'voir', 'files'] as $ability) {
            Gate::define($ability, fn (User $user): bool => $ability === 'files'
                ? $user->roleSlug() === 'administrateur'
                : Access::allows($user, $ability));
        }
    }
}
