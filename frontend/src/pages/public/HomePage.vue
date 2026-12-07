<template>
    <div ref="pageRoot" class="home-page-root">
        <!-- Effect #1: Hero Parallax + Scroll-Zoom Car Banner -->
        <v-sheet ref="heroSection" color="primary" class="home-hero py-16" style="border-bottom: 3px solid #C6A15B;">
            <div ref="heroFleetParallax" class="home-hero__fleet" aria-hidden="true">
                <div ref="fleetTrack" class="home-hero__track">
                    <div
                        v-for="(car, index) in [...fleetCars, ...fleetCars]"
                        :key="`${car.name}-${index}`"
                        class="home-hero__car"
                        :class="{ 'home-hero__car--flipped': car.flip }"
                    >
                        <img :src="car.src" alt="" draggable="false" loading="eager" />
                    </div>
                </div>
            </div>

            <v-container class="py-6 home-hero__content">
                <v-row align="center" justify="space-between">
                    <v-col ref="heroCopyCol" cols="12" md="7" class="home-hero__copy">
                        <div class="d-inline-flex align-center ga-2 px-3 py-1 rounded-pill mb-5" style="background-color: rgba(198, 161, 91, 0.14); border: 1px solid rgba(198, 161, 91, 0.4);">
                            <v-icon icon="mdi-crown-outline" size="16" color="secondary" />
                            <span class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.14em;">
                                Classic Luxury &amp; Executive Mobility
                            </span>
                        </div>

                        <h1 class="font-display text-h2 text-sm-h1 font-weight-bold text-white mb-4">
                            Car Rental
                        </h1>

                        <div class="gold-divider mb-6" />

                        <p class="text-h6 font-weight-regular mb-8" style="max-width: 560px; color: rgba(255, 255, 255, 0.82); line-height: 1.6;">
                            Curated vehicles maintained to executive standards. Browse our fleet, select your dates, and reserve with instant confirmation—no account required.
                        </p>

                        <div class="d-flex flex-wrap ga-3">
                            <v-btn
                                to="/cars"
                                color="secondary"
                                size="x-large"
                                variant="flat"
                                prepend-icon="mdi-car-arrow-right"
                                class="font-weight-bold text-primary px-7"
                            >
                                Book Now
                            </v-btn>

                            <v-btn
                                to="/track"
                                color="secondary"
                                size="x-large"
                                variant="outlined"
                                prepend-icon="mdi-magnify"
                                class="px-6"
                            >
                                Track Booking
                            </v-btn>
                        </div>
                    </v-col>

                    <v-col ref="heroCardCol" cols="12" md="5" class="d-none d-md-flex justify-center home-hero__card">
                        <v-card
                            color="rgba(255, 255, 255, 0.05)"
                            rounded="xl"
                            class="pa-10 text-center"
                            width="100%"
                            max-width="400"
                            style="border: 1px solid rgba(198, 161, 91, 0.38); backdrop-filter: blur(8px);"
                        >
                            <v-avatar
                                size="92"
                                color="rgba(198, 161, 91, 0.14)"
                                class="mb-5"
                                style="border: 1px solid rgba(198, 161, 91, 0.45);"
                            >
                                <v-icon icon="mdi-car-multiple" size="46" color="secondary" />
                            </v-avatar>
                            <div class="font-display text-h5 font-weight-bold text-white">
                                Seamless Reservation
                            </div>
                            <div class="text-body-2 mt-2" style="color: rgba(255, 255, 255, 0.72);">
                                Instant booking reference code &amp; official email receipt upon confirmation
                            </div>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-sheet>

        <!-- Effect #10: Scroll-Triggered Odometer Stats Counter Strip -->
        <section class="stats-strip py-8" style="background-color: #FFFFFF; border-bottom: 1px solid #E6E4DD;">
            <v-container>
                <v-row>
                    <v-col
                        v-for="stat in fleetStats"
                        :key="stat.label"
                        cols="6"
                        md="3"
                        class="text-center"
                    >
                        <div class="stat-tile py-2">
                            <div
                                class="font-display text-h4 text-sm-h3 font-weight-bold"
                                style="color: #101D32;"
                                :data-count-to="stat.target"
                                :data-count-decimals="stat.decimals || 0"
                                :data-count-suffix="stat.suffix || ''"
                                :data-count-format="stat.format || 'number'"
                            >
                                0{{ stat.suffix || '' }}
                            </div>
                            <div class="text-caption font-weight-bold text-uppercase mt-1" style="color: #C6A15B; letter-spacing: 0.12em;">
                                {{ stat.label }}
                            </div>
                            <div class="text-caption mt-1" style="color: #777777;">
                                {{ stat.caption }}
                            </div>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </section>

        <!-- Effect #12: Dual-Row Brand & Review Marquee Reactive to Scroll Direction -->
        <section ref="marqueeSection" class="marquee-band py-8" aria-label="Fleet Brands and Guest Highlights">
            <div class="marquee-row mb-3">
                <div ref="marqueeTrackTop" class="marquee-track">
                    <div
                        v-for="(item, idx) in [...marqueeBrands, ...marqueeBrands]"
                        :key="`brand-${idx}`"
                        class="marquee-pill marquee-pill--navy"
                    >
                        <v-icon :icon="item.icon" size="16" color="secondary" />
                        <span>{{ item.label }}</span>
                    </div>
                </div>
            </div>
            <div class="marquee-row">
                <div ref="marqueeTrackBottom" class="marquee-track">
                    <div
                        v-for="(item, idx) in [...marqueeQuotes, ...marqueeQuotes]"
                        :key="`quote-${idx}`"
                        class="marquee-pill marquee-pill--light"
                    >
                        <v-icon icon="mdi-star" size="15" color="secondary" />
                        <span>{{ item }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Effect #2: Pinned Split-Screen Fleet Showcase -->
        <section ref="splitShowcaseSection" class="py-16">
            <v-container>
                <div class="mb-10">
                    <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                        Signature Selection
                    </div>
                    <div class="kinetic-mask">
                        <h2 data-kinetic-reveal data-velocity-skew class="font-display text-h3 font-weight-bold mb-3" style="color: #101D32;">
                            Curated Executive Models
                        </h2>
                    </div>
                    <div class="gold-divider mb-3" />
                    <p class="text-body-1" style="color: #777777; max-width: 600px;">
                        Scroll through our signature rides—inspected before every trip and paired with instant confirmation.
                    </p>
                </div>

                <v-row align="start">
                    <v-col cols="12" md="6">
                        <div class="d-flex flex-column ga-6">
                            <v-card
                                v-for="(model, idx) in spotlightModels"
                                :key="model.name"
                                :data-split-step="idx"
                                class="luxury-card pa-6 split-model-card"
                                :class="{ 'split-model-card--active': activeSplitIndex === idx }"
                                @mouseenter="activeSplitIndex = idx"
                            >
                                <div class="d-flex align-center justify-space-between mb-2">
                                    <v-chip size="x-small" color="secondary" variant="flat" class="font-weight-bold text-primary">
                                        {{ model.category }}
                                    </v-chip>
                                    <span class="text-caption font-weight-bold" style="color: #C6A15B;">
                                        0{{ idx + 1 }} / 0{{ spotlightModels.length }}
                                    </span>
                                </div>
                                <h3 class="font-display text-h4 font-weight-bold mb-2" style="color: #101D32;">
                                    {{ model.name }}
                                </h3>
                                <p class="text-body-2 mb-4" style="color: #777777; line-height: 1.65;">
                                    {{ model.summary }}
                                </p>

                                <div class="d-flex flex-wrap ga-2 mb-4">
                                    <v-chip size="small" variant="outlined" prepend-icon="mdi-car-shift-pattern">
                                        {{ model.transmission }}
                                    </v-chip>
                                    <v-chip size="small" variant="outlined" prepend-icon="mdi-account-group-outline">
                                        {{ model.seats }}
                                    </v-chip>
                                    <v-chip size="small" variant="tonal" color="primary" class="font-weight-bold">
                                        {{ model.rate }}
                                    </v-chip>
                                </div>

                                <!-- Mobile inline preview -->
                                <div class="d-md-none rounded-lg overflow-hidden mb-3" style="height: 200px;">
                                    <img :src="model.exterior" :alt="model.name" class="w-100 h-100" style="object-fit: cover;" />
                                </div>

                                <v-btn
                                    to="/cars"
                                    variant="text"
                                    color="primary"
                                    class="px-0 font-weight-bold"
                                    append-icon="mdi-arrow-right"
                                >
                                    Inspect &amp; Reserve
                                </v-btn>
                            </v-card>
                        </div>
                    </v-col>

                    <!-- Pinned Preview Stage (Desktop) -->
                    <v-col cols="12" md="6" class="d-none d-md-block">
                        <div ref="splitPinStage" class="split-pin-stage">
                            <v-card class="luxury-card overflow-hidden" style="border-top: 4px solid #C6A15B !important;">
                                <div class="position-relative" style="height: 330px; background-color: #101D32;">
                                    <transition name="showcase-fade" mode="out-in">
                                        <img
                                            :key="activeSpotlight.exterior"
                                            :src="activeSpotlight.exterior"
                                            :alt="activeSpotlight.name"
                                            class="w-100 h-100"
                                            style="object-fit: cover;"
                                        />
                                    </transition>
                                    <div
                                        class="position-absolute bottom-0 left-0 right-0 pa-5"
                                        style="background: linear-gradient(180deg, transparent 0%, rgba(16, 29, 50, 0.92) 100%);"
                                    >
                                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                                            {{ activeSpotlight.category }}
                                        </div>
                                        <div class="d-flex align-baseline justify-space-between">
                                            <div class="font-display text-h4 font-weight-bold text-white">
                                                {{ activeSpotlight.name }}
                                            </div>
                                            <div class="text-subtitle-1 font-weight-bold" style="color: #C6A15B;">
                                                {{ activeSpotlight.rate }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pa-4 d-flex align-center justify-space-between bg-white">
                                    <div class="d-flex align-center ga-3">
                                        <v-avatar rounded="lg" size="52">
                                            <v-img :src="activeSpotlight.interior" cover />
                                        </v-avatar>
                                        <div>
                                            <div class="text-caption font-weight-bold text-uppercase" style="color: #777777;">
                                                Cabin Preview
                                            </div>
                                            <div class="text-body-2 font-weight-medium" style="color: #101D32;">
                                                {{ activeSpotlight.cabinNote }}
                                            </div>
                                        </div>
                                    </div>
                                    <v-btn to="/cars" color="secondary" variant="flat" class="font-weight-bold text-primary">
                                        Browse All
                                    </v-btn>
                                </div>
                            </v-card>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </section>

        <!-- Effect #3: Horizontal Scroll Car Parade -->
        <section ref="horizontalSection" class="horizontal-parade py-14" style="background-color: #101D32; border-top: 3px solid #C6A15B; border-bottom: 3px solid #C6A15B;">
            <v-container class="mb-6">
                <div class="d-flex flex-wrap align-end justify-space-between ga-4">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            Virtual Showroom Parade
                        </div>
                        <div class="kinetic-mask">
                            <h2 data-kinetic-reveal class="font-display text-h3 font-weight-bold text-white">
                                Built for Every Journey
                            </h2>
                        </div>
                    </div>
                    <v-btn to="/cars" color="secondary" variant="outlined" append-icon="mdi-arrow-right">
                        View Full Catalog
                    </v-btn>
                </div>
            </v-container>

            <div ref="horizontalViewport" class="horizontal-parade__viewport">
                <div ref="horizontalTrack" class="horizontal-parade__track px-4 px-md-10">
                    <v-card
                        v-for="item in paradeFleet"
                        :key="item.name"
                        class="parade-card overflow-hidden"
                        rounded="xl"
                    >
                        <div class="position-relative" style="height: 210px; background: #0B1525;">
                            <img :src="item.src" :alt="item.name" class="w-100 h-100" style="object-fit: cover;" />
                            <v-chip
                                size="x-small"
                                color="secondary"
                                variant="flat"
                                class="position-absolute top-0 right-0 ma-3 font-weight-bold text-primary"
                            >
                                {{ item.tag }}
                            </v-chip>
                        </div>
                        <div class="pa-5 bg-white">
                            <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B;">
                                {{ item.subtitle }}
                            </div>
                            <div class="font-display text-h5 font-weight-bold mb-1" style="color: #101D32;">
                                {{ item.name }}
                            </div>
                            <div class="text-caption mb-4" style="color: #777777;">
                                {{ item.highlight }}
                            </div>
                            <v-btn to="/cars" block color="primary" variant="flat" size="small" class="font-weight-semibold">
                                Check Availability
                            </v-btn>
                        </div>
                    </v-card>
                </div>
            </div>
        </section>

        <!-- Effect #4 & #8: How It Works with Scroll-Linked Highway Progress Line & Kinetic Headings -->
        <v-container ref="stepsSection" class="py-16">
            <div class="text-center mb-12">
                <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                    Effortless Experience
                </div>
                <div class="kinetic-mask">
                    <h2 data-kinetic-reveal data-velocity-skew data-step-title class="font-display text-h3 font-weight-bold mb-3" style="color: #101D32;">
                        How It Works
                    </h2>
                </div>
                <div class="gold-divider mx-auto mb-3" />
                <p data-step-description class="text-body-1" style="color: #777777;">
                    Reserve your preferred vehicle in three refined steps without creating an account.
                </p>
            </div>

            <!-- Highway Progress Line (Desktop) -->
            <div class="highway-progress d-none d-md-block mb-8">
                <div class="highway-progress__rail">
                    <div ref="highwayFill" class="highway-progress__fill" />
                </div>
                <div class="highway-progress__nodes">
                    <div
                        v-for="(step, idx) in steps"
                        :key="`node-${step.title}`"
                        :data-step-node="idx"
                        class="highway-node"
                    >
                        <span>0{{ idx + 1 }}</span>
                    </div>
                </div>
            </div>

            <v-row>
                <v-col v-for="(step, idx) in steps" :key="step.title" cols="12" md="4">
                    <v-card :data-reveal="step.direction" :data-step-card="idx" class="luxury-card luxury-card-hover pa-7 h-100 step-card">
                        <div class="d-flex align-center justify-space-between mb-5">
                            <v-avatar
                                color="primary"
                                size="54"
                                rounded="lg"
                                style="border: 1px solid rgba(198, 161, 91, 0.5);"
                            >
                                <v-icon :icon="step.icon" color="secondary" size="26" />
                            </v-avatar>
                            <span class="font-display text-h4 font-weight-bold" style="color: rgba(198, 161, 91, 0.35);">
                                0{{ idx + 1 }}
                            </span>
                        </div>
                        <h3 class="font-display text-h5 font-weight-bold mb-2" style="color: #101D32;">
                            {{ step.title }}
                        </h3>
                        <p class="text-body-2 mb-0" style="color: #777777; line-height: 1.65;">
                            {{ step.description }}
                        </p>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>

        <!-- Effect #5: Luxury Curtain / Clip-Path Showroom Reveal -->
        <section ref="curtainSection" class="py-16" style="background-color: #FFFFFF; border-top: 1px solid #E6E4DD; border-bottom: 1px solid #E6E4DD;">
            <v-container>
                <div class="text-center mb-10">
                    <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                        Cabin Craftsmanship
                    </div>
                    <div class="kinetic-mask">
                        <h2 data-kinetic-reveal class="font-display text-h3 font-weight-bold mb-3" style="color: #101D32;">
                            Step Inside Before You Book
                        </h2>
                    </div>
                    <p class="text-body-1 mx-auto" style="color: #777777; max-width: 580px;">
                        Every vehicle card includes interactive exterior and interior previews so you know the exact cabin experience awaiting you.
                    </p>
                </div>

                <v-row>
                    <v-col v-for="cabin in cabinCategories" :key="cabin.title" cols="12" md="4">
                        <div class="curtain-card">
                            <div data-curtain class="curtain-frame rounded-xl overflow-hidden mb-4">
                                <img
                                    data-curtain-media
                                    :src="cabin.src"
                                    :alt="cabin.title"
                                    class="curtain-frame__img"
                                />
                            </div>
                            <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                                {{ cabin.tag }}
                            </div>
                            <h3 class="font-display text-h5 font-weight-bold mt-1 mb-1" style="color: #101D32;">
                                {{ cabin.title }}
                            </h3>
                            <p class="text-body-2 mb-0" style="color: #777777;">
                                {{ cabin.description }}
                            </p>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </section>

        <!-- Effect #7: Pinned Stacking Perks Deck ("Why Rent With Us") -->
        <section ref="stackSection" class="py-16">
            <v-container>
                <v-row align="center">
                    <v-col cols="12" md="5" class="mb-8 mb-md-0">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            The Executive Standard
                        </div>
                        <div class="kinetic-mask">
                            <h2 data-kinetic-reveal data-velocity-skew class="font-display text-h3 font-weight-bold mb-4" style="color: #101D32;">
                                Why Rent With Us
                            </h2>
                        </div>
                        <div class="gold-divider mb-4" />
                        <p class="text-body-1 mb-6" style="color: #777777; line-height: 1.7;">
                            Designed around clarity and peace of mind—from transparent PHP daily rates to verified schedule conflict protection.
                        </p>
                        <v-btn to="/cars" color="primary" size="large" variant="flat" prepend-icon="mdi-shield-car">
                            Explore Fleet
                        </v-btn>
                    </v-col>

                    <v-col cols="12" md="7">
                        <div ref="stackStage" class="stack-deck">
                            <v-card
                                v-for="(perk, idx) in rentalPerks"
                                :key="perk.title"
                                :data-stack-card="idx"
                                class="luxury-card stack-deck__card pa-7"
                                :style="{
                                    borderTop: '3px solid #C6A15B !important',
                                    zIndex: idx + 1,
                                }"
                            >
                                <div class="d-flex align-start justify-space-between mb-4">
                                    <v-avatar color="primary" size="50" rounded="lg">
                                        <v-icon :icon="perk.icon" color="secondary" size="24" />
                                    </v-avatar>
                                    <v-chip size="small" variant="tonal" color="secondary" class="font-weight-bold text-primary">
                                        0{{ idx + 1 }}
                                    </v-chip>
                                </div>
                                <h3 class="font-display text-h5 font-weight-bold mb-2" style="color: #101D32;">
                                    {{ perk.title }}
                                </h3>
                                <p class="text-body-2 mb-0" style="color: #777777; line-height: 1.65;">
                                    {{ perk.description }}
                                </p>
                            </v-card>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </section>

        <!-- Effect #9: SVG Road Trip Route Draw on Scroll -->
        <section ref="routeSection" class="py-14" style="background-color: #101D32; border-top: 2px solid #C6A15B;">
            <v-container>
                <div class="text-center mb-10">
                    <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                        Your Trip Timeline
                    </div>
                    <div class="kinetic-mask">
                        <h2 data-kinetic-reveal class="font-display text-h3 font-weight-bold text-white mb-2">
                            From Click to Open Highway
                        </h2>
                    </div>
                    <p class="text-body-2 mx-auto" style="color: rgba(255, 255, 255, 0.72); max-width: 520px;">
                        Scroll to trace the journey from your first reservation tap to smooth vehicle handover.
                    </p>
                </div>

                <div class="route-svg-wrapper">
                    <svg viewBox="0 0 1000 130" class="w-100 route-svg d-none d-md-block" fill="none" aria-hidden="true">
                        <path
                            d="M 50 75 C 190 15, 290 120, 440 65 C 590 10, 710 120, 950 55"
                            stroke="rgba(198, 161, 91, 0.2)"
                            stroke-width="4"
                            stroke-dasharray="8 8"
                            stroke-linecap="round"
                        />
                        <path
                            ref="routeDrawPath"
                            d="M 50 75 C 190 15, 290 120, 440 65 C 590 10, 710 120, 950 55"
                            stroke="#C6A15B"
                            stroke-width="4"
                            stroke-linecap="round"
                        />
                    </svg>

                    <v-row class="mt-2">
                        <v-col v-for="(stop, idx) in routeMilestones" :key="stop.title" cols="12" sm="6" md="3">
                            <div class="route-pin-card pa-4 rounded-xl text-center">
                                <v-avatar color="rgba(198, 161, 91, 0.16)" size="44" class="mb-3" style="border: 1px solid #C6A15B;">
                                    <v-icon :icon="stop.icon" color="secondary" size="20" />
                                </v-avatar>
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B;">
                                    Stop 0{{ idx + 1 }}
                                </div>
                                <div class="font-display text-subtitle-1 font-weight-bold text-white mt-1">
                                    {{ stop.title }}
                                </div>
                                <div class="text-caption mt-1" style="color: rgba(255, 255, 255, 0.7);">
                                    {{ stop.note }}
                                </div>
                            </div>
                        </v-col>
                    </v-row>
                </div>
            </v-container>
        </section>

        <!-- Effect #13: Bento Grid Feature Reveal -->
        <section ref="bentoSection" class="py-16">
            <v-container>
                <div class="text-center mb-10">
                    <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                        Included Every Drive
                    </div>
                    <div class="kinetic-mask">
                        <h2 data-kinetic-reveal class="font-display text-h3 font-weight-bold mb-2" style="color: #101D32;">
                            Executive Standards Included
                        </h2>
                    </div>
                    <div class="gold-divider mx-auto" />
                </div>

                <v-row>
                    <v-col cols="12" md="7">
                        <v-card data-bento="left" class="luxury-card bento-tile pa-7 h-100" style="background: linear-gradient(135deg, #101D32 0%, #182C4B 100%) !important; color: #FFFFFF;">
                            <v-chip size="x-small" color="secondary" variant="flat" class="font-weight-bold text-primary mb-4">
                                Real-Time Protection
                            </v-chip>
                            <h3 class="font-display text-h4 font-weight-bold text-white mb-2">
                                Smart Conflict-Free Availability Calendar
                            </h3>
                            <p class="text-body-2 mb-5" style="color: rgba(255, 255, 255, 0.78); line-height: 1.65;">
                                Inspect open time slots down to the minute before booking so you never overlap with existing reservations or maintenance windows.
                            </p>
                            <v-btn to="/cars" color="secondary" variant="flat" class="font-weight-bold text-primary">
                                Check Live Fleet
                            </v-btn>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="5">
                        <v-card data-bento="right" class="luxury-card bento-tile pa-7 h-100">
                            <v-icon icon="mdi-receipt-text-check-outline" color="secondary" size="34" class="mb-3" />
                            <h3 class="font-display text-h5 font-weight-bold mb-2" style="color: #101D32;">
                                Instant Printable Official Receipt
                            </h3>
                            <p class="text-body-2 mb-0" style="color: #777777; line-height: 1.65;">
                                Receive your unique `BK-` reference code and printable receipt immediately after submitting your downpayment.
                            </p>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="6" md="4">
                        <v-card data-bento="up" class="luxury-card bento-tile pa-6 h-100">
                            <v-icon icon="mdi-calendar-edit-outline" color="primary" size="28" class="mb-3" />
                            <h3 class="font-display text-h6 font-weight-bold mb-1" style="color: #101D32;">
                                Self-Service Extensions
                            </h3>
                            <p class="text-body-2 mb-0" style="color: #777777;">
                                Extend your return date or manage your booking anytime via Track Booking.
                            </p>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="6" md="4">
                        <v-card data-bento="up" class="luxury-card bento-tile pa-6 h-100">
                            <v-icon icon="mdi-cash-check" color="secondary" size="28" class="mb-3" />
                            <h3 class="font-display text-h6 font-weight-bold mb-1" style="color: #101D32;">
                                Flexible Downpayment
                            </h3>
                            <p class="text-body-2 mb-0" style="color: #777777;">
                                Lock in your schedule with a minimum PHP 500 deposit, 50%, or full settlement.
                            </p>
                        </v-card>
                    </v-col>

                    <v-col cols="12" md="4">
                        <v-card data-bento="up" class="luxury-card bento-tile pa-6 h-100">
                            <v-icon icon="mdi-car-wash" color="primary" size="28" class="mb-3" />
                            <h3 class="font-display text-h6 font-weight-bold mb-1" style="color: #101D32;">
                                Sanitized Handover
                            </h3>
                            <p class="text-body-2 mb-0" style="color: #777777;">
                                Detailed exterior wash, cabin sanitization, and mechanical inspection before pickup.
                            </p>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </section>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import {
    gsap,
    ScrollTrigger,
    prefersReducedMotion,
    initKineticHeadings,
    initOdometerCounters,
    initCurtainReveals,
    initSvgRouteDraw,
} from '@/animations/scrollEffects';

const pageRoot = ref(null);
const heroSection = ref(null);
const heroFleetParallax = ref(null);
const heroCopyCol = ref(null);
const heroCardCol = ref(null);
const fleetTrack = ref(null);

const marqueeSection = ref(null);
const marqueeTrackTop = ref(null);
const marqueeTrackBottom = ref(null);

const splitShowcaseSection = ref(null);
const splitPinStage = ref(null);
const activeSplitIndex = ref(0);

const horizontalSection = ref(null);
const horizontalViewport = ref(null);
const horizontalTrack = ref(null);

const stepsSection = ref(null);
const highwayFill = ref(null);

const curtainSection = ref(null);

const stackSection = ref(null);
const stackStage = ref(null);

const routeSection = ref(null);
const routeDrawPath = ref(null);

const bentoSection = ref(null);

let animationContext;

const fleetCars = [
    { name: 'Wigo', src: '/images/vehicles/wigo.jpg', flip: true },
    { name: 'Vios', src: '/images/vehicles/vios.jpg', flip: true },
    { name: 'Civic', src: '/images/vehicles/civic.jpg', flip: false },
    { name: 'Everest', src: '/images/vehicles/everest.jpg', flip: false },
    { name: 'Hiace', src: '/images/vehicles/hiace.jpg', flip: true },
];

const fleetStats = [
    { label: 'Executive Vehicles', target: 50, suffix: '+', caption: 'Sedans, SUVs & VIP Vans' },
    { label: 'Completed Trips', target: 1240, suffix: '+', format: 'locale', caption: 'Verified smooth handovers' },
    { label: 'Guest Satisfaction', target: 4.9, decimals: 1, suffix: '★', caption: 'Rated by returning clients' },
    { label: 'Roadside Support', target: 24, suffix: '/7', caption: 'Dedicated assistance anytime' },
];

const marqueeBrands = [
    { icon: 'mdi-car-estate', label: 'Toyota Executive Fleet' },
    { icon: 'mdi-car-sports', label: 'Honda Touring Sedans' },
    { icon: 'mdi-car-lifted-pickup', label: 'Ford 7-Seater SUVs' },
    { icon: 'mdi-van-passenger', label: 'VIP Hiace Commuters' },
    { icon: 'mdi-shield-check', label: 'Full Comprehensive Cover' },
    { icon: 'mdi-clock-fast', label: 'Instant Booking Reference' },
];

const marqueeQuotes = [
    'Spotless interior and punctual pickup at the terminal',
    'No account needed—received my email receipt in seconds',
    'Fortuner handled our family mountain trip effortlessly',
    'Clear pricing with zero surprise fees on return',
    'Smooth online date extension while on our trip',
];

const spotlightModels = [
    {
        name: 'Toyota Vios',
        category: 'Executive Sedan',
        summary: 'Refined city comfort with effortless fuel efficiency and a quiet, ergonomic cockpit tailored for business trips.',
        transmission: 'Automatic',
        seats: '5 Seats',
        rate: 'PHP 2,200 / day',
        exterior: '/images/vehicles/vios.jpg',
        interior: '/images/vehicles/interiors/vios-cockpit.png',
        cabinNote: 'Plush ergonomic cockpit & rear legroom',
    },
    {
        name: 'Honda Civic',
        category: 'Sport Touring Sedan',
        summary: 'Sharp responsive handling paired with modern cabin tech and poised highway presence.',
        transmission: 'Automatic',
        seats: '5 Seats',
        rate: 'PHP 3,200 / day',
        exterior: '/images/vehicles/civic.jpg',
        interior: '/images/vehicles/interiors/civic-city-cockpit.png',
        cabinNote: 'Driver-focused digital cockpit & soft-touch trim',
    },
    {
        name: 'Ford Everest',
        category: '7-Seater SUV',
        summary: 'Commanding road presence, generous luggage capacity, and seven-passenger comfort for weekend escapes.',
        transmission: 'Automatic',
        seats: '7 Seats',
        rate: 'PHP 4,500 / day',
        exterior: '/images/vehicles/everest.jpg',
        interior: '/images/vehicles/interiors/everest-cockpit.png',
        cabinNote: 'Panoramic 7-seater leather cabin',
    },
    {
        name: 'Toyota Fortuner',
        category: 'Flagship SUV',
        summary: 'Built for executive arrivals and provincial highways alike with rugged confidence and upscale finishes.',
        transmission: 'Automatic',
        seats: '7 Seats',
        rate: 'PHP 4,800 / day',
        exterior: '/images/vehicles/fortuner.jpg',
        interior: '/images/vehicles/interiors/fortuner-driver-view.png',
        cabinNote: 'Elevated command seating & dual-zone climate',
    },
];

const activeSpotlight = computed(() => spotlightModels[activeSplitIndex.value] || spotlightModels[0]);

const paradeFleet = [
    { name: 'Toyota Wigo', subtitle: 'City Hatchback', tag: 'Agile', highlight: 'Compact footprint ideal for tight urban errands.', src: '/images/vehicles/wigo.jpg' },
    { name: 'Toyota Vios', subtitle: 'Executive Sedan', tag: 'Popular', highlight: 'Balanced daily commuter with generous trunk space.', src: '/images/vehicles/vios.jpg' },
    { name: 'Honda Civic', subtitle: 'Premium Sedan', tag: 'Touring', highlight: 'Crisp styling and refined highway cruising.', src: '/images/vehicles/civic.jpg' },
    { name: 'Ford Everest', subtitle: 'Family SUV', tag: '7-Seater', highlight: 'Spacious three-row seating for group travel.', src: '/images/vehicles/everest.jpg' },
    { name: 'Toyota Fortuner', subtitle: 'Flagship SUV', tag: 'Executive', highlight: 'Power, prestige, and all-road composure.', src: '/images/vehicles/fortuner.jpg' },
    { name: 'Toyota Hiace', subtitle: 'VIP Commuter Van', tag: 'Group', highlight: 'High-roof comfort for corporate teams & tours.', src: '/images/vehicles/hiace.jpg' },
];

const steps = [
    {
        icon: 'mdi-car-search',
        direction: 'left',
        title: '1. Select Your Vehicle',
        description: 'Explore our curated sedans, SUVs, vans, and hatchbacks with exterior & interior previews.',
    },
    {
        icon: 'mdi-calendar-clock',
        direction: 'down',
        title: '2. Reserve Your Dates',
        description: 'Choose your pickup and return schedule and enter your contact details—no registration needed.',
    },
    {
        icon: 'mdi-ticket-confirmation-outline',
        direction: 'right',
        title: '3. Receive Your Receipt',
        description: 'Get your printable official booking receipt and reference code delivered straight to your email.',
    },
];

const cabinCategories = [
    {
        tag: 'Cockpit & Controls',
        title: 'Executive Sedans',
        description: 'Clean dash layouts, crisp AC, and responsive infotainment for daily city runs.',
        src: '/images/vehicles/interiors/civic-city-cockpit.png',
    },
    {
        tag: 'Three-Row Comfort',
        title: '7-Seater SUVs',
        description: 'Foldable rear seating and generous cargo space built for out-of-town trips.',
        src: '/images/vehicles/interiors/everest-seven-seater.png',
    },
    {
        tag: 'VIP Group Travel',
        title: 'Commuter Vans',
        description: 'Dedicated rear cabin cooling and roomy aisle seating for teams and families.',
        src: '/images/vehicles/hiace_interior.jpg',
    },
];

const rentalPerks = [
    {
        icon: 'mdi-shield-check-outline',
        title: 'Comprehensive Coverage & Inspection',
        description: 'Every vehicle undergoes a multi-point mechanical and safety check before handover so you drive with complete confidence.',
    },
    {
        icon: 'mdi-currency-php',
        title: 'Transparent PHP Daily Pricing',
        description: 'Clear daily rates, straightforward minimum PHP 500 reservation downpayments, and zero hidden booking charges.',
    },
    {
        icon: 'mdi-calendar-sync',
        title: 'Live Conflict-Protected Scheduling',
        description: 'Real-time availability validation prevents double bookings and highlights open dates and time slots instantly.',
    },
    {
        icon: 'mdi-email-fast-outline',
        title: 'Instant Reference & Self-Service Tracking',
        description: 'Track, extend, or review your official receipt anytime using your booking code and email—no password needed.',
    },
];

const routeMilestones = [
    { icon: 'mdi-car-select', title: 'Choose Ride', note: 'Compare exterior & interior views' },
    { icon: 'mdi-calendar-check', title: 'Lock Dates', note: 'Verify zero schedule conflicts' },
    { icon: 'mdi-receipt-text-outline', title: 'Get Code', note: 'Instant BK- reference & email' },
    { icon: 'mdi-road-variant', title: 'Hit the Road', note: 'Quick ID check & key handover' },
];

onMounted(() => {
    if (prefersReducedMotion()) return;

    animationContext = gsap.context(() => {
        const root = pageRoot.value;
        const heroEl = heroSection.value?.$el ?? heroSection.value;
        const copyEl = heroCopyCol.value?.$el ?? heroCopyCol.value;
        const cardEl = heroCardCol.value?.$el ?? heroCardCol.value;

        // Hero continuous fleet track
        if (fleetTrack.value) {
            gsap.to(fleetTrack.value, {
                xPercent: -50,
                duration: 54,
                ease: 'none',
                repeat: -1,
            });
        }

        // #1 Hero Parallax + Scroll-Zoom Car Banner
        if (heroEl && heroFleetParallax.value) {
            gsap.to(heroFleetParallax.value, {
                scale: 1.12,
                yPercent: 14,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroEl,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        }
        if (heroEl && copyEl) {
            gsap.to(copyEl, {
                y: -36,
                ease: 'none',
                scrollTrigger: { trigger: heroEl, start: 'top top', end: 'bottom top', scrub: true },
            });
        }
        if (heroEl && cardEl) {
            gsap.to(cardEl, {
                y: -62,
                ease: 'none',
                scrollTrigger: { trigger: heroEl, start: 'top top', end: 'bottom top', scrub: true },
            });
        }

        // #8 Kinetic Typography + #10 Odometer Counters + #5 Curtain Reveals
        initKineticHeadings(root);
        initOdometerCounters(root);
        if (curtainSection.value) {
            initCurtainReveals(curtainSection.value);
        }

        // #12 Dual-Row Marquee reactive to scroll direction & velocity
        if (marqueeTrackTop.value && marqueeTrackBottom.value && marqueeSection.value) {
            const topTween = gsap.to(marqueeTrackTop.value, {
                xPercent: -50,
                duration: 28,
                ease: 'none',
                repeat: -1,
            });
            const bottomTween = gsap.fromTo(
                marqueeTrackBottom.value,
                { xPercent: -50 },
                { xPercent: 0, duration: 32, ease: 'none', repeat: -1 }
            );

            let resetSpeedTimer;
            const pauseMarquee = () => gsap.to([topTween, bottomTween], { timeScale: 0, duration: 0.35, overwrite: 'auto' });
            const resumeMarquee = () => gsap.to([topTween, bottomTween], { timeScale: 1, duration: 0.45, overwrite: 'auto' });
            marqueeSection.value.addEventListener('mouseenter', pauseMarquee);
            marqueeSection.value.addEventListener('mouseleave', resumeMarquee);

            ScrollTrigger.create({
                trigger: marqueeSection.value,
                start: 'top bottom',
                end: 'bottom top',
                onUpdate(self) {
                    const dir = self.direction === -1 ? -1 : 1;
                    const boost = gsap.utils.clamp(1, 3.2, 1 + Math.abs(self.getVelocity()) / 700);
                    gsap.to([topTween, bottomTween], {
                        timeScale: dir * boost,
                        duration: 0.25,
                        overwrite: 'auto',
                    });
                    clearTimeout(resetSpeedTimer);
                    resetSpeedTimer = setTimeout(() => {
                        gsap.to([topTween, bottomTween], {
                            timeScale: dir,
                            duration: 0.6,
                            ease: 'power2.out',
                        });
                    }, 180);
                },
            });
        }

        // #9 SVG Road Trip Route Draw
        if (routeDrawPath.value && routeSection.value) {
            initSvgRouteDraw(routeDrawPath.value, routeSection.value, {
                start: 'top 76%',
                end: 'bottom 55%',
            });
        }

        // #4 How It Works + Highway Progress Line
        const section = stepsSection.value?.$el ?? stepsSection.value;
        if (section) {
            const title = section.querySelector('[data-step-title]');
            const description = section.querySelector('[data-step-description]');

            if (title) {
                gsap.fromTo(title, { autoAlpha: 0, y: -32 }, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.85,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: section, start: 'top 78%', once: true },
                });
            }

            if (description) {
                gsap.fromTo(description, { autoAlpha: 0, y: 24 }, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.8,
                    delay: 0.1,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: section, start: 'top 78%', once: true },
                });
            }

            if (highwayFill.value) {
                gsap.fromTo(
                    highwayFill.value,
                    { scaleX: 0 },
                    {
                        scaleX: 1,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: section,
                            start: 'top 72%',
                            end: 'center 45%',
                            scrub: 0.5,
                        },
                    }
                );
            }

            const nodes = section.querySelectorAll('[data-step-node]');
            nodes.forEach((node, idx) => {
                ScrollTrigger.create({
                    trigger: section,
                    start: `top+=${idx * 90} 68%`,
                    onEnter: () => node.classList.add('highway-node--active'),
                    onLeaveBack: () => node.classList.remove('highway-node--active'),
                });
            });

            const offsets = {
                left: { x: -64, y: 0 },
                right: { x: 64, y: 0 },
                down: { x: 0, y: 54 },
            };

            section.querySelectorAll('[data-reveal]').forEach((card) => {
                const offset = offsets[card.dataset.reveal] ?? offsets.down;
                gsap.fromTo(card, { ...offset, autoAlpha: 0 }, {
                    x: 0,
                    y: 0,
                    autoAlpha: 1,
                    duration: 0.85,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: card, start: 'top 86%', once: true },
                });
            });
        }

        // #13 Bento Grid Feature Reveal
        if (bentoSection.value) {
            const bentoOffsets = {
                left: { x: -48, y: 0 },
                right: { x: 48, y: 0 },
                up: { x: 0, y: 42 },
            };

            bentoSection.value.querySelectorAll('[data-bento]').forEach((tile, idx) => {
                const offset = bentoOffsets[tile.dataset.bento] ?? bentoOffsets.up;
                gsap.fromTo(
                    tile,
                    { ...offset, scale: 0.94, autoAlpha: 0 },
                    {
                        x: 0,
                        y: 0,
                        scale: 1,
                        autoAlpha: 1,
                        duration: 0.78,
                        delay: (idx % 3) * 0.08,
                        ease: 'power3.out',
                        scrollTrigger: { trigger: tile, start: 'top 86%', once: true },
                    }
                );

                ScrollTrigger.create({
                    trigger: tile,
                    start: 'top 62%',
                    end: 'bottom 38%',
                    toggleClass: { targets: tile, className: 'bento-tile--glow' },
                });
            });
        }

        // Desktop-only pinned & horizontal sections via gsap.matchMedia()
        const mm = gsap.matchMedia();
        mm.add('(min-width: 960px)', () => {
            // #2 Pinned Split-Screen Fleet Showcase
            if (splitShowcaseSection.value && splitPinStage.value) {
                const stepCards = splitShowcaseSection.value.querySelectorAll('[data-split-step]');
                if (stepCards.length) {
                    ScrollTrigger.create({
                        trigger: splitShowcaseSection.value,
                        start: 'top 100px',
                        end: () => `+=${Math.max(240, stepCards[stepCards.length - 1].offsetTop)}`,
                        pin: splitPinStage.value,
                        pinSpacing: false,
                    });

                    stepCards.forEach((card, idx) => {
                        ScrollTrigger.create({
                            trigger: card,
                            start: 'top 52%',
                            end: 'bottom 42%',
                            onEnter: () => { activeSplitIndex.value = idx; },
                            onEnterBack: () => { activeSplitIndex.value = idx; },
                        });
                    });
                }
            }

            // #3 Horizontal Scroll Car Parade
            if (horizontalSection.value && horizontalTrack.value && horizontalViewport.value) {
                const getScrollDistance = () =>
                    Math.max(0, horizontalTrack.value.scrollWidth - horizontalViewport.value.clientWidth);

                if (getScrollDistance() > 40) {
                    gsap.to(horizontalTrack.value, {
                        x: () => -getScrollDistance(),
                        ease: 'none',
                        scrollTrigger: {
                            trigger: horizontalSection.value,
                            start: 'top top+=72',
                            end: () => `+=${getScrollDistance() + 260}`,
                            pin: true,
                            scrub: 0.85,
                            invalidateOnRefresh: true,
                        },
                    });
                }
            }

            // #7 Pinned Stacking Perks Deck
            if (stackSection.value && stackStage.value) {
                const cards = Array.from(stackStage.value.querySelectorAll('[data-stack-card]'));
                if (cards.length > 1) {
                    cards.forEach((card, idx) => {
                        if (idx > 0) {
                            gsap.set(card, { yPercent: 118, autoAlpha: 0 });
                        }
                    });

                    const stackTl = gsap.timeline({
                        scrollTrigger: {
                            trigger: stackSection.value,
                            start: 'top top+=84',
                            end: () => `+=${cards.length * 320}`,
                            pin: true,
                            scrub: 0.75,
                            invalidateOnRefresh: true,
                        },
                    });

                    cards.forEach((card, idx) => {
                        if (idx === 0) return;
                        stackTl
                            .to(cards[idx - 1], { scale: 0.94, opacity: 0.55, y: -14, duration: 0.6 }, idx - 1)
                            .to(card, { yPercent: idx * 4, autoAlpha: 1, duration: 0.65, ease: 'power2.out' }, idx - 1);
                    });
                }
            }
        });

        setTimeout(() => ScrollTrigger.refresh(), 160);
        document.fonts?.ready?.then(() => ScrollTrigger.refresh());
    }, pageRoot.value);
});

onBeforeUnmount(() => animationContext?.revert());
</script>

<style scoped>
.home-page-root {
    overflow-x: clip;
}

.home-hero {
    position: relative;
    isolation: isolate;
    overflow: hidden;
}

.home-hero__fleet {
    position: absolute;
    z-index: 0;
    inset: auto 0 0;
    height: clamp(230px, 34vh, 360px);
    overflow: hidden;
    pointer-events: none;
    opacity: 0.72;
    transform-origin: center bottom;
}

.home-hero__fleet::after {
    position: absolute;
    z-index: 1;
    inset: 0;
    background: linear-gradient(180deg, #101d32 0%, rgba(16, 29, 50, 0.72) 30%, rgba(16, 29, 50, 0.28) 100%);
    content: '';
}

.home-hero__track {
    display: flex;
    align-items: flex-end;
    gap: 0;
    width: max-content;
    height: 100%;
    will-change: transform;
}

.home-hero__car {
    flex: 0 0 auto;
    width: auto;
    height: 100%;
    overflow: visible;
}

.home-hero__car + .home-hero__car {
    margin-left: clamp(-250px, -12vw, -110px);
    -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 30%);
    mask-image: linear-gradient(90deg, transparent 0%, #000 30%);
}

.home-hero__car img {
    display: block;
    width: auto;
    max-width: none;
    height: 100%;
    object-fit: contain;
    object-position: center bottom;
    filter: brightness(0.7) saturate(0.78);
}

.home-hero__car--flipped img {
    transform: scaleX(-1);
}

.home-hero__content {
    position: relative;
    z-index: 2;
}

.kinetic-mask {
    overflow: hidden;
}

/* Marquee */
.marquee-band {
    background-color: #FAF9F6;
    border-bottom: 1px solid #E6E4DD;
    overflow: hidden;
}

.marquee-row {
    overflow: hidden;
    width: 100%;
}

.marquee-track {
    display: flex;
    width: max-content;
    gap: 14px;
    will-change: transform;
}

.marquee-row:hover .marquee-track {
    animation-play-state: paused;
}

.marquee-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    white-space: nowrap;
}

.marquee-pill--navy {
    background-color: #101D32;
    color: #FFFFFF;
    border: 1px solid rgba(198, 161, 91, 0.4);
}

.marquee-pill--light {
    background-color: #FFFFFF;
    color: #252525;
    border: 1px solid #E6E4DD;
}

/* Split Showcase */
.split-model-card {
    cursor: pointer;
    transition: border-color 0.25s ease, box-shadow 0.25s ease !important;
}

.split-model-card--active {
    border-color: #C6A15B !important;
    box-shadow: 0 16px 34px rgba(16, 29, 50, 0.1) !important;
}

.showcase-fade-enter-active,
.showcase-fade-leave-active {
    transition: opacity 0.28s ease, transform 0.28s ease;
}

.showcase-fade-enter-from {
    opacity: 0;
    transform: scale(1.04);
}

.showcase-fade-leave-to {
    opacity: 0;
    transform: scale(0.98);
}

/* Horizontal Parade */
.horizontal-parade {
    overflow: hidden;
}

.horizontal-parade__viewport {
    width: 100%;
    overflow-x: auto;
    scrollbar-width: none;
}

.horizontal-parade__viewport::-webkit-scrollbar {
    display: none;
}

@media (min-width: 960px) {
    .horizontal-parade__viewport {
        overflow: hidden;
    }
}

.horizontal-parade__track {
    display: flex;
    gap: 24px;
    width: max-content;
}

.parade-card {
    width: 320px;
    flex: 0 0 auto;
    border: 1px solid rgba(198, 161, 91, 0.35);
    box-shadow: 0 16px 34px rgba(0, 0, 0, 0.28);
}

/* Highway Progress */
.highway-progress {
    position: relative;
    padding: 0 14%;
}

.highway-progress__rail {
    position: relative;
    height: 4px;
    border-radius: 999px;
    background-color: #E6E4DD;
    overflow: hidden;
}

.highway-progress__fill {
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #101D32 0%, #C6A15B 100%);
    transform-origin: left center;
    transform: scaleX(0);
}

.highway-progress__nodes {
    position: relative;
    display: flex;
    justify-content: space-between;
    margin-top: -18px;
}

.highway-node {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #E6E4DD;
    color: #777777;
    font-size: 0.75rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.highway-node--active {
    background: #101D32;
    border-color: #C6A15B;
    color: #C6A15B;
    transform: scale(1.12);
    box-shadow: 0 6px 16px rgba(198, 161, 91, 0.35);
}

/* Curtain Reveal */
.curtain-frame {
    height: 240px;
    background-color: #101D32;
    border: 1px solid #E6E4DD;
}

.curtain-frame__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

/* Stacking Perks Deck */
.stack-deck {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

@media (min-width: 960px) {
    .stack-deck {
        min-height: 290px;
    }

    .stack-deck__card {
        position: absolute;
        inset: 0 auto auto 0;
        width: 100%;
    }

    .stack-deck__card:not(:first-child) {
        opacity: 0;
    }

    @media (prefers-reduced-motion: reduce) {
        .stack-deck__card:not(:first-child) {
            opacity: 1;
        }
    }
}

/* Route Pins */
.route-pin-card {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(198, 161, 91, 0.28);
}

/* Bento Glow */
.bento-tile {
    transition: border-color 0.35s ease, box-shadow 0.35s ease !important;
}

.bento-tile--glow {
    border-color: rgba(198, 161, 91, 0.72) !important;
    box-shadow: 0 16px 38px rgba(198, 161, 91, 0.14) !important;
}

@media (max-width: 600px) {
    .home-hero__fleet {
        height: 210px;
        opacity: 0.56;
    }

    .parade-card {
        width: 272px;
    }
}
</style>
