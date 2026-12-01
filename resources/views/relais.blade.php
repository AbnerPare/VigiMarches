<x-layouts.app title="Relais">
    <h1 class="text-3xl font-semibold tracking-tight">Relais régional</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        La photo et les champs restent sur l’appareil sans réseau, puis partent dès que la connexion revient.
    </p>

    <form id="relais-form" class="mt-8 max-w-xl space-y-4">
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
        <button class="rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Enregistrer</button>
        <p id="relais-status" class="text-sm text-zinc-600"></p>
    </form>
    <a href="{{ url('/relais/suivi') }}" class="mt-6 inline-block text-sm font-medium text-[#143028] underline">Ouvrir la validation des relais</a>

    <script src="{{ asset('relais.js') }}"></script>
</x-layouts.app>
