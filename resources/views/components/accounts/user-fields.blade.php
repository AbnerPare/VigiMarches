{{--
    Account form fields bound to name, email, password, role and companyId on the current Livewire component.
    lockRole   The group cannot change (own account).
    creating   The password is required.
--}}
@props([
    'roles',
    'companies',
    'lockRole' => false,
    'creating' => false,
])

<label class="block text-sm">
    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('Nom') }}</span>
    <x-ui.input class="mt-1" wire:model="name" required maxlength="120" />
    @error('name') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</label>
<label class="block text-sm">
    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('Courriel') }}</span>
    <x-ui.input class="mt-1" type="email" wire:model="email" required maxlength="180" />
    @error('email') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</label>
<label class="block text-sm">
    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('Mot de passe') }}</span>
    <x-ui.input class="mt-1" type="password" wire:model="password" autocomplete="new-password" placeholder="{{ $creating ? '' : __('Laisser vide pour le conserver') }}" />
    @error('password') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</label>
<label class="block text-sm">
    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('Groupe') }}</span>
    <select class="js-select2 mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="role" @disabled($lockRole)>
        @foreach ($roles as $role)
            <option value="{{ $role->slug }}">{{ $role->name }}</option>
        @endforeach
    </select>
    @error('role') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</label>
<label class="block text-sm">
    <span class="font-medium text-gray-700 dark:text-gray-200">{{ __('Entreprise') }}</span>
    <select class="js-select2 mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="companyId">
        <option value="">{{ __('Aucune') }}</option>
        @foreach ($companies as $company)
            <option value="{{ $company->id }}">{{ $company->name }}</option>
        @endforeach
    </select>
</label>
