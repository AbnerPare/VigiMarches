<div>
    @php
        $badge = match ($section) {
            'hub' => null,
            'permissions' => __('ui.permissions'),
            default => __('screens.settings_groups'),
        };
    @endphp
    <x-ui.page-header heading="{{ __('nav.parametres') }}" :badge="$badge">
        <x-slot:actions>
            @if ($section !== 'hub')
                <x-ui.icon-button tooltip="{{ __('screens.settings_back') }}" wire:click="show('hub')">
                    <x-ui.icon name="arrow-left" />
                </x-ui.icon-button>
            @endif
            @if ($section === 'groups')
                @can('parametres.ecrire')
                    <x-ui.icon-button tooltip="{{ __('screens.create_group') }}" wire:click="create">
                        <x-ui.icon name="plus" />
                    </x-ui.icon-button>
                @endcan
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        {{ match ($section) {
            'hub' => __('screens.settings_hub_intro'),
            'permissions' => __('screens.settings_permissions_intro'),
            default => __('screens.settings_intro'),
        } }}
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    @if ($section === 'hub')
        @php
            $cards = [
                [
                    'label' => __('screens.settings_groups'),
                    'description' => __('screens.settings_groups_hint'),
                    'icon' => 'user-group',
                    'count' => $hub['groupCount'],
                    'tone' => 'purple',
                    'action' => "show('groups')",
                    'href' => null,
                ],
                [
                    'label' => __('ui.permissions'),
                    'description' => __('screens.settings_permissions_hint'),
                    'icon' => 'lock',
                    'count' => $hub['permissionCount'],
                    'tone' => 'red',
                    'action' => "show('permissions')",
                    'href' => null,
                ],
            ];

            if (auth()->user()?->can('comptes.lire')) {
                $cards[] = [
                    'label' => __('nav.comptes'),
                    'description' => __('screens.settings_users_hint'),
                    'icon' => 'users',
                    'count' => $hub['userCount'],
                    'tone' => 'blue',
                    'action' => null,
                    'href' => route('accounts'),
                ];
            }

            $tones = [
                'purple' => ['head' => 'from-purple-50 dark:from-purple-950/40', 'icon' => 'bg-purple-100 text-purple-600 dark:bg-purple-900/40 dark:text-purple-400', 'count' => 'text-purple-600 dark:text-purple-400'],
                'red' => ['head' => 'from-red-50 dark:from-red-950/40', 'icon' => 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400', 'count' => 'text-red-600 dark:text-red-400'],
                'blue' => ['head' => 'from-blue-50 dark:from-blue-950/40', 'icon' => 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400', 'count' => 'text-blue-600 dark:text-blue-400'],
            ];
        @endphp
        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($cards as $card)
                @php $tone = $tones[$card['tone']]; @endphp
                <article class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-shadow hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 bg-gradient-to-br to-white p-4 dark:border-gray-700 dark:to-gray-800 {{ $tone['head'] }}">
                        <div class="mb-2 flex items-start justify-between">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $tone['icon'] }}">
                                <x-ui.icon :name="$card['icon']" />
                            </div>
                            <div class="text-2xl font-bold tabular-nums {{ $tone['count'] }}">{{ $card['count'] }}</div>
                        </div>
                        <h2 class="mb-1 text-base font-semibold text-gray-900 dark:text-gray-100">{{ $card['label'] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $card['description'] }}</p>
                    </div>
                    <div class="bg-gray-50 p-4 dark:bg-gray-900/50">
                        @php $buttonClass = 'inline-flex w-full items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600'; @endphp
                        @if ($card['href'])
                            <a href="{{ $card['href'] }}" class="{{ $buttonClass }}" aria-label="{{ __('screens.settings_list') }} — {{ $card['label'] }}">
                                <x-ui.icon name="bars" class="size-3" />
                                {{ __('screens.settings_list') }}
                            </a>
                        @else
                            <button type="button" wire:click="{{ $card['action'] }}" class="{{ $buttonClass }}" aria-label="{{ __('screens.settings_list') }} — {{ $card['label'] }}">
                                <x-ui.icon name="bars" class="size-3" />
                                {{ __('screens.settings_list') }}
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @elseif ($section === 'permissions')
        <div class="mt-6 flex items-center gap-3">
            <span class="shrink-0 text-sm text-gray-500">{{ __('screens.permissions_count', ['count' => $permissionRows->total()]) }}</span>
            <div class="list-filter-row">
                <label class="list-filter-row__select">
                    <span class="sr-only">{{ __('screens.filter_section') }}</span>
                    <select class="js-select2 block w-full" wire:model.live="permModule">
                        <option value="">{{ __('screens.all_sections') }}</option>
                        @foreach (array_keys($moduleGroups) as $groupKey)
                            <option value="{{ $groupKey }}">{{ __('nav.groups.'.$groupKey) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="list-filter-row__search">
                    <span class="sr-only">{{ __('ui.search') }}</span>
                    <x-ui.input type="search" wire:model.live.debounce.300ms="permSearch" placeholder="{{ __('ui.search') }}" />
                </label>
            </div>
        </div>
        <x-ui.panel class="mt-4" flush>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-3 py-3">{{ __('screens.permission') }}</th>
                            <th class="px-3 py-3">{{ __('screens.capability') }}</th>
                            <th class="px-3 py-3">{{ __('screens.section') }}</th>
                            <th class="px-3 py-3">{{ __('ui.groups') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @forelse ($permissionRows as $row)
                            <tr wire:key="perm-{{ $row['key'] }}">
                                <td class="px-3 py-3 font-semibold text-gray-950 dark:text-white">{{ $row['module'] }}</td>
                                <td class="px-3 py-3">{{ $row['action'] }}</td>
                                <td class="px-3 py-3 text-gray-500">{{ $row['section'] }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($row['holders'] as $holder)
                                            <button type="button" wire:click="selectGroup({{ $holder['id'] }})" class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900" aria-label="{{ __('ui.permissions') }} — {{ $holder['name'] }}">
                                                <x-ui.badge>{{ $holder['name'] }}</x-ui.badge>
                                            </button>
                                        @empty
                                            <span class="text-gray-500">{{ __('ui.none') }}</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-8 text-center text-gray-500">{{ __('screens.no_permission_match') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$permissionRows" />
        </x-ui.panel>
    @else
        <div class="mt-6 flex items-center gap-3">
            <span class="shrink-0 text-sm text-gray-500">{{ $groups->total() }} groupes</span>
            <div class="list-filter-row">
                <label class="list-filter-row__select">
                    <span class="sr-only">{{ __('ui.filter_groups') }}</span>
                    <select class="js-select2 block w-full" wire:model.live="usage">
                        <option value="">{{ __('ui.all_groups') }}</option>
                        <option value="with">Avec des comptes</option>
                        <option value="without">Sans compte</option>
                    </select>
                </label>
                <label class="list-filter-row__search">
                    <span class="sr-only">{{ __('ui.search') }}</span>
                    <x-ui.input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('ui.search') }}" />
                </label>
            </div>
        </div>

        <x-ui.panel class="mt-4" flush>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-3 py-3">{{ __('ui.group') }}</th>
                            <th class="px-3 py-3">{{ __('ui.accounts') }}</th>
                            <th class="px-3 py-3">{{ __('ui.permissions') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($groups as $group)
                            @php
                                $rightCount = $group->protected
                                    ? count($modules) * count($actions)
                                    : (int) $group->permissions_count;
                            @endphp
                            <tr wire:key="group-{{ $group->id }}" @class(['bg-green-50/60 dark:bg-green-900/10' => $drawer && $editingId === $group->id])>
                                <td class="px-3 py-3">
                                    <button type="button" class="font-semibold text-gray-950 hover:underline dark:text-white" wire:click="openGroup({{ $group->id }})">{{ $group->name }}</button>
                                </td>
                                <td class="px-3 py-3">{{ $counts[$group->slug] ?? 0 }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ $rightCount }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1">
                                        @can('parametres.ecrire')
                                            <x-ui.icon-button tooltip="{{ __('screens.edit_group') }}" wire:click="openGroup({{ $group->id }})">
                                                <x-ui.icon name="pencil" />
                                            </x-ui.icon-button>
                                        @endcan
                                        <x-ui.icon-button tooltip="{{ __('ui.permissions') }}" wire:click="selectGroup({{ $group->id }})">
                                            <x-ui.icon name="shield" />
                                        </x-ui.icon-button>
                                        <x-ui.icon-button tooltip="{{ __('ui.accounts') }}" wire:click="showMembers({{ $group->id }})">
                                            <x-ui.icon name="users" />
                                        </x-ui.icon-button>
                                        @if (! $group->protected)
                                            @can('parametres.supprimer')
                                                <x-ui.icon-button tone="danger" tooltip="{{ __('screens.delete_group') }}" wire:click="deleteGroup({{ $group->id }})" data-vm-confirm="{{ __('confirm.delete_group_message', ['name' => $group->name]) }}" data-vm-confirm-title="{{ __('confirm.delete_group_title') }}">
                                                    <x-ui.icon name="trash" />
                                                </x-ui.icon-button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$groups" />
        </x-ui.panel>
    @endif

    @if ($drawer)
        @php
            $current = $editingId !== null ? $selected : null;
            $rightCount = $current === null
                ? 0
                : ($current->protected ? count($modules) * count($actions) : (int) $current->permissions_count);
            $canWrite = auth()->user()?->can('parametres.ecrire') ?? false;
            $canEditMembers = auth()->user()?->can('comptes.ecrire') ?? false;
            $showRelated = $current && in_array('users', $linked, true) && $related !== null && $related['type'] === 'user';
        @endphp
        <x-ui.drawer
            wire:key="group-drawer"
            :title="$editingId ? __('screens.edit_group') : __('screens.new_group')"
            :subtitle="$current?->name"
            close="$wire.closeDrawer()"
            save="saveGroup"
            :can-save="$canWrite"
            save-key="parametres-groupe"
            :panels="1 + count($linked) + (int) $showRelated"
        >
            <x-slot:linked>
                @if ($showRelated)
                    <livewire:drawers.user-panel :user-id="$related['id']" wire:key="related-user-{{ $related['id'] }}" />
                @endif
                @foreach ($linked as $panelKey)
                    @if ($current && $panelKey === 'permissions')
                        <x-ui.drawer-panel
                            wire:key="group-linked-permissions"
                            :title="__('ui.permissions')"
                            :subtitle="$current->name"
                            close="closeLinked('permissions')"
                            :save="$canWrite && ! $current->protected ? 'savePermissions' : null"
                            :save-label="__('screens.save_permissions')"
                        >
                            <x-settings.group-permissions
                                :grants="$grants"
                                :modules="$modules"
                                :module-groups="$moduleGroups"
                                :actions="$actions"
                                :locked="(bool) $current->protected"
                                :readonly="! $canWrite"
                            />
                        </x-ui.drawer-panel>
                    @elseif ($current && $panelKey === 'users')
                        <x-ui.drawer-panel
                            wire:key="group-linked-users"
                            :title="__('drawer.members')"
                            :subtitle="$current->name"
                            close="closeLinked('users')"
                            :href="auth()->user()?->can('comptes.lire') ? route('accounts') : null"
                            flush
                        >
                            <ul class="divide-y divide-gray-100 text-sm dark:divide-white/10">
                                @forelse ($members as $member)
                                    @php $memberOpen = $showRelated && $related['id'] === $member->id; @endphp
                                    <li wire:key="member-{{ $member->id }}">
                                        @if ($canEditMembers)
                                            <button
                                                type="button"
                                                @class(['vm-drawer__relation', 'vm-drawer__relation--active' => $memberOpen])
                                                wire:click="openRelated('user', {{ $member->id }})"
                                                aria-label="{{ __('screens.edit_user') }} — {{ $member->name }}"
                                                aria-pressed="{{ $memberOpen ? 'true' : 'false' }}"
                                            >
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-gray-950 dark:text-white">{{ $member->name }}</span>
                                                    <span class="block truncate text-gray-500">{{ $member->email }}</span>
                                                </span>
                                                <x-ui.icon name="chevron-right" class="vm-drawer__relation-chevron" />
                                            </button>
                                        @else
                                            <div class="px-6 py-3">
                                                <div class="font-medium text-gray-950 dark:text-white">{{ $member->name }}</div>
                                                <div class="text-gray-500">{{ $member->email }}</div>
                                            </div>
                                        @endif
                                    </li>
                                @empty
                                    <li class="px-6 py-8 text-gray-500">{{ __('screens.no_members') }}</li>
                                @endforelse
                            </ul>
                        </x-ui.drawer-panel>
                    @endif
                @endforeach
            </x-slot:linked>

            <x-slot:rail>
                @if ($current)
                    <x-ui.drawer-rail-button
                        icon="shield"
                        :label="__('ui.permissions')"
                        :count="$rightCount"
                        :active="in_array('permissions', $linked, true)"
                        wire:click="toggleLinked('permissions')"
                    />
                    <x-ui.drawer-rail-button
                        icon="users"
                        :label="__('drawer.members')"
                        :count="$current->users_count"
                        :active="in_array('users', $linked, true)"
                        wire:click="toggleLinked('users')"
                    />
                    @if (! $current->protected)
                        @can('parametres.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button
                                icon="trash"
                                tone="danger"
                                :label="__('screens.delete_group')"
                                wire:click="deleteGroup({{ $current->id }})"
                                data-vm-confirm="{{ __('confirm.delete_group_message', ['name' => $current->name]) }}"
                                data-vm-confirm-title="{{ __('confirm.delete_group_title') }}"
                            />
                        @endcan
                    @endif
                @endif
            </x-slot:rail>

            @if ($status)
                <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
            @endif

            <form id="group-form" class="grid gap-4" wire:submit="saveGroup">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('ui.name') }}</span>
                    <x-ui.input class="mt-1" wire:model="name" required maxlength="80" :disabled="! $canWrite" />
                    @error('name') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                </label>
                @if ($current)
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                            <dt class="text-gray-500">{{ __('ui.accounts') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $current->users_count }}</dd>
                        </div>
                        <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                            <dt class="text-gray-500">{{ __('ui.permissions') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $rightCount }}</dd>
                        </div>
                    </dl>
                @endif
            </form>
        </x-ui.drawer>
    @endif
</div>
