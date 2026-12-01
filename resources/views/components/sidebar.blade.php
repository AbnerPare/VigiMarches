@php
    $groups = [
        [
            'label' => 'Pilotage',
            'icon' => 'chart',
            'items' => [
                ['label' => 'Accueil', 'href' => url('/'), 'active' => request()->is('/')],
                ['label' => 'Pilotage', 'href' => url('/pilotage'), 'active' => request()->is('pilotage')],
                ['label' => 'Intelligence', 'href' => url('/intelligence'), 'active' => request()->is('intelligence')],
            ],
        ],
        [
            'label' => 'Veille',
            'icon' => 'document',
            'items' => [
                ['label' => 'Avis', 'href' => url('/avis'), 'active' => request()->is('avis*')],
                ['label' => 'Qualification', 'href' => url('/qualification'), 'active' => request()->is('qualification')],
                ['label' => 'Revue', 'href' => url('/revue'), 'active' => request()->is('revue*')],
                ['label' => 'Textes', 'href' => url('/reglementation'), 'active' => request()->is('reglementation')],
            ],
        ],
        [
            'label' => 'Réponse',
            'icon' => 'clipboard',
            'items' => [
                ['label' => 'Décision', 'href' => url('/decision'), 'active' => request()->is('decision')],
                ['label' => 'Coffre', 'href' => url('/coffre'), 'active' => request()->is('coffre')],
                ['label' => 'Réponses', 'href' => url('/reponses'), 'active' => request()->is('reponses')],
                ['label' => 'Travail', 'href' => url('/travail'), 'active' => request()->is('travail')],
            ],
        ],
        [
            'label' => 'Suivi',
            'icon' => 'library',
            'items' => [
                ['label' => 'Résultats', 'href' => url('/resultats'), 'active' => request()->is('resultats')],
                ['label' => 'Exécution', 'href' => url('/execution'), 'active' => request()->is('execution')],
                ['label' => 'Conformité', 'href' => url('/conformite'), 'active' => request()->is('conformite')],
            ],
        ],
        [
            'label' => 'Réseau',
            'icon' => 'users',
            'items' => [
                ['label' => 'Abonnés', 'href' => url('/abonnes'), 'active' => request()->is('abonnes')],
                ['label' => 'Concurrents', 'href' => url('/concurrents'), 'active' => request()->is('concurrents')],
                ['label' => 'Acheteurs', 'href' => url('/acheteurs'), 'active' => request()->is('acheteurs')],
                ['label' => 'Relais', 'href' => url('/relais'), 'active' => request()->is('relais*')],
            ],
        ],
        [
            'label' => 'Système',
            'icon' => 'cog',
            'items' => [
                ['label' => 'Files', 'href' => url('/horizon'), 'active' => request()->is('horizon*')],
            ],
        ],
    ];
@endphp

<aside
    class="sidebar-panel"
    :class="sidebarOpen ? 'is-open' : ''"
>
    <header class="sidebar-brand">
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('icons/icon.svg') }}" alt="" class="h-9 w-9 rounded-lg">
            <span class="truncate text-xl font-bold leading-5 tracking-tight text-gray-950">VigiMarchés</span>
        </a>
    </header>

    <nav
        class="flex grow flex-col gap-y-7 overflow-y-auto bg-white px-6 py-8"
        aria-label="Navigation"
        x-data="{
            collapsed: {},
            init() {
                try {
                    this.collapsed = JSON.parse(localStorage.getItem('vigimarches-nav') || '{}')
                } catch (e) {
                    this.collapsed = {}
                }
            },
            isCollapsed(label, active) {
                if (this.collapsed[label] === undefined) {
                    return ! active
                }
                return !! this.collapsed[label]
            },
            toggle(label, active) {
                this.collapsed[label] = ! this.isCollapsed(label, active)
                localStorage.setItem('vigimarches-nav', JSON.stringify(this.collapsed))
            },
        }"
    >
        <ul class="-mx-2 flex flex-col gap-y-7">
            @foreach ($groups as $group)
                @php
                    $groupActive = collect($group['items'])->contains(fn (array $item): bool => $item['active']);
                @endphp
                <li class="flex flex-col gap-y-1">
                    <div
                        class="flex cursor-pointer items-center gap-x-3 rounded-lg p-2 text-gray-950"
                        x-on:click="toggle(@js($group['label']), @js($groupActive))"
                    >
                        <x-nav-icon :name="$group['icon']" class="h-6 w-6 shrink-0" />
                        <span class="flex-1 text-sm font-medium leading-6">{{ $group['label'] }}</span>
                        <svg
                            class="h-5 w-5 shrink-0 text-gray-400 transition"
                            :class="isCollapsed(@js($group['label']), @js($groupActive)) ? '-rotate-180' : ''"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path fill-rule="evenodd" d="M9.47 6.47a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 1 1-1.06 1.06L10 8.06l-3.72 3.72a.75.75 0 0 1-1.06-1.06l4.25-4.25Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <ul
                        class="flex flex-col gap-y-1"
                        x-show="!isCollapsed(@js($group['label']), @js($groupActive))"
                        @unless ($groupActive) style="display: none" @endunless
                    >
                        @foreach ($group['items'] as $item)
                            <li>
                                <a
                                    href="{{ $item['href'] }}"
                                    x-on:click="sidebarOpen = false"
                                    @class([
                                        'flex items-center gap-x-3 rounded-lg p-2 text-sm font-medium transition hover:bg-gray-100',
                                        'bg-gray-100 font-semibold text-gray-950' => $item['active'],
                                        'text-gray-700' => ! $item['active'],
                                    ])
                                    @if ($item['active']) aria-current="page" @endif
                                >
                                    <span class="relative flex size-6 shrink-0 items-center justify-center">
                                        @unless ($loop->first)
                                            <span class="absolute -top-1/2 bottom-1/2 w-px bg-gray-300"></span>
                                        @endunless
                                        @unless ($loop->last)
                                            <span class="absolute top-1/2 -bottom-1/2 w-px bg-gray-300"></span>
                                        @endunless
                                        <span @class([
                                            'relative h-1.5 w-1.5 rounded-full',
                                            'bg-gray-950' => $item['active'],
                                            'bg-gray-400' => ! $item['active'],
                                        ])></span>
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
        <p class="mt-auto px-2 pt-6 text-xs text-gray-400">Ouagadougou</p>
    </nav>
</aside>
