<x-ui.drawer-panel
    :title="__('screens.edit_user')"
    :subtitle="$user->name"
    close="$parent.closeRelated()"
    save="save"
    :save-label="__('drawer.save')"
    :href="route('accounts', ['compte' => $user->id])"
    data-drawer-related
>
    @if ($status)
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
    @endif

    <form class="grid gap-4" wire:submit="save">
        <x-accounts.user-fields :roles="$roles" :companies="$companies" :lock-role="$ownAccount" />
    </form>
</x-ui.drawer-panel>
