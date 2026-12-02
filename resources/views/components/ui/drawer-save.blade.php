{{-- Performerp save split: last used action stays in front, the chevron offers the other one. Needs a vmDrawer scope. --}}
@php
    $check = 'M5 13l4 4L19 7';
    $cross = 'M16.5 15.5l4 4m0-4-4 4';
    $spin = 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15';
@endphp

<div class="vm-drawer__split" role="group" aria-label="{{ __('drawer.save_options') }}">
    <button
        type="button"
        class="vm-drawer__split-action"
        x-show="preferred === 'save'"
        x-on:click="runSave(false)"
        x-bind:disabled="saving"
        title="{{ __('drawer.save') }}"
        aria-label="{{ __('drawer.save') }}"
        data-drawer-save
    >
        <span class="vm-drawer__save-icon" aria-hidden="true">
            <svg x-show="! saving" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $check }}" /></svg>
            <svg x-show="saving" x-cloak class="animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $spin }}" /></svg>
        </span>
    </button>

    <button
        type="button"
        class="vm-drawer__split-action"
        x-show="preferred === 'save_and_close'"
        x-cloak
        x-on:click="runSave(true)"
        x-bind:disabled="saving"
        title="{{ __('drawer.save_and_close') }}"
        aria-label="{{ __('drawer.save_and_close') }}"
        data-drawer-save-and-close
    >
        <span class="vm-drawer__save-icon" aria-hidden="true">
            <svg x-show="! saving" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $check }}" /></svg>
            <svg x-show="! saving" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $cross }}" /></svg>
            <svg x-show="saving" x-cloak class="animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $spin }}" /></svg>
        </span>
    </button>

    <button
        type="button"
        class="vm-drawer__split-action"
        x-ref="saveTrigger"
        x-on:click.stop="toggleMenu()"
        x-bind:disabled="saving"
        title="{{ __('drawer.save_options') }}"
        aria-label="{{ __('drawer.save_options') }}"
        aria-haspopup="menu"
        x-bind:aria-expanded="menuOpen ? 'true' : 'false'"
    >
        <x-ui.icon name="chevron-down" class="vm-drawer__chevron" />
    </button>

    <div
        class="vm-drawer__menu"
        x-show="menuOpen"
        x-cloak
        x-transition.opacity.duration.100ms
        x-bind:style="menuStyle"
        x-on:click.outside="menuOpen = false"
        x-on:resize.window="menuOpen && positionMenu()"
        role="menu"
        aria-label="{{ __('drawer.save_options') }}"
    >
        <button type="button" role="menuitem" class="vm-drawer__menu-item" x-show="preferred === 'save_and_close'" x-on:click="runSave(false)">
            <span class="vm-drawer__save-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $check }}" /></svg>
            </span>
            <span>{{ __('drawer.save') }}</span>
        </button>
        <button type="button" role="menuitem" class="vm-drawer__menu-item" x-show="preferred === 'save'" x-on:click="runSave(true)">
            <span class="vm-drawer__save-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $check }}" /></svg>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $cross }}" /></svg>
            </span>
            <span>{{ __('drawer.save_and_close') }}</span>
        </button>
    </div>
</div>
