<template>
    <v-app>
        <!-- Effect #11: Top Scroll Reading Progress Bar -->
        <div class="scroll-progress-track d-print-none" aria-hidden="true">
            <div ref="progressBar" class="scroll-progress-fill" />
        </div>

        <!-- Effect #11: Smart Shrinking Glassmorphic Navbar -->
        <v-app-bar
            ref="appBarRef"
            :elevation="0"
            :height="isScrolled ? 60 : 72"
            class="d-print-none public-navbar"
            :class="{ 'public-navbar--scrolled': isScrolled }"
        >
            <v-container fluid class="d-flex align-center py-0 px-4 px-sm-6">
                <router-link
                    to="/"
                    class="d-flex align-center text-decoration-none"
                    style="color: #101D32;"
                >
                    <v-avatar color="primary" :size="isScrolled ? 34 : 38" class="mr-3 navbar-brand-avatar" rounded="lg">
                        <v-icon icon="mdi-car-sports" color="secondary" :size="isScrolled ? 19 : 22" />
                    </v-avatar>
                    <div>
                        <div class="font-display text-h6 font-weight-bold" style="line-height: 1.1; color: #101D32;">
                            Car Rental
                        </div>
                        <div class="text-caption" style="color: #777777; font-size: 0.68rem !important; letter-spacing: 0.14em; text-transform: uppercase;">
                            Executive Fleet
                        </div>
                    </div>
                </router-link>

                <v-spacer />

                <div class="d-flex align-center ga-1 ga-sm-2">
                    <v-btn to="/" variant="text" color="primary" exact class="text-body-2 font-weight-medium">
                        Home
                    </v-btn>
                    <v-btn to="/cars" variant="text" color="primary" class="text-body-2 font-weight-medium">
                        Cars
                    </v-btn>
                    <v-btn to="/track" variant="text" color="primary" class="text-body-2 font-weight-medium">
                        Track Booking
                    </v-btn>
                </div>
            </v-container>
        </v-app-bar>

        <v-main class="bg-background public-main-layer">
            <router-view />
        </v-main>

        <!-- Effect #15: Footer Curtain Unveil -->
        <v-footer ref="footerRef" color="primary" class="py-6 d-print-none public-footer" style="border-top: 2px solid #C6A15B;">
            <v-container ref="footerContentRef" class="d-flex flex-wrap align-center justify-space-between ga-3 text-body-2">
                <div class="d-flex align-center ga-3">
                    <v-icon icon="mdi-car-sports" color="secondary" size="20" />
                    <span style="color: rgba(255, 255, 255, 0.82);">
                        &copy; {{ currentYear }} Car Rental. Classic Luxury &amp; Mobility.
                    </span>
                </div>

                <div class="d-flex align-center ga-3">
                    <span class="text-caption d-none sm-inline" style="color: rgba(198, 161, 91, 0.75); letter-spacing: 0.08em;">
                        RESERVE WITHOUT AN ACCOUNT
                    </span>
                    <v-btn
                        to="/staff-portal"
                        icon="mdi-lock-outline"
                        variant="text"
                        size="x-small"
                        style="color: rgba(198, 161, 91, 0.55);"
                        aria-label="Staff Portal"
                    />
                </div>
            </v-container>
        </v-footer>

        <!-- Effect #15: Speedometer Circular Scroll-to-Top Button -->
        <button
            ref="scrollTopBtn"
            type="button"
            class="speedometer-top-btn d-print-none"
            aria-label="Scroll back to top"
            title="Back to Top"
            @click="scrollToTop"
        >
            <svg class="speedometer-ring" viewBox="0 0 52 52" aria-hidden="true">
                <circle class="speedometer-ring__bg" cx="26" cy="26" r="22" />
                <circle ref="speedometerArc" class="speedometer-ring__fill" cx="26" cy="26" r="22" />
            </svg>
            <v-icon icon="mdi-chevron-up" color="secondary" size="22" class="speedometer-top-btn__icon" />
        </button>
    </v-app>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { gsap, ScrollTrigger, prefersReducedMotion } from '@/animations/scrollEffects';

const currentYear = new Date().getFullYear();
const route = useRoute();

const progressBar = ref(null);
const appBarRef = ref(null);
const footerRef = ref(null);
const footerContentRef = ref(null);
const scrollTopBtn = ref(null);
const speedometerArc = ref(null);
const isScrolled = ref(false);

let layoutCtx;
let navHidden = false;

function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });
}

function setupLayoutEffects() {
    layoutCtx?.revert();

    const appBarEl = appBarRef.value?.$el ?? appBarRef.value;
    const footerEl = footerRef.value?.$el ?? footerRef.value;
    const footerContentEl = footerContentRef.value?.$el ?? footerContentRef.value;
    const reduced = prefersReducedMotion();

    layoutCtx = gsap.context(() => {
        // Track scrolled state + auto-hide/show navbar on scroll direction
        ScrollTrigger.create({
            start: 0,
            end: 'max',
            onUpdate(self) {
                const y = self.scroll();
                isScrolled.value = y > 72;

                if (reduced || !appBarEl) return;

                if (y > 160 && self.direction === 1 && !navHidden) {
                    navHidden = true;
                    gsap.to(appBarEl, { yPercent: -105, duration: 0.32, ease: 'power2.out', overwrite: 'auto' });
                } else if ((self.direction === -1 || y <= 120) && navHidden) {
                    navHidden = false;
                    gsap.to(appBarEl, { yPercent: 0, duration: 0.28, ease: 'power2.out', overwrite: 'auto' });
                }
            },
        });

        if (reduced) return;

        // #11 Top reading progress bar
        if (progressBar.value) {
            gsap.fromTo(
                progressBar.value,
                { scaleX: 0 },
                {
                    scaleX: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: document.documentElement,
                        start: 'top top',
                        end: 'bottom bottom',
                        scrub: 0.2,
                    },
                }
            );
        }

        // #15 Speedometer back-to-top ring & visibility
        if (scrollTopBtn.value && speedometerArc.value) {
            const radius = 22;
            const circumference = 2 * Math.PI * radius;

            gsap.set(speedometerArc.value, {
                strokeDasharray: circumference,
                strokeDashoffset: circumference,
            });
            gsap.set(scrollTopBtn.value, { autoAlpha: 0, scale: 0.8, y: 16 });

            gsap.to(speedometerArc.value, {
                strokeDashoffset: 0,
                ease: 'none',
                scrollTrigger: {
                    trigger: document.documentElement,
                    start: 'top top',
                    end: 'bottom bottom',
                    scrub: 0.25,
                },
            });

            ScrollTrigger.create({
                start: 300,
                end: 'max',
                onEnter: () => {
                    gsap.to(scrollTopBtn.value, {
                        autoAlpha: 1,
                        scale: 1,
                        y: 0,
                        duration: 0.35,
                        ease: 'back.out(1.6)',
                        overwrite: 'auto',
                    });
                },
                onLeaveBack: () => {
                    gsap.to(scrollTopBtn.value, {
                        autoAlpha: 0,
                        scale: 0.8,
                        y: 16,
                        duration: 0.25,
                        ease: 'power2.in',
                        overwrite: 'auto',
                    });
                },
            });
        }

        // #15 Footer curtain unveil
        if (footerEl && footerContentEl) {
            gsap.fromTo(
                footerContentEl,
                { y: 26, autoAlpha: 0.35 },
                {
                    y: 0,
                    autoAlpha: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: footerEl,
                        start: 'top bottom',
                        end: 'bottom bottom',
                        scrub: 0.5,
                    },
                }
            );
        }
    });
}

onMounted(() => {
    setupLayoutEffects();
});

watch(
    () => route.fullPath,
    async () => {
        navHidden = false;
        const appBarEl = appBarRef.value?.$el ?? appBarRef.value;
        if (appBarEl) gsap.set(appBarEl, { yPercent: 0 });
        await nextTick();
        setTimeout(() => ScrollTrigger.refresh(), 120);
    }
);

onBeforeUnmount(() => {
    layoutCtx?.revert();
});
</script>

<style scoped>
.scroll-progress-track {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    z-index: 2050;
    background: transparent;
    pointer-events: none;
}

.scroll-progress-fill {
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #101D32 0%, #C6A15B 55%, #E4C886 100%);
    transform-origin: left center;
    transform: scaleX(0);
    will-change: transform;
}

.public-navbar {
    background-color: #FFFFFF !important;
    border-bottom: 1px solid #E6E4DD !important;
    transition: background-color 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
}

.public-navbar--scrolled {
    background-color: rgba(255, 255, 255, 0.84) !important;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    box-shadow: 0 8px 28px rgba(16, 29, 50, 0.08) !important;
    border-bottom: 1px solid rgba(198, 161, 91, 0.35) !important;
}

.navbar-brand-avatar {
    transition: width 0.25s ease, height 0.25s ease;
}

.public-main-layer {
    position: relative;
    z-index: 2;
}

.public-footer {
    position: relative;
    z-index: 1;
    overflow: hidden;
}

.speedometer-top-btn {
    position: fixed;
    right: 22px;
    bottom: 24px;
    z-index: 1900;
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: none;
    background: #101D32;
    box-shadow: 0 10px 26px rgba(16, 29, 50, 0.28);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
    opacity: 0;
    visibility: hidden;
    transition: box-shadow 0.2s ease, translate 0.2s ease;
}

.speedometer-top-btn:hover {
    translate: 0 -2px;
    box-shadow: 0 14px 32px rgba(16, 29, 50, 0.36);
}

.speedometer-ring {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    transform: rotate(-90deg);
}

.speedometer-ring__bg {
    fill: none;
    stroke: rgba(198, 161, 91, 0.22);
    stroke-width: 3;
}

.speedometer-ring__fill {
    fill: none;
    stroke: #C6A15B;
    stroke-width: 3;
    stroke-linecap: round;
}

.speedometer-top-btn__icon {
    position: relative;
    z-index: 1;
}

@media (max-width: 600px) {
    .speedometer-top-btn {
        right: 14px;
        bottom: 16px;
        width: 46px;
        height: 46px;
    }
}
</style>
