(function () {
    'use strict';

    /*
     * Confirmation modal shared by the whole app (Performerp confirm-delete modal).
     *
     * Declarative: any clickable element with data-vm-confirm="message" asks first, then replays its click
     * (wire:click, x-on:click, links) only once confirmed. Optional: data-vm-confirm-title,
     * data-vm-confirm-label, data-vm-confirm-tone ("danger" | "warning").
     *
     * Script: Alpine.store('vmConfirm').ask({ title, message, confirmLabel, tone }) resolves to true or false.
     */

    const PASSED = 'vmConfirmPassed';

    function registerStore(Alpine) {
        Alpine.store('vmConfirm', {
            open: false,
            title: '',
            message: '',
            confirmLabel: '',
            tone: 'danger',
            resolver: null,

            ask(options = {}) {
                this.settle(false);
                this.title = String(options.title || '');
                this.message = String(options.message || '');
                this.confirmLabel = String(options.confirmLabel || '');
                this.tone = options.tone === 'warning' ? 'warning' : 'danger';
                this.open = true;

                return new Promise((resolve) => {
                    this.resolver = resolve;
                });
            },

            settle(confirmed) {
                const resolve = this.resolver;

                this.resolver = null;
                this.open = false;

                if (resolve) {
                    resolve(Boolean(confirmed));
                }
            },
        });

        Alpine.magic('vmConfirm', () => (options) => Alpine.store('vmConfirm').ask(options));
    }

    function interceptClick(event) {
        const trigger = event.target instanceof Element ? event.target.closest('[data-vm-confirm]') : null;

        if (! trigger || trigger.disabled || trigger.getAttribute('aria-disabled') === 'true') {
            return;
        }

        if (trigger.dataset[PASSED] === '1') {
            delete trigger.dataset[PASSED];

            return;
        }

        const store = window.Alpine?.store('vmConfirm');

        if (! store) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        store.ask({
            title: trigger.dataset.vmConfirmTitle,
            message: trigger.dataset.vmConfirm,
            confirmLabel: trigger.dataset.vmConfirmLabel,
            tone: trigger.dataset.vmConfirmTone,
        }).then((confirmed) => {
            if (! confirmed || ! trigger.isConnected) {
                return;
            }

            trigger.dataset[PASSED] = '1';
            trigger.click();
        });
    }

    document.addEventListener('alpine:init', () => registerStore(window.Alpine));
    document.addEventListener('click', interceptClick, true);
})();
