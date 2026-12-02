<section class="space-y-6">
    <header class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ __('Delete Account') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
            </p>
        </div>
        <x-ui.icon-button tone="danger" tooltip="{{ __('Delete Account') }}" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
            <x-ui.icon name="trash" />
        </x-ui.icon-button>
    </header>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="relative p-6">
            @csrf
            @method('delete')

            <div class="absolute right-4 top-4 flex gap-1">
                <x-ui.icon-button type="submit" tone="danger" tooltip="{{ __('Delete Account') }}">
                    <x-ui.icon name="trash" />
                </x-ui.icon-button>
                <x-ui.icon-button type="button" tooltip="{{ __('Cancel') }}" x-on:click="$dispatch('close')">
                    <x-ui.icon name="x" />
                </x-ui.icon-button>
            </div>

            <h2 class="pr-20 text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

        </form>
    </x-modal>
</section>
