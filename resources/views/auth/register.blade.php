<x-guest-layout :title="__('Inscription')">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ __('Créer un compte') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Le compte est lecteur. Un administrateur peut ensuite changer le rôle.') }}</p>
        </div>
        <x-ui.icon-button type="submit" form="register-form" :tooltip="__('Créer le compte')">
            <x-ui.icon name="check" />
        </x-ui.icon-button>
    </div>

    <form id="register-form" method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="name" :value="__('Nom')" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" :value="__('Courriel')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="__('Mot de passe')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirmation')" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <a class="text-sm text-[#143028] underline" href="{{ route('login') }}">{{ __('Déjà inscrit') }}</a>
    </form>
</x-guest-layout>
