<div>
    @if ($notice)
        <x-ui.drawer
            wire:key="shell-notice-{{ $notice->id }}"
            :title="__('drawer.notice')"
            :subtitle="$notice->object"
            close="$wire.closeNotice()"
            save-key="avis"
            :panels="1 + count($noticeLinked)"
            :searchable="false"
        >
            <x-slot:linked>
                @foreach ($noticeLinked as $panel)
                    <x-ui.drawer-panel wire:key="shell-notice-{{ $panel }}" :title="__('drawer.'.$panel)" close="toggleNoticeLinked('{{ $panel }}')">
                        @if ($panel === 'similar')
                            @include('livewire.drawers.notice-similar', ['similar' => $similar])
                        @else
                            @include('livewire.drawers.notice-links', $relations)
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
                @if ($similar !== null)
                    <x-ui.drawer-rail-divider />
                    <x-ui.drawer-rail-button
                        icon="spark"
                        :label="__('drawer.similar')"
                        :count="$similar->count()"
                        :active="in_array('similar', $noticeLinked, true)"
                        wire:click="toggleNoticeLinked('similar')"
                    />
                @endif
            </x-slot:rail>
            @include('livewire.drawers.notice-fields', ['notice' => $notice])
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
            </x-slot:rail>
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
