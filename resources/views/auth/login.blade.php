<x-guest-layout :title="__('Connexion')">
    <div class="vm-auth-intro">
        <p class="vm-kicker">{{ __('Compte') }}</p>
        <h2>{{ __('Connexion') }}</h2>
        <p>{{ __('Entrez le compte qui vous a été ouvert.') }}</p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form id="login-form" method="POST" action="{{ route('login') }}" class="vm-form vm-auth-form">
        @csrf
        <label class="vm-field" for="email">
            <span>{{ __('Courriel') }}</span>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" />
        </label>
        <label class="vm-field" for="password">
            <span>{{ __('Mot de passe') }}</span>
            <input id="password" type="password" name="password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" />
        </label>
        <label class="vm-check" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember">
            <span>{{ __('Se souvenir de moi') }}</span>
        </label>
        <div class="vm-auth-actions">
            <a href="{{ route('password.request') }}">{{ __('Mot de passe oublié') }}</a>
            <button class="vm-solid" type="submit">{{ __('Entrer') }}</button>
        </div>
    </form>
</x-guest-layout>
