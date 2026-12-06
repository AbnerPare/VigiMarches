<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('screens.regulatory') }}">
        <x-slot:actions>
            @can('textes.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.save_a_text') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Un texte collé ici reste proposé. Il ne devient une règle de l’entreprise qu’après validation humaine.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    @if ($drawer)
        <x-ui.drawer :title="$editingId ? __('screens.edit') : __('screens.save_a_text')" :subtitle="$title" close="$wire.closeDrawer()" save="save" save-key="textes">
            <x-slot:rail>
                @if ($editingId)
                    @can('textes.valider')
                        <x-ui.drawer-rail-button icon="check" :label="__('screens.validate_rule')" wire:click="validateRegulation({{ $editingId }})" />
                    @endcan
                    @can('textes.supprimer')
                        <x-ui.drawer-rail-divider />
                        <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                    @endcan
                @endif
            </x-slot:rail>
        <form id="regulation-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Titre <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="title" required></label>
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Source <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="source"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Date de publication <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="date" wire:model="publishedOn"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Résumé <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="summary"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Obligations lues <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="obligations"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Texte <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="4" wire:model="body"></textarea></label>
        </form>
        </x-ui.drawer>
    @endif
    @if ($searchable)
        <section class="mt-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" aria-labelledby="regulation-question-title">
            <h2 id="regulation-question-title" class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                <x-ui.icon name="spark" class="size-4 text-gray-500" /> {{ __('screens.regulation_question') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('screens.regulation_question_hint') }}</p>
            <label class="mt-3 block">
                <span class="sr-only">{{ __('screens.regulation_question') }}</span>
                <x-ui.input type="search" maxlength="300" wire:model.live.debounce.600ms="question" :placeholder="__('screens.regulation_question_placeholder')" />
            </label>
            @if ($answers !== null)
                <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/10" wire:loading.class="opacity-60" wire:target="question">
                    @forelse ($answers as $answer)
                        <li class="py-2" wire:key="answer-{{ $answer->id }}">
                            <button type="button" class="w-full text-left" wire:click="edit({{ $answer->id }})">
                                <span class="block font-medium text-gray-950 hover:underline dark:text-white">{{ $answer->title }}</span>
                                <span class="mt-0.5 block text-gray-600 dark:text-gray-400">{{ $answer->summary ?: 'Résumé non écrit.' }}</span>
                                <span class="mt-0.5 block text-xs text-gray-400">{{ __('drawer.similar_score', ['score' => \App\Services\Search\SemanticIndex::score($answer->neighbor_distance)]) }}</span>
                            </button>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">{{ __('screens.regulation_question_empty') }}</li>
                    @endforelse
                </ul>
            @endif
        </section>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">{{ __('ui.all_statuses') }}</option>
                <option value="proposee">Proposée</option>
                <option value="validee">Validée</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($texts as $text)
                <li class="flex items-start justify-between gap-3 rounded border border-zinc-200 bg-white px-4 py-3" wire:key="text-{{ $text->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || state === '{{ $text->status }}')">
                    <div class="min-w-0 flex-1">
                        <button type="button" class="font-medium hover:underline" wire:click="edit({{ $text->id }})">{{ $text->title }} — {{ $text->status === 'validee' ? 'Validée' : 'Proposée' }}</button>
                        <div class="mt-1 text-zinc-600">{{ $text->summary ?: 'Résumé non écrit.' }}</div>
                    </div>
                    <x-ui.row-actions>
                        @if ($text->status !== 'validee')
                            @can('textes.valider')
                                <x-ui.icon-button tooltip="{{ __('screens.validate_rule') }}" wire:click="validateRegulation({{ $text->id }})" wire:loading.attr="disabled">
                                    <x-ui.icon name="check" />
                                </x-ui.icon-button>
                            @endcan
                        @endif
                        @can('textes.ecrire')
                            <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $text->id }})">
                                <x-ui.icon name="pencil" />
                            </x-ui.icon-button>
                        @endcan
                        @can('textes.supprimer')
                            <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $text->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $text->title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endcan
                    </x-ui.row-actions>
                </li>
            @empty
                <li class="text-zinc-600">Aucun texte.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$texts" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>
