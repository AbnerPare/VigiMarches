<div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($checks as $check)
        <div class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3" title="{{ $check['detail'] }}">
            <span class="text-sm font-medium">{{ $check['label'] }}</span>
            <span @class([
                'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                'bg-emerald-50 text-emerald-800' => $check['ok'],
                'bg-amber-50 text-amber-900' => ! $check['ok'],
            ])>{{ $check['ok'] ? 'Prêt' : 'À installer' }}</span>
        </div>
    @endforeach
</div>
