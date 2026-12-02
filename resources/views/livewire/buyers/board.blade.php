<div>
    <x-ui.page-header heading="{{ __('nav.acheteurs') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="{{ __('screens.sync_buyers') }}" wire:click="sync" wire:loading.attr="disabled" wire:target="sync">
                <x-ui.icon name="refresh" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Le nom vient de l’autorité écrite dans l’avis. Le téléphone n’est recopié que s’il est déjà présent. Les lieux de retrait et de dépôt vides sont complétés depuis l’avis.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Tous les acheteurs</option>
                <option value="relation">Avec une relation</option>
                <option value="sans">Sans relation</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($buyers as $buyer)
                <li class="relative rounded border border-zinc-200 bg-white px-4 py-3 pr-16" wire:key="buyer-{{ $buyer->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'relation' ? {{ $buyer->contacts_count > 0 ? 'true' : 'false' }} : {{ $buyer->contacts_count > 0 ? 'false' : 'true' }}))" x-data="{ open: false }">
                    <div class="absolute right-2 top-2 flex gap-1">
                        <span x-show="open" x-cloak class="inline-flex">
                            <x-ui.icon-button type="submit" form="buyer-touch-{{ $buyer->id }}" tooltip="{{ __('screens.note_relation') }}" wire:loading.attr="disabled" wire:target="storeTouch">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                        </span>
                        <x-ui.icon-button tooltip="{{ __('screens.note_a_relation') }}" x-on:click="open = ! open" x-bind:class="open ? 'bg-gray-100 text-gray-900' : ''">
                            <x-ui.icon name="pencil" />
                        </x-ui.icon-button>
                    </div>
                    <div class="font-medium">{{ $buyer->name }}</div>
                    <div class="mt-1 text-zinc-600">
                        Téléphone : {{ $buyer->phone ?: 'non écrit' }}.
                        Retrait : {{ $buyer->withdrawal_place ?: 'non écrit' }}.
                        Dépôt : {{ $buyer->submission_place ?: 'non écrit' }}.
                        {{ $buyer->contacts_count }} relation(s).
                    </div>
                    <form id="buyer-touch-{{ $buyer->id }}" class="mt-3 grid gap-2" wire:submit="storeTouch({{ $buyer->id }})" x-show="open" x-cloak>
                        <select class="js-select2 rounded border border-zinc-300 px-3 py-2" wire:model="touches.{{ $buyer->id }}.kind">
                            <option value="contact">Contact</option>
                            <option value="rendez_vous">Rendez-vous</option>
                            <option value="presentation">Présentation</option>
                            <option value="echange">Échange</option>
                        </select>
                        <textarea class="rounded border border-zinc-300 px-3 py-2" rows="2" required placeholder="Note" wire:model="touches.{{ $buyer->id }}.note"></textarea>
                        <input type="date" class="rounded border border-zinc-300 px-3 py-2" wire:model="touches.{{ $buyer->id }}.happened_on">
                        <input class="rounded border border-zinc-300 px-3 py-2" placeholder="Personne" wire:model="touches.{{ $buyer->id }}.owner_name">
                    </form>
                </li>
            @empty
                <li class="text-zinc-600">Aucun acheteur.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$buyers" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>
