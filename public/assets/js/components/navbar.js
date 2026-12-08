import { qs, on } from '../core/dom.js';

export function initNavbar() {
    const header = qs('[data-navbar]');
    const toggle = qs('[data-navbar-toggle]');
    const panel = qs('[data-navbar-panel]');

    if (!header) {
        return;
    }

    const syncScrollState = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 12);
    };

    syncScrollState();
    on(window, 'scroll', syncScrollState, { passive: true });

    if (!toggle || !panel) {
        return;
    }

    const setOpen = (isOpen) => {
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        panel.classList.toggle('is-open', isOpen);
        panel.hidden = !isOpen;
    };

    on(toggle, 'click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setOpen(!isOpen);
    });

    on(document, 'keydown', (event) => {
        if (event.key === 'Escape' && panel.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });

    on(window, 'resize', () => {
        if (window.innerWidth > 960 && panel.classList.contains('is-open')) {
            setOpen(false);
        }
    }, { passive: true });
}
