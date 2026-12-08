import { initPageMotion, prefersReducedMotion } from '../core/motion.js';
import { qs } from '../core/dom.js';

function initHomeExtras() {
    initPageMotion();

    if (prefersReducedMotion() || !window.gsap) {
        return;
    }

    // Subtle pointer tilt on desktop hero controller crest (restrained, GPU-only)
    const hero = qs('.hero--fire');
    const crest = qs('.hero-controller-crest');
    if (!hero || !crest || window.matchMedia('(hover: none)').matches) {
        return;
    }

    hero.addEventListener('pointermove', (event) => {
        const rect = hero.getBoundingClientRect();
        if (!rect.width || !rect.height) {
            return;
        }
        const dx = ((event.clientX - rect.left) / rect.width - 0.5) * 8;
        const dy = ((event.clientY - rect.top) / rect.height - 0.5) * 6;
        window.gsap.to(crest, {
            x: dx,
            y: dy,
            duration: 0.45,
            ease: 'power2.out',
            overwrite: 'auto',
        });
    }, { passive: true });
}

if (document.readyState !== 'complete') {
    document.addEventListener('DOMContentLoaded', initHomeExtras, { once: true });
} else {
    initHomeExtras();
}
