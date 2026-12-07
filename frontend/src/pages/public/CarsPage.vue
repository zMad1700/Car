<template>
    <v-container ref="carsPageRoot" class="py-10">
        <div class="mb-8">
            <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                Our Curated Fleet
            </div>
            <div style="overflow: hidden;">
                <h1 data-kinetic-reveal data-velocity-skew class="font-display text-h3 font-weight-bold mb-2" style="color: #101D32;">
                    Available Vehicles
                </h1>
            </div>
            <div class="gold-divider mb-3" />
            <p class="text-body-1" style="color: #777777;">
                Inspect exterior and interior views of each model and reserve immediately with no account required.
            </p>
        </div>

        <!-- Available Models Selector & Search -->
        <v-card class="luxury-card pa-4 mb-8">
            <v-row dense align="center">
                <v-col cols="12" md="7">
                    <div class="d-flex flex-wrap align-center ga-2">
                        <v-btn
                            color="secondary"
                            variant="flat"
                            size="default"
                            rounded="pill"
                            prepend-icon="mdi-car-multiple"
                            append-icon="mdi-chevron-down"
                            class="font-weight-bold text-primary px-5"
                            @click="modelsDialog = true"
                        >
                            Available Models ({{ availableVehicles.length }})
                        </v-btn>

                        <v-chip
                            v-if="selectedVehicle"
                            color="primary"
                            variant="tonal"
                            closable
                            class="font-weight-medium"
                            @click:close="selectedVehicleId = null"
                        >
                            Selected: {{ selectedVehicle.brand }} {{ selectedVehicle.model }}
                        </v-chip>
                    </div>
                </v-col>

                <v-col cols="12" md="5">
                    <v-text-field
                        v-model="search"
                        prepend-inner-icon="mdi-magnify"
                        label="Search brand or model"
                        density="compact"
                        hide-details
                        clearable
                    />
                </v-col>
            </v-row>
        </v-card>

        <v-alert v-if="error" type="error" variant="tonal" class="mb-6">
            {{ error }}
        </v-alert>

        <v-row v-if="loading">
            <v-col v-for="n in 6" :key="n" cols="12" sm="6" md="4">
                <v-skeleton-loader type="image, article" rounded="xl" border />
            </v-col>
        </v-row>

        <v-alert v-else-if="filteredVehicles.length === 0" type="info" variant="tonal">
            No vehicles found matching your filter.
        </v-alert>

        <v-row v-else ref="fleetGridRef">
            <v-col
                v-for="vehicle in filteredVehicles"
                :key="vehicle.id"
                cols="12"
                sm="6"
                md="4"
                data-fleet-card
            >
                <VehicleCard :vehicle="vehicle">
                    <template #actions>
                        <div class="w-100 d-flex flex-column ga-2">
                            <div
                                v-if="vehicle.bookings?.length"
                                class="text-caption px-3 py-1 rounded-lg d-flex align-center justify-space-between"
                                style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E;"
                            >
                                <span>
                                    <v-icon icon="mdi-calendar-clock" size="14" class="mr-1" />
                                    {{ vehicle.bookings.length }} reserved slot(s) &bull; Other dates open
                                </span>
                            </div>
                            <div class="d-flex ga-2 w-100">
                                <v-btn
                                    :to="vehicle.status !== 'maintenance' ? `/book/${vehicle.id}` : undefined"
                                    :disabled="vehicle.status === 'maintenance'"
                                    :color="vehicle.status !== 'maintenance' ? 'primary' : 'grey'"
                                    variant="flat"
                                    size="large"
                                    prepend-icon="mdi-calendar-check"
                                    class="font-weight-semibold flex-grow-1"
                                >
                                    {{ vehicle.status === 'maintenance' ? 'Under Maintenance' : 'Book Now' }}
                                </v-btn>
                                <v-btn
                                    v-if="vehicle.status !== 'maintenance'"
                                    variant="outlined"
                                    color="primary"
                                    size="large"
                                    icon="mdi-calendar-month"
                                    aria-label="View availability calendar"
                                    title="View Available Dates & Time Slots"
                                    @click="openCalendar(vehicle)"
                                />
                            </div>
                        </div>
                    </template>
                </VehicleCard>
            </v-col>
        </v-row>

        <!-- Available Car Models Selector Modal -->
        <v-dialog v-model="modelsDialog" max-width="680">
            <v-card class="luxury-card">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Select a Vehicle
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Available Car Models ({{ availableVehicles.length }})
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" color="primary" @click="modelsDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-4">
                    <v-alert v-if="!availableVehicles.length" type="info" variant="tonal">
                        There are currently no available vehicles.
                    </v-alert>

                    <v-list v-else lines="two" class="pa-0">
                        <v-list-item
                            v-for="car in availableVehicles"
                            :key="car.id"
                            rounded="lg"
                            class="mb-2 pa-3"
                            style="border: 1px solid #EFECE6;"
                        >
                            <template #prepend>
                                <v-avatar rounded="lg" size="64" class="mr-3" color="#EFECE6">
                                    <v-img v-if="car.image_url" :src="car.image_url" cover />
                                    <v-icon v-else icon="mdi-car" color="primary" />
                                </v-avatar>
                            </template>

                            <v-list-item-title class="font-weight-bold" style="color: #101D32;">
                                {{ car.brand }} {{ car.model }} ({{ car.year }})
                            </v-list-item-title>

                            <v-list-item-subtitle class="text-caption mt-1" style="color: #777777;">
                                {{ car.category?.name || 'Vehicle' }} &bull;
                                <span class="text-capitalize">{{ car.transmission }}</span> &bull;
                                {{ car.seats }} Seats &bull;
                                <strong style="color: #101D32;">PHP {{ formatMoney(car.daily_rate) }}/day</strong>
                            </v-list-item-subtitle>

                            <template #append>
                                <div class="d-flex align-center ga-2">
                                    <v-btn
                                        size="small"
                                        variant="outlined"
                                        color="primary"
                                        @click="selectModel(car.id)"
                                    >
                                        Select
                                    </v-btn>
                                    <v-btn
                                        :to="`/book/${car.id}`"
                                        size="small"
                                        variant="flat"
                                        color="secondary"
                                        class="font-weight-bold text-primary"
                                        @click="modelsDialog = false"
                                    >
                                        Book
                                    </v-btn>
                                </div>
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-btn
                        v-if="selectedVehicleId"
                        variant="text"
                        color="primary"
                        @click="selectedVehicleId = null; modelsDialog = false"
                    >
                        Show All Models
                    </v-btn>
                    <v-spacer />
                    <v-btn variant="text" color="primary" @click="modelsDialog = false">
                        Close
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Vehicle Availability Calendar Dialog -->
        <v-dialog v-model="calendarDialog" max-width="580">
            <v-card class="luxury-card">
                <v-card-title class="pa-4 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            {{ calendarVehicle?.brand }} {{ calendarVehicle?.model }} ({{ calendarVehicle?.year }})
                        </div>
                        <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                            Check Available Dates &amp; Time Slots
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" @click="calendarDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />
                <v-card-text class="pa-4">
                    <VehicleAvailabilityCalendar
                        v-if="calendarVehicle"
                        :vehicle-id="calendarVehicle.id"
                        :pickup-date="calendarPickup"
                        :return-date="calendarReturn"
                        @select-pickup-date="(v) => (calendarPickup = v)"
                        @select-return-date="(v) => (calendarReturn = v)"
                    />
                </v-card-text>
                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-btn variant="text" color="primary" @click="calendarDialog = false">Close</v-btn>
                    <v-spacer />
                    <v-btn
                        v-if="calendarVehicle"
                        :to="{
                            path: `/book/${calendarVehicle.id}`,
                            query: calendarPickup && calendarReturn ? { pickup: calendarPickup, return: calendarReturn } : undefined,
                        }"
                        color="secondary"
                        variant="flat"
                        class="font-weight-bold text-primary px-5"
                        prepend-icon="mdi-calendar-check"
                        @click="calendarDialog = false"
                    >
                        Book This Vehicle
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-container>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import api from '@/plugins/axios';
import VehicleCard from '@/components/VehicleCard.vue';
import VehicleAvailabilityCalendar from '@/components/VehicleAvailabilityCalendar.vue';
import {
    gsap,
    ScrollTrigger,
    prefersReducedMotion,
    initKineticHeadings,
    initBatchCardCascade,
} from '@/animations/scrollEffects';

const carsPageRoot = ref(null);
const fleetGridRef = ref(null);
let pageCtx;
let hasAnimatedInitialGrid = false;

const vehicles = ref([]);
const selectedVehicleId = ref(null);
const modelsDialog = ref(false);
const calendarDialog = ref(false);
const calendarVehicle = ref(null);
const calendarPickup = ref('');
const calendarReturn = ref('');
const search = ref('');
const loading = ref(true);
const error = ref('');

const availableVehicles = computed(() =>
    vehicles.value.filter((vehicle) => vehicle.status !== 'maintenance')
);

function openCalendar(vehicle) {
    calendarVehicle.value = vehicle;
    calendarPickup.value = '';
    calendarReturn.value = '';
    calendarDialog.value = true;
}

const selectedVehicle = computed(() =>
    vehicles.value.find((vehicle) => vehicle.id === selectedVehicleId.value) || null
);

const filteredVehicles = computed(() => {
    return vehicles.value.filter((vehicle) => {
        if (selectedVehicleId.value && vehicle.id !== selectedVehicleId.value) {
            return false;
        }
        if (search.value?.trim()) {
            const q = search.value.trim().toLowerCase();
            return (
                vehicle.brand.toLowerCase().includes(q) ||
                vehicle.model.toLowerCase().includes(q)
            );
        }
        return true;
    });
});

function formatMoney(value) {
    return Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function selectModel(vehicleId) {
    selectedVehicleId.value = vehicleId;
    modelsDialog.value = false;
}

function unavailableLabel(status) {
    if (status === 'maintenance') return 'Under Maintenance';
    if (status === 'rented') return 'Currently Rented';
    if (status === 'booked') return 'Already Booked';
    return 'Unavailable';
}

async function animateFleetGrid() {
    if (prefersReducedMotion()) return;
    await nextTick();
    const gridEl = fleetGridRef.value?.$el ?? fleetGridRef.value;
    if (!gridEl) return;

    const cards = Array.from(gridEl.querySelectorAll('[data-fleet-card]'));
    if (!cards.length) return;

    if (!hasAnimatedInitialGrid) {
        hasAnimatedInitialGrid = true;
        initBatchCardCascade(cards, { start: 'top 90%' });
    } else {
        gsap.fromTo(
            cards,
            { opacity: 0, y: 20, scale: 0.98 },
            {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.42,
                ease: 'power2.out',
                stagger: 0.05,
                clearProps: 'transform,opacity',
            }
        );
    }
    ScrollTrigger.refresh();
}

async function fetchCatalog() {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get('/vehicles');
        vehicles.value = data;
    } catch (err) {
        error.value = err.response?.data?.message || 'Unable to load vehicles.';
    } finally {
        loading.value = false;
        await animateFleetGrid();
    }
}

watch(
    () => [search.value, selectedVehicleId.value],
    () => {
        if (!loading.value) {
            animateFleetGrid();
        }
    }
);

onMounted(() => {
    const rootEl = carsPageRoot.value?.$el ?? carsPageRoot.value;
    if (!prefersReducedMotion() && rootEl) {
        pageCtx = gsap.context(() => {
            initKineticHeadings(rootEl);
        }, rootEl);
    }
    fetchCatalog();
});

onBeforeUnmount(() => {
    pageCtx?.revert();
});
</script>
