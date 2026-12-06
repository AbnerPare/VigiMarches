@php
    $gapsOf = static fn ($response): array => is_array($response->gaps) ? $response->gaps : [];
@endphp

<x-ui.drawer-panel
    :title="$noticeId ? __('drawer.response') : __('drawer.response_record')"
    :subtitle="$editing?->title"
    :close="$close"
    :save="$showForm ? 'save' : null"
    :href="$editing ? url('/reponses?reponse='.$editing->id) : null"
    data-drawer-related
>
    <x-slot:actions>
        @if ($noticeId && ! $showForm)
            <button type="button" class="vm-drawer__icon-btn" wire:click="create" title="{{ __('screens.prepare_response') }}" aria-label="{{ __('screens.prepare_response') }}">
                <x-ui.icon name="plus" />
            </button>
        @endif
        @if ($editing)
            @if ($editing->document_path)
                <a class="vm-drawer__icon-btn" href="{{ url('/reponses/'.$editing->id.'/document') }}" title="{{ __('ui.download') }}" aria-label="{{ __('ui.download') }}">
                    <x-ui.icon name="download" />
                </a>
            @endif
            @if ($editing->status !== 'validee' && $gapsOf($editing) === [])
                @can('reponses.valider')
                    <button type="button" class="vm-drawer__icon-btn" wire:click="validateResponse({{ $editing->id }})" title="{{ __('ui.validate') }}" aria-label="{{ __('ui.validate') }}">
                        <x-ui.icon name="check" />
                    </button>
                @endcan
            @endif
            @can('reponses.supprimer')
                <button type="button" class="vm-drawer__icon-btn" wire:click="delete({{ $editing->id }})" title="{{ __('confirm.delete') }}" aria-label="{{ __('confirm.delete') }}" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $editing->title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                    <x-ui.icon name="trash" />
                </button>
            @endcan
        @endif
    </x-slot:actions>

    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    @if ($showForm)
        @if ($editing)
            <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                <x-ui.badge :tone="$editing->status === 'validee' ? 'success' : 'warning'">{{ $editing->status === 'validee' ? __('drawer.response_validated') : __('drawer.response_proposed') }}</x-ui.badge>
                @if (! $noticeId && $editing->notice)
                    <span class="text-gray-500">{{ $editing->notice->object }}</span>
                @endif
            </div>
            @if ($gapsOf($editing) !== [])
                <section class="mb-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-200">
                    <h4 class="font-semibold">{{ __('drawer.response_gaps') }}</h4>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        @foreach ($gapsOf($editing) as $gap)
                            <li>{{ $gap }}</li>
                        @endforeach
                    </ul>
                </section>
            @else
                <p class="mb-4 text-sm text-gray-500">{{ __('drawer.response_no_gap') }}</p>
            @endif
        @endif

        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('drawer.response_hint') }}</p>
        <form class="grid gap-4" wire:submit="save">
            <x-ui.field label="Titre">
                <x-ui.input wire:model="title" required maxlength="180" />
            </x-ui.field>
            @error('title') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-ui.field label="Texte de l’avis">
                <x-ui.textarea rows="5" wire:model="sourceText" />
            </x-ui.field>
            <x-ui.field label="Ou un fichier PDF">
                <input class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-white/10 dark:file:text-white" type="file" wire:model="file">
            </x-ui.field>
            @error('file') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            @if ($noticeId && $responses->isNotEmpty())
                <button type="button" class="justify-self-start text-sm font-medium text-gray-600 hover:underline dark:text-gray-300" wire:click="cancel">{{ __('drawer.response_back') }}</button>
            @endif
        </form>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-white/10">
            @foreach ($responses as $response)
                <li class="py-2" wire:key="panel-response-{{ $response->id }}">
                    <button type="button" class="vm-drawer__relation w-full text-left" wire:click="edit({{ $response->id }})">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-gray-950 dark:text-white">{{ $response->title }}</span>
                            <span class="mt-0.5 flex flex-wrap items-center gap-2 text-gray-500">
                                <x-ui.badge :tone="$response->status === 'validee' ? 'success' : 'warning'">{{ $response->status === 'validee' ? __('drawer.response_validated') : __('drawer.response_proposed') }}</x-ui.badge>
                                @if ($gapsOf($response) !== [])
                                    <span class="text-red-700 dark:text-red-400">{{ trans_choice('drawer.response_gap_count', count($gapsOf($response)), ['count' => count($gapsOf($response))]) }}</span>
                                @endif
                            </span>
                        </span>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-gray-400" />
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</x-ui.drawer-panel>
