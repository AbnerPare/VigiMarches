@props(['title' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
            const storedTheme = localStorage.getItem('vigimarches-theme') || 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', storedTheme === 'dark' || (storedTheme === 'system' && prefersDark));
        </script>
        <link href="{{ asset('css/select2.min.css') }}" rel="stylesheet">
        <link href="{{ asset('css/select2-performerp.css') }}?v=3" rel="stylesheet">
        <link href="{{ asset('css/drawer-performerp.css') }}?v=5" rel="stylesheet">
        <link href="{{ asset('css/confirm-modal.css') }}?v=1" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-950 antialiased">
        <div
            class="min-h-screen lg:grid lg:grid-cols-[20rem_minmax(0,1fr)]"
            x-data="{
                sidebarOpen: false,
                theme: localStorage.getItem('vigimarches-theme') || 'system',
                dark: document.documentElement.classList.contains('dark'),
                setTheme(value) {
                    this.theme = value
                    localStorage.setItem('vigimarches-theme', value)
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches
                    this.dark = value === 'dark' || (value === 'system' && prefersDark)
                    document.documentElement.classList.toggle('dark', this.dark)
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
                <header class="fi-topbar sticky top-0 z-20 bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <nav class="flex h-16 w-full min-w-0 items-center gap-x-2 px-3 sm:gap-x-3 sm:px-4 lg:gap-x-4 lg:px-6">
                        <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-50 hover:text-gray-700 lg:hidden dark:hover:bg-white/10" x-on:click="sidebarOpen = true" aria-label="{{ __('Ouvrir le menu') }}">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                            </svg>
                        </button>
                        @auth
                            <livewire:organization-select />
                            <div class="ms-auto flex min-w-0 flex-1 items-center justify-end gap-x-1 sm:gap-x-2 lg:gap-x-3">
                                @can('avis.lire')
                                    <livewire:header-search />
                                @endcan
                                <livewire:header-notifications />
                                <x-locale-switcher />
                                <x-user-menu />
                            </div>
                        @endauth
                    </nav>
                </header>
                <main @class(['mx-auto px-4 py-6 sm:px-6 sm:py-8', 'max-w-6xl' => ! $wide, 'max-w-[96rem]' => $wide])>
                    {{ $slot }}
                </main>
            </div>
        </div>
        @auth
            <livewire:drawers.shell />
        @endauth
        <x-ui.confirm-modal />
        <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('js/select2.min.js') }}"></script>
        <script src="{{ asset('js/select2-boot.js') }}?v=13"></script>
        <script src="{{ asset('js/confirm-modal.js') }}?v=1"></script>
        <script src="{{ asset('js/drawer.js') }}?v=6"></script>
        @livewireScripts
    </body>
</html>
