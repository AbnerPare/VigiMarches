@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->class('block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 disabled:opacity-60 dark:bg-gray-950 dark:text-white dark:ring-white/15') }}>
