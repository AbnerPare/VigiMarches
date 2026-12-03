<div>
    <x-ui.page-header heading="{{ __('nav.entreprises') }}" :badge="trans_choice('companies.count', $companies->total(), ['count' => $companies->total()])">
        <x-slot:actions>
            @can('parametres.lire')
                <x-ui.icon-button tooltip="{{ __('screens.settings_back') }}" href="{{ route('settings') }}">
                    <x-ui.icon name="arrow-left" />
                </x-ui.icon-button>
            @endcan
            @can('entreprises.ecrire')
                <x-ui.icon-button tooltip="{{ __('companies.create') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">{{ __('companies.intro') }}</p>

    @if ($status && ! $drawer)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10" role="status">{{ $status }}</p>
    @endif

    <x-ui.list-toolbar class="mt-4">
        <x-slot:tools>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('ui.search') }}" />
            </label>
        </x-slot:tools>
    </x-ui.list-toolbar>

    <x-ui.panel class="mt-4" flush>
        <x-ui.list :layout="$this->lists['companies']">
            @forelse ($companies as $company)
                @php $logoUrl = $company->logoUrl(); @endphp
                <x-ui.list-row wire:key="company-{{ $company->id }}" :class="Arr::toCssClasses(['bg-green-50/60 dark:bg-green-900/10' => $drawer && $editingId === $company->id])">
                    <x-slot:primary>
                        <x-ui.list-cell col="name">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="" class="size-9 shrink-0 rounded-lg bg-white object-contain ring-1 ring-gray-950/10 dark:ring-white/10">
                                @else
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" aria-hidden="true">{{ $company->initials() }}</span>
                                @endif
                                <div class="min-w-0">
                                    <button type="button" class="truncate text-left font-medium text-gray-950 hover:underline dark:text-white" wire:click="edit({{ $company->id }})">{{ $company->name }}</button>
                                    @if (filled($company->legal_name) || filled($company->legal_form))
                                        <div class="truncate text-gray-500">{{ collect([$company->legal_name, $company->legal_form])->filter()->implode(' — ') }}</div>
                                    @endif
                                </div>
                            </div>
                        </x-ui.list-cell>
                    </x-slot:primary>
                    <x-ui.list-cell col="registry">
                        @if (filled($company->ifu) || filled($company->rccm))
                            @if (filled($company->ifu))<div>IFU {{ $company->ifu }}</div>@endif
                            @if (filled($company->rccm))<div class="text-gray-500">RCCM {{ $company->rccm }}</div>@endif
                        @else
                            {{ __('ui.not_written') }}
                        @endif
                    </x-ui.list-cell>
                    <x-ui.list-cell col="contact">
                        @if (filled($company->city) || filled($company->phone) || filled($company->email))
                            <div>{{ collect([$company->city, $company->phone])->filter()->implode(' · ') }}</div>
                            @if (filled($company->email))<div class="truncate text-gray-500">{{ $company->email }}</div>@endif
                        @else
                            {{ __('ui.not_written') }}
                        @endif
                    </x-ui.list-cell>
                    <x-ui.list-cell col="users">{{ $company->users_count }}</x-ui.list-cell>
                    <x-slot:actions>
                        <x-ui.icon-button tooltip="{{ auth()->user()?->can('entreprises.ecrire') ? __('companies.edit') : __('companies.view') }}" wire:click="edit({{ $company->id }})">
                            <x-ui.icon :name="auth()->user()?->can('entreprises.ecrire') ? 'pencil' : 'document'" />
                        </x-ui.icon-button>
                        @can('entreprises.supprimer')
                            @unless ($company->isDefault())
                                <x-ui.icon-button tone="danger" tooltip="{{ __('companies.delete') }}" wire:click="delete({{ $company->id }})" data-vm-confirm="{{ __('companies.delete_message', ['name' => $company->name]) }}" data-vm-confirm-title="{{ __('companies.delete') }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.icon-button>
                            @endunless
                        @endcan
                    </x-slot:actions>
                </x-ui.list-row>
            @empty
                <x-ui.empty>{{ __('companies.empty') }}</x-ui.empty>
            @endforelse
        </x-ui.list>
        <x-ui.pagination :paginator="$companies" />
    </x-ui.panel>

    @if ($drawer)
        @php
            $showUsers = $editing && in_array('users', $linked, true);
            $previewUrl = null;

            if ($logo && ! $errors->has('logo')) {
                try {
                    $previewUrl = $logo->temporaryUrl();
                } catch (\Throwable) {
                    $previewUrl = null;
                }
            }

            $currentLogo = $previewUrl ?? $editing?->logoUrl();
            $sections = [
                'identity' => ['name', 'legal_name', 'legal_form', 'ifu', 'rccm', 'tax_regime'],
                'contacts' => ['address', 'city', 'phone', 'email', 'website'],
                'representative' => ['representative_name', 'representative_title'],
                'bank' => ['bank_name', 'bank_account'],
            ];
            $inputTypes = ['email' => 'email', 'website' => 'url', 'phone' => 'tel'];
        @endphp
        <x-ui.drawer
            wire:key="company-drawer"
            :title="$editingId ? ($canWrite ? __('companies.edit') : __('companies.view')) : __('companies.create')"
            :subtitle="$editing?->name"
            close="$wire.closeDrawer()"
            save="save"
            :can-save="$canWrite"
            save-key="entreprises"
            :panels="1 + count($linked)"
        >
            <x-slot:linked>
                @if ($showUsers)
                    <x-ui.drawer-panel
                        wire:key="company-linked-users"
                        :title="__('drawer.users')"
                        :subtitle="$editing->name"
                        close="closeLinked('users')"
                        :href="auth()->user()?->can('comptes.lire') ? route('accounts') : null"
                    >
                        @forelse ($editing->users as $member)
                            <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-2 text-sm dark:border-white/10">
                                <div class="min-w-0">
                                    @can('comptes.ecrire')
                                        <a href="{{ route('accounts', ['compte' => $member->id]) }}" class="font-medium text-gray-950 hover:underline dark:text-white">{{ $member->name }}</a>
                                    @else
                                        <span class="font-medium text-gray-950 dark:text-white">{{ $member->name }}</span>
                                    @endcan
                                    <div class="truncate text-gray-500">{{ $member->email }}</div>
                                </div>
                                <x-ui.badge>{{ $member->roleLabel() }}</x-ui.badge>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('companies.no_users') }}</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>

            <x-slot:rail>
                @if ($editing)
                    <x-ui.drawer-rail-button icon="users" :label="__('drawer.users')" :count="$editing->users->count()" :active="$showUsers" wire:click="toggleLinked('users')" />
                    @can('entreprises.supprimer')
                        @unless ($editing->isDefault())
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('companies.delete')" wire:click="delete({{ $editing->id }})" data-vm-confirm="{{ __('companies.delete_message', ['name' => $editing->name]) }}" data-vm-confirm-title="{{ __('companies.delete') }}" />
                        @endunless
                    @endcan
                @endif
            </x-slot:rail>

            @if ($status)
                <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
            @endif

            <form id="company-form" class="grid gap-4" wire:submit="save">
                <fieldset class="grid gap-4" @disabled(! $canWrite)>
                    <section class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-950 dark:ring-white/10" aria-labelledby="company-section-display">
                        <h3 id="company-section-display" class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('companies.sections.display') }}</h3>
                        <p class="mt-1 text-xs text-gray-500">{{ __('companies.logo_hint') }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            @if ($currentLogo)
                                <img src="{{ $currentLogo }}" alt="{{ __('companies.fields.logo') }}" class="h-16 w-16 rounded-lg bg-white object-contain p-1 ring-1 ring-gray-950/10 dark:ring-white/10">
                            @else
                                <span class="flex h-16 w-16 items-center justify-center rounded-lg bg-gray-100 text-lg font-semibold text-gray-500 dark:bg-white/10" aria-hidden="true">{{ $editing?->initials() ?? '?' }}</span>
                            @endif
                            <div class="grid gap-2">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    <span class="sr-only">{{ __('companies.fields.logo') }}</span>
                                    <input class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-white/10 dark:file:text-white" type="file" accept="image/png,image/jpeg,image/webp" wire:model="logo">
                                </label>
                                <span wire:loading wire:target="logo" class="text-xs text-gray-500">{{ __('companies.logo_uploading') }}</span>
                                @if ($canWrite && $editing?->logo_path && ! $logo)
                                    <button type="button" class="justify-self-start text-xs font-medium text-red-600 hover:underline" wire:click="removeLogo" data-vm-confirm="{{ __('companies.remove_logo_message') }}" data-vm-confirm-title="{{ __('companies.remove_logo') }}">{{ __('companies.remove_logo') }}</button>
                                @endif
                            </div>
                        </div>
                        @error('logo') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </section>

                    @foreach ($sections as $section => $fields)
                        <section class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-950 dark:ring-white/10" aria-labelledby="company-section-{{ $section }}">
                            <h3 id="company-section-{{ $section }}" class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('companies.sections.'.$section) }}</h3>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach ($fields as $field)
                                    <div @class(['sm:col-span-2' => in_array($field, ['name', 'legal_name', 'address', 'tax_regime'], true)])>
                                        <x-ui.field :label="__('companies.fields.'.$field).($field === 'name' ? ' *' : '')">
                                            <x-ui.input
                                                :type="$inputTypes[$field] ?? 'text'"
                                                wire:model="form.{{ $field }}"
                                                :required="$field === 'name'"
                                                :placeholder="Lang::has('companies.placeholders.'.$field) ? __('companies.placeholders.'.$field) : null"
                                            />
                                        </x-ui.field>
                                        @error('form.'.$field) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </fieldset>
                @if ($editing)
                    <p class="text-xs text-gray-500">
                        {{ __('companies.profile_hint') }}
                        @can('qualification.lire')
                            <a class="font-medium text-gray-700 underline dark:text-gray-300" href="{{ url('/qualification') }}">{{ __('nav.qualification') }}</a>
                        @endcan
                    </p>
                @endif
            </form>
        </x-ui.drawer>
    @endif
</div>
