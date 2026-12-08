import { qsa, qs } from './dom.js';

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

export function initPageMotion() {
    if (prefersReducedMotion()) {
        return;
    }

    const gsap = window.gsap;
    if (!gsap) {
        return;
    }

    const ScrollTrigger = window.ScrollTrigger;
    if (ScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    // 1. Hero staggered entrance
    const heroItems = qsa('[data-hero-anim]').filter((el) => !el.dataset.pgMotionBound);
    if (heroItems.length > 0) {
        heroItems.forEach((el) => {
            el.dataset.pgMotionBound = '1';
        });
        gsap.from(heroItems, {
            y: 18,
            opacity: 0,
            duration: 0.5,
            stagger: 0.06,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });
    }

    // 2. Hero visual focal frame
    const heroVisual = qs('[data-hero-visual]');
    if (heroVisual && !heroVisual.dataset.pgMotionBound) {
        heroVisual.dataset.pgMotionBound = '1';
        gsap.from(heroVisual, {
            y: 22,
            scale: 0.98,
            opacity: 0,
            duration: 0.6,
            delay: 0.08,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });
    }

    // 3. Selective floating badges (transform only, GPU-friendly)
    qsa('[data-hero-float]').forEach((badge, index) => {
        if (badge.dataset.pgMotionBound) {
            return;
        }
        badge.dataset.pgMotionBound = '1';
        gsap.to(badge, {
            y: index % 2 === 0 ? -6 : 6,
            duration: 2.8 + index * 0.35,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
        });
    });

    if (!ScrollTrigger) {
        return;
    }

    // 4. Scroll-triggered section headers & banners
    qsa('[data-reveal-section]').forEach((sectionEl) => {
        if (sectionEl.dataset.pgMotionBound) {
            return;
        }
        sectionEl.dataset.pgMotionBound = '1';
        gsap.from(sectionEl, {
            y: 16,
            opacity: 0,
            duration: 0.45,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: sectionEl,
                start: 'top 94%',
                once: true,
            },
        });
    });

    // 5. Staggered cards / podiums / stats
    qsa('[data-stagger-group]').forEach((group) => {
        if (group.dataset.pgMotionBound) {
            return;
        }
        const items = qsa('[data-stagger-item]', group);
        if (items.length === 0) {
            return;
        }
        group.dataset.pgMotionBound = '1';

        gsap.from(items, {
            y: 18,
            opacity: 0,
            duration: 0.42,
            stagger: 0.05,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: group,
                start: 'top 92%',
                once: true,
            },
        });
    });

    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    }, { once: true });
}
