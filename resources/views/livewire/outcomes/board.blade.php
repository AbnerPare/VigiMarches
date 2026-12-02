<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('nav.resultats') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="{{ __('screens.save_an_outcome') }}" x-on:click="formOpen = true">
                <x-ui.icon name="plus" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Le résultat, le rang, le motif et l’attributaire sont ceux que vous recopiez. Le délai de recours n’est calculé que si le texte écrit « délai de N jours ».</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-form :title="__('screens.save_an_outcome')">
        <form id="outcome-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Avis
                <select class="js-select2 mt-1 block w-full" wire:model="noticeId">
                    <option value="">Aucun</option>
                    @foreach ($notices as $notice)
                        <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Autorité <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="authority"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Objet <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="object" required></label>
            @error('object') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Résultat
                <select class="js-select2 mt-1 block w-full" wire:model="result">
                    <option value="">{{ __('ui.not_written') }}</option>
                    <option value="attribue">Attribué</option>
                    <option value="rejete">Rejeté</option>
                    <option value="infructueux">Infructueux</option>
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Rang <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="1" wire:model="rank"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Motif <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="motive"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Date de publication <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="date" wire:model="publishedOn"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Attributaire écrit <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="winnerName"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Texte source <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="3" wire:model="sourceText"></textarea></label>
        </form>
    </x-alpine-form>
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Tous les résultats</option>
                <option value="recours">Avec délai de recours</option>
                <option value="sans">Sans délai de recours</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($outcomes as $outcome)
                <li class="rounded border border-zinc-200 bg-white px-4 py-3" wire:key="outcome-{{ $outcome->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'recours' ? {{ $outcome->appeal_on ? 'true' : 'false' }} : {{ $outcome->appeal_on ? 'false' : 'true' }}))">
                    <div class="font-medium">{{ $outcome->object }}</div>
                    <div class="mt-1 text-zinc-600">
                        {{ $outcome->result ?: 'Résultat non écrit' }}
                        — recours {{ $outcome->appeal_on ? $outcome->appeal_on->format('d/m/Y') : 'délai non écrit' }}
                    </div>
                </li>
            @empty
                <li class="text-zinc-600">Aucun résultat.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$outcomes" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>
