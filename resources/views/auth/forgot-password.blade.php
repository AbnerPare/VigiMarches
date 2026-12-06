<x-guest-layout :title="__('Mot de passe oublié')">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ __('Mot de passe oublié') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Indiquez le courriel du compte. Un lien de réinitialisation vous sera envoyé.') }}</p>
        </div>
        <x-ui.icon-button type="submit" form="forgot-form" :tooltip="__('Envoyer le lien')">
            <x-ui.icon name="send" />
        </x-ui.icon-button>
    </div>
    <x-auth-session-status class="mt-4" :status="session('status')" />
    <form id="forgot-form" method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Courriel')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
    </form>
</x-guest-layout>
