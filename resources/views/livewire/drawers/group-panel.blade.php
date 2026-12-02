<x-ui.drawer-panel
    :title="__('screens.edit_group')"
    :subtitle="$group->name"
    close="$parent.closeRelated()"
    :save="$canWrite ? 'save' : null"
    :save-label="__('drawer.save')"
    :href="route('settings', ['vue' => 'groups', 'groupe' => $group->id])"
    data-drawer-related
>
    @if ($status)
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
    @endif

    <form class="grid gap-4" wire:submit="save">
        <label class="block text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('ui.name') }}</span>
            <x-ui.input class="mt-1" wire:model="name" required maxlength="80" :disabled="! $canWrite" />
            @error('name') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                <dt class="text-gray-500">{{ __('ui.accounts') }}</dt>
                <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $group->users_count }}</dd>
            </div>
            <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                <dt class="text-gray-500">{{ __('ui.permissions') }}</dt>
                <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ \App\Support\GroupGrants::count($grants) }}</dd>
            </div>
        </dl>
    </form>

    <x-settings.group-permissions
        class="mt-4"
        :grants="$grants"
        :modules="$modules"
        :module-groups="$moduleGroups"
        :actions="$actions"
        :locked="(bool) $group->protected"
        :readonly="! $canWrite"
    />
</x-ui.drawer-panel>
