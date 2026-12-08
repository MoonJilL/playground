import { qsa, qs } from '../core/dom.js';
import { prefersReducedMotion } from '../core/motion.js';

function initHomeAnimations() {
    if (prefersReducedMotion()) {
        return;
    }

    const gsap = window.gsap;
    const ScrollTrigger = window.ScrollTrigger;

    if (!gsap) {
        return;
    }

    if (ScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    // 1. Hero staggered entrance
    const heroItems = qsa('[data-hero-anim]');
    const heroVisual = qs('[data-hero-visual]');

    if (heroItems.length > 0) {
        gsap.from(heroItems, {
            y: 20,
            opacity: 0,
            duration: 0.55,
            stagger: 0.07,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });
    }

    if (heroVisual) {
        gsap.from(heroVisual, {
            y: 24,
            scale: 0.98,
            opacity: 0,
            duration: 0.65,
            delay: 0.1,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });
    }

    // 2. Selective subtle floating animation on decorative hero badges
    const floatBadges = qsa('[data-hero-float]');
    floatBadges.forEach((badge, index) => {
        gsap.to(badge, {
            y: index % 2 === 0 ? -7 : 7,
            duration: 2.8 + index * 0.4,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
        });
    });

    if (!ScrollTrigger) {
        return;
    }

    // 3. Scroll-triggered section headers & closing CTA reveal
    qsa('[data-reveal-section]').forEach((sectionEl) => {
        gsap.from(sectionEl, {
            y: 18,
            opacity: 0,
            duration: 0.45,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: sectionEl,
                start: 'top 92%',
                once: true,
            },
        });
    });

    // 4. Staggered cards per section group
    qsa('[data-stagger-group]').forEach((group) => {
        const items = qsa('[data-stagger-item]', group);
        if (items.length === 0) {
            return;
        }

        gsap.from(items, {
            y: 20,
            opacity: 0,
            duration: 0.45,
            stagger: 0.05,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: group,
                start: 'top 90%',
                once: true,
            },
        });
    });

    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    }, { once: true });
}

if (document.readyState !== 'complete') {
    document.addEventListener('DOMContentLoaded', initHomeAnimations, { once: true });
} else {
    initHomeAnimations();
}
