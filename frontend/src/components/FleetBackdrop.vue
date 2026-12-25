<template>
    <div class="fleet-backdrop" aria-hidden="true">
        <v-carousel
            :cycle="!prefersReducedMotion"
            :interval="4500"
            height="100%"
            hide-delimiters
            :show-arrows="false"
            class="h-100"
            :style="{ opacity: String(imageOpacity) }"
        >
            <v-carousel-item
                v-for="car in fleetCars"
                :key="car.name"
                :src="car.src"
                cover
                transition="fade-transition"
                reverse-transition="fade-transition"
            />
        </v-carousel>
        <div class="fleet-backdrop__overlay" :style="{ background: overlayGradient }" />
    </div>
</template>

<script setup>
defineProps({
    imageOpacity: {
        type: Number,
        default: 0.38,
    },
    overlayGradient: {
        type: String,
        default: 'linear-gradient(120deg, rgba(16, 29, 50, 0.92) 0%, rgba(16, 29, 50, 0.72) 55%, rgba(16, 29, 50, 0.82) 100%)',
    },
});

const prefersReducedMotion = typeof window !== 'undefined'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const fleetCars = [
    { name: 'Wigo', src: '/images/vehicles/wigo.jpg' },
    { name: 'Vios', src: '/images/vehicles/vios.jpg' },
    { name: 'Civic', src: '/images/vehicles/civic.jpg' },
    { name: 'Everest', src: '/images/vehicles/everest.jpg' },
    { name: 'Hiace', src: '/images/vehicles/hiace.jpg' },
];
</script>

<style scoped>
.fleet-backdrop {
    position: absolute;
    inset: 0;
    z-index: 0;
    pointer-events: none;
    overflow: hidden;
}

.fleet-backdrop__overlay {
    position: absolute;
    inset: 0;
    z-index: 1;
}
</style>
