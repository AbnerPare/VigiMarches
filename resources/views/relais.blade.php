<x-layouts.app title="{{ __('nav.relais') }}">
    <x-ui.page-header heading="{{ __('screens.regional_relay') }}">
        <x-slot:actions>
            <x-ui.icon-button type="submit" form="relais-form" tooltip="{{ __('Enregistrer') }}">
                <x-ui.icon name="check" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('La photo et les champs restent sur l’appareil sans réseau, puis partent dès que la connexion revient.') }}
    </p>

    <div class="mt-6 max-w-xl" x-data="{ online: navigator.onLine }" x-on:online.window="online = true" x-on:offline.window="online = false">
        <p class="rounded-lg px-4 py-3 text-sm ring-1" role="status" :class="online ? 'bg-green-50 text-green-800 ring-green-600/20 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-400/20' : 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20'" x-text="online ? @js(__('Connexion disponible. L’avis part tout de suite.')) : @js(__('Hors ligne. La photo reste sur l’appareil jusqu’au retour du réseau.'))"></p>
    </div>

    <form id="relais-form" class="mt-4 max-w-xl space-y-4">
        <div x-data="{ name: '', preview: null }" x-init="$el.closest('form').addEventListener('reset', () => { if (preview) URL.revokeObjectURL(preview); name = ''; preview = null })">
            <span class="block text-sm font-medium text-gray-700 dark:text-gray-300" id="relais-photo-label">{{ __('Photo de l’avis') }}</span>
            <label class="relative mt-1 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-gray-300 bg-white px-4 py-6 text-center transition hover:border-green-600 hover:bg-green-50 focus-within:border-green-600 focus-within:ring-2 focus-within:ring-green-600/30 dark:border-white/20 dark:bg-white/5 dark:hover:border-green-400 dark:hover:bg-green-500/10">
                <input
                    class="sr-only"
                    type="file"
                    name="photo"
                    accept="image/*"
                    capture="environment"
                    required
                    aria-labelledby="relais-photo-label"
                    x-on:change="const file = $event.target.files[0]; name = file ? file.name : ''; if (preview) URL.revokeObjectURL(preview); preview = file ? URL.createObjectURL(file) : null"
                >
                <template x-if="preview">
                    <img :src="preview" alt="{{ __('Aperçu de la photo de l’avis') }}" class="max-h-48 rounded-md object-contain ring-1 ring-gray-950/10 dark:ring-white/10">
                </template>
                <template x-if="! preview">
                    <span class="flex size-12 items-center justify-center rounded-full bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300">
                        <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                    </span>
                </template>
                <span class="text-sm font-semibold text-gray-900 dark:text-white" x-text="name ? @js(__('Changer de photo')) : @js(__('Prendre ou choisir une photo'))">{{ __('Prendre ou choisir une photo') }}</span>
                <span class="max-w-full truncate text-xs text-gray-500 dark:text-gray-400" x-text="name || @js(__('Toucher ici pour ouvrir l’appareil photo ou la galerie'))">{{ __('Toucher ici pour ouvrir l’appareil photo ou la galerie') }}</span>
            </label>
        </div>
        <x-ui.field :label="__('Lieu')">
            <x-ui.input type="text" name="place" placeholder="{{ __('Ex. Mairie de Koudougou') }}" />
        </x-ui.field>
        <x-ui.field :label="__('Note')">
            <x-ui.textarea name="note" rows="3" placeholder="{{ __('Objet, date limite ou tout détail utile') }}"></x-ui.textarea>
        </x-ui.field>
        <p id="relais-status" class="text-sm text-gray-600 dark:text-gray-400" role="status" aria-live="polite"></p>
    </form>
    @can('relais.valider')
        <a href="{{ url('/relais/suivi') }}" wire:navigate class="mt-6 inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-gray-950/10 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-white/10 dark:text-white dark:ring-white/20 dark:hover:bg-white/15">
            <x-ui.icon name="shield" class="size-4" />
            {{ __('Ouvrir la validation des relais') }}
            <x-ui.icon name="arrow-right" class="size-4" />
        </a>
    @endcan

    <script src="{{ asset('relais.js') }}"></script>
</x-layouts.app>
