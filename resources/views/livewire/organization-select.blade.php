<div class="fi-topbar-org min-w-0 max-w-[14rem] shrink lg:max-w-[18rem]">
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
