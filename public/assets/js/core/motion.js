import { qsa } from './dom.js';

export function prefersReducedMotion() {
    if (typeof window.matchMedia !== 'function') {
        return false;
    }
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function initRevealMotion() {
    const targets = qsa('[data-reveal]');
    if (targets.length === 0) {
        return;
    }

    if (prefersReducedMotion() || typeof window.IntersectionObserver !== 'function') {
        targets.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 }
    );

    targets.forEach((el) => observer.observe(el));
}
