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
    <body class="min-h-screen bg-gray-100 font-sans text-gray-950 antialiased">
        <div class="absolute right-4 top-4">
            <x-locale-switcher />
        </div>
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <a href="{{ route('login') }}" class="mb-6 flex items-center gap-3">
                <img src="{{ asset('icons/icon.svg') }}" alt="" class="h-10 w-10 rounded-lg">
                <span class="text-xl font-bold">VigiMarchés</span>
            </a>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
