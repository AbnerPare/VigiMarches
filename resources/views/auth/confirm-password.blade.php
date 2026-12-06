<x-guest-layout :title="__('Confirmer le mot de passe')">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ __('Confirmer le mot de passe') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Cette étape protège une action sensible.') }}</p>
        </div>
        <x-ui.icon-button type="submit" form="confirm-form" :tooltip="__('Confirmer')">
            <x-ui.icon name="check" />
        </x-ui.icon-button>
    </div>
    <form id="confirm-form" method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="password" :value="__('Mot de passe')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
    </form>
</x-guest-layout>
