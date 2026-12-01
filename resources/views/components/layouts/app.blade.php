@props(['title' => null])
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
        <style>[x-cloak]{display:none !important}</style>
        <script>
            document.documentElement.classList.toggle('dark', localStorage.getItem('vigimarches-theme') === 'dark');
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-950 antialiased">
        <div
            class="min-h-screen lg:grid lg:grid-cols-[20rem_minmax(0,1fr)]"
            x-data="{
                sidebarOpen: false,
                dark: document.documentElement.classList.contains('dark'),
                toggleTheme() {
                    this.dark = ! this.dark
                    document.documentElement.classList.toggle('dark', this.dark)
                    localStorage.setItem('vigimarches-theme', this.dark ? 'dark' : 'light')
                },
            }"
        >
            <div
                x-show="sidebarOpen"
                x-cloak
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-gray-950/50 lg:hidden"
            ></div>
            <x-sidebar />

            <div class="min-w-0">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-x-3 bg-white px-4 shadow-sm ring-1 ring-gray-950/5">
                    <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-50 hover:text-gray-700 lg:hidden" x-on:click="sidebarOpen = true" aria-label="Ouvrir le menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                    </button>
                    <span class="truncate text-base font-semibold lg:hidden">VigiMarchés</span>
                    <div class="ml-auto flex items-center gap-2">
                        <button type="button" class="app-icon-button flex size-9 items-center justify-center rounded-lg" x-on:click="toggleTheme()" aria-label="Changer le thème">
                            <svg x-show="!dark" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10 2a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 2Zm0 13a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 15Zm8-5a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1 0-1.5h1.5A.75.75 0 0 1 18 10ZM5.25 10a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1 0-1.5h1.5A.75.75 0 0 1 5.25 10Zm9.48-4.73a.75.75 0 0 1 0 1.06l-1.06 1.06a.75.75 0 1 1-1.06-1.06l1.06-1.06a.75.75 0 0 1 1.06 0ZM7.4 12.6a.75.75 0 0 1 0 1.06l-1.06 1.06a.75.75 0 0 1-1.06-1.06l1.06-1.06a.75.75 0 0 1 1.06 0Zm6.26 2.12a.75.75 0 0 1-1.06 0l-1.06-1.06a.75.75 0 0 1 1.06-1.06l1.06 1.06a.75.75 0 0 1 0 1.06ZM7.4 7.4a.75.75 0 0 1-1.06 0L5.28 6.34a.75.75 0 1 1 1.06-1.06L7.4 6.34a.75.75 0 0 1 0 1.06ZM10 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/>
                            </svg>
                            <svg x-show="dark" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M17.46 11.07A7.25 7.25 0 0 1 8.93 2.54a.75.75 0 0 0-.9-.97A8.5 8.5 0 1 0 18.43 12a.75.75 0 0 0-.97-.93Z"/>
                            </svg>
                        </button>
                        <button type="button" class="app-icon-button flex size-9 items-center justify-center rounded-lg" x-on:click="window.location.reload()" aria-label="Actualiser la page" title="Actualiser la page">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.989a.75.75 0 0 0-.75.75v4.242a.75.75 0 0 0 1.5 0v-2.43l.31.31a7 7 0 0 0 11.712-3.138.75.75 0 0 0-1.449-.39Zm1.23-3.723a.75.75 0 0 0 .219-.53V2.929a.75.75 0 0 0-1.5 0V5.36l-.31-.31A7 7 0 0 0 3.239 8.188a.75.75 0 1 0 1.448.389A5.5 5.5 0 0 1 13.89 6.11l.311.31h-2.432a.75.75 0 0 0 0 1.5h4.243a.75.75 0 0 0 .53-.219Z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                </header>
                <main class="mx-auto max-w-6xl px-4 py-6 sm:px-8 sm:py-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
        @livewireScripts
    </body>
</html>
