{{--
    Permission checkboxes of one group, bound to grants.{module}.{action} on the current Livewire component.
    locked     Protected group: every box is checked and read only.
    readonly   The user may not change permissions.
--}}
@props([
    'grants',
    'modules',
    'moduleGroups',
    'actions',
    'locked' => false,
    'readonly' => false,
])

<div {{ $attributes->class('@container') }} x-data="{ permQ: '', active: @js(array_key_first($moduleGroups)) }">
    @if ($locked)
        <p class="mb-3 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300">{{ __('messages.group_admin_permissions') }}</p>
    @endif
    <div class="flex min-h-0 gap-4">
        <div class="min-w-0 flex-1">
            <label class="block">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="permQ" placeholder="{{ __('ui.search') }}" />
            </label>
            @foreach ($moduleGroups as $groupKey => $moduleKeys)
                @php
                    $groupLabel = __('nav.groups.'.$groupKey);
                    $haystack = mb_strtolower($groupLabel.' '.collect($moduleKeys)->map(fn (string $module): string => $modules[$module] ?? $module)->implode(' '));
                @endphp
                <section data-permission-section="{{ $groupKey }}" class="mt-4 scroll-mt-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-950 dark:ring-white/10" x-show="!permQ || @js($haystack).includes(permQ.toLowerCase())" x-cloak>
                    <div class="flex flex-wrap items-center gap-3">
                        <h4 class="text-base font-semibold text-gray-950 dark:text-white">{{ $groupLabel }}</h4>
                        @unless ($locked || $readonly)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input
                                    type="checkbox"
                                    class="rounded border-gray-300 text-green-700 focus:ring-green-700"
                                    aria-label="{{ $groupLabel }} — {{ __('screens.select_module') }}"
                                    x-on:change="$el.closest('section').querySelectorAll('input[data-grant]').forEach((box) => { box.checked = $event.target.checked; box.dispatchEvent(new Event('input', { bubbles: true })); box.dispatchEvent(new Event('change', { bubbles: true })); })"
                                >
                                <span>{{ __('screens.select_module') }}</span>
                            </label>
                        @endunless
                    </div>
                    @foreach ($moduleKeys as $module)
                        <div class="mt-3 border-t border-gray-100 pt-3 dark:border-white/10" x-show="!permQ || @js(mb_strtolower(($modules[$module] ?? $module).' '.$groupLabel)).includes(permQ.toLowerCase())">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $modules[$module] ?? $module }}</p>
                            <div class="mt-2 grid grid-cols-2 gap-2 @lg:grid-cols-4">
                                @foreach ($actions as $action => $actionLabel)
                                    <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                                        <input
                                            type="checkbox"
                                            data-grant
                                            class="mt-0.5 rounded border-gray-300 text-green-700 focus:ring-green-700 dark:border-white/20 dark:bg-gray-950"
                                            wire:model="grants.{{ $module }}.{{ $action }}"
                                            aria-label="{{ ($modules[$module] ?? $module) }} — {{ $actionLabel }}"
                                            @disabled($locked || $readonly)
                                        >
                                        <span>{{ $actionLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
        <nav class="sticky top-0 hidden w-52 shrink-0 self-start @3xl:block" aria-label="{{ __('ui.permissions') }}">
            @foreach ($moduleGroups as $groupKey => $moduleKeys)
                @php
                    $checked = 0;
                    foreach ($moduleKeys as $module) {
                        foreach (array_keys($actions) as $action) {
                            $checked += (int) ($grants[$module][$action] ?? false);
                        }
                    }
                @endphp
                <a
                    href="#"
                    class="flex items-center gap-2 border-r-2 px-3 py-2.5 text-sm"
                    :class="active === @js($groupKey) ? 'border-green-600 bg-green-50 font-semibold text-green-800 dark:border-green-400 dark:bg-green-900/20 dark:text-green-200' : 'border-transparent text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5'"
                    x-on:click.prevent="active = @js($groupKey); $root.querySelector(@js('[data-permission-section="'.$groupKey.'"]'))?.scrollIntoView({ block: 'start' })"
                >
                    <span class="min-w-0 flex-1 truncate">{{ __('nav.groups.'.$groupKey) }}</span>
                    @if ($checked > 0)
                        <span class="rounded-md bg-green-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">{{ $checked }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>
</div>
