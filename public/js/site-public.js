/**
 * Public landing page motion: smooth section links, scroll reveals, header state.
 */
function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function initMenu(root) {
    const button = root.querySelector('.vm-menu');
    if (!button) {
        return;
    }

    const openLabel = button.dataset.openLabel || 'Menu';
    const closeLabel = button.dataset.closeLabel || 'Fermer';

    button.addEventListener('click', () => {
        const open = root.classList.toggle('is-open');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.textContent = open ? closeLabel : openLabel;
    });
}

function closeMenu(root) {
    root.classList.remove('is-open');
    const button = root.querySelector('.vm-menu');
    if (button) {
        button.setAttribute('aria-expanded', 'false');
        button.textContent = button.dataset.openLabel || 'Menu';
    }
}

function initLocale() {
    const locale = document.getElementById('locale');
    if (!locale || !locale.form) {
        return;
    }

    locale.addEventListener('change', () => {
        locale.form.action = locale.value;
        locale.form.submit();
    });
}

function initNav(root) {
    const nav = document.getElementById('site-nav');
    if (!nav?.hasAttribute('data-home')) {
        return;
    }

    const links = [...nav.querySelectorAll('[data-section]')];
    const order = ['accueil', 'produit', 'sources', 'contact'];
    const bar = root.querySelector('.vm-bar');
    let locked = null;
    let lockTimer = 0;

    const setCurrent = (id) => {
        links.forEach((link) => {
            if (link.getAttribute('data-section') === id) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const lock = (id) => {
        locked = id;
        setCurrent(id);
        window.clearTimeout(lockTimer);
        lockTimer = window.setTimeout(() => {
            locked = null;
            sync();
        }, prefersReducedMotion() ? 0 : 1000);
    };

    const sync = () => {
        if (locked) {
            setCurrent(locked);
            return;
        }

        const offset = (bar?.offsetHeight || 0) + 24;
        let id = 'accueil';

        order.forEach((sectionId) => {
            const section = document.getElementById(sectionId);
            if (!section) {
                return;
            }
            if (section.getBoundingClientRect().top <= offset) {
                id = sectionId;
            }
        });

        setCurrent(id);
    };

    links.forEach((link) => {
        link.addEventListener('click', () => {
            const id = link.getAttribute('data-section');
            lock(id);
            closeMenu(root);
        });
    });

    window.addEventListener('hashchange', () => {
        const hash = window.location.hash.replace('#', '') || 'accueil';
        if (order.includes(hash)) {
            lock(hash);
        } else {
            sync();
        }
    });
    window.addEventListener('scroll', sync, { passive: true });

    const initial = window.location.hash.replace('#', '');
    if (order.includes(initial)) {
        lock(initial);
    } else {
        sync();
    }
}

function initSmoothAnchors(root) {
    root.querySelectorAll('a[href*="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const href = anchor.getAttribute('href') || '';
            const hashIndex = href.indexOf('#');
            if (hashIndex === -1) {
                return;
            }

            const hash = href.slice(hashIndex + 1);
            if (!hash) {
                return;
            }

            const target = document.getElementById(hash);
            if (!target) {
                return;
            }

            const samePage =
                href.startsWith('#') ||
                href.startsWith(window.location.pathname) ||
                href.startsWith(window.location.origin + window.location.pathname);

            if (!samePage) {
                return;
            }

            event.preventDefault();
            const top =
                target.getBoundingClientRect().top +
                window.scrollY -
                ((root.querySelector('.vm-bar')?.offsetHeight || 0) + 8);

            if (prefersReducedMotion()) {
                window.scrollTo(0, top);
            } else {
                window.scrollTo({ top, behavior: 'smooth' });
            }

            history.replaceState(null, '', `#${hash}`);
            closeMenu(root);
        });
    });
}

function initReveals(root) {
    const nodes = root.querySelectorAll('.vm-reveal');
    if (!nodes.length) {
        return;
    }

    const show = (node, delay = 0) => {
        window.setTimeout(() => node.classList.add('is-in'), delay);
    };

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        nodes.forEach((node) => show(node));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                const node = entry.target;
                const delay = Number.parseInt(getComputedStyle(node).getPropertyValue('--d'), 10) || 0;
                show(node, delay);
                observer.unobserve(node);
            });
        },
        { threshold: 0.14, rootMargin: '0px 0px -6% 0px' },
    );

    nodes.forEach((node) => observer.observe(node));
}

function initHeader(root) {
    const bar = root.querySelector('.vm-bar');
    if (!bar) {
        return;
    }

    const onScroll = () => {
        bar.classList.toggle('is-scrolled', window.scrollY > 12);
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

function initHeroSheet(root) {
    const items = root.querySelectorAll('.vm-sheet li');
    if (!items.length || prefersReducedMotion()) {
        items.forEach((item) => item.classList.add('is-in'));
        return;
    }

    items.forEach((item, index) => {
        item.style.setProperty('--d', `${80 + index * 90}ms`);
        window.setTimeout(() => item.classList.add('is-in'), 180 + index * 90);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('site-public');
    if (!root) {
        return;
    }

    initMenu(root);
    initLocale();
    initNav(root);
    initSmoothAnchors(root);
    initReveals(root);
    initHeader(root);
    initHeroSheet(root);
});
