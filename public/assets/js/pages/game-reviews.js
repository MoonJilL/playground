import { on, qs } from '../core/dom.js';

const MAX_LENGTH = 500;

function initCounter() {
    const textarea = qs('[data-review-text]');
    const counter = qs('[data-review-counter]');

    if (!textarea || !counter) {
        return;
    }

    const update = () => {
        const length = Array.from(textarea.value).length;
        counter.textContent = `${Math.min(length, MAX_LENGTH)} / ${MAX_LENGTH}`;
        counter.classList.toggle('is-over-limit', length > MAX_LENGTH);
    };

    update();
    on(textarea, 'input', update);
}

function initDeleteConfirmation() {
    const form = qs('[data-review-delete-form]');

    if (!form) {
        return;
    }

    const button = qs('button[type="submit"]', form);
    if (!button) {
        return;
    }

    let confirming = false;
    let resetTimer = 0;
    const defaultLabel = button.textContent;

    const reset = () => {
        confirming = false;
        button.textContent = defaultLabel;
        button.classList.remove('is-confirming');
    };

    on(form, 'submit', (event) => {
        if (confirming) {
            return;
        }

        event.preventDefault();
        confirming = true;
        button.textContent = 'Click again to delete';
        button.classList.add('is-confirming');

        window.clearTimeout(resetTimer);
        resetTimer = window.setTimeout(reset, 5000);
    });
}

function initReviewForms() {
    const forms = Array.from(document.querySelectorAll('[data-review-form]'));

    forms.forEach((form) => {
        const submitButton = qs('[data-submit-btn]', form);

        on(form, 'submit', () => {
            if (!submitButton) {
                return;
            }

            window.setTimeout(() => {
                submitButton.disabled = true;
                submitButton.textContent = 'Saving…';
            }, 0);
        });
    });
}

initCounter();
initDeleteConfirmation();
initReviewForms();
