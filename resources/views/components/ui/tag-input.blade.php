{{-- Editable list of short values: type then Enter (or a comma) to add, the cross removes. Bound to a Livewire string holding one value per line. --}}
@props(['label', 'placeholder' => null])

@php
    $model = $attributes->wire('model')->value();
    $id = 'tags-'.\Illuminate\Support\Str::slug($model).'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
@endphp

<div
    {{ $attributes->whereDoesntStartWith('wire:model')->class('block text-sm') }}
    x-data="{
        value: $wire.entangle(@js($model)),
        draft: '',
        get items() {
            return String(this.value ?? '').split(/\r?\n/).map((item) => item.trim()).filter((item) => item !== '');
        },
        add(text = null) {
            const items = this.items;
            String(text ?? this.draft).split(/[\r\n;,]+/).map((item) => item.trim()).filter((item) => item !== '').forEach((item) => {
                if (! items.some((existing) => existing.toLowerCase() === item.toLowerCase())) {
                    items.push(item);
                }
            });
            this.value = items.join('\n');
            this.draft = '';
        },
        remove(index) {
            const items = this.items;
            items.splice(index, 1);
            this.value = items.join('\n');
            this.$nextTick(() => this.$refs.input.focus());
        },
        removeLast() {
            if (this.draft === '' && this.items.length > 0) {
                this.remove(this.items.length - 1);
            }
        },
        paste(event) {
            const text = event.clipboardData?.getData('text') ?? '';
            if (/[\r\n;]/.test(text)) {
                event.preventDefault();
                this.add(text);
            }
        },
    }"
>
    <span id="{{ $id }}-label" class="font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
    <div
        class="mt-1 flex min-h-11 cursor-text flex-wrap items-center gap-1.5 rounded-lg bg-white px-2 py-1.5 shadow-sm ring-1 ring-gray-950/10 focus-within:ring-2 focus-within:ring-gray-900 dark:bg-gray-950 dark:ring-white/15 dark:focus-within:ring-white"
        x-on:click.self="$refs.input.focus()"
    >
        <ul class="contents" aria-labelledby="{{ $id }}-label">
            <template x-for="(item, index) in items" :key="item.toLowerCase()">
                <li class="inline-flex max-w-full items-center gap-1 rounded-md bg-gray-100 py-1 pr-1 pl-2.5 text-sm text-gray-800 ring-1 ring-gray-950/5 dark:bg-white/10 dark:text-gray-100 dark:ring-white/10">
                    <span class="truncate" x-text="item"></span>
                    <button
                        type="button"
                        class="inline-flex size-5 shrink-0 items-center justify-center rounded text-gray-500 transition hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:outline-none dark:text-gray-400 dark:hover:bg-white/15 dark:hover:text-white dark:focus-visible:ring-white"
                        x-bind:aria-label="@js(__('ui.tag_remove', ['item' => '__ITEM__'])).replace('__ITEM__', item)"
                        x-on:click="remove(index)"
                    >
                        <x-ui.icon name="x" class="size-3.5" />
                    </button>
                </li>
            </template>
        </ul>
        <input
            x-ref="input"
            id="{{ $id }}"
            type="text"
            autocomplete="off"
            aria-labelledby="{{ $id }}-label"
            placeholder="{{ $placeholder }}"
            class="min-w-32 flex-1 border-0 bg-transparent px-1 py-1 text-sm text-gray-950 placeholder:text-gray-400 focus:ring-0 focus:outline-none dark:text-white"
            x-model="draft"
            x-on:keydown.enter.prevent="add()"
            x-on:keydown.comma.prevent="add()"
            x-on:keydown.backspace="removeLast()"
            x-on:blur="add()"
            x-on:paste="paste($event)"
        >
        <button
            type="button"
            class="inline-flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-gray-700 ring-1 ring-gray-950/10 transition hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:outline-none dark:text-gray-200 dark:ring-white/15 dark:hover:bg-white/10"
            x-show="draft.trim() !== ''"
            x-cloak
            x-on:mousedown.prevent
            x-on:click="add()"
        >
            <x-ui.icon name="plus" class="size-3.5" />
            {{ __('ui.tag_add') }}
        </button>
    </div>
    <p class="sr-only" aria-live="polite" x-text="@js(__('ui.tag_count', ['count' => '__N__'])).replace('__N__', items.length)"></p>
</div>
