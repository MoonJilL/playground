import { qs, qsa, on } from '../core/dom.js';

function initAdminSidebar() {
    const sidebar = qs('[data-admin-sidebar]');
    const toggle = qs('[data-admin-sidebar-toggle]');
    const closeBtn = qs('[data-admin-sidebar-close]');
    const backdrop = qs('[data-admin-backdrop]');

    if (!sidebar || !toggle) {
        return;
    }

    const setOpen = (open) => {
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) {
            backdrop.hidden = !open;
        }
    };

    on(toggle, 'click', () => setOpen(!sidebar.classList.contains('is-open')));
    if (closeBtn) {
        on(closeBtn, 'click', () => {
            setOpen(false);
            toggle.focus();
        });
    }
    if (backdrop) {
        on(backdrop, 'click', () => setOpen(false));
    }
    on(document, 'keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
    on(window, 'resize', () => {
        if (window.innerWidth > 960 && sidebar.classList.contains('is-open')) {
            setOpen(false);
        }
    }, { passive: true });
}

function initConfirmModal() {
    const modal = qs('[data-admin-confirm-modal]');
    if (!modal) {
        return;
    }

    const heading = qs('[data-confirm-heading]', modal);
    const body = qs('[data-confirm-body]', modal);
    const cancelBtn = qs('[data-confirm-cancel]', modal);
    const acceptBtn = qs('[data-confirm-accept]', modal);

    let pendingForm = null;
    let lastTrigger = null;

    const closeModal = () => {
        modal.classList.remove('is-open');
        window.setTimeout(() => {
            if (!modal.classList.contains('is-open')) {
                modal.hidden = true;
            }
        }, 200);
        pendingForm = null;
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    };

    qsa('[data-confirm-form]').forEach((form) => {
        on(form, 'submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }
            event.preventDefault();
            pendingForm = form;
            lastTrigger = document.activeElement;

            if (heading) {
                heading.textContent = form.dataset.confirmTitle || 'Confirm Action';
            }
            if (body) {
                body.textContent = form.dataset.confirmMessage || 'Are you sure you want to proceed?';
            }

            modal.hidden = false;
            window.requestAnimationFrame(() => {
                modal.classList.add('is-open');
                acceptBtn?.focus();
            });
        });
    });

    if (cancelBtn) {
        on(cancelBtn, 'click', closeModal);
    }

    if (acceptBtn) {
        on(acceptBtn, 'click', () => {
            if (!pendingForm) {
                closeModal();
                return;
            }
            const formToSubmit = pendingForm;
            formToSubmit.dataset.confirmed = '1';
            closeModal();
            formToSubmit.submit();
        });
    }

    on(modal, 'click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    on(document, 'keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
}

function initSlugAutofill() {
    const pairs = [
        ['#game-title', '#game-slug'],
        ['#cat-name', '#cat-slug'],
    ];

    pairs.forEach(([sourceSel, targetSel]) => {
        const source = qs(sourceSel);
        const target = qs(targetSel);
        if (!source || !target || target.value.trim() !== '') {
            return;
        }

        let manuallyEdited = false;
        on(target, 'input', () => {
            manuallyEdited = target.value.trim() !== '';
        });

        on(source, 'input', () => {
            if (manuallyEdited) {
                return;
            }
            const slug = source.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            target.value = slug;
        });
    });
}

function initAdmin() {
    initAdminSidebar();
    initConfirmModal();
    initSlugAutofill();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdmin, { once: true });
} else {
    initAdmin();
}
