(function () {
    'use strict';

    function bootSelect(select) {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
            return;
        }

        const $select = jQuery(select);

        if ($select.data('select2')) {
            return;
        }

        const organization = select.classList.contains('organization-select2');
        const emptyOption = Array.from(select.options).find(function (option) {
            return option.value === '';
        });
        const clearable = !organization
            && !select.multiple
            && !select.required
            && emptyOption !== undefined
            && select.dataset.select2Clear !== 'false';

        $select.select2({
            width: '100%',
            allowClear: clearable,
            placeholder: clearable ? { id: '', text: emptyOption.textContent.trim() } : undefined,
            minimumResultsForSearch: select.dataset.select2Search === 'false' ? Infinity : (organization ? 5 : 0),
            dropdownParent: jQuery(document.body),
            dropdownCssClass: organization ? 'organization-select2-dropdown' : 'filter-select2-dropdown',
            language: {
                noResults: function () {
                    return 'Aucun résultat';
                },
                searching: function () {
                    return 'Recherche…';
                },
                removeAllItems: function () {
                    return 'Effacer la sélection';
                },
            },
        });

        const container = $select.next('.select2-container');

        if (organization) {
            container.addClass('organization-select2');
        }

        $select.on('select2:select.vigimarches select2:clear.vigimarches', function () {
            this.dispatchEvent(new Event('change', { bubbles: true }));
        });

        // Clearing must not open the list right after (Select2 default).
        $select.on('select2:unselecting.vigimarches', function () {
            $select.data('vmSkipOpen', true);
        });

        $select.on('select2:opening.vigimarches', function (event) {
            if ($select.data('vmSkipOpen')) {
                $select.removeData('vmSkipOpen');
                event.preventDefault();
            }
        });

        $select.on('select2:open.vigimarches', function () {
            const search = document.querySelector('.select2-container--open .select2-search__field');

            if (search) {
                search.setAttribute('aria-label', 'Rechercher dans la liste');
                search.setAttribute('placeholder', 'Rechercher…');
            }
        });
    }

    function isEnhanced(el) {
        return el instanceof HTMLSelectElement
            && typeof jQuery !== 'undefined'
            && Boolean(jQuery(el).data('select2'));
    }

    function initSelects() {
        if (typeof jQuery === 'undefined') {
            return;
        }

        if (document.querySelector('.select2-container--open')) {
            return;
        }

        jQuery('.select2-container').each(function () {
            if (this.querySelector('.select2-dropdown')) {
                return;
            }

            const previous = this.previousElementSibling;

            if (!previous || previous.tagName !== 'SELECT' || !jQuery(previous).data('select2')) {
                jQuery(this).remove();
            }
        });

        document.querySelectorAll('select.organization-select2, select.js-select2').forEach(function (select) {
            const $select = jQuery(select);
            const container = select.nextElementSibling;
            const hasContainer = Boolean(container && container.classList.contains('select2-container'));
            let enhanced = Boolean($select.data('select2'));

            if (enhanced && (!hasContainer || !select.classList.contains('select2-hidden-accessible'))) {
                $select.off('.vigimarches');
                $select.removeData('select2');
                select.classList.remove('select2-hidden-accessible');
                select.removeAttribute('aria-hidden');
                select.removeAttribute('tabindex');
                select.removeAttribute('data-select2-id');

                if (hasContainer) {
                    container.remove();
                }

                enhanced = false;
            }

            const containerVisible = Boolean(
                enhanced
                && container
                && container.isConnected
                && container.getClientRects().length > 0
            );
            const visible = select.getClientRects().length > 0 || containerVisible;

            if (!visible) {
                if (enhanced) {
                    $select.select2('destroy');
                }

                return;
            }

            if (enhanced) {
                return;
            }

            bootSelect(select);
        });
    }

    function start() {
        initSelects();

        document.addEventListener('livewire:init', function () {
            if (!window.Livewire || typeof window.Livewire.hook !== 'function') {
                return;
            }

            window.Livewire.hook('morph.removing', function (payload) {
                const el = payload.el;

                if (!(el instanceof Element) || !el.classList.contains('select2-container')) {
                    return;
                }

                const previous = el.previousElementSibling;

                if (previous && previous.tagName === 'SELECT' && jQuery(previous).data('select2')) {
                    payload.skip();
                }
            });

            window.Livewire.hook('morph.updating', function (payload) {
                const el = payload.el;
                const toEl = payload.toEl;

                if (!isEnhanced(el) || !(toEl instanceof Element)) {
                    return;
                }

                toEl.classList.add('select2-hidden-accessible');
                toEl.setAttribute('aria-hidden', 'true');
                toEl.setAttribute('tabindex', '-1');

                if (el.hasAttribute('data-select2-id')) {
                    toEl.setAttribute('data-select2-id', el.getAttribute('data-select2-id'));
                }
            });

            window.Livewire.hook('morph.updated', function (payload) {
                const el = payload.el;

                if (isEnhanced(el)) {
                    jQuery(el).trigger('change.select2');
                }
            });

            window.Livewire.hook('commit', function (payload) {
                payload.succeed(function () {
                    queueMicrotask(initSelects);
                    requestAnimationFrame(function () {
                        requestAnimationFrame(initSelects);
                    });
                });
            });
        });

        document.addEventListener('livewire:navigated', initSelects);

        let scheduled = false;
        const observer = new MutationObserver(function (mutations) {
            const relevant = mutations.some(function (mutation) {
                const target = mutation.target;

                return !(target instanceof Element && target.closest('.select2-container, .select2-dropdown'));
            });

            if (!relevant || scheduled) {
                return;
            }

            scheduled = true;
            requestAnimationFrame(function () {
                scheduled = false;
                initSelects();
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });
        ['mousedown', 'mouseup', 'click'].forEach(function (type) {
            document.addEventListener(type, function (event) {
                const target = event.target;

                if (target instanceof Element && target.closest('.select2-container') && target.closest('label')) {
                    event.preventDefault();
                }
            }, true);
        });

        document.addEventListener('click', function (event) {
            const target = event.target;

            if (target instanceof Element && target.closest('.select2-container, .select2-dropdown')) {
                return;
            }

            const label = target instanceof Element ? target.closest('label') : null;
            const enhancedSelect = label ? label.querySelector('select.select2-hidden-accessible') : null;

            if (enhancedSelect && isEnhanced(enhancedSelect)) {
                event.preventDefault();

                if (target !== enhancedSelect) {
                    jQuery(enhancedSelect).select2('open');
                }

                return;
            }

            requestAnimationFrame(function () {
                requestAnimationFrame(initSelects);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
