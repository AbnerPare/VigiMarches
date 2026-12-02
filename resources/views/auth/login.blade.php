<x-guest-layout title="Connexion">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Connexion</h1>
            <p class="mt-2 text-sm text-zinc-600">Entrez le compte qui vous a été ouvert.</p>
        </div>
        <x-ui.icon-button type="submit" form="login-form" tooltip="Entrer">
            <x-ui.icon name="arrow-right" />
        </x-ui.icon-button>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form id="login-form" method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Courriel" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="flex items-center gap-2 text-sm text-zinc-600">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-zinc-300">
            Se souvenir de moi
        </label>
        <a class="text-sm text-[#143028] underline" href="{{ route('password.request') }}">Mot de passe oublié</a>
    </form>
    <p class="mt-6 text-sm text-zinc-600">
        Pas encore de compte ?
        <a class="font-medium text-[#143028] underline" href="{{ route('register') }}">Créer un accès lecteur</a>
    </p>
</x-guest-layout>
