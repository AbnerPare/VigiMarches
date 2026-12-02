(function () {
    'use strict';

    const PREFERENCE_PREFIX = 'vigimarches-drawer-save:';
    const openDrawers = new Set();
    let sequence = 0;

    function readPreference(key) {
        try {
            return localStorage.getItem(PREFERENCE_PREFIX + key) === 'save_and_close' ? 'save_and_close' : 'save';
        } catch (error) {
            return 'save';
        }
    }

    function writePreference(key, action) {
        try {
            localStorage.setItem(PREFERENCE_PREFIX + key, action);
        } catch (error) {
            // Private mode or full storage: keep the in-memory choice.
        }

        window.dispatchEvent(new CustomEvent('vm-drawer-preference', { detail: { key, action } }));
    }

    function syncScrollLock() {
        document.documentElement.classList.toggle('vm-drawer-locked', openDrawers.size > 0);
    }

    function registerDrawer(Alpine) {
        Alpine.data('vmDrawer', (config = {}) => ({
            uid: 'vm-drawer-' + (++sequence),
            key: String(config.key || 'default'),
            save: typeof config.save === 'string' && config.save !== '' ? config.save : null,
            confirmMessage: String(config.confirm || ''),
            confirmTitle: String(config.confirmTitle || ''),
            confirmLabel: String(config.confirmLabel || ''),
            isOpen: false,
            saving: false,
            menuOpen: false,
            menuStyle: '',
            preferred: 'save',
            fieldQuery: '',
            matchCount: null,

            init() {
                this.preferred = readPreference(this.key);
                this._onPreference = (event) => {
                    if (event.detail?.key === this.key) {
                        this.preferred = event.detail.action === 'save_and_close' ? 'save_and_close' : 'save';
                    }
                };
                window.addEventListener('vm-drawer-preference', this._onPreference);

                const body = this.$root.querySelector('[data-drawer-body]');

                if (body) {
                    this._fieldObserver = new MutationObserver(() => {
                        if (this.fieldQuery !== '') {
                            requestAnimationFrame(() => this.filterFields());
                        }
                    });
                    this._fieldObserver.observe(body, { childList: true, subtree: true });
                }
            },

            destroy() {
                window.removeEventListener('vm-drawer-preference', this._onPreference);
                this._fieldObserver?.disconnect();
                openDrawers.delete(this.uid);
                syncScrollLock();
            },

            setOpen(open) {
                const wasOpen = this.isOpen;
                this.isOpen = Boolean(open);

                if (this.isOpen) {
                    openDrawers.add(this.uid);
                } else {
                    openDrawers.delete(this.uid);
                    this.menuOpen = false;
                }

                syncScrollLock();

                if (this.isOpen && ! wasOpen) {
                    this.$nextTick(() => this.focusFirstField());
                }
            },

            focusFirstField() {
                const field = this.$root.querySelector(
                    '[data-drawer-main] [data-drawer-body] input:not([type=hidden]):not([disabled]), '
                    + '[data-drawer-main] [data-drawer-body] textarea:not([disabled])'
                );

                field?.focus({ preventScroll: true });
            },

            isDirty() {
                try {
                    return Boolean(this.$wire?.$dirty?.());
                } catch (error) {
                    return false;
                }
            },

            requestClose(force = false) {
                if (! this.isOpen) {
                    return;
                }

                if (! force && this.confirmMessage !== '' && this.isDirty()) {
                    const confirmModal = window.Alpine?.store('vmConfirm');
                    const ask = confirmModal
                        ? confirmModal.ask({
                            title: this.confirmTitle,
                            message: this.confirmMessage,
                            confirmLabel: this.confirmLabel,
                            tone: 'warning',
                        })
                        : Promise.resolve(window.confirm(this.confirmMessage));

                    ask.then((confirmed) => {
                        if (confirmed) {
                            this.requestClose(true);
                        }
                    });

                    return;
                }

                this.menuOpen = false;
                this.clearFieldSearch();
                this.$dispatch('vm-drawer-close');
            },

            onEscape(event) {
                if (! this.isOpen || event.defaultPrevented || window.Alpine?.store('vmConfirm')?.open || document.querySelector('.select2-container--open')) {
                    return;
                }

                if (this.menuOpen) {
                    this.menuOpen = false;

                    return;
                }

                const outerClose = this.$root.querySelector('[data-drawer-linked] .vm-drawer__close');

                if (outerClose) {
                    event.preventDefault();
                    outerClose.click();

                    return;
                }

                this.requestClose();
            },

            onSaveShortcut(event) {
                if (! this.isOpen) {
                    return;
                }

                const focusedPanel = document.activeElement?.closest?.('[data-drawer-linked]');

                if (focusedPanel && this.$root.contains(focusedPanel)) {
                    const panelSave = focusedPanel.querySelector('.vm-drawer__icon-btn--success');

                    event.preventDefault();
                    panelSave?.click();

                    return;
                }

                if (this.save === null) {
                    return;
                }

                event.preventDefault();
                this.runSave(this.preferred === 'save_and_close');
            },

            async runSave(closeAfter = false) {
                if (this.save === null || this.saving) {
                    return;
                }

                const action = closeAfter ? 'save_and_close' : 'save';
                this.preferred = action;
                writePreference(this.key, action);
                this.menuOpen = false;

                const form = this.$root.querySelector('[data-drawer-main] [data-drawer-body] form');

                if (form) {
                    this.clearFieldSearch();

                    if (! form.reportValidity()) {
                        return;
                    }
                }

                this.saving = true;

                try {
                    await this.$wire.$call(this.save);
                } finally {
                    this.saving = false;
                }

                const failed = Boolean(this.$wire.$errors?.any?.());

                if (closeAfter && ! failed) {
                    this.requestClose(true);
                }
            },

            toggleMenu() {
                this.menuOpen = ! this.menuOpen;

                if (this.menuOpen) {
                    this.$nextTick(() => this.positionMenu());
                }
            },

            positionMenu() {
                const trigger = this.$refs.saveTrigger;

                if (! trigger) {
                    return;
                }

                const rect = trigger.getBoundingClientRect();
                const width = 224;
                const left = Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8));
                const top = Math.min(rect.bottom + 4, window.innerHeight - 8);
                this.menuStyle = `top:${top}px;left:${left}px;width:${width}px;`;
            },

            fieldRows() {
                const body = this.$root.querySelector('[data-drawer-main] [data-drawer-body]');

                if (! body) {
                    return [];
                }

                const scope = body.querySelector('form') || body;

                return Array.from(scope.children).filter((row) => ! row.matches('[data-drawer-search-ignore], script, template'));
            },

            filterFields() {
                const query = this.fieldQuery.trim().toLowerCase();
                let matches = 0;

                this.fieldRows().forEach((row) => {
                    const visible = query === '' || row.innerText.toLowerCase().includes(query);
                    row.classList.toggle('vm-drawer__field--hidden', ! visible);
                    matches += visible ? 1 : 0;
                });

                this.matchCount = query === '' ? null : matches;
            },

            clearFieldSearch() {
                if (this.fieldQuery === '' && this.matchCount === null) {
                    return;
                }

                this.fieldQuery = '';
                this.filterFields();
            },
        }));
    }

    if (window.Alpine) {
        registerDrawer(window.Alpine);
    } else {
        document.addEventListener('alpine:init', () => registerDrawer(window.Alpine));
    }
})();
