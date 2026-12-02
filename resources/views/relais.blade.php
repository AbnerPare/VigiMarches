<x-layouts.app title="{{ __('nav.relais') }}">
    <x-ui.page-header heading="{{ __('screens.regional_relay') }}">
        <x-slot:actions>
            <x-ui.icon-button type="submit" form="relais-form" tooltip="Enregistrer">
                <x-ui.icon name="check" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        La photo et les champs restent sur l’appareil sans réseau, puis partent dès que la connexion revient.
    </p>

    <div class="mt-6 max-w-xl" x-data="{ online: navigator.onLine }" x-on:online.window="online = true" x-on:offline.window="online = false">
        <p class="rounded border border-zinc-200 bg-white px-4 py-3 text-sm text-zinc-700" x-text="online ? 'Connexion disponible. L’avis part tout de suite.' : 'Hors ligne. La photo reste sur l’appareil jusqu’au retour du réseau.'"></p>
    </div>

    <form id="relais-form" class="mt-4 max-w-xl space-y-4">
        <label class="block text-sm font-medium">
            Photo de l’avis
            <input class="mt-1 block w-full" type="file" name="photo" accept="image/*" capture="environment" required>
        </label>
        <label class="block text-sm font-medium">
            Lieu
            <input class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" type="text" name="place">
        </label>
        <label class="block text-sm font-medium">
            Note
            <textarea class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="note" rows="3"></textarea>
        </label>
        <p id="relais-status" class="text-sm text-zinc-600"></p>
    </form>
    <a href="{{ url('/relais/suivi') }}" class="mt-6 inline-block text-sm font-medium text-[#143028] underline">Ouvrir la validation des relais</a>

    <script src="{{ asset('relais.js') }}"></script>
</x-layouts.app>
