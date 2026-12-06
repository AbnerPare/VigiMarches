<x-guest-layout :title="__('Double authentification')">
    <div x-data="{ recovery: {{ $errors->has('code') && strlen((string) old('code')) > 8 ? 'true' : 'false' }} }">
        <div>
            <h1 class="text-xl font-semibold">{{ __('Double authentification') }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-gray-400" x-show="! recovery">{{ __('Entrez le code à 6 chiffres affiché par votre application d’authentification.') }}</p>
            <p class="mt-2 text-sm text-zinc-600 dark:text-gray-400" x-show="recovery" x-cloak>{{ __('Entrez l’un de vos codes de récupération. Chaque code ne sert qu’une fois.') }}</p>
        </div>

        <x-auth-session-status class="mt-4" :status="session('status')" />

        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <x-input-label for="code" x-text="recovery ? {{ \Illuminate\Support\Js::from(__('Code de récupération')) }} : {{ \Illuminate\Support\Js::from(__('Code')) }}" :value="__('Code')" />
                <x-text-input
                    id="code"
                    class="mt-1 block w-full text-center font-mono text-lg tracking-[0.3em]"
                    type="text"
                    name="code"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    x-bind:inputmode="recovery ? 'text' : 'numeric'"
                    x-bind:maxlength="recovery ? 11 : 6"
                    x-bind:placeholder="recovery ? 'xxxxx-xxxxx' : '000000'"
                    placeholder="000000"
                />
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
            <label for="trust" class="flex items-center gap-2 text-sm text-zinc-600 dark:text-gray-300">
                <input id="trust" type="checkbox" name="trust" value="1" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900 dark:border-white/20 dark:bg-gray-950">
                {{ __('Faire confiance à cet appareil pendant :days jours', ['days' => $trustDays]) }}
            </label>
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
                {{ __('Vérifier') }}
                <x-ui.icon name="arrow-right" class="size-4" />
            </button>
        </form>

        <div class="mt-6 space-y-3 border-t border-zinc-200 pt-4 text-sm dark:border-white/10">
            @if ($canSms)
                <form method="POST" action="{{ route('two-factor.sms') }}">
                    @csrf
                    <button type="submit" class="font-medium text-gray-900 underline hover:no-underline dark:text-white">
                        {{ __('Recevoir un code par SMS au :phone', ['phone' => $maskedPhone]) }}
                    </button>
                </form>
            @endif
            <button type="button" class="font-medium text-gray-900 underline hover:no-underline dark:text-white" x-on:click="recovery = ! recovery; $nextTick(() => document.getElementById('code').focus())">
                <span x-show="! recovery">{{ __('Utiliser un code de récupération') }}</span>
                <span x-show="recovery" x-cloak>{{ __('Utiliser le code de l’application') }}</span>
            </button>
            <p class="text-zinc-500 dark:text-gray-400">{{ __('Téléphone perdu et plus de code ? Demandez à un administrateur de réinitialiser votre double authentification.') }}</p>
        </div>
    </div>
</x-guest-layout>
