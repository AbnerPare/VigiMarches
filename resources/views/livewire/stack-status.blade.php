<div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($checks as $check)
        <div class="rounded-xl border border-zinc-200 bg-white px-4 py-3" x-data="{ open: false }">
            <button type="button" class="flex w-full items-center justify-between gap-3 text-left" x-on:click="open = ! open" aria-expanded="false" x-bind:aria-expanded="open.toString()">
                <span class="text-sm font-medium">{{ $check['label'] }}</span>
                <span @class([
                    'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                    'bg-emerald-50 text-emerald-800' => $check['ok'],
                    'bg-amber-50 text-amber-900' => ! $check['ok'],
                ])>{{ $check['ok'] ? 'Prêt' : 'À installer' }}</span>
            </button>
            <p class="mt-2 text-sm text-zinc-600" x-show="open" x-cloak>{{ $check['detail'] }}</p>
        </div>
    @endforeach
</div>
