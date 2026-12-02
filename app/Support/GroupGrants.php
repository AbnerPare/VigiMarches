<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\GroupPermission;
use App\Models\UserGroup;

/**
 * Reading and writing the module × action permissions of one user group.
 */
final class GroupGrants
{
    /**
     * Checkbox state for every module and action. A protected group holds everything.
     *
     * @return array<string, array<string, bool>>
     */
    public static function load(?UserGroup $group): array
    {
        $held = [];

        if ($group !== null && ! $group->protected) {
            $group->loadMissing('permissions');
            $held = Access::matrix()[$group->slug]
                ?? $group->permissions->map(fn (GroupPermission $permission): string => $permission->module.'.'.$permission->action)->all();
        }

        $grants = [];

        foreach (array_keys(Access::modules()) as $module) {
            foreach (array_keys(Access::actions()) as $action) {
                $grants[$module][$action] = (bool) $group?->protected || in_array($module.'.'.$action, $held, true);
            }
        }

        return $grants;
    }

    /**
     * Replace the permissions of one group with the checked boxes.
     *
     * @param  array<string, array<string, mixed>>  $grants
     */
    public static function save(UserGroup $group, array $grants): void
    {
        $group->permissions()->delete();

        foreach (array_keys(Access::modules()) as $module) {
            foreach (array_keys(Access::actions()) as $action) {
                if ($group->protected || (bool) ($grants[$module][$action] ?? false)) {
                    GroupPermission::query()->create([
                        'user_group_id' => $group->id,
                        'module' => $module,
                        'action' => $action,
                    ]);
                }
            }
        }

        Access::forget();
    }

    /**
     * Number of checked boxes.
     *
     * @param  array<string, array<string, mixed>>  $grants
     */
    public static function count(array $grants): int
    {
        return array_sum(array_map(
            fn (array $actions): int => count(array_filter($actions)),
            $grants,
        ));
    }

    /**
     * Permissions held by one group, as section => [screen => [action labels]].
     *
     * @return array<string, array<string, list<string>>>
     */
    public static function summary(string $slug): array
    {
        $held = Access::matrix()[$slug] ?? [];
        $modules = Access::modules();
        $actions = Access::actions();
        $sections = [];

        foreach (Access::moduleGroups() as $groupKey => $moduleKeys) {
            foreach ($moduleKeys as $module) {
                $labels = [];

                foreach ($actions as $action => $actionLabel) {
                    if (in_array($module.'.'.$action, $held, true)) {
                        $labels[] = $actionLabel;
                    }
                }

                if ($labels !== []) {
                    $sections[__('nav.groups.'.$groupKey)][$modules[$module] ?? $module] = $labels;
                }
            }
        }

        return $sections;
    }
}
