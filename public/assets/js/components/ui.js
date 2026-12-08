import { qsa, on } from '../core/dom.js';

export function initSearchBoxes() {
    qsa('[data-search-box]').forEach((box) => {
        const input = box.querySelector('[data-search-input]');
        const clearBtn = box.querySelector('[data-search-clear]');

        if (!input || !clearBtn) {
            return;
        }

        const syncClearVisibility = () => {
            clearBtn.hidden = input.value.trim().length === 0;
        };

        syncClearVisibility();
        on(input, 'input', syncClearVisibility);
        on(clearBtn, 'click', () => {
            input.value = '';
            syncClearVisibility();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        });
    });
}

export function initChipGroups() {
    qsa('[data-chip-group]').forEach((group) => {
        const chips = Array.from(group.querySelectorAll('[data-chip]'));
        if (chips.length === 0) {
            return;
        }

        on(group, 'click', (event) => {
            const chip = event.target instanceof Element ? event.target.closest('[data-chip]') : null;
            if (!chip || !group.contains(chip)) {
                return;
            }

            chips.forEach((item) => {
                const isTarget = item === chip;
                item.classList.toggle('is-active', isTarget);
                if (item.tagName === 'BUTTON') {
                    item.setAttribute('aria-pressed', isTarget ? 'true' : 'false');
                }
            });
        });
    });
}

export function initUIComponents() {
    initSearchBoxes();
    initChipGroups();
}
