<x-ui.drawer-panel
    :title="__('drawer.notice')"
    :subtitle="$notice->object"
    close="$parent.closeLinked('notice')"
    :href="route('notices', ['avis' => $notice->id])"
    data-drawer-related
>
    @include('livewire.drawers.notice-fields', ['notice' => $notice])

    <div class="mt-6 space-y-4 text-sm">
        @include('livewire.drawers.notice-links')
    </div>
</x-ui.drawer-panel>
