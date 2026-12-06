<x-guest-layout :title="__('Vérifier le courriel')">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ __('Vérifier le courriel') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Un lien a été envoyé. Vous pouvez en demander un autre.') }}</p>
        </div>
        <div class="flex gap-1">
            <x-ui.icon-button type="submit" form="verify-form" :tooltip="__('Renvoyer')">
                <x-ui.icon name="send" />
            </x-ui.icon-button>
            <x-ui.icon-button type="submit" form="logout-form" :tooltip="__('Quitter')">
                <x-ui.icon name="arrow-right" />
            </x-ui.icon-button>
        </div>
    </div>
    @if (session('status') === 'verification-link-sent')
        <p class="mt-4 text-sm text-emerald-800">{{ __('Un nouveau lien vient d’être envoyé.') }}</p>
    @endif
    <form id="verify-form" method="POST" action="{{ route('verification.send') }}">@csrf</form>
    <form id="logout-form" method="POST" action="{{ route('logout') }}">@csrf</form>
</x-guest-layout>
