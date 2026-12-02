{{-- Single confirmation modal of the app, driven by Alpine.store('vmConfirm') (see public/js/confirm-modal.js). --}}
<div
    x-data
    x-show="$store.vmConfirm.open"
    x-cloak
    class="vm-confirm"
    x-on:keydown.escape.prevent.stop="$store.vmConfirm.settle(false)"
>
    <div class="vm-confirm__overlay" x-show="$store.vmConfirm.open" x-transition.opacity x-on:click="$store.vmConfirm.settle(false)" aria-hidden="true"></div>

    <div
        class="vm-confirm__dialog"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="vm-confirm-title"
        aria-describedby="vm-confirm-message"
        x-show="$store.vmConfirm.open"
        x-transition
        x-trap="$store.vmConfirm.open"
    >
        <div class="vm-confirm__icon" x-bind:class="$store.vmConfirm.tone === 'warning' && 'vm-confirm__icon--warning'" aria-hidden="true">
            <svg x-show="$store.vmConfirm.tone !== 'warning'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
            <svg x-show="$store.vmConfirm.tone === 'warning'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>
        </div>

        <h2 id="vm-confirm-title" class="vm-confirm__title" x-text="$store.vmConfirm.title || @js(__('confirm.title'))"></h2>
        <p id="vm-confirm-message" class="vm-confirm__message" x-text="$store.vmConfirm.message || @js(__('confirm.message'))"></p>

        <div class="vm-confirm__actions">
            <button type="button" class="vm-confirm__button vm-confirm__button--cancel" x-on:click="$store.vmConfirm.settle(false)">
                {{ __('confirm.cancel') }}
            </button>
            <button
                type="button"
                class="vm-confirm__button"
                x-bind:class="$store.vmConfirm.tone === 'warning' ? 'vm-confirm__button--warning' : 'vm-confirm__button--danger'"
                x-on:click="$store.vmConfirm.settle(true)"
                x-text="$store.vmConfirm.confirmLabel || @js(__('confirm.delete'))"
            ></button>
        </div>
    </div>
</div>
