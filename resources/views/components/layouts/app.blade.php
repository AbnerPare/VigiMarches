@props(['title' => null])
@php
    $navigation = [
        ['label' => 'Accueil', 'href' => url('/'), 'active' => request()->is('/')],
        ['label' => 'Avis', 'href' => url('/avis'), 'active' => request()->is('avis*')],
        ['label' => 'Qualification', 'href' => url('/qualification'), 'active' => request()->is('qualification')],
        ['label' => 'Revue', 'href' => url('/revue'), 'active' => request()->is('revue*')],
        ['label' => 'Intelligence', 'href' => url('/intelligence'), 'active' => request()->is('intelligence')],
        ['label' => 'Décision', 'href' => url('/decision'), 'active' => request()->is('decision')],
        ['label' => 'Coffre', 'href' => url('/coffre'), 'active' => request()->is('coffre')],
        ['label' => 'Réponses', 'href' => url('/reponses'), 'active' => request()->is('reponses')],
        ['label' => 'Travail', 'href' => url('/travail'), 'active' => request()->is('travail')],
        ['label' => 'Textes', 'href' => url('/reglementation'), 'active' => request()->is('reglementation')],
        ['label' => 'Résultats', 'href' => url('/resultats'), 'active' => request()->is('resultats')],
        ['label' => 'Exécution', 'href' => url('/execution'), 'active' => request()->is('execution')],
        ['label' => 'Pilotage', 'href' => url('/pilotage'), 'active' => request()->is('pilotage')],
        ['label' => 'Abonnés', 'href' => url('/abonnes'), 'active' => request()->is('abonnes')],
        ['label' => 'Concurrents', 'href' => url('/concurrents'), 'active' => request()->is('concurrents')],
        ['label' => 'Acheteurs', 'href' => url('/acheteurs'), 'active' => request()->is('acheteurs')],
        ['label' => 'Conformité', 'href' => url('/conformite'), 'active' => request()->is('conformite')],
        ['label' => 'Relais', 'href' => url('/relais'), 'active' => request()->is('relais*')],
        ['label' => 'Files', 'href' => url('/horizon'), 'active' => false],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="sw" content="{{ asset('sw.js') }}">
        <meta name="theme-color" content="#143028">
        <title>{{ $title ?? config('app.name') }}</title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-zinc-100 text-zinc-900 antialiased">
        <div class="flex min-h-screen">
            <aside class="sticky top-0 flex h-screen w-20 shrink-0 flex-col bg-[#143028] text-zinc-100 sm:w-64">
                <a href="{{ url('/') }}" class="flex items-center gap-3 px-4 py-5 sm:px-5">
                    <img src="{{ asset('icons/icon.svg') }}" alt="" class="h-9 w-9 rounded-lg">
                    <span class="hidden text-base font-semibold tracking-tight sm:block">VigiMarchés</span>
                </a>
                <nav class="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto px-2 sm:px-3" aria-label="Menu principal">
                    @foreach ($navigation as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @class([
                                'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium',
                                'bg-white/10 text-white' => $item['active'],
                                'text-zinc-300 hover:bg-white/10 hover:text-white' => ! $item['active'],
                            ])
                            @if ($item['active']) aria-current="page" @endif
                        >
                            <span class="mx-auto sm:mx-0" aria-hidden="true">
                                @switch($item['label'])
                                    @case('Accueil')
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.7 2.3a1 1 0 0 0-1.4 0l-7 7A1 1 0 0 0 3 11h1v6a1 1 0 0 0 1 1h3.5a.5.5 0 0 0 .5-.5V13h2v4.5a.5.5 0 0 0 .5.5H15a1 1 0 0 0 1-1v-6h1a1 1 0 0 0 .7-1.7l-7-7Z"/></svg>
                                        @break
                                    @case('Avis')
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M4 3.5A1.5 1.5 0 0 1 5.5 2h6.1a1.5 1.5 0 0 1 1.1.4l3 3a1.5 1.5 0 0 1 .4 1.1V16.5A1.5 1.5 0 0 1 14.5 18h-9A1.5 1.5 0 0 1 4 16.5v-13ZM11 3.6V6.5A.5.5 0 0 0 11.5 7H14.4L11 3.6ZM6.5 10a.5.5 0 0 0 0 1h7a.5.5 0 0 0 0-1h-7Zm0 3a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5Z"/></svg>
                                        @break
                                    @case('Qualification')
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2.5 12.2 7l5 .7-3.6 3.5.9 5L10 13.8 5.5 16.2l.9-5L2.8 7.7 7.8 7 10 2.5Z"/></svg>
                                        @break
                                    @case('Revue')
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M4 3.5A1.5 1.5 0 0 1 5.5 2h9A1.5 1.5 0 0 1 16 3.5v13a.5.5 0 0 1-.8.4L10 13.2 4.8 16.9a.5.5 0 0 1-.8-.4v-13Z"/></svg>
                                        @break
                                    @case('Relais')
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h7A2.5 2.5 0 0 1 16 5.5v6A2.5 2.5 0 0 1 13.5 14H8.2L4.6 16.7A.5.5 0 0 1 4 16.3V5.5Z"/></svg>
                                        @break
                                    @default
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M3 5.5A1.5 1.5 0 0 1 4.5 4h11A1.5 1.5 0 0 1 17 5.5v2A1.5 1.5 0 0 1 15.5 9h-11A1.5 1.5 0 0 1 3 7.5v-2Zm0 7A1.5 1.5 0 0 1 4.5 11h11a1.5 1.5 0 0 1 1.5 1.5v2a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 3 14.5v-2Z"/></svg>
                                @endswitch
                            </span>
                            <span class="hidden sm:inline">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
                <p class="hidden px-5 py-4 text-xs text-zinc-400 sm:block">Ouagadougou</p>
            </aside>
            <div class="min-w-0 flex-1">
                <main class="mx-auto max-w-6xl px-4 py-6 sm:px-8 sm:py-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
        @livewireScripts
    </body>
</html>
