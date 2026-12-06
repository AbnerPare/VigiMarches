@php
    $card = 'rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
    $primary = 'inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200';
    $secondary = 'inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-gray-950/10 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-white/10 dark:text-white dark:ring-white/20 dark:hover:bg-white/15';
    $danger = 'inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600';
@endphp

<x-layouts.app :title="__('Sécurité')">
    <x-ui.page-header :heading="__('Sécurité du compte')" />
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('La double authentification demande, après le mot de passe, un code à 6 chiffres affiché par une application sur votre téléphone.') }}
        {{ __('Un mot de passe volé ne suffit plus pour entrer.') }}
    </p>

    @if (session('status'))
        <p class="mt-4 max-w-2xl rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-600/20 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-400/20" role="status">{{ session('status') }}</p>
    @endif

    <div class="mt-6 max-w-2xl space-y-6">
        {{-- Authenticator app --}}
        <section class="{{ $card }}" aria-labelledby="app-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="app-heading" class="text-lg font-semibold text-gray-950 dark:text-white">{{ __('Application d’authentification') }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Google Authenticator, Microsoft Authenticator ou toute application compatible. Elle fonctionne sans réseau.') }}</p>
                </div>
                @if ($user->hasTwoFactor())
                    <x-ui.badge tone="success">{{ __('Activée') }}</x-ui.badge>
                @else
                    <x-ui.badge>{{ __('Désactivée') }}</x-ui.badge>
                @endif
            </div>

            @if ($user->hasTwoFactor())
                <p class="mt-4 text-sm text-gray-700 dark:text-gray-300">
                    {{ __('Activée le :date.', ['date' => $user->two_factor_confirmed_at->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) }}
                    {{ __('Codes de récupération restants :') }} <strong>{{ $remainingCodes }}</strong>.
                </p>
            @elseif ($pendingSecret)
                <ol class="mt-4 list-decimal space-y-4 pl-5 text-sm text-gray-700 dark:text-gray-300">
                    <li>
                        {{ __('Ouvrez l’application sur votre téléphone et scannez ce code QR.') }}
                        <div class="mt-3 inline-block rounded-lg bg-white p-2 ring-1 ring-gray-950/10">{!! $qrSvg !!}</div>
                        <p class="mt-2">
                            {{ __('Impossible de scanner ? Saisissez cette clé dans l’application :') }}
                            <code class="mt-1 block select-all break-all rounded bg-gray-100 px-2 py-1 font-mono text-sm tracking-wider text-gray-950 dark:bg-white/10 dark:text-white">{{ trim(chunk_split($pendingSecret, 4, ' ')) }}</code>
                        </p>
                        <p class="mt-2 sm:hidden"><a class="font-medium underline" href="{{ $otpauthUri }}">{{ __('Ouvrir directement dans l’application') }}</a></p>
                    </li>
                    <li>
                        {{ __('Entrez le code à 6 chiffres qu’elle affiche.') }}
                        <form method="POST" action="{{ route('security.confirm') }}" class="mt-2 flex flex-wrap items-start gap-2">
                            @csrf
                            <div>
                                <label for="code" class="sr-only">{{ __('Code à 6 chiffres') }}</label>
                                <x-text-input id="code" name="code" class="block w-40 text-center font-mono text-lg tracking-[0.3em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus />
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            </div>
                            <button type="submit" class="{{ $primary }}"><x-ui.icon name="check" class="size-4" /> {{ __('Activer') }}</button>
                        </form>
                    </li>
                </ol>
            @else
                <form method="POST" action="{{ route('security.begin') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="{{ $primary }}"><x-ui.icon name="shield" class="size-4" /> {{ __('Configurer l’application') }}</button>
                </form>
            @endif
        </section>

        {{-- Recovery codes, shown once --}}
        @if ($recoveryCodes)
            <section class="rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:ring-amber-400/20" aria-labelledby="codes-heading" x-data>
                <h2 id="codes-heading" class="text-lg font-semibold text-amber-900 dark:text-amber-200">{{ __('Vos codes de récupération') }}</h2>
                <p class="mt-1 text-sm text-amber-900 dark:text-amber-200">
                    {{ __('Ils ne s’affichent qu’une fois. Imprimez-les ou rangez-les en lieu sûr : chacun permet d’entrer une fois si le téléphone est perdu.') }}
                </p>
                <ul class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm" x-ref="codes">
                    @foreach ($recoveryCodes as $code)
                        <li class="rounded bg-white px-3 py-1.5 text-center text-gray-950 ring-1 ring-amber-600/20 dark:bg-gray-950 dark:text-white">{{ $code }}</li>
                    @endforeach
                </ul>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="{{ $secondary }}" x-on:click="navigator.clipboard.writeText($refs.codes.innerText); $el.innerText = {{ \Illuminate\Support\Js::from(__('Copiés')) }}">{{ __('Copier') }}</button>
                    <button type="button" class="{{ $secondary }}" x-on:click="window.print()">{{ __('Imprimer') }}</button>
                </div>
            </section>
        @endif

        {{-- SMS fallback --}}
        <section class="{{ $card }}" aria-labelledby="sms-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="sms-heading" class="text-lg font-semibold text-gray-950 dark:text-white">{{ __('Secours par SMS') }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Si l’application n’est pas sous la main, un code peut être envoyé par SMS au numéro confirmé.') }}</p>
                </div>
                @if ($user->canReceiveSmsCodes())
                    <x-ui.badge tone="success">{{ $maskedPhone }}</x-ui.badge>
                @endif
            </div>

            @if (! $smsReady)
                <p class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ __('L’envoi de SMS n’est pas encore configuré sur le serveur. Utilisez l’application et les codes de récupération.') }}</p>
            @elseif ($user->canReceiveSmsCodes())
                <form method="POST" action="{{ route('security.phone.remove') }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="{{ $secondary }}">{{ __('Retirer ce numéro') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('security.phone') }}" class="mt-4 flex flex-wrap items-start gap-2">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="phone" class="sr-only">{{ __('Numéro de téléphone') }}</label>
                        <x-text-input id="phone" name="phone" type="tel" class="block w-full" :value="old('phone')" placeholder="+226 70 00 00 00" autocomplete="tel" required />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>
                    <button type="submit" class="{{ $secondary }}"><x-ui.icon name="send" class="size-4" /> {{ __('Envoyer un code') }}</button>
                </form>
                @if (session('phone_pending') || $errors->has('phone_code'))
                    <form method="POST" action="{{ route('security.phone.confirm') }}" class="mt-3 flex flex-wrap items-start gap-2">
                        @csrf
                        <div>
                            <label for="phone_code" class="sr-only">{{ __('Code reçu par SMS') }}</label>
                            <x-text-input id="phone_code" name="phone_code" class="block w-40 text-center font-mono text-lg tracking-[0.3em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus />
                            <x-input-error :messages="$errors->get('phone_code')" class="mt-2" />
                        </div>
                        <button type="submit" class="{{ $primary }}"><x-ui.icon name="check" class="size-4" /> {{ __('Confirmer le numéro') }}</button>
                    </form>
                @endif
            @endif
        </section>

        @if ($user->hasTwoFactor())
            {{-- Sensitive actions: the password is asked again --}}
            <section class="{{ $card }}" aria-labelledby="manage-heading">
                <h2 id="manage-heading" class="text-lg font-semibold text-gray-950 dark:text-white">{{ __('Gérer') }}</h2>
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    <form method="POST" action="{{ route('security.codes') }}" class="space-y-2">
                        @csrf
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Remplacer les codes de récupération par de nouveaux.') }}</p>
                        <label for="codes_password" class="sr-only">{{ __('Mot de passe') }}</label>
                        <x-text-input id="codes_password" name="password" type="password" class="block w-full" :placeholder="__('Mot de passe')" autocomplete="current-password" required />
                        <x-input-error :messages="$errors->codes->get('password')" />
                        <button type="submit" class="{{ $secondary }}"><x-ui.icon name="refresh" class="size-4" /> {{ __('Nouveaux codes') }}</button>
                    </form>
                    <form method="POST" action="{{ route('security.disable') }}" class="space-y-2">
                        @csrf
                        @method('DELETE')
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Désactiver la double authentification, par exemple pour la reconfigurer sur un nouveau téléphone.') }}
                        </p>
                        <label for="disable_password" class="sr-only">{{ __('Mot de passe') }}</label>
                        <x-text-input id="disable_password" name="password" type="password" class="block w-full" :placeholder="__('Mot de passe')" autocomplete="current-password" required />
                        <x-input-error :messages="$errors->disable->get('password')" />
                        <button type="submit" class="{{ $danger }}">{{ __('Désactiver') }}</button>
                    </form>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
