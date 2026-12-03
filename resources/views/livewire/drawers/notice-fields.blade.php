@php
    $details = $notice->details ?? [];
@endphp

<dl>
    <x-notice.value label="Autorité" :value="$notice->authority" />
    <x-notice.value label="Référence" :value="$notice->reference" />
    <x-notice.value label="Procédure" :value="$notice->procedure_type" />
    <x-notice.value label="Parution" :value="$notice->published_on?->format('d M Y')" />
    <x-notice.value label="Date limite" :value="$notice->deadline_on?->format('d M Y')" />
    <x-notice.value label="Heure limite" :value="$details['deadline_time'] ?? null" />
    <x-notice.value label="Montant prévisionnel" :value="$details['estimated_amount'] ?? null" />
    <x-notice.value label="Prix du dossier" :value="$details['dossier_price'] ?? null" />
    <x-notice.value label="Caution" :value="$details['guarantee'] ?? null" />
    <x-notice.value label="Lieu de retrait" :value="$details['withdrawal_place'] ?? null" />
    <x-notice.value label="Lieu de dépôt" :value="$details['submission_place'] ?? null" />
    <x-notice.value label="Conditions" :value="$details['conditions'] ?? null" />
    <x-notice.value label="Lots" :value="$details['lots'] ?? null" />
    <x-notice.value label="Numéro" :value="$notice->quotidien_number" />
</dl>

<h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">Pièces</h3>
@if ($notice->requirements === null)
    <p class="mt-2 text-sm text-gray-400">Non lu</p>
@elseif ($notice->requirements === [])
    <p class="mt-2 text-sm text-gray-400">{{ __('ui.not_written') }}</p>
@else
    @foreach (['remettre', 'retirer'] as $requirementKind)
        @php $items = collect($notice->requirements)->where('kind', $requirementKind); @endphp
        @if ($items->isNotEmpty())
            <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ \App\Support\CollectionLabels::requirement($requirementKind) }}</p>
            <ul class="mt-1 list-disc pl-5 text-sm text-gray-700 dark:text-gray-200">
                @foreach ($items as $item)
                    <li>{{ $item['label'] }}</li>
                @endforeach
            </ul>
        @endif
    @endforeach
@endif
