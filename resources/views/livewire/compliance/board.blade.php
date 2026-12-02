<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('screens.compliance') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="{{ __('screens.prepare_an_internal') }}" x-on:click="formOpen = true">
                <x-ui.icon name="plus" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Le projet reprend les faits saisis. Il reste interne et rappelle qu’un conseil juridique doit le relire avant tout dépôt. Le logiciel ne dépose rien.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-form :title="__('screens.prepare_an_internal')">
        <form id="compliance-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Résultat concerné
                <select class="js-select2 mt-1 block w-full" wire:model="outcomeId">
                    <option value="">Aucun</option>
                    @foreach ($outcomes as $outcome)
                        <option value="{{ $outcome->id }}">{{ $outcome->object }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Titre <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="title" required></label>
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Article ou texte <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="article"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Preuve <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="3" wire:model="proof"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Source <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="source"></label>
        </form>
    </x-alpine-form>
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Tous les projets</option>
                <option value="preuve">Avec une preuve</option>
                <option value="sans">Sans preuve</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($appeals as $appeal)
                <li class="relative rounded border border-zinc-200 bg-white px-4 py-3 pr-16" wire:key="appeal-{{ $appeal->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'preuve' ? {{ filled($appeal->proof) ? 'true' : 'false' }} : {{ filled($appeal->proof) ? 'false' : 'true' }}))">
                    <div class="absolute right-2 top-2">
                        <x-ui.icon-button tooltip="{{ __('ui.download') }}" href="{{ url('/conformite/'.$appeal->id.'/document') }}">
                            <x-ui.icon name="download" />
                        </x-ui.icon-button>
                    </div>
                    <div class="font-medium">{{ $appeal->title }} — interne</div>
                </li>
            @empty
                <li class="text-zinc-600">Aucun projet.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$appeals" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>
