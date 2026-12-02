<div>
    <x-ui.page-header heading="{{ __('screens.validate_relays') }}" />
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Une photo déjà reçue avec le même lieu et la même note est marquée doublon. Le texte lu n’apparaît que si la reconnaissance d’image est installée.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-filter class="mt-8">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">{{ __('ui.all_statuses') }}</option>
                <option value="recu">Reçu</option>
                <option value="valide">Validé</option>
                <option value="doublon">Doublon</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($reports as $report)
                <li class="relative rounded border border-zinc-200 bg-white px-4 py-3 pr-16" wire:key="report-{{ $report->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || state === '{{ $report->status }}')">
                    @if ($report->status === 'recu')
                        <div class="absolute right-2 top-2">
                            <x-ui.icon-button tooltip="{{ __('ui.validate') }}" wire:click="validateReport({{ $report->id }})" wire:loading.attr="disabled">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                        </div>
                    @endif
                    <div class="font-medium">{{ $report->place ?: 'Lieu non écrit' }} — {{ $report->status === 'doublon' ? 'Doublon' : ($report->status === 'valide' ? 'Validé' : 'Reçu') }}</div>
                    <div class="mt-1 text-zinc-600">{{ $report->note ?: 'Note non écrite' }}</div>
                    <div class="mt-1 text-zinc-600">{{ $report->read_text ?: 'Photo non lue' }}</div>
                </li>
            @empty
                <li class="text-zinc-600">Aucun relais reçu.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$reports" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>
