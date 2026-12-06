<x-ui.drawer-panel
    :title="__('drawer.tasks')"
    :subtitle="$tasks->isEmpty() ? null : __('drawer.tasks_progress', ['done' => $doneCount, 'total' => $tasks->count()])"
    close="$parent.toggleNoticeLinked('tasks')"
    :href="url('/travail')"
    data-drawer-related
>
    <x-slot:actions>
        <button type="button" class="vm-drawer__icon-btn" wire:click="plan" wire:loading.attr="disabled" title="{{ __('work.propose') }}" aria-label="{{ __('work.propose') }}">
            <x-ui.icon name="calendar" />
        </button>
    </x-slot:actions>

    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    @if ($tasks->isEmpty())
        <p class="text-sm text-gray-500">{{ __('drawer.tasks_empty') }}</p>
        <button type="button" wire:click="plan" wire:loading.attr="disabled" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
            <x-ui.icon name="calendar" class="size-4" /> {{ __('work.propose') }}
        </button>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-white/10">
            @foreach ($tasks as $task)
                @php $late = $task->status === 'a_faire' && $task->due_on !== null && $task->due_on->toDateString() < $today; @endphp
                <li class="flex items-start justify-between gap-3 py-2" wire:key="panel-task-{{ $task->id }}">
                    <div class="min-w-0 flex-1">
                        <p @class(['font-medium', 'text-gray-950 dark:text-white' => $task->status !== 'faite', 'text-gray-500 line-through' => $task->status === 'faite'])>{{ $task->label }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-2 text-gray-500">
                            {{ $task->due_on?->locale(app()->getLocale())->isoFormat('D MMMM YYYY') ?? __('ui.not_written') }}
                            @if ($task->status === 'faite')
                                <x-ui.badge tone="success">{{ __('work.done_one') }}</x-ui.badge>
                            @elseif ($late)
                                <x-ui.badge tone="danger">{{ __('work.late') }}</x-ui.badge>
                            @else
                                <x-ui.badge tone="warning">{{ __('work.open') }}</x-ui.badge>
                            @endif
                        </p>
                    </div>
                    @if ($task->status !== 'faite')
                        <x-ui.row-actions>
                            <x-ui.icon-button tooltip="{{ __('work.mark_done') }}" wire:click="complete({{ $task->id }})" wire:loading.attr="disabled">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                        </x-ui.row-actions>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-ui.drawer-panel>
