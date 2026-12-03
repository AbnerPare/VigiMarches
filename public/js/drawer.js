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

    /* Widths between drawers: one flex-grow per drawer key, kept per screen. */
    const SIZE_PREFIX = 'vigimarches-drawer-sizes:';
    const MIN_PANEL_WIDTH = 288;
    const KEY_STEP = 24;

    function readSizes(key) {
        try {
            const sizes = JSON.parse(localStorage.getItem(SIZE_PREFIX + key) || '{}');

            return sizes && typeof sizes === 'object' && ! Array.isArray(sizes) ? sizes : {};
        } catch (error) {
            return {};
        }
    }

    function writeSizes(key, sizes) {
        try {
            if (Object.keys(sizes).length === 0) {
                localStorage.removeItem(SIZE_PREFIX + key);
            } else {
                localStorage.setItem(SIZE_PREFIX + key, JSON.stringify(sizes));
            }
        } catch (error) {
            // Private mode or full storage: the widths last until the page reloads.
        }
    }

    function sizeKeyOf(root) {
        return root.dataset.drawerSizeKey || 'default';
    }

    function panelsOf(root) {
        const row = root.querySelector('[data-drawer-panels]');

        return row ? Array.from(row.querySelectorAll(':scope > .vm-drawer__panel')) : [];
    }

    function sizesOf(root) {
        root._vmSizes ??= readSizes(sizeKeyOf(root));

        return root._vmSizes;
    }

    function applySizes(root) {
        const sizes = sizesOf(root);
        const panels = panelsOf(root);
        const known = panels
            .map((panel) => Number(sizes[panel.dataset.drawerKey]))
            .filter((value) => Number.isFinite(value) && value > 0);
        const fallback = known.length > 0 ? known.reduce((sum, value) => sum + value, 0) / known.length : null;

        panels.forEach((panel) => {
            const stored = Number(sizes[panel.dataset.drawerKey]);
            const grow = Number.isFinite(stored) && stored > 0 ? stored : fallback;
            const next = grow === null ? '' : String(Math.round(grow * 100) / 100);

            if (panel.style.getPropertyValue('--vm-panel-grow') === next) {
                return;
            }

            if (next === '') {
                panel.style.removeProperty('--vm-panel-grow');
            } else {
                panel.style.setProperty('--vm-panel-grow', next);
            }
        });

        root.querySelectorAll('[data-drawer-resize]').forEach((handle) => {
            const panel = handle.closest('.vm-drawer__panel');
            const index = panels.indexOf(panel);
            const hasNeighbour = index !== -1 && index < panels.length - 1;

            handle.hidden = ! hasNeighbour;

            if (hasNeighbour) {
                const left = panel.getBoundingClientRect().width;
                const right = panels[index + 1].getBoundingClientRect().width;
                const share = left + right > 0 ? Math.round(left / (left + right) * 100) : 50;

                if (handle.getAttribute('aria-valuenow') !== String(share)) {
                    handle.setAttribute('aria-valuemin', '0');
                    handle.setAttribute('aria-valuemax', '100');
                    handle.setAttribute('aria-valuenow', String(share));
                }
            }
        });
    }

    /**
     * Move the border between a drawer and the next one by `delta` pixels, both staying usable.
     */
    function resizeBetween(root, panels, widths, index, delta) {
        const pair = widths[index] + widths[index + 1];
        const minimum = Math.min(MIN_PANEL_WIDTH, pair / 2);
        const left = Math.max(minimum, Math.min(pair - minimum, widths[index] + delta));
        const sizes = sizesOf(root);

        panels.forEach((panel, position) => {
            const width = position === index ? left : position === index + 1 ? pair - left : widths[position];
            sizes[panel.dataset.drawerKey] = Math.max(1, Math.round(width));
        });

        applySizes(root);
    }

    function resizeContext(handle) {
        const root = handle.closest('[data-vm-drawer]');
        const panel = handle.closest('.vm-drawer__panel');

        if (! root || ! panel) {
            return null;
        }

        const panels = panelsOf(root);
        const index = panels.indexOf(panel);

        if (index === -1 || index >= panels.length - 1) {
            return null;
        }

        return { root, panels, index, widths: panels.map((item) => item.getBoundingClientRect().width) };
    }

    document.addEventListener('pointerdown', (event) => {
        const handle = event.target.closest?.('[data-drawer-resize]');

        if (! handle || event.button !== 0) {
            return;
        }

        const context = resizeContext(handle);

        if (! context) {
            return;
        }

        event.preventDefault();
        const startX = event.clientX;
        handle.classList.add('vm-drawer__resize--active');
        document.documentElement.classList.add('vm-drawer-resizing');

        const onMove = (move) => {
            resizeBetween(context.root, context.panels, context.widths, context.index, move.clientX - startX);
        };
        const onEnd = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onEnd);
            window.removeEventListener('pointercancel', onEnd);
            handle.classList.remove('vm-drawer__resize--active');
            document.documentElement.classList.remove('vm-drawer-resizing');
            writeSizes(sizeKeyOf(context.root), sizesOf(context.root));
        };

        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onEnd);
        window.addEventListener('pointercancel', onEnd);
    });

    document.addEventListener('keydown', (event) => {
        const handle = event.target.closest?.('[data-drawer-resize]');

        if (! handle || ! ['ArrowLeft', 'ArrowRight'].includes(event.key)) {
            return;
        }

        const context = resizeContext(handle);

        if (! context) {
            return;
        }

        event.preventDefault();
        const step = (event.shiftKey ? 4 : 1) * KEY_STEP;
        resizeBetween(context.root, context.panels, context.widths, context.index, event.key === 'ArrowLeft' ? -step : step);
        writeSizes(sizeKeyOf(context.root), sizesOf(context.root));
    });

    document.addEventListener('dblclick', (event) => {
        const handle = event.target.closest?.('[data-drawer-resize]');
        const root = handle?.closest('[data-vm-drawer]');

        if (! root) {
            return;
        }

        root._vmSizes = {};
        writeSizes(sizeKeyOf(root), {});
        applySizes(root);
    });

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

                const row = this.$root.querySelector('[data-drawer-panels]');

                if (row) {
                    // Livewire morphs drop the inline widths; put them back before the next paint.
                    this._sizeObserver = new MutationObserver((mutations) => {
                        if (mutations.some((mutation) => mutation.target === row || mutation.target.parentElement === row)) {
                            applySizes(this.$root);
                        }
                    });
                    this._sizeObserver.observe(row, { childList: true, attributes: true, attributeFilter: ['style', 'data-drawer-key'], subtree: true });
                    this.$nextTick(() => applySizes(this.$root));
                }
            },

            destroy() {
                window.removeEventListener('vm-drawer-preference', this._onPreference);
                this._fieldObserver?.disconnect();
                this._sizeObserver?.disconnect();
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
