<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\Schema;

class Access
{
    /** @var array<string, list<string>>|null */
    private static ?array $matrix = null;

    /**
     * @return array<string, string>
     */
    public static function modules(): array
    {
        return [
            'pilotage' => __('nav.pilotage'),
            'intelligence' => __('nav.intelligence'),
            'avis' => __('nav.avis'),
            'qualification' => __('nav.qualification'),
            'revue' => __('nav.revue'),
            'textes' => __('nav.textes'),
            'decision' => __('nav.decision'),
            'coffre' => __('nav.coffre'),
            'reponses' => __('nav.reponses'),
            'travail' => __('nav.travail'),
            'resultats' => __('nav.resultats'),
            'execution' => __('nav.execution'),
            'conformite' => __('nav.conformite'),
            'abonnes' => __('nav.abonnes'),
            'concurrents' => __('nav.concurrents'),
            'opportunites' => __('nav.opportunites'),
            'acheteurs' => __('nav.acheteurs'),
            'relais' => __('nav.relais'),
            'entreprises' => __('nav.entreprises'),
            'comptes' => __('nav.comptes'),
            'parametres' => __('nav.parametres'),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function moduleGroups(): array
    {
        return [
            'pilotage' => ['pilotage', 'intelligence'],
            'veille' => ['avis', 'qualification', 'revue', 'textes'],
            'reponse' => ['decision', 'coffre', 'reponses', 'travail'],
            'suivi' => ['resultats', 'execution', 'conformite'],
            'reseau' => ['abonnes', 'concurrents', 'opportunites', 'acheteurs', 'relais'],
            'systeme' => ['entreprises', 'comptes', 'parametres'],
        ];
    }

    public static function actions(): array
    {
        return [
            'lire' => __('ui.read'),
            'ecrire' => __('ui.write'),
            'supprimer' => __('ui.remove'),
            'valider' => __('ui.approve'),
        ];
    }

    public static function allows(?User $user, string $ability): bool
    {
        $slug = $user?->roleSlug();

        if ($slug === null || $slug === '') {
            return false;
        }

        if ($slug === UserRole::Administrateur->value) {
            return true;
        }

        $held = self::matrix()[$slug] ?? [];

        if (str_contains($ability, '.')) {
            return in_array($ability, $held, true);
        }

        return self::legacy($held, $ability);
    }

    public static function forget(): void
    {
        self::$matrix = null;
    }

    /**
     * @return array<string, list<array{0: string, 1: string}>>
     */
    public static function defaultGrants(): array
    {
        $read = ['pilotage', 'intelligence', 'avis', 'qualification', 'revue', 'textes', 'decision', 'coffre', 'reponses', 'travail', 'resultats', 'execution', 'conformite', 'abonnes', 'concurrents', 'opportunites', 'acheteurs'];
        $write = ['qualification', 'intelligence', 'revue', 'coffre', 'reponses', 'travail', 'textes', 'resultats', 'execution', 'abonnes', 'concurrents', 'acheteurs'];
        $validate = ['qualification', 'revue', 'decision', 'reponses', 'textes', 'abonnes', 'conformite', 'relais'];

        return [
            UserRole::Administrateur->value => self::pairs(array_keys(self::modules()), array_keys(self::actions())),
            UserRole::Responsable->value => [
                ...self::pairs($read, ['lire']),
                ...self::pairs($write, ['ecrire']),
                ...self::pairs($validate, ['valider']),
                ...self::pairs(['relais'], ['lire', 'ecrire']),
            ],
            UserRole::Contributeur->value => [
                ...self::pairs($read, ['lire']),
                ...self::pairs($write, ['ecrire']),
            ],
            UserRole::Lecteur->value => self::pairs($read, ['lire']),
            UserRole::Abonne->value => [],
            UserRole::Relais->value => self::pairs(['relais'], ['lire', 'ecrire']),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        if (self::$matrix !== null) {
            return self::$matrix;
        }

        if (! Schema::hasTable('user_groups') || ! UserGroup::query()->exists()) {
            return self::$matrix = self::fallback();
        }

        $matrix = [];

        foreach (UserGroup::query()->with('permissions')->get() as $group) {
            $matrix[$group->slug] = $group->protected
                ? self::allAbilities()
                : $group->permissions->map(fn ($permission): string => $permission->module.'.'.$permission->action)->all();
        }

        $matrix[UserRole::Administrateur->value] = self::allAbilities();

        return self::$matrix = $matrix;
    }

    /**
     * @param  list<string>  $held
     */
    private static function legacy(array $held, string $ability): bool
    {
        $has = fn (string $module, string $action): bool => in_array($module.'.'.$action, $held, true);

        return match ($ability) {
            'administrer' => $has('parametres', 'ecrire') || $has('comptes', 'ecrire') || $has('avis', 'ecrire'),
            'valider' => collect(array_keys(self::modules()))->contains(fn (string $module): bool => $has($module, 'valider')),
            'contribuer' => collect(array_keys(self::modules()))->contains(
                fn (string $module): bool => $has($module, 'ecrire') && ! in_array($module, ['entreprises', 'comptes', 'parametres', 'relais'], true),
            ),
            'relais' => $has('relais', 'lire') || $has('relais', 'ecrire'),
            'voir' => collect(['pilotage', 'intelligence', 'avis', 'qualification', 'revue', 'textes', 'decision', 'coffre', 'reponses', 'travail', 'resultats', 'execution', 'conformite', 'abonnes', 'concurrents', 'opportunites', 'acheteurs'])
                ->contains(fn (string $module): bool => $has($module, 'lire')),
            'files' => false,
            default => false,
        };
    }

    /**
     * @return list<string>
     */
    private static function allAbilities(): array
    {
        return array_map(
            fn (array $pair): string => $pair[0].'.'.$pair[1],
            self::pairs(array_keys(self::modules()), array_keys(self::actions())),
        );
    }

    /**
     * @return array<string, list<string>>
     */
    private static function fallback(): array
    {
        $matrix = [];

        foreach (self::defaultGrants() as $slug => $pairs) {
            $matrix[$slug] = array_map(fn (array $pair): string => $pair[0].'.'.$pair[1], $pairs);
        }

        return $matrix;
    }

    /**
     * @param  list<string>  $modules
     * @param  list<string>  $actions
     * @return list<array{0: string, 1: string}>
     */
    private static function pairs(array $modules, array $actions): array
    {
        $pairs = [];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $pairs[] = [$module, $action];
            }
        }

        return $pairs;
    }
}
