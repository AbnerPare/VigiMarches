<div>
    <x-ui.page-header heading="{{ __('nav.comptes') }}" :badge="__('ui.accounts_count', ['count' => $users->total()])">
        <x-slot:actions>
            @can('comptes.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.create_user') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Un utilisateur se crée, se modifie et se supprime ici. L’inscription publique crée un lecteur.
        Votre propre groupe ne se change pas ici, et le dernier administrateur reste en place.
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <x-ui.list-toolbar class="mt-4">
        <x-slot:tools>
            <label class="list-filter-row__select">
                <span class="sr-only">{{ __('ui.filter_group') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model.live="group">
                    <option value="">{{ __('ui.all_groups') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->slug }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('ui.search') }}" />
            </label>
        </x-slot:tools>
    </x-ui.list-toolbar>

    <x-ui.panel class="mt-4" flush>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('ui.name') }}</th>
                        <th class="px-3 py-3">{{ __('ui.email') }}</th>
                        <th class="px-3 py-3">{{ __('ui.group') }}</th>
                        <th class="px-3 py-3">{{ __('ui.company') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" @class(['bg-green-50/60 dark:bg-green-900/10' => $drawer && $editingId === $user->id])>
                            <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">
                                @can('comptes.ecrire')
                                    <button type="button" class="font-medium hover:underline" wire:click="edit({{ $user->id }})">{{ $user->name }}</button>
                                @else
                                    {{ $user->name }}
                                @endcan
                            </td>
                            <td class="px-3 py-3">{{ $user->email }}</td>
                            <td class="px-3 py-3">{{ $user->roleLabel() }}</td>
                            <td class="px-3 py-3">{{ $user->company?->name ?: 'Aucune' }}</td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-1">
                                    @can('comptes.ecrire')
                                        <x-ui.icon-button tooltip="{{ __('screens.edit_user') }}" wire:click="edit({{ $user->id }})">
                                            <x-ui.icon name="pencil" />
                                        </x-ui.icon-button>
                                    @endcan
                                    @if ($user->id !== $ownId)
                                        @can('comptes.supprimer')
                                            <x-ui.icon-button tone="danger" tooltip="{{ __('screens.delete_user') }}" wire:click="delete({{ $user->id }})" data-vm-confirm="{{ __('confirm.delete_user_message', ['name' => $user->name]) }}" data-vm-confirm-title="{{ __('confirm.delete_user_title') }}">
                                                <x-ui.icon name="trash" />
                                            </x-ui.icon-button>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="5">Aucun utilisateur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$users" />
    </x-ui.panel>

    @if ($drawer)
        @php
            $userGroupId = $editingUser?->group?->id ?? $roles->firstWhere('slug', $editingUser?->roleSlug())?->id;
            $canOpenGroup = $userGroupId !== null && (auth()->user()?->can('parametres.lire') ?? false);
            $showGroup = $editingUser && in_array('group', $linked, true);
            $showRelated = $showGroup && $related !== null && $related['type'] === 'group';
        @endphp
        <x-ui.drawer
            wire:key="user-drawer"
            :title="$editingId ? __('screens.edit_user') : __('screens.new_user')"
            :subtitle="$editingUser?->name"
            close="$wire.closeDrawer()"
            save="save"
            :can-save="auth()->user()?->can('comptes.ecrire') ?? false"
            save-key="comptes"
            :panels="1 + count($linked) + (int) $showRelated"
        >
            <x-slot:linked>
                @if ($showRelated)
                    <livewire:drawers.group-panel :group-id="$related['id']" wire:key="related-group-{{ $related['id'] }}" />
                @endif
                @if ($showGroup)
                    <x-ui.drawer-panel
                        wire:key="user-linked-group"
                        :title="__('drawer.group_permissions')"
                        :subtitle="$editingUser->roleLabel()"
                        close="closeLinked('group')"
                        :href="$canOpenGroup ? route('settings', ['vue' => 'groups', 'groupe' => $userGroupId]) : null"
                    >
                        @if ($canOpenGroup)
                            <x-slot:actions>
                                <button
                                    type="button"
                                    @class(['vm-drawer__icon-btn', 'vm-drawer__icon-btn--active' => $showRelated])
                                    wire:click="openRelated('group', {{ $userGroupId }})"
                                    title="{{ __('screens.edit_group') }}"
                                    aria-label="{{ __('screens.edit_group') }} — {{ $editingUser->roleLabel() }}"
                                    aria-pressed="{{ $showRelated ? 'true' : 'false' }}"
                                >
                                    <x-ui.icon name="pencil" />
                                </button>
                            </x-slot:actions>
                        @endif
                        @forelse ($groupGrants as $sectionLabel => $screens)
                            <section class="mb-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-950 dark:ring-white/10">
                                <h4 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $sectionLabel }}</h4>
                                <dl class="mt-2 divide-y divide-gray-100 text-sm dark:divide-white/10">
                                    @foreach ($screens as $screen => $labels)
                                        <div class="flex flex-wrap items-center justify-between gap-2 py-2">
                                            <dt class="font-medium text-gray-700 dark:text-gray-200">{{ $screen }}</dt>
                                            <dd class="flex flex-wrap gap-1">
                                                @foreach ($labels as $label)
                                                    <x-ui.badge>{{ $label }}</x-ui.badge>
                                                @endforeach
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('drawer.no_permission') }}</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>

            <x-slot:rail>
                @if ($editingUser)
                    <x-ui.drawer-rail-button
                        icon="user-group"
                        :label="__('drawer.group_permissions')"
                        :count="collect($groupGrants)->flatten()->count()"
                        :active="in_array('group', $linked, true)"
                        wire:click="toggleLinked('group')"
                    />
                    @if ($editingUser->id !== $ownId)
                        @can('comptes.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button
                                icon="trash"
                                tone="danger"
                                :label="__('screens.delete_user')"
                                wire:click="delete({{ $editingUser->id }})"
                                data-vm-confirm="{{ __('confirm.delete_user_message', ['name' => $editingUser->name]) }}"
                                data-vm-confirm-title="{{ __('confirm.delete_user_title') }}"
                            />
                        @endcan
                    @endif
                @endif
            </x-slot:rail>

            @if ($status)
                <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
            @endif

            <form id="user-form" class="grid gap-4" wire:submit="save">
                <x-accounts.user-fields
                    :roles="$roles"
                    :companies="$companies"
                    :lock-role="$editingId !== null && $editingId === $ownId"
                    :creating="$editingId === null"
                />
            </form>
        </x-ui.drawer>
    @endif
</div>
