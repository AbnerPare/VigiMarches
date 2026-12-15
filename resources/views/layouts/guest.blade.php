<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#143028">
        <title>{{ $title ?? config('app.name') }}</title>
        <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="site-public site-auth" id="site-auth">
            <div class="vm-auth">
                <aside class="vm-auth-brand" aria-hidden="false">
                    <a class="vm-foot-logo" href="{{ route('home') }}">
                        <img src="{{ asset('icons/icon.svg') }}" alt="">
                        <span>VigiMarchés</span>
                    </a>
                    <div class="vm-auth-brand-copy">
                        <p class="vm-eyebrow">{{ __('Veille des marchés publics') }}</p>
                        <h1>{{ __('La veille des marchés publics, lue sur les sources officielles.') }}</h1>
                        <p>{{ __('Les avis du jour sont préparés pour la revue, puis suivis jusqu’au résultat.') }}</p>
                    </div>
                    <a class="vm-ghost" href="{{ route('home') }}">{{ __('Retour à l’accueil') }}</a>
                </aside>

                <main class="vm-auth-panel">
                    <header class="vm-auth-top">
                        <a class="vm-auth-mobile-brand" href="{{ route('home') }}">
                            <img src="{{ asset('icons/icon.svg') }}" alt="">
                            <span>VigiMarchés</span>
                        </a>
                        <form class="vm-lang" method="POST" action="{{ route('locale.switch', app()->getLocale()) }}">
                            @csrf
                            <label class="vm-sr" for="locale">{{ __('ui.change_language') }}</label>
                            <select id="locale" class="vm-lang-select">
                                @foreach (\App\Http\Middleware\SetLocale::available() as $code => $label)
                                    <option value="{{ route('locale.switch', $code) }}" @selected(app()->getLocale() === $code) lang="{{ $code }}">{{ strtoupper($code) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </header>

                    <div class="vm-auth-card vm-reveal is-in">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
        <script>
            (function () {
                var locale = document.getElementById('locale');
                if (!locale || !locale.form) {
                    return;
                }
                locale.addEventListener('change', function () {
                    locale.form.action = locale.value;
                    locale.form.submit();
                });
            })();
        </script>
    </body>
</html>
