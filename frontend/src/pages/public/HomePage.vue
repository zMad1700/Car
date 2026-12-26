<template>
    <div>
        <!-- Hero Section -->
        <v-sheet color="primary" class="home-hero py-14 py-md-16" style="border-bottom: 3px solid #C6A15B;">
            <!-- Shared Vuetify Carousel Background Showcase -->
            <FleetBackdrop :image-opacity="0.4" />

            <v-container class="py-4 py-md-6 home-hero__content">
                <v-row align="center" justify="space-between">
                    <!-- Left Hero Copy -->
                    <v-col cols="12" md="7" class="pr-md-8">
                        <v-fade-transition appear>
                            <div>
                                <v-chip
                                    color="secondary"
                                    variant="outlined"
                                    size="small"
                                    prepend-icon="mdi-crown-outline"
                                    class="text-uppercase font-weight-bold mb-5 px-3"
                                    style="background-color: rgba(198, 161, 91, 0.14); letter-spacing: 0.14em;"
                                >
                                    Classic Luxury &amp; Executive Mobility
                                </v-chip>

                                <h1 class="font-display text-h2 text-sm-h1 font-weight-bold text-white mb-4" style="line-height: 1.08;">
                                    Car Rental
                                </h1>

                                <div class="gold-divider mb-6" />

                                <p class="text-h6 font-weight-regular mb-8" style="max-width: 560px; color: rgba(255, 255, 255, 0.86); line-height: 1.65;">
                                    Curated vehicles maintained to executive standards. Browse our fleet, select your dates, and reserve with instant confirmation—no account required.
                                </p>

                                <div class="d-flex flex-wrap ga-3">
                                    <v-btn
                                        to="/cars"
                                        color="secondary"
                                        size="x-large"
                                        rounded="lg"
                                        variant="flat"
                                        prepend-icon="mdi-car-multiple"
                                        append-icon="mdi-arrow-right"
                                        class="luxury-cta-btn font-weight-bold text-primary px-7"
                                    >
                                        Book Now
                                    </v-btn>

                                    <v-btn
                                        to="/track"
                                        color="secondary"
                                        size="x-large"
                                        rounded="lg"
                                        variant="outlined"
                                        prepend-icon="mdi-magnify"
                                        class="luxury-cta-btn px-6"
                                    >
                                        Track Booking
                                    </v-btn>
                                </div>
                            </div>
                        </v-fade-transition>
                    </v-col>

                    <!-- Right Interactive Quick-Reservation Finder -->
                    <v-col cols="12" md="5" class="mt-8 mt-md-0">
                        <v-slide-y-transition appear>
                            <v-card
                                rounded="xl"
                                elevation="14"
                                class="pa-6 pa-sm-7 bg-surface"
                                style="border-top: 4px solid #C6A15B !important; border: 1px solid rgba(198, 161, 91, 0.35);"
                            >
                                <div class="d-flex align-center justify-space-between mb-4">
                                    <div>
                                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                                            Quick Reservation
                                        </div>
                                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                                            Find Your Ride
                                        </div>
                                    </div>
                                    <v-chip
                                        size="small"
                                        color="success"
                                        variant="tonal"
                                        prepend-icon="mdi-check-circle-outline"
                                        class="font-weight-bold"
                                    >
                                        {{ availableVehicles.length }} Ready
                                    </v-chip>
                                </div>

                                <v-form @submit.prevent="startQuickBooking">
                                    <v-select
                                        v-model="quickForm.vehicle_id"
                                        :items="quickVehicleItems"
                                        item-title="title"
                                        item-value="value"
                                        label="Preferred Vehicle"
                                        prepend-inner-icon="mdi-car-outline"
                                        variant="outlined"
                                        color="primary"
                                        rounded="lg"
                                        density="comfortable"
                                        hide-details
                                        class="mb-3"
                                    />

                                    <v-row dense class="mb-3">
                                        <v-col cols="12" sm="6">
                                            <v-text-field
                                                v-model="quickForm.pickup_date"
                                                label="Pickup Date & Time"
                                                type="datetime-local"
                                                variant="outlined"
                                                color="primary"
                                                rounded="lg"
                                                density="comfortable"
                                                hide-details
                                            />
                                        </v-col>
                                        <v-col cols="12" sm="6">
                                            <v-text-field
                                                v-model="quickForm.return_date"
                                                label="Return Date & Time"
                                                type="datetime-local"
                                                variant="outlined"
                                                color="primary"
                                                rounded="lg"
                                                density="comfortable"
                                                hide-details
                                            />
                                        </v-col>
                                    </v-row>

                                    <v-btn
                                        type="submit"
                                        color="primary"
                                        size="large"
                                        rounded="lg"
                                        block
                                        variant="flat"
                                        append-icon="mdi-arrow-right"
                                        class="luxury-cta-btn font-weight-bold"
                                    >
                                        Continue to Booking
                                    </v-btn>
                                </v-form>

                                <div class="d-flex align-center justify-center ga-2 mt-4 text-caption" style="color: #777777;">
                                    <v-icon icon="mdi-email-fast-outline" size="15" color="secondary" />
                                    <span>Instant reference code &amp; Gmail receipt on confirmation</span>
                                </div>
                            </v-card>
                        </v-slide-y-transition>
                    </v-col>
                </v-row>
            </v-container>
        </v-sheet>

        <!-- Trust & Service Highlights Strip -->
        <v-sheet color="surface" style="border-bottom: 1px solid #E6E4DD;">
            <v-container class="py-5">
                <v-row align="center" dense>
                    <v-col
                        v-for="stat in trustHighlights"
                        :key="stat.title"
                        cols="6"
                        md="3"
                        class="py-2"
                    >
                        <div class="d-flex align-center ga-3">
                            <v-avatar
                                size="42"
                                rounded="lg"
                                color="rgba(16, 29, 50, 0.06)"
                                style="border: 1px solid rgba(198, 161, 91, 0.35);"
                            >
                                <v-icon :icon="stat.icon" color="primary" size="20" />
                            </v-avatar>
                            <div>
                                <div class="text-subtitle-2 font-weight-bold" style="color: #101D32; line-height: 1.2;">
                                    {{ stat.title }}
                                </div>
                                <div class="text-caption" style="color: #777777;">
                                    {{ stat.subtitle }}
                                </div>
                            </div>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </v-sheet>

        <!-- Featured Fleet Preview Section -->
        <v-container v-intersect.once="onFleetIntersect" class="py-14 py-md-16">
            <v-slide-y-transition>
                <div v-show="fleetVisible" class="d-flex flex-wrap align-end justify-space-between ga-4 mb-8">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            Our Curated Fleet
                        </div>
                        <h2 class="font-display text-h3 font-weight-bold mb-2" style="color: #101D32;">
                            Featured Vehicles
                        </h2>
                        <div class="gold-divider" />
                    </div>

                    <!-- Interactive Category Filter Chips -->
                    <v-chip-group
                        v-model="selectedCategory"
                        mandatory
                    >
                        <v-chip
                            value="all"
                            :variant="selectedCategory === 'all' ? 'flat' : 'outlined'"
                            color="primary"
                            filter
                            class="font-weight-medium"
                        >
                            All ({{ vehicles.length }})
                        </v-chip>
                        <v-chip
                            v-for="cat in categoryFilters"
                            :key="cat"
                            :value="cat"
                            :variant="selectedCategory === cat ? 'flat' : 'outlined'"
                            color="primary"
                            filter
                            class="font-weight-medium"
                        >
                            {{ cat }}
                        </v-chip>
                    </v-chip-group>
                </div>
            </v-slide-y-transition>

            <v-row v-if="loadingFleet">
                <v-col v-for="n in 3" :key="n" cols="12" sm="6" md="4">
                    <v-skeleton-loader type="image, article" rounded="xl" border />
                </v-col>
            </v-row>

            <v-fade-transition v-else mode="out-in">
                <v-row :key="selectedCategory">
                    <v-col
                        v-for="vehicle in featuredVehicles"
                        :key="vehicle.id"
                        cols="12"
                        sm="6"
                        md="4"
                    >
                        <VehicleCard :vehicle="vehicle" class="h-100">
                            <template #actions>
                                <div class="w-100 d-flex flex-column ga-2">
                                    <div
                                        v-if="vehicle.status === 'maintenance'"
                                        class="text-caption px-3 py-1 rounded-lg"
                                        style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;"
                                    >
                                        <v-icon icon="mdi-wrench-clock" size="14" class="mr-1" />
                                        <template v-if="vehicle.next_available_at">
                                            Available {{ formatDateTime(vehicle.next_available_at) }}
                                        </template>
                                        <template v-else>
                                            Under admin inspection
                                        </template>
                                    </div>
                                    <v-btn
                                        :to="vehicle.status !== 'maintenance' ? `/book/${vehicle.id}` : undefined"
                                        :disabled="vehicle.status === 'maintenance'"
                                        :color="vehicle.status !== 'maintenance' ? 'primary' : 'grey'"
                                        variant="flat"
                                        rounded="lg"
                                        block
                                        append-icon="mdi-arrow-right"
                                        class="luxury-cta-btn font-weight-semibold"
                                    >
                                        {{ vehicle.status === 'maintenance' ? 'Under Maintenance' : 'Book This Vehicle' }}
                                    </v-btn>
                                </div>
                            </template>
                        </VehicleCard>
                    </v-col>
                </v-row>
            </v-fade-transition>

            <div class="text-center mt-10">
                <v-btn
                    to="/cars"
                    color="primary"
                    variant="outlined"
                    size="large"
                    rounded="lg"
                    append-icon="mdi-arrow-right"
                    class="luxury-cta-btn font-weight-bold px-8"
                >
                    Explore Full Fleet
                </v-btn>
            </div>
        </v-container>

        <!-- How It Works Section -->
        <v-sheet color="surface" style="border-top: 1px solid #E6E4DD; border-bottom: 1px solid #E6E4DD;">
            <v-container v-intersect.once="onStepsIntersect" class="py-14 py-md-16">
                <v-slide-y-transition>
                    <div v-show="stepsVisible" class="text-center mb-12">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            Effortless Experience
                        </div>
                        <h2 class="font-display text-h3 font-weight-bold mb-3" style="color: #101D32;">
                            How It Works
                        </h2>
                        <div class="gold-divider mx-auto mb-3" />
                        <p class="text-body-1" style="color: #777777;">
                            Reserve your preferred vehicle in three refined steps without creating an account.
                        </p>
                    </div>
                </v-slide-y-transition>

                <v-row>
                    <v-col v-for="step in steps" :key="step.title" cols="12" md="4">
                        <v-hover v-slot="{ isHovering, props: hoverProps }">
                            <v-slide-y-transition>
                                <v-card
                                    v-show="stepsVisible"
                                    v-bind="hoverProps"
                                    :to="step.to"
                                    :elevation="isHovering ? 8 : 0"
                                    class="luxury-card luxury-card-hover pa-7 h-100 d-flex flex-column text-decoration-none"
                                    :style="isHovering ? 'border-top: 3px solid #C6A15B !important;' : 'border-top: 3px solid transparent !important;'"
                                >
                                    <div class="d-flex align-center justify-space-between mb-5">
                                        <v-avatar
                                            color="primary"
                                            size="54"
                                            rounded="lg"
                                            style="border: 1px solid rgba(198, 161, 91, 0.5);"
                                        >
                                            <v-icon :icon="step.icon" color="secondary" size="26" />
                                        </v-avatar>
                                        <v-chip
                                            size="x-small"
                                            color="secondary"
                                            variant="tonal"
                                            class="font-weight-bold"
                                            style="letter-spacing: 0.12em;"
                                        >
                                            STEP {{ step.number }}
                                        </v-chip>
                                    </div>

                                    <h3 class="font-display text-h5 font-weight-bold mb-2" style="color: #101D32;">
                                        {{ step.title }}
                                    </h3>
                                    <p class="text-body-2 mb-5 flex-grow-1" style="color: #777777; line-height: 1.65;">
                                        {{ step.description }}
                                    </p>

                                    <div
                                        class="d-inline-flex align-center ga-1 text-caption font-weight-bold text-uppercase"
                                        :style="{ color: isHovering ? '#C6A15B' : '#101D32', letterSpacing: '0.08em' }"
                                    >
                                        <span>{{ step.actionLabel }}</span>
                                        <v-icon
                                            icon="mdi-arrow-right"
                                            size="16"
                                            :style="{ transform: isHovering ? 'translateX(4px)' : 'none', transition: 'transform 0.2s ease' }"
                                        />
                                    </div>
                                </v-card>
                            </v-slide-y-transition>
                        </v-hover>
                    </v-col>
                </v-row>
            </v-container>
        </v-sheet>

        <!-- Why Choose Us + Interactive FAQ Section -->
        <v-container v-intersect.once="onFaqIntersect" class="py-14 py-md-16">
            <v-fade-transition>
                <v-row v-show="faqVisible" align="start">
                    <!-- Left: Why Choose Us -->
                    <v-col cols="12" md="5" class="pr-md-6 mb-8 mb-md-0">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            Executive Standards
                        </div>
                        <h2 class="font-display text-h4 font-weight-bold mb-3" style="color: #101D32;">
                            Why Drive With Us
                        </h2>
                        <div class="gold-divider mb-6" />

                        <div class="d-flex flex-column ga-3">
                            <v-hover
                                v-for="perk in perks"
                                :key="perk.title"
                                v-slot="{ isHovering, props: hoverProps }"
                            >
                                <v-card
                                    v-bind="hoverProps"
                                    :elevation="isHovering ? 4 : 0"
                                    class="luxury-card luxury-card-hover pa-4"
                                >
                                    <div class="d-flex align-start ga-3">
                                        <v-avatar
                                            size="40"
                                            rounded="lg"
                                            color="primary"
                                            class="flex-shrink-0"
                                            style="border: 1px solid rgba(198, 161, 91, 0.45);"
                                        >
                                            <v-icon :icon="perk.icon" color="secondary" size="20" />
                                        </v-avatar>
                                        <div>
                                            <div class="text-subtitle-2 font-weight-bold mb-1" style="color: #101D32;">
                                                {{ perk.title }}
                                            </div>
                                            <div class="text-caption" style="color: #777777; line-height: 1.55;">
                                                {{ perk.description }}
                                            </div>
                                        </div>
                                    </div>
                                </v-card>
                            </v-hover>
                        </div>
                    </v-col>

                    <!-- Right: Expandable Vuetify FAQ Accordion -->
                    <v-col cols="12" md="7">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                            Quick Answers
                        </div>
                        <h2 class="font-display text-h4 font-weight-bold mb-3" style="color: #101D32;">
                            Frequently Asked Questions
                        </h2>
                        <div class="gold-divider mb-6" />

                        <v-expansion-panels variant="accordion" class="luxury-faq">
                            <v-expansion-panel
                                v-for="faq in faqs"
                                :key="faq.question"
                                rounded="lg"
                                class="mb-2"
                                style="border: 1px solid #E6E4DD;"
                            >
                                <v-expansion-panel-title class="font-weight-bold text-body-2" style="color: #101D32;">
                                    {{ faq.question }}
                                </v-expansion-panel-title>
                                <v-expansion-panel-text class="text-body-2" style="color: #555555; line-height: 1.65;">
                                    {{ faq.answer }}
                                </v-expansion-panel-text>
                            </v-expansion-panel>
                        </v-expansion-panels>
                    </v-col>
                </v-row>
            </v-fade-transition>
        </v-container>

        <!-- Closing Executive CTA Banner -->
        <v-container class="pb-16">
            <v-card
                color="primary"
                rounded="xl"
                class="pa-8 pa-md-12 text-center position-relative overflow-hidden"
                style="border-top: 4px solid #C6A15B !important;"
            >
                <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.16em;">
                    Ready When You Are
                </div>
                <h2 class="font-display text-h4 text-sm-h3 font-weight-bold text-white mb-3">
                    Ready for Your Next Drive?
                </h2>
                <p class="text-body-1 mx-auto mb-7" style="max-width: 540px; color: rgba(255, 255, 255, 0.8);">
                    Explore real-time vehicle availability, inspect exterior and interior photos, and book your schedule in minutes.
                </p>
                <div class="d-flex flex-wrap justify-center ga-3">
                    <v-btn
                        to="/cars"
                        color="secondary"
                        size="large"
                        rounded="lg"
                        variant="flat"
                        prepend-icon="mdi-car-multiple"
                        append-icon="mdi-arrow-right"
                        class="luxury-cta-btn font-weight-bold text-primary px-7"
                    >
                        Browse Fleet
                    </v-btn>
                    <v-btn
                        to="/track"
                        color="secondary"
                        size="large"
                        rounded="lg"
                        variant="outlined"
                        prepend-icon="mdi-ticket-confirmation-outline"
                        class="luxury-cta-btn px-6"
                    >
                        Track Existing Booking
                    </v-btn>
                </div>
            </v-card>
        </v-container>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/plugins/axios';
import FleetBackdrop from '@/components/FleetBackdrop.vue';
import VehicleCard from '@/components/VehicleCard.vue';
import { toLocalDateTimeInput } from '@/utils/scheduleAvailability';

const router = useRouter();

const prefersReducedMotion = typeof window !== 'undefined'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const fleetVisible = ref(prefersReducedMotion);
const stepsVisible = ref(prefersReducedMotion);
const faqVisible = ref(prefersReducedMotion);

function onFleetIntersect(isIntersecting) {
    if (isIntersecting) fleetVisible.value = true;
}

function onStepsIntersect(isIntersecting) {
    if (isIntersecting) stepsVisible.value = true;
}

function onFaqIntersect(isIntersecting) {
    if (isIntersecting) faqVisible.value = true;
}

const vehicles = ref([]);
const loadingFleet = ref(true);
const selectedCategory = ref('all');

const tomorrow = new Date();
tomorrow.setDate(tomorrow.getDate() + 1);
tomorrow.setHours(9, 0, 0, 0);

const dayAfter = new Date(tomorrow);
dayAfter.setDate(dayAfter.getDate() + 1);

const quickForm = reactive({
    vehicle_id: null,
    pickup_date: toLocalDateTimeInput(tomorrow),
    return_date: toLocalDateTimeInput(dayAfter),
});

const availableVehicles = computed(() =>
    vehicles.value.filter((v) => v.status !== 'maintenance')
);

const quickVehicleItems = computed(() => [
    { title: 'Any Available Vehicle (Browse Fleet)', value: null },
    ...availableVehicles.value.map((v) => ({
        title: `${v.brand} ${v.model} (${v.year}) — PHP ${Number(v.daily_rate).toLocaleString('en-PH')}/day`,
        value: v.id,
    })),
]);

const categoryFilters = computed(() => {
    const names = new Set();
    vehicles.value.forEach((v) => {
        if (v.category?.name) names.add(v.category.name);
    });
    return Array.from(names);
});

const featuredVehicles = computed(() => {
    const list = selectedCategory.value === 'all'
        ? vehicles.value
        : vehicles.value.filter((v) => v.category?.name === selectedCategory.value);
    return list.slice(0, 6);
});

const trustHighlights = computed(() => [
    {
        icon: 'mdi-car-multiple',
        title: `${vehicles.value.length || 6} Executive Vehicles`,
        subtitle: `${availableVehicles.value.length} available for booking`,
    },
    {
        icon: 'mdi-cash-check',
        title: 'PHP 500 Min. Deposit',
        subtitle: 'Reserve instantly via GCash, Card, or Cash',
    },
    {
        icon: 'mdi-email-check-outline',
        title: 'Automated Gmail Receipt',
        subtitle: 'Official receipt sent upon confirmation',
    },
    {
        icon: 'mdi-shield-car',
        title: 'Post-Rental Inspection',
        subtitle: 'Admin-verified maintenance before every trip',
    },
]);

function startQuickBooking() {
    const query = {};
    if (quickForm.pickup_date) query.pickup = quickForm.pickup_date;
    if (quickForm.return_date) query.return = quickForm.return_date;

    if (quickForm.vehicle_id) {
        router.push({ path: `/book/${quickForm.vehicle_id}`, query });
    } else {
        router.push({ path: '/cars', query });
    }
}

function formatDateTime(value) {
    if (!value) return '';
    return new Date(value).toLocaleString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

async function fetchFleet() {
    loadingFleet.value = true;
    try {
        const { data } = await api.get('/vehicles');
        vehicles.value = data;
    } catch (_) {
        vehicles.value = [];
    } finally {
        loadingFleet.value = false;
    }
}

onMounted(fetchFleet);

const steps = [
    {
        number: '01',
        icon: 'mdi-car-search',
        title: 'Select Your Vehicle',
        description: 'Explore our curated sedans, SUVs, vans, and hatchbacks with interactive exterior & interior previews.',
        actionLabel: 'Browse Fleet',
        to: '/cars',
    },
    {
        number: '02',
        icon: 'mdi-calendar-clock',
        title: 'Reserve Your Dates',
        description: 'Pick an open pickup and return schedule using our live availability calendar—no registration required.',
        actionLabel: 'Book a Vehicle',
        to: '/book',
    },
    {
        number: '03',
        icon: 'mdi-ticket-confirmation-outline',
        title: 'Receive Your Receipt',
        description: 'Get your printable official booking receipt and reference code delivered straight to your Gmail.',
        actionLabel: 'Track Booking',
        to: '/track',
    },
];

const perks = [
    {
        icon: 'mdi-account-off-outline',
        title: 'No Account Required',
        description: 'Book directly in minutes and track, extend, or cancel using your reference code and email.',
    },
    {
        icon: 'mdi-wrench-check-outline',
        title: 'Strict Post-Rental Maintenance',
        description: 'Every returned vehicle automatically enters inspection and only re-opens once cleared by our admin.',
    },
    {
        icon: 'mdi-calendar-sync',
        title: 'Flexible Self-Service Tracking',
        description: 'Check live booking status, view your official receipt, or extend your return date online anytime.',
    },
];

const faqs = [
    {
        question: 'How much downpayment is required to reserve a vehicle?',
        answer: 'A minimum downpayment of PHP 500.00 (or 50% / full payment) is required to secure your reservation. You can pay the remaining balance upon vehicle pickup.',
    },
    {
        question: 'When will I receive my official booking receipt in Gmail?',
        answer: 'Right after you submit your booking, you receive an instant reference code. Once our administrator confirms your reservation, the official booking receipt is automatically emailed to the Gmail address you provided.',
    },
    {
        question: 'What documents do I need to bring on pickup?',
        answer: 'Please bring a valid government-issued ID and a valid driver’s license matching the renter’s name, along with your booking reference code.',
    },
    {
        question: 'Can I extend or cancel my booking after submitting it?',
        answer: 'Yes. Visit the Track Booking page, enter your reference code and email address, and you can extend your return schedule (if no conflict exists) or cancel your reservation directly.',
    },
];
</script>

<style scoped>
.home-hero {
    position: relative;
    isolation: isolate;
    overflow: hidden;
}

.home-hero__content {
    position: relative;
    z-index: 2;
}
</style>
