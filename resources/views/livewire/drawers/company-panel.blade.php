<x-ui.drawer-panel
    :title="__('drawer.company')"
    :subtitle="$company->name"
    close="$parent.closeLinked('company')"
    :href="url()->current().'?entreprise='.$company->id"
    data-drawer-related
>
    <dl class="grid gap-3 text-sm">
        <div>
            <dt class="text-gray-500">{{ __('ui.name') }}</dt>
            <dd class="font-medium text-gray-950 dark:text-white">{{ $company->name }}</dd>
        </div>
    </dl>

    <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">{{ __('drawer.users') }}</h3>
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
            <li class="py-2 text-gray-500">{{ __('ui.not_written') }}</li>
        @endforelse
    </ul>
</x-ui.drawer-panel>
