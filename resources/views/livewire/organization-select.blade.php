<div class="fi-topbar-org flex min-w-0 max-w-[16rem] shrink items-center gap-1 lg:max-w-[20rem]">
    <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-white/10" wire:click="openCurrentCompany" title="{{ __('drawer.company') }}" aria-label="{{ __('drawer.company') }}">
        <x-ui.icon name="building-office" />
    </button>
    <label class="sr-only" for="headerOrganizationSelector">Organisation</label>
    <select
        id="headerOrganizationSelector"
        class="organization-select2"
        wire:model.live="companyId"
    >
        @foreach ($companies as $company)
            <option value="{{ $company->id }}">{{ $company->name }}</option>
        @endforeach
    </select>
</div>
