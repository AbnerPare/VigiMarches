@php
    $money = fn (int $millionths, int $decimals = 2): string => number_format($millionths / 1_000_000, $decimals, ',', ' ');
@endphp
<div>
    <x-ui.page-header heading="{{ __('intelligence.title') }}" :badge="__('intelligence.badge', ['count' => $pendingCount])">
        <x-slot:actions>
            @can('intelligence.ecrire')
                <x-ui.icon-button
                    :tooltip="$keys['flash'] ? __('intelligence.run') : __('intelligence.run_disabled')"
                    wire:click="runPrequalification"
                    wire:loading.attr="disabled"
                    wire:target="runPrequalification"
                    :disabled="! $keys['flash']"
                >
                    <x-ui.icon name="spark" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">{{ __('intelligence.intro') }}</p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10" role="status">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('intelligence.stat_pending')" :value="$pendingCount" />
        <x-ui.stat :label="__('intelligence.stat_acceptance')" :value="$acceptance === null ? __('intelligence.no_rate') : $acceptance.' %'" />
        <x-ui.stat :label="__('intelligence.stat_month')" :value="$money($monthSpent).' $ / '.$money($ceiling, 0).' $'" />
        <x-ui.stat :label="__('intelligence.stat_today')" :value="($today['flash'] + $today['haiku']).' / '.($limits['flash'] + $limits['haiku'])" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            @foreach (['propositions' => 'tab_proposals', 'consommation' => 'tab_usage', 'reglages' => 'tab_settings'] as $key => $label)
                <button type="button" role="tab" wire:click="showTab('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" @class([
                    'rounded-md px-3 py-1.5 text-sm font-medium',
                    'bg-gray-900 text-white dark:bg-white dark:text-gray-900' => $tab === $key,
                    'text-gray-600 dark:text-gray-300' => $tab !== $key,
                ])>{{ __('intelligence.'.$label) }}</button>
            @endforeach
        </div>
        @if ($tab === 'propositions')
            <div class="list-filter-row">
                <label class="list-filter-row__select">
                    <span class="sr-only">{{ __('intelligence.filter_status') }}</span>
                    <select wire:model.live="proposalStatus" class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15">
                        <option value="">{{ __('intelligence.all_statuses') }}</option>
                        @foreach (['en_attente', 'acceptee', 'rejetee'] as $value)
                            <option value="{{ $value }}">{{ __('intelligence.status_'.$value) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        @endif
    </div>

    @if ($tab === 'propositions')
        <x-ui.panel class="mt-4" flush>
            <x-ui.list :layout="$this->lists['ai-proposals']">
                @forelse ($proposals as $proposal)
                    <x-ui.list-row wire:key="ai-proposal-{{ $proposal->id }}">
                        <x-slot:primary>
                            <x-ui.list-cell col="notice">
                                @can('avis.lire')
                                    <button type="button" class="text-left font-medium text-gray-950 hover:underline dark:text-white" wire:click="showNotice({{ $proposal->notice_id }})">{{ $proposal->notice?->object }}</button>
                                @else
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $proposal->notice?->object }}</span>
                                @endcan
                                <p class="mt-1 text-gray-600 dark:text-gray-400">{{ $proposal->motive }}</p>
                                <blockquote class="mt-2 border-l-2 border-gray-300 pl-3 text-gray-500 italic dark:border-white/20">
                                    <span class="sr-only">{{ __('intelligence.quote') }} :</span>« {{ $proposal->quote }} »
                                </blockquote>
                                @if ($proposal->status !== 'en_attente')
                                    <p class="mt-2 text-xs text-gray-500">{{ __('intelligence.decided_by', [
                                        'status' => __('intelligence.status_'.$proposal->status),
                                        'name' => $proposal->decider?->name ?? '—',
                                        'date' => $proposal->decided_at?->format('d/m/Y H:i'),
                                    ]) }}</p>
                                @endif
                            </x-ui.list-cell>
                        </x-slot:primary>
                        <x-ui.list-cell col="verdict">
                            <x-ui.badge :tone="$proposal->verdict === 'retenir' ? 'success' : 'gray'">{{ __('intelligence.verdict_'.$proposal->verdict) }}</x-ui.badge>
                        </x-ui.list-cell>
                        <x-ui.list-cell col="confidence" class="tabular-nums">{{ $proposal->confidence === null ? '—' : $proposal->confidence.' %' }}</x-ui.list-cell>
                        <x-slot:actions>
                            @if ($proposal->status === 'en_attente')
                                @can('qualification.valider')
                                    <x-ui.icon-button :tooltip="__('intelligence.accept')" wire:click="accept({{ $proposal->id }})" wire:loading.attr="disabled">
                                        <x-ui.icon name="thumb-up" />
                                    </x-ui.icon-button>
                                    <x-ui.icon-button :tooltip="__('intelligence.reject')" wire:click="reject({{ $proposal->id }})" wire:loading.attr="disabled">
                                        <x-ui.icon name="thumb-down" />
                                    </x-ui.icon-button>
                                @endcan
                            @endif
                        </x-slot:actions>
                    </x-ui.list-row>
                @empty
                    <x-ui.empty>{{ __('intelligence.no_proposals') }}</x-ui.empty>
                @endforelse
            </x-ui.list>
            <x-ui.pagination :paginator="$proposals" />
        </x-ui.panel>
    @elseif ($tab === 'consommation')
        <div class="mt-4 text-sm text-gray-600 dark:text-gray-400">
            <p>{{ __('intelligence.month_total', ['spent' => $money($monthSpent, 4), 'ceiling' => $money($ceiling, 0)]) }} {{ __('intelligence.month_company', ['company' => $company->name, 'spent' => $money($companySpent, 4)]) }}</p>
            <p class="mt-1">{{ __('intelligence.ceiling_rule') }}</p>
        </div>
        <x-ui.panel class="mt-4" flush>
            <x-ui.list :layout="$this->lists['ai-calls']">
                @forelse ($calls as $call)
                    <x-ui.list-row wire:key="ai-call-{{ $call->id }}">
                        <x-slot:primary>
                            <x-ui.list-cell col="date" class="tabular-nums">{{ $call->created_at?->format('d/m H:i') }}</x-ui.list-cell>
                        </x-slot:primary>
                        <x-ui.list-cell col="task">{{ \Illuminate\Support\Facades\Lang::has('intelligence.task_'.$call->task) ? __('intelligence.task_'.$call->task) : $call->task }}</x-ui.list-cell>
                        <x-ui.list-cell col="model" class="text-gray-500">{{ $call->model }}</x-ui.list-cell>
                        <x-ui.list-cell col="tokens" class="tabular-nums">{{ number_format($call->input_tokens, 0, ',', ' ') }} / {{ number_format($call->output_tokens, 0, ',', ' ') }}</x-ui.list-cell>
                        <x-ui.list-cell col="cost" class="tabular-nums">{{ $money($call->cost_millionths, 4) }} $</x-ui.list-cell>
                        <x-ui.list-cell col="outcome">
                            <x-ui.badge :tone="$call->outcome === 'reussi' ? 'success' : 'danger'" :title="$call->error">{{ __('intelligence.outcome_'.$call->outcome) }}</x-ui.badge>
                        </x-ui.list-cell>
                    </x-ui.list-row>
                @empty
                    <x-ui.empty>{{ __('intelligence.no_calls') }}</x-ui.empty>
                @endforelse
            </x-ui.list>
            <x-ui.pagination :paginator="$calls" />
        </x-ui.panel>
    @else
        <section class="mt-4 grid gap-4 lg:grid-cols-2">
            @foreach (['flash', 'haiku'] as $lane)
                <x-ui.panel>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('intelligence.lane_'.$lane) }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $projection[$lane.'_model'] }}</p>
                    <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
                        @if ($lane === 'flash')
                            {{ __('intelligence.lane_flash_text') }}
                        @else
                            {{ __('intelligence.lane_haiku_text', [
                                'input' => number_format(config('vigimarches.ai.haiku.input_cents_per_million') / 100, 2, ',', ' '),
                                'output' => number_format(config('vigimarches.ai.haiku.output_cents_per_million') / 100, 2, ',', ' '),
                            ]) }}
                        @endif
                    </p>
                    <ul class="mt-3 space-y-1 text-sm text-gray-600 dark:text-gray-400">
                        <li>{{ __('intelligence.lane_tasks', ['tasks' => implode(', ', config('vigimarches.ai.'.$lane.'.tasks', []))]) }}</li>
                        <li>{{ __('intelligence.lane_daily', ['count' => $limits[$lane]]) }}</li>
                        <li>
                            <x-ui.badge :tone="$keys[$lane] ? 'success' : 'warning'">{{ $keys[$lane] ? __('intelligence.key_present') : __('intelligence.key_missing') }}</x-ui.badge>
                        </li>
                    </ul>
                </x-ui.panel>
            @endforeach
        </section>
        <div class="mt-4 space-y-1 text-sm text-gray-600 dark:text-gray-400">
            <p>{{ __('intelligence.schedule', ['batch' => config('vigimarches.ai.prequalification_batch')]) }}</p>
            <p>{{ __('intelligence.simulation', ['year' => $money($projection['year_millionths'], 4), 'annual' => $projection['annual_usd']]) }} {{ __('intelligence.ceiling_rule') }}</p>
        </div>
    @endif
</div>
