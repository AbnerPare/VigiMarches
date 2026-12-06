@php
    $groups = [
        [
            'label' => __('nav.groups.pilotage'),
            'icon' => 'chart',
            'items' => [
                ['label' => __('nav.home'), 'href' => url('/'), 'active' => request()->is('/')],
                ['label' => __('nav.pilotage'), 'href' => url('/pilotage'), 'active' => request()->is('pilotage'), 'ability' => 'pilotage.lire'],
                ['label' => __('nav.intelligence'), 'href' => url('/intelligence'), 'active' => request()->is('intelligence'), 'ability' => 'intelligence.lire'],
            ],
        ],
        [
            'label' => __('nav.groups.veille'),
            'icon' => 'document',
            'items' => [
                ['label' => __('nav.avis'), 'href' => url('/avis'), 'active' => request()->is('avis*'), 'ability' => 'avis.lire'],
                ['label' => __('nav.qualification'), 'href' => url('/qualification'), 'active' => request()->is('qualification'), 'ability' => 'qualification.lire'],
                ['label' => __('nav.revue'), 'href' => url('/revue'), 'active' => request()->is('revue*'), 'ability' => 'revue.lire'],
                ['label' => __('nav.textes'), 'href' => url('/reglementation'), 'active' => request()->is('reglementation'), 'ability' => 'textes.lire'],
            ],
        ],
        [
            'label' => __('nav.groups.reponse'),
            'icon' => 'clipboard',
            'items' => [
                ['label' => __('nav.decision'), 'href' => url('/decision'), 'active' => request()->is('decision'), 'ability' => 'decision.lire'],
                ['label' => __('nav.coffre'), 'href' => url('/coffre'), 'active' => request()->is('coffre'), 'ability' => 'coffre.lire'],
                ['label' => __('nav.reponses'), 'href' => url('/reponses'), 'active' => request()->is('reponses'), 'ability' => 'reponses.lire'],
                ['label' => __('nav.travail'), 'href' => url('/travail'), 'active' => request()->is('travail'), 'ability' => 'travail.lire'],
            ],
        ],
        [
            'label' => __('nav.groups.suivi'),
            'icon' => 'library',
            'items' => [
                ['label' => __('nav.resultats'), 'href' => url('/resultats'), 'active' => request()->is('resultats'), 'ability' => 'resultats.lire'],
                ['label' => __('nav.execution'), 'href' => url('/execution'), 'active' => request()->is('execution'), 'ability' => 'execution.lire'],
                ['label' => __('nav.conformite'), 'href' => url('/conformite'), 'active' => request()->is('conformite'), 'ability' => 'conformite.lire'],
            ],
        ],
        [
            'label' => __('nav.groups.reseau'),
            'icon' => 'users',
            'items' => [
                ['label' => __('nav.abonnes'), 'href' => url('/abonnes'), 'active' => request()->is('abonnes'), 'ability' => 'abonnes.lire'],
                ['label' => __('nav.concurrents'), 'href' => url('/concurrents'), 'active' => request()->is('concurrents'), 'ability' => 'concurrents.lire'],
                ['label' => __('nav.opportunites'), 'href' => url('/opportunites'), 'active' => request()->is('opportunites*'), 'ability' => 'opportunites.lire'],
                ['label' => __('nav.acheteurs'), 'href' => url('/acheteurs'), 'active' => request()->is('acheteurs'), 'ability' => 'acheteurs.lire'],
                ['label' => __('nav.relais'), 'href' => url(auth()->user()?->can('relais.valider') ? '/relais/suivi' : '/relais'), 'active' => request()->is('relais*'), 'ability' => 'relais.lire'],
            ],
        ],
        [
            'label' => __('nav.groups.systeme'),
            'icon' => 'cog',
            'items' => [
                ['label' => __('nav.entreprises'), 'href' => url('/entreprises'), 'active' => request()->is('entreprises*'), 'ability' => 'entreprises.lire'],
                ['label' => __('nav.comptes'), 'href' => url('/comptes'), 'active' => request()->is('comptes'), 'ability' => 'comptes.lire'],
                ['label' => __('nav.parametres'), 'href' => url('/parametres'), 'active' => request()->is('parametres'), 'ability' => 'parametres.lire'],
                ['label' => __('nav.files'), 'href' => url('/horizon'), 'active' => request()->is('horizon*'), 'ability' => 'files'],
            ],
        ],
    ];

    $groups = collect($groups)
        ->map(function (array $group): array {
            $group['items'] = array_values(array_filter(
                $group['items'],
                fn (array $item): bool => ! isset($item['ability']) || (auth()->user()?->can($item['ability']) ?? false),
            ));

            return $group;
        })
        ->filter(fn (array $group): bool => $group['items'] !== [])
        ->values()
        ->all();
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
        aria-label="{{ __('ui.navigation') }}"
        x-data="{
            collapsed: {},
            init() {
                try {
                    this.collapsed = JSON.parse(localStorage.getItem('vigimarches-nav') || '{}')
                } catch (e) {
                    this.collapsed = {}
                }
                this.$nextTick(() => this.restoreScroll())
            },
            restoreScroll() {
                let saved = 0
                let anchor = null
                try {
                    saved = Number(sessionStorage.getItem('vigimarches-nav-scroll')) || 0
                    anchor = sessionStorage.getItem('vigimarches-nav-anchor')
                    sessionStorage.removeItem('vigimarches-nav-anchor')
                } catch (e) {}
                const current = this.$el.querySelector('[aria-current=page]')
                const box = this.$el.getBoundingClientRect()
                if (current && anchor !== null && Number.isFinite(Number(anchor))) {
                    this.$el.scrollTop += current.getBoundingClientRect().top - box.top - Number(anchor)
                } else if (saved > 0) {
                    this.$el.scrollTop = saved
                }
                if (! current) {
                    return
                }
                const link = current.getBoundingClientRect()
                if (link.top < box.top || link.bottom > box.bottom) {
                    current.scrollIntoView({ block: 'nearest' })
                }
            },
            rememberScroll() {
                try {
                    sessionStorage.setItem('vigimarches-nav-scroll', String(Math.round(this.$el.scrollTop)))
                } catch (e) {}
            },
            rememberLink(event) {
                const link = event.target.closest('a[href]')
                if (! link) {
                    return
                }
                try {
                    sessionStorage.setItem('vigimarches-nav-anchor', String(Math.round(link.getBoundingClientRect().top - this.$el.getBoundingClientRect().top)))
                } catch (e) {}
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
        x-on:scroll.debounce.100ms="rememberScroll()"
        x-on:click="rememberScroll(); rememberLink($event)"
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
        <p class="mt-auto px-2 pt-6 text-xs text-gray-400">{{ __('ui.city') }}</p>
    </nav>
</aside>
