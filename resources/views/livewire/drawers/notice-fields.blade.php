@php
    $details = is_array($notice->details) ? $notice->details : [];
    $locale = app()->getLocale();
    $date = fn ($value): ?string => $value?->locale($locale)->translatedFormat('j F Y');
    $text = fn ($value): ?string => is_array($value)
        ? (implode(' ; ', array_filter(array_map(fn ($item) => is_scalar($item) ? trim((string) $item) : '', $value))) ?: null)
        : (filled($value) ? trim((string) $value) : null);

    $deadline = $notice->deadline_on;
    $deadlineTime = $text($details['deadline_time'] ?? null);
    $daysLeft = $deadline === null ? null : (int) today()->diffInDays($deadline->copy()->startOfDay(), false);
    [$deadlineTone, $deadlineNote] = match (true) {
        $daysLeft === null => ['neutral', null],
        $daysLeft < 0 => ['past', __('Clôturé depuis :duration', ['duration' => trans_choice(':count jour|:count jours', -$daysLeft, ['count' => -$daysLeft])])],
        $daysLeft === 0 => ['urgent', __('Clôture aujourd’hui')],
        $daysLeft <= 3 => ['urgent', __('Plus que :duration', ['duration' => trans_choice(':count jour|:count jours', $daysLeft, ['count' => $daysLeft])])],
        $daysLeft <= 7 => ['soon', __('Dans :duration', ['duration' => trans_choice(':count jour|:count jours', $daysLeft, ['count' => $daysLeft])])],
        default => ['open', __('Dans :duration', ['duration' => trans_choice(':count jour|:count jours', $daysLeft, ['count' => $daysLeft])])],
    };
    $deadlineStyles = [
        'neutral' => 'bg-gray-50 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10',
        'past' => 'bg-gray-50 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10',
        'urgent' => 'bg-red-50 ring-red-600/20 dark:bg-red-500/10 dark:ring-red-400/30',
        'soon' => 'bg-amber-50 ring-amber-600/20 dark:bg-amber-500/10 dark:ring-amber-400/30',
        'open' => 'bg-emerald-50 ring-emerald-600/20 dark:bg-emerald-500/10 dark:ring-emerald-400/30',
    ];
    $noteStyles = [
        'neutral' => 'text-gray-500',
        'past' => 'text-gray-500',
        'urgent' => 'text-red-700 dark:text-red-300',
        'soon' => 'text-amber-800 dark:text-amber-300',
        'open' => 'text-emerald-700 dark:text-emerald-300',
    ];

    $money = array_filter([
        'Montant prévisionnel' => $text($details['estimated_amount'] ?? null),
        'Prix du dossier' => $text($details['dossier_price'] ?? null),
        'Caution' => $text($details['guarantee'] ?? null),
    ]);
    $places = array_filter([
        'Autorité contractante' => $text($notice->authority),
        'Lieu de retrait' => $text($details['withdrawal_place'] ?? null),
        'Lieu de dépôt' => $text($details['submission_place'] ?? null),
    ]);
    $lots = collect(is_array($details['lots'] ?? null) ? $details['lots'] : [])
        ->map(fn ($lot) => is_scalar($lot) ? trim((string) $lot) : '')
        ->filter()
        ->map(function (string $lot, int $index): array {
            return preg_match('/^Lot\s*([\w-]+)\s*:\s*(.+)$/iu', $lot, $match) === 1
                ? ['number' => $match[1], 'label' => $match[2]]
                : ['number' => (string) ($index + 1), 'label' => $lot];
        })
        ->values();
    $conditions = $text($details['conditions'] ?? null);

    $missing = array_keys(array_filter([
        'Autorité' => $notice->authority === null || trim((string) $notice->authority) === '',
        'Référence' => blank($notice->reference),
        'Procédure' => blank($notice->procedure_type),
        'Parution' => $notice->published_on === null,
        'Date limite' => $deadline === null,
        'Heure limite' => $deadlineTime === null,
        'Montant prévisionnel' => ! isset($money['Montant prévisionnel']),
        'Prix du dossier' => ! isset($money['Prix du dossier']),
        'Caution' => ! isset($money['Caution']),
        'Lieu de retrait' => ! isset($places['Lieu de retrait']),
        'Lieu de dépôt' => ! isset($places['Lieu de dépôt']),
        'Conditions' => $conditions === null,
        'Lots' => $lots->isEmpty(),
    ]));

    $requirements = collect(is_array($notice->requirements) ? $notice->requirements : []);
@endphp

<div class="space-y-1">
    <p class="text-base leading-6 font-semibold text-gray-950 dark:text-white">{{ $notice->object }}</p>
    <div class="flex flex-wrap items-center gap-1.5 pt-1">
        @if (filled($notice->procedure_type))
            <x-ui.badge tone="info">{{ $notice->procedure_type }}</x-ui.badge>
        @endif
        @if (filled($notice->reference))
            <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 font-mono text-xs text-gray-700 dark:bg-white/10 dark:text-gray-300">{{ $notice->reference }}</span>
        @endif
        @if ($notice->quotidien_number)
            <x-ui.badge>{{ __('Quotidien n° :number', ['number' => $notice->quotidien_number]) }}</x-ui.badge>
        @endif
    </div>
</div>

@if ($decisionCard ?? false)
    @php [$choiceLabel, $choiceTone] = \App\Support\DecisionLabels::choice($decision?->choice); @endphp
    <section class="mt-4 flex items-center gap-3 rounded-xl bg-gray-50 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" aria-label="{{ __('drawer.decision') }}">
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-gray-500 uppercase">
                <x-ui.icon name="check" class="size-4" /> {{ __('drawer.decision') }}
            </p>
            @if ($decision)
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <x-ui.badge :tone="$choiceTone">{{ $choiceLabel }}</x-ui.badge>
                    <span class="min-w-0 truncate">{{ $decision->motive }}</span>
                </p>
            @else
                <p class="mt-1 text-sm text-gray-500">{{ __('drawer.decision_empty') }}</p>
            @endif
        </div>
        @can('decision.valider')
            <button
                type="button"
                wire:click="openNoticeLinked('decision')"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200"
            >
                {{ $decision ? __('drawer.decision_edit') : __('drawer.decision_make') }}
                <x-ui.icon name="arrow-left" class="size-4" />
            </button>
        @endcan
    </section>
@endif

<section class="mt-5 grid gap-3 sm:grid-cols-2" aria-label="{{ __('Calendrier') }}">
    <div @class(['rounded-xl p-4 ring-1', $deadlineStyles[$deadlineTone]])>
        <p class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-gray-500 uppercase">
            <x-ui.icon name="calendar" class="size-4" /> {{ __('Date limite') }}
        </p>
        @if ($deadline)
            <p class="mt-1.5 text-lg font-semibold text-gray-950 dark:text-white">
                {{ $date($deadline) }}@if ($deadlineTime) <span class="font-normal text-gray-600 dark:text-gray-300">{{ __('à :time', ['time' => $deadlineTime]) }}</span>@endif
            </p>
            <p @class(['mt-0.5 text-sm font-medium', $noteStyles[$deadlineTone]])>{{ $deadlineNote }}</p>
        @else
            <p class="mt-1.5 text-sm text-gray-400">{{ __('ui.not_written') }}</p>
        @endif
    </div>
    <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
        <p class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-gray-500 uppercase">
            <x-ui.icon name="document" class="size-4" /> {{ __('Parution') }}
        </p>
        @if ($notice->published_on)
            <p class="mt-1.5 text-lg font-semibold text-gray-950 dark:text-white">{{ $date($notice->published_on) }}</p>
            <p class="mt-0.5 text-sm text-gray-500">{{ $notice->published_on->locale($locale)->diffForHumans() }}</p>
        @else
            <p class="mt-1.5 text-sm text-gray-400">{{ __('ui.not_written') }}</p>
        @endif
    </div>
</section>

@if ($money !== [])
    <section class="mt-3 grid gap-3 sm:grid-cols-2" aria-label="{{ __('Montants') }}">
        @foreach ($money as $label => $value)
            @php $long = mb_strlen($value) > 60; @endphp
            <div @class(['rounded-xl bg-white p-4 ring-1 ring-gray-950/10 dark:bg-gray-950 dark:ring-white/10', 'sm:col-span-2' => $long])>
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">{{ __($label) }}</p>
                <p @class([
                    'mt-1.5 text-sm break-words text-gray-950 tabular-nums dark:text-white',
                    'font-semibold' => ! $long,
                    'leading-6 text-gray-700 dark:text-gray-300' => $long,
                ])>{{ $value }}</p>
            </div>
        @endforeach
    </section>
@endif

@if ($places !== [])
    <section class="mt-6" aria-labelledby="notice-places-{{ $notice->id }}">
        <h3 id="notice-places-{{ $notice->id }}" class="flex items-center gap-1.5 text-sm font-semibold text-gray-950 dark:text-white">
            <x-ui.icon name="building-office" class="size-4 text-gray-400" /> {{ __('Acheteur et lieux') }}
        </h3>
        <dl class="mt-2 divide-y divide-gray-100 rounded-xl ring-1 ring-gray-950/5 dark:divide-white/10 dark:ring-white/10">
            @foreach ($places as $label => $value)
                <div class="grid gap-0.5 px-4 py-3 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-4">
                    <dt class="text-sm text-gray-500">{{ __($label) }}</dt>
                    <dd class="text-sm text-gray-950 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif

@if ($lots->isNotEmpty())
    <section class="mt-6" aria-labelledby="notice-lots-{{ $notice->id }}">
        <h3 id="notice-lots-{{ $notice->id }}" class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
            {{ __('Lots') }} <x-ui.badge>{{ $lots->count() }}</x-ui.badge>
        </h3>
        <ol class="mt-2 space-y-2">
            @foreach ($lots as $lot)
                <li class="flex gap-3 rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-gray-900 text-xs font-semibold text-white dark:bg-white dark:text-gray-900" aria-label="{{ __('Lot :number', ['number' => $lot['number']]) }}">{{ $lot['number'] }}</span>
                    <span class="pt-0.5 text-sm leading-6 text-gray-800 dark:text-gray-200">{{ $lot['label'] }}</span>
                </li>
            @endforeach
        </ol>
    </section>
@endif

@if ($conditions)
    <section class="mt-6" aria-labelledby="notice-conditions-{{ $notice->id }}">
        <h3 id="notice-conditions-{{ $notice->id }}" class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Conditions') }}</h3>
        <p class="mt-2 rounded-xl bg-gray-50 p-4 text-sm leading-6 text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ $conditions }}</p>
    </section>
@endif

<section class="mt-6" aria-labelledby="notice-requirements-{{ $notice->id }}">
    <h3 id="notice-requirements-{{ $notice->id }}" class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
        {{ __('Pièces') }}
        @if ($requirements->isNotEmpty())
            <x-ui.badge>{{ $requirements->count() }}</x-ui.badge>
        @endif
    </h3>
    @if ($notice->requirements === null)
        <p class="mt-2 text-sm text-gray-400">{{ __('Non lu') }}</p>
    @elseif ($requirements->isEmpty())
        <p class="mt-2 text-sm text-gray-400">{{ __('ui.not_written') }}</p>
    @else
        @foreach (['remettre', 'retirer'] as $requirementKind)
            @php $items = $requirements->where('kind', $requirementKind); @endphp
            @if ($items->isNotEmpty())
                <p class="mt-3 text-xs font-semibold tracking-wide text-gray-500 uppercase">{{ \App\Support\CollectionLabels::requirement($requirementKind) }}</p>
                <ul class="mt-1.5 space-y-1.5">
                    @foreach ($items as $item)
                        <li class="flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                            <x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>{{ $item['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    @endif
</section>

@if ($missing !== [])
    <p class="mt-6 border-t border-gray-100 pt-4 text-xs leading-5 text-gray-400 dark:border-white/10">
        <span class="font-medium">{{ __(':not_written dans l’avis :', ['not_written' => __('ui.not_written')]) }}</span> {{ implode(', ', array_map(static fn (string $label): string => __($label), $missing)) }}.
    </p>
@endif
