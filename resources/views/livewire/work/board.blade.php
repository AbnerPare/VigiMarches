<div x-data="{ q: '', section: 'tasks', state: '' }">
    <x-ui.page-header heading="{{ __('work.heading') }}" :badge="__('ui.tasks_count', ['count' => $taskCount])">
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('work.intro', ['company' => $company->name]) }}
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('work.open')" :value="$openCount" />
        <x-ui.stat :label="__('work.done')" :value="$doneCount" />
        <x-ui.stat :label="__('work.late')" :value="$lateCount" />
        <x-ui.stat :label="__('work.dated_notices')" :value="$notices->total()" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'tasks'" :class="section === 'tasks' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'tasks'">{{ __('work.tasks') }}</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'notices'" :class="section === 'notices' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'notices'">{{ __('work.notices') }}</button>
        </div>
        <div class="list-filter-row">
            <label class="list-filter-row__select" x-show="section === 'tasks'" x-cloak>
                <span class="sr-only">{{ __('ui.status') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                    <option value="">{{ __('ui.all_statuses') }}</option>
                    <option value="a_faire">{{ __('work.open') }}</option>
                    <option value="faite">{{ __('work.done_one') }}</option>
                    <option value="retard">{{ __('work.late') }}</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'tasks'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('work.folder') }}</th>
                        <th class="px-3 py-3">{{ __('work.milestone') }}</th>
                        <th class="px-3 py-3">{{ __('ui.date') }}</th>
                        <th class="px-3 py-3">{{ __('ui.status') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($tasks as $task)
                        @php $late = $task->status === 'a_faire' && $task->due_on !== null && $task->due_on->toDateString() < $today; @endphp
                        <tr class="align-top" wire:key="task-{{ $task->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'retard' ? {{ $late ? 'true' : 'false' }} : state === '{{ $task->status }}'))">
                            <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $task->notice->object }}</td>
                            <td class="px-3 py-3">{{ $task->label }}</td>
                            <td class="px-3 py-3">{{ $task->due_on?->locale('fr')->isoFormat('D MMMM YYYY') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3">
                                @if ($task->status === 'faite')
                                    <x-ui.badge tone="success">{{ __('work.done_one') }}</x-ui.badge>
                                @elseif ($late)
                                    <x-ui.badge tone="danger">{{ __('work.late') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">{{ __('work.open') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($task->status !== 'faite')
                                    @can('travail.ecrire')
                                        <div class="flex justify-end">
                                            <x-ui.icon-button tooltip="{{ __('work.mark_done') }}" wire:click="complete({{ $task->id }})" wire:loading.attr="disabled">
                                                <x-ui.icon name="check" />
                                            </x-ui.icon-button>
                                        </div>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="5">{{ __('work.empty_tasks') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$tasks" />
    </x-ui.panel>

    <x-ui.panel class="mt-4" flush x-show="section === 'notices'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('ui.notices') }}</th>
                        <th class="px-3 py-3">{{ __('ui.deadline') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($notices as $notice)
                        <tr wire:key="plan-{{ $notice->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                            <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $notice->object }}</td>
                            <td class="px-3 py-3">{{ $notice->deadline_on?->locale('fr')->isoFormat('D MMMM YYYY') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3">
                                @can('travail.ecrire')
                                    <div class="flex justify-end">
                                        <x-ui.icon-button tooltip="{{ __('work.propose') }}" wire:click="plan({{ $notice->id }})" wire:loading.attr="disabled">
                                            <x-ui.icon name="calendar" />
                                        </x-ui.icon-button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="3">{{ __('work.empty_notices') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$notices" />
    </x-ui.panel>
</div>
