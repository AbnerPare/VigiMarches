<div>
    @if ($notice)
        <x-ui.drawer
            wire:key="shell-notice-{{ $notice->id }}"
            :title="__('drawer.notice')"
            :subtitle="$notice->object"
            close="$wire.closeNotice()"
            save-key="avis"
            :panels="1 + count($noticeLinked) + (int) ($noticeRelated !== null)"
            :searchable="false"
        >
            <x-slot:linked>
                @if ($noticeRelated !== null && $noticeRelated['type'] === 'outcome')
                    <livewire:drawers.outcome-panel :outcome-id="$noticeRelated['id']" close="$parent.closeNoticeRelated()" wire:key="shell-related-outcome-{{ $noticeRelated['id'] }}" />
                @elseif ($noticeRelated !== null && $noticeRelated['type'] === 'response')
                    <livewire:drawers.response-panel :response-id="$noticeRelated['id']" close="$parent.closeNoticeRelated()" wire:key="shell-related-response-{{ $noticeRelated['id'] }}" />
                @endif
                @foreach ($noticeLinked as $panel)
                    @if ($livePanels[$panel] ?? false)
                        @switch($panel)
                            @case('decision')
                                <livewire:drawers.notice-decision-panel :notice-id="$notice->id" wire:key="shell-notice-decision-{{ $notice->id }}" />
                                @break
                            @case('qualification')
                                <livewire:drawers.notice-qualification-panel :notice-id="$notice->id" wire:key="shell-notice-qualification-{{ $notice->id }}" />
                                @break
                            @case('response')
                                <livewire:drawers.response-panel :notice-id="$notice->id" close="$parent.toggleNoticeLinked('response')" wire:key="shell-notice-response-{{ $notice->id }}" />
                                @break
                            @case('tasks')
                                <livewire:drawers.notice-tasks-panel :notice-id="$notice->id" wire:key="shell-notice-tasks-{{ $notice->id }}" />
                                @break
                        @endswitch
                        @continue
                    @endif
                    <x-ui.drawer-panel wire:key="shell-notice-{{ $panel }}" :title="__('drawer.'.$panel)" close="toggleNoticeLinked('{{ $panel }}')">
                        @if ($panel === 'similar')
                            @include('livewire.drawers.notice-similar', ['similar' => $close['similar']])
                        @elseif ($panel === 'similar_outcomes')
                            @include('livewire.drawers.notice-similar-outcomes', [
                                'outcomes' => $close['similar_outcomes'],
                                'inPlace' => $canEditOutcome,
                                'openId' => ($noticeRelated['type'] ?? null) === 'outcome' ? $noticeRelated['id'] : null,
                            ])
                        @elseif ($panel === 'similar_responses')
                            @include('livewire.drawers.notice-similar-responses', [
                                'responses' => $close['similar_responses'],
                                'inPlace' => $canEditResponse,
                                'openId' => ($noticeRelated['type'] ?? null) === 'response' ? $noticeRelated['id'] : null,
                            ])
                        @else
                            @php $relationKey = $panels[$panel][0]; @endphp
                            @include('livewire.drawers.notice-links', [$relationKey => $relations[$relationKey], 'headings' => false])
                        @endif
                    </x-ui.drawer-panel>
                @endforeach
            </x-slot:linked>
            <x-slot:rail>
                @foreach ($panels as $panel => [$relationKey, $icon])
                    <x-ui.drawer-rail-button
                        :icon="$icon"
                        :label="__('drawer.'.$panel)"
                        :count="$relations[$relationKey]->count()"
                        :active="in_array($panel, $noticeLinked, true)"
                        wire:click="toggleNoticeLinked('{{ $panel }}')"
                    />
                @endforeach
                @php $closePanels = array_filter($close, static fn ($records): bool => $records !== null); @endphp
                @if ($closePanels !== [])
                    <x-ui.drawer-rail-divider />
                    @foreach ($closePanels as $panel => $records)
                        <x-ui.drawer-rail-button
                            :icon="['similar' => 'spark', 'similar_outcomes' => 'thumb-up', 'similar_responses' => 'document'][$panel]"
                            :label="__('drawer.'.$panel)"
                            :count="$records->count()"
                            :active="in_array($panel, $noticeLinked, true)"
                            wire:click="toggleNoticeLinked('{{ $panel }}')"
                        />
                    @endforeach
                @endif
            </x-slot:rail>
            @include('livewire.drawers.notice-fields', [
                'notice' => $notice,
                'decisionCard' => isset($relations['decisions']),
                'decision' => isset($relations['decisions']) ? $relations['decisions']->first() : null,
            ])
        </x-ui.drawer>
    @endif

    @if ($company)
        <x-ui.drawer
            wire:key="shell-company-{{ $company->id }}"
            :title="__('drawer.company')"
            :subtitle="$company->name"
            close="$wire.closeCompany()"
            save-key="entreprise"
            :searchable="false"
        >
            <x-slot:rail>
                <x-ui.drawer-rail-button icon="users" :label="__('drawer.users')" :count="$company->users->count()" :active="true" />
                @can('entreprises.lire')
                    <x-ui.drawer-rail-divider />
                    <x-ui.drawer-rail-button icon="pencil" :label="__('companies.edit')" href="{{ route('companies', ['fiche' => $company->id]) }}" />
                @endcan
            </x-slot:rail>
            @php
                $identity = collect([
                    'legal_name', 'legal_form', 'ifu', 'rccm', 'address', 'city', 'phone', 'email', 'representative_name',
                ])->mapWithKeys(fn (string $field): array => [__('companies.fields.'.$field) => $company->{$field}])
                    ->filter(fn ($value): bool => filled($value));
                $logoUrl = $company->logoUrl();
            @endphp
            @if ($logoUrl || $identity->isNotEmpty())
                <div class="mb-6 flex items-start gap-4">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ __('companies.fields.logo') }}" class="h-14 w-14 shrink-0 rounded-lg bg-white object-contain p-1 ring-1 ring-gray-950/10 dark:ring-white/10">
                    @endif
                    @if ($identity->isNotEmpty())
                        <dl class="grid min-w-0 flex-1 gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                            @foreach ($identity as $label => $value)
                                <dt class="text-gray-500">{{ $label }}</dt>
                                <dd class="min-w-0 break-words text-gray-950 dark:text-white">{{ $value }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </div>
            @endif
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('drawer.users') }}</h3>
            <ul class="mt-2 divide-y divide-gray-100 text-sm dark:divide-white/10">
                @forelse ($company->users as $user)
                    <li class="py-2">
                        @if ($canOpenUsers)
                            <a class="font-medium hover:underline" href="{{ route('accounts', ['compte' => $user->id]) }}">{{ $user->name }}</a>
                        @else
                            <span class="font-medium">{{ $user->name }}</span>
                        @endif
                        @if ($canOpenUsers)
                            <div class="text-gray-500">{{ $user->email }}</div>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-gray-500">{{ __('drawer.no_users') }}</li>
                @endforelse
            </ul>
        </x-ui.drawer>
    @endif
</div>
