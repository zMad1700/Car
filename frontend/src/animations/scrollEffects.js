import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export { gsap, ScrollTrigger };

/** Return true when the user prefers reduced motion. */
export function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Reveal masked headline lines on scroll and optionally attach velocity skew.
 */
export function initKineticHeadings(root, { skewTargetSelector = '[data-velocity-skew]' } = {}) {
    if (!root) return;

    root.querySelectorAll('[data-kinetic-reveal]').forEach((el) => {
        const rect = el.getBoundingClientRect();
        const inInitialViewport = rect.top < window.innerHeight * 0.92;

        if (inInitialViewport) {
            gsap.fromTo(
                el,
                { y: 14 },
                {
                    y: 0,
                    duration: 0.55,
                    ease: 'power3.out',
                    clearProps: 'transform',
                }
            );
            return;
        }

        gsap.fromTo(
            el,
            { yPercent: 100, autoAlpha: 0 },
            {
                yPercent: 0,
                autoAlpha: 1,
                duration: 0.78,
                ease: 'power3.out',
                clearProps: 'transform,opacity,visibility',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 88%',
                    once: true,
                },
            }
        );
    });

    const skewEls = root.querySelectorAll(skewTargetSelector);
    if (!skewEls.length) return;

    const setters = Array.from(skewEls).map((el) =>
        gsap.quickTo(el, 'skewY', { duration: 0.4, ease: 'power3.out' })
    );

    let resetTimer;
    ScrollTrigger.create({
        trigger: root,
        start: 'top bottom',
        end: 'bottom top',
        onUpdate(self) {
            const clamped = gsap.utils.clamp(-4, 4, self.getVelocity() / 420);
            setters.forEach((setSkew) => setSkew(clamped));
            clearTimeout(resetTimer);
            resetTimer = setTimeout(() => {
                setters.forEach((setSkew) => setSkew(0));
            }, 140);
        },
    });
}

/**
 * Animate numeric counters with odometer-style snapping when scrolled into view.
 */
export function initOdometerCounters(root, { selector = '[data-count-to]', useScrollTrigger = true } = {}) {
    if (!root) return;

    root.querySelectorAll(selector).forEach((el) => {
        const target = Number(el.dataset.countTo || 0);
        const decimals = Number(el.dataset.countDecimals || 0);
        const prefix = el.dataset.countPrefix || '';
        const suffix = el.dataset.countSuffix || '';
        const format = el.dataset.countFormat || 'number';
        const state = { val: 0 };

        const render = () => {
            const num = decimals > 0
                ? Number(state.val.toFixed(decimals))
                : Math.round(state.val);
            const formatted = format === 'locale'
                ? num.toLocaleString('en-PH', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                })
                : (decimals > 0 ? num.toFixed(decimals) : String(num));
            el.textContent = `${prefix}${formatted}${suffix}`;
        };

        render();

        const tweenConfig = {
            val: target,
            duration: 1.25,
            ease: 'power2.out',
            snap: { val: decimals > 0 ? Math.pow(10, -decimals) : 1 },
            onUpdate: render,
            onComplete: render,
        };

        if (useScrollTrigger) {
            tweenConfig.scrollTrigger = {
                trigger: el,
                start: 'top 92%',
                once: true,
            };
        }

        gsap.to(state, tweenConfig);
    });
}

/**
 * Luxury curtain clip-path wipe reveal paired with subtle inner image zoom.
 */
export function initCurtainReveals(root, selector = '[data-curtain]') {
    if (!root) return;

    root.querySelectorAll(selector).forEach((container, index) => {
        const media = container.querySelector('[data-curtain-media]');
        const tl = gsap.timeline({
            scrollTrigger: {
                trigger: container,
                start: 'top 84%',
                once: true,
            },
            delay: (index % 3) * 0.08,
        });

        tl.fromTo(
            container,
            { clipPath: 'inset(0% 100% 0% 0%)', autoAlpha: 0.2 },
            { clipPath: 'inset(0% 0% 0% 0%)', autoAlpha: 1, duration: 0.95, ease: 'power3.inOut' }
        );

        if (media) {
            tl.fromTo(
                media,
                { scale: 1.2 },
                { scale: 1, duration: 1.15, ease: 'power3.out' },
                0
            );
        }
    });
}

/**
 * Scrub an SVG path's strokeDashoffset from total length to 0 on scroll.
 */
export function initSvgRouteDraw(pathEl, triggerEl, { start = 'top 78%', end = 'bottom 45%' } = {}) {
    if (!pathEl || !triggerEl || typeof pathEl.getTotalLength !== 'function') return;

    const length = pathEl.getTotalLength();
    gsap.set(pathEl, {
        strokeDasharray: length,
        strokeDashoffset: length,
    });

    gsap.to(pathEl, {
        strokeDashoffset: 0,
        ease: 'none',
        scrollTrigger: {
            trigger: triggerEl,
            start,
            end,
            scrub: 0.8,
        },
    });
}

/**
 * Batch-reveal grid cards with a subtle 3D perspective cascade.
 */
export function initBatchCardCascade(cards, { start = 'top 90%' } = {}) {
    if (!cards?.length) return;

    const visibleNow = [];
    const belowFold = [];

    Array.from(cards).forEach((card) => {
        const rect = card.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92) {
            visibleNow.push(card);
        } else {
            belowFold.push(card);
        }
    });

    if (visibleNow.length) {
        gsap.fromTo(
            visibleNow,
            { y: 18, scale: 0.985 },
            {
                y: 0,
                scale: 1,
                duration: 0.5,
                ease: 'power3.out',
                stagger: 0.06,
                clearProps: 'transform',
            }
        );
    }

    if (!belowFold.length) return;

    gsap.set(belowFold, {
        opacity: 0,
        y: 30,
        rotateX: 6,
        transformPerspective: 900,
        transformOrigin: 'center top',
    });

    ScrollTrigger.batch(belowFold, {
        start,
        once: true,
        onEnter(batch) {
            gsap.to(batch, {
                opacity: 1,
                y: 0,
                rotateX: 0,
                duration: 0.68,
                ease: 'power3.out',
                stagger: 0.07,
                overwrite: 'auto',
                clearProps: 'transform,opacity',
            });
        },
    });
}
