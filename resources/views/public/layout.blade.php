<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? config('app.name') }}</title>
        <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="site-public" id="site-public">
            <header class="vm-bar">
                <div class="vm-wrap vm-bar-inner">
                    <a class="vm-brand" href="{{ route('home') }}">
                        <img src="{{ asset('icons/icon.svg') }}" alt="">
                        VigiMarchés
                    </a>
                    <button
                        class="vm-menu"
                        type="button"
                        aria-expanded="false"
                        aria-controls="site-nav"
                        data-open-label="{{ __('Menu') }}"
                        data-close-label="{{ __('Fermer') }}"
                    >{{ __('Menu') }}</button>
                    <nav id="site-nav" class="vm-nav" aria-label="{{ __('ui.navigation') }}" @if (request()->routeIs('home')) data-home @endif>
                        <a href="{{ route('home') }}" data-section="accueil" @if (request()->routeIs('home')) aria-current="location" @endif>{{ __('nav.home') }}</a>
                        <a href="{{ route('home') }}#produit" data-section="produit">{{ __('Produit') }}</a>
                        <a href="{{ route('home') }}#sources" data-section="sources">{{ __('Sources') }}</a>
                        <a href="{{ route('home') }}#contact" data-section="contact">{{ __('Contact') }}</a>
                    </nav>
                    <div class="vm-actions">
                        <form class="vm-lang" method="POST" action="{{ route('locale.switch', app()->getLocale()) }}">
                            @csrf
                            <label class="vm-sr" for="locale">{{ __('ui.change_language') }}</label>
                            <select id="locale" class="vm-lang-select">
                                @foreach (\App\Http\Middleware\SetLocale::available() as $code => $label)
                                    <option value="{{ route('locale.switch', $code) }}" @selected(app()->getLocale() === $code) lang="{{ $code }}">{{ strtoupper($code) }}</option>
                                @endforeach
                            </select>
                        </form>
                        <a class="vm-solid" href="{{ route('login') }}">{{ __('Connexion') }}</a>
                    </div>
                </div>
            </header>

            <main>
                @yield('content')
            </main>

            <footer class="vm-foot">
                <div class="vm-wrap">
                    <div class="vm-foot-top">
                        <div class="vm-foot-brand">
                            <a class="vm-foot-logo" href="{{ route('home') }}">
                                <img src="{{ asset('icons/icon.svg') }}" alt="">
                                <span>VigiMarchés</span>
                            </a>
                            <p>{{ __('Veille, réponse et suivi des marchés publics.') }}</p>
                            <a class="vm-foot-cta" href="{{ route('login') }}">{{ __('Connexion') }}</a>
                        </div>
                        <nav class="vm-foot-nav" aria-label="{{ __('ui.navigation') }}">
                            <div>
                                <h2>{{ __('Produit') }}</h2>
                                <ul>
                                    <li><a href="{{ route('home') }}">{{ __('nav.home') }}</a></li>
                                    <li><a href="{{ route('home') }}#produit">{{ __('Produit') }}</a></li>
                                    <li><a href="{{ route('home') }}#sources">{{ __('Sources') }}</a></li>
                                    <li><a href="{{ route('home') }}#contact">{{ __('Contact') }}</a></li>
                                </ul>
                            </div>
                            <div>
                                <h2>{{ __('Obligations') }}</h2>
                                <ul>
                                    <li><a href="{{ route('public.legal') }}">{{ __('Mentions légales') }}</a></li>
                                    <li><a href="{{ route('public.privacy') }}">{{ __('Confidentialité') }}</a></li>
                                    <li><a href="{{ route('public.terms') }}">{{ __('Conditions d’utilisation') }}</a></li>
                                    <li><a href="{{ route('public.accessibility') }}">{{ __('Accessibilité') }}</a></li>
                                    <li><a href="{{ route('public.cookies') }}">{{ __('Cookies') }}</a></li>
                                </ul>
                            </div>
                        </nav>
                    </div>
                    <div class="vm-legal">
                        <p>© {{ now()->year }} VigiMarchés</p>
                        <p>{{ __('L’édition du ministère fait foi.') }}</p>
                    </div>
                </div>
            </footer>
        </div>
        <script src="{{ asset('js/site-public.js') }}?v=1" defer></script>
    </body>
</html>
