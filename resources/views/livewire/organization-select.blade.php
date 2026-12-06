<div class="fi-topbar-org flex min-w-0 max-w-[16rem] shrink items-center gap-1 lg:max-w-[20rem]">
    <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-white/10" wire:click="openCurrentCompany" title="{{ __('drawer.company') }}" aria-label="{{ __('drawer.company') }}">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="" class="size-7 rounded-md bg-white object-contain ring-1 ring-gray-950/10 dark:ring-white/10">
        @else
            <x-ui.icon name="building-office" />
        @endif
    </button>
    <label class="sr-only" for="headerOrganizationSelector">{{ __('Organisation') }}</label>
    <select
        id="headerOrganizationSelector"
        class="organization-select2"
        wire:model.live="companyId"
    >
        @foreach ($companies as $company)
            <option value="{{ $company->id }}" @selected($company->id === $companyId)>{{ $company->name }}</option>
        @endforeach
    </select>
</div>
