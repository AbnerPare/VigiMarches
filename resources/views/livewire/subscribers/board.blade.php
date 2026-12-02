<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('nav.abonnes') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="{{ __('screens.save_a_subscriber') }}" x-on:click="formOpen = true">
                <x-ui.icon name="plus" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        Un abonné reste en attente tant qu’il n’est pas validé. L’alerte ne contient que l’objet et la date limite.
        Le paiement mobile n’est pas configuré. Aucun envoi ne part sans une seconde validation, et aucun canal d’envoi n’est branché.
    </p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-form :title="__('screens.save_a_subscriber')">
        <form id="subscriber-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nom <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="name" required></label>
            @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Courriel <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="email" wire:model="email" required></label>
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Téléphone <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="phone"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Domaines, un par ligne <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="domains"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Régions, une par ligne <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="regions"></textarea></label>
            <p class="text-sm text-gray-500" data-drawer-search-ignore>Paiement mobile non configuré.</p>
        </form>
    </x-alpine-form>
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">{{ __('ui.all_statuses') }}</option>
                <option value="attente">En attente</option>
                <option value="valide">Validé</option>
            </select>
        </x-slot:filter>
        <div class="space-y-4">
        @foreach ($subscribers as $subscriber)
            <article class="relative rounded border border-zinc-200 bg-white px-4 py-3 pr-16 text-sm" wire:key="subscriber-{{ $subscriber->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || state === '{{ $subscriber->status === 'valide' ? 'valide' : 'attente' }}')">
                <div class="absolute right-2 top-2 flex gap-1">
                    @if ($subscriber->status !== 'valide')
                        <x-ui.icon-button tooltip="{{ __('screens.validate_subscriber') }}" wire:click="validateSubscriber({{ $subscriber->id }})" wire:loading.attr="disabled">
                            <x-ui.icon name="check" />
                        </x-ui.icon-button>
                    @else
                        <x-ui.icon-button type="submit" form="alert-{{ $subscriber->id }}" tooltip="{{ __('screens.prepare_alert') }}" wire:loading.attr="disabled" wire:target="prepareAlert">
                            <x-ui.icon name="bell" />
                        </x-ui.icon-button>
                    @endif
                </div>
                <div class="font-medium">{{ $subscriber->name }} — {{ $subscriber->status === 'valide' ? 'Validé' : 'En attente' }}</div>
                @if ($subscriber->status === 'valide')
                    <form id="alert-{{ $subscriber->id }}" class="mt-3 grid gap-2" wire:submit="prepareAlert({{ $subscriber->id }})">
                        <select class="js-select2 rounded border border-zinc-300 px-3 py-2" wire:model="chosen.{{ $subscriber->id }}">
                            <option value="">Choisir un avis</option>
                            @foreach ($notices as $notice)
                                <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                @foreach ($subscriber->alerts as $alert)
                    <div class="relative mt-3 pr-12 text-zinc-600">
                        @if ($alert->status === 'en_attente')
                            <div class="absolute right-0 top-0">
                                <x-ui.icon-button tooltip="{{ __('screens.validate_alert') }}" wire:click="releaseAlert({{ $alert->id }})" wire:loading.attr="disabled">
                                    <x-ui.icon name="check" />
                                </x-ui.icon-button>
                            </div>
                        @endif
                        {{ $alert->body }} — {{ $alert->status === 'validee_non_envoyee' ? 'Validée, non envoyée' : 'En attente' }}
                    </div>
                @endforeach
            </article>
        @endforeach
        <x-ui.pagination :paginator="$subscribers" class="border-t-0 px-0" />
        </div>
    </x-alpine-filter>
</div>
