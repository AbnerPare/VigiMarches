<x-layouts.app title="{{ __('ui.profile') }}">
    <x-ui.page-header heading="{{ __('ui.profile') }}" />
    <p class="mt-3 max-w-2xl text-zinc-600">{{ auth()->user()->roleLabel() }}</p>
    <div class="mt-8 space-y-6">
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            @include('profile.partials.update-profile-information-form')
        </section>
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            @include('profile.partials.update-password-form')
        </section>
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-layouts.app>
