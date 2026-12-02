{{-- Create form in the shared drawer, opened by the Alpine "formOpen" flag of the page. --}}
@props([
    'title',
    'save' => 'save',
    'saveKey' => null,
])

<x-ui.drawer
    :title="$title"
    show="formOpen"
    close="formOpen = false"
    :save="$save"
    :save-key="$saveKey ?? $save.'-'.\Illuminate\Support\Str::slug($title)"
    {{ $attributes }}
>
    {{ $slot }}
</x-ui.drawer>
