<template>
    <v-app>
        <v-navigation-drawer
            v-model="drawer"
            :rail="isRail"
            rail-width="80"
            color="#101D32"
            width="264"
            class="border-0 admin-sidebar d-print-none"
        >
            <!-- Brand Header -->
            <div :class="isRail ? 'px-2 py-3 d-flex flex-column align-center text-center' : 'px-4 py-3 d-flex align-center'">
                <v-avatar
                    color="rgba(198, 161, 91, 0.16)"
                    size="38"
                    rounded="lg"
                    :class="isRail ? 'mb-1' : 'mr-3'"
                    style="border: 1px solid rgba(198, 161, 91, 0.45);"
                >
                    <v-icon icon="mdi-car-sports" color="#C6A15B" size="22" />
                </v-avatar>
                <div v-if="!isRail">
                    <div class="font-display text-h6 font-weight-bold text-white" style="line-height: 1.15;">
                        Car Rental
                    </div>
                    <div class="text-caption" style="color: #C6A15B; letter-spacing: 0.14em; font-size: 0.65rem !important; text-transform: uppercase;">
                        Executive Suite
                    </div>
                </div>
                <div v-else class="font-display font-weight-bold text-white" style="font-size: 0.65rem; line-height: 1.1;">
                    Car Rental
                </div>
            </div>

            <v-divider style="border-color: rgba(198, 161, 91, 0.22);" />

            <div
                v-if="!isRail"
                class="px-4 pt-3 pb-1 text-caption font-weight-bold"
                style="color: rgba(255, 255, 255, 0.5); letter-spacing: 0.12em; text-transform: uppercase; font-size: 0.68rem !important;"
            >
                Management
            </div>

            <v-list nav density="compact" :class="isRail ? 'px-2 py-2' : 'px-3 py-1'">
                <v-list-item
                    v-for="item in navItems"
                    :key="item.to"
                    :to="item.to"
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :exact="item.exact"
                    rounded="lg"
                    class="admin-nav-item"
                >
                    <v-tooltip v-if="isRail" activator="parent" location="end">
                        {{ item.title }}
                    </v-tooltip>
                </v-list-item>
            </v-list>

            <template #append>
                <v-divider style="border-color: rgba(198, 161, 91, 0.2);" />
                <div :class="isRail ? 'pa-2 d-flex flex-column align-center ga-2' : 'pa-3 d-flex flex-column ga-2'">
                    <!-- Logged-in Account Summary -->
                    <v-tooltip v-if="isRail" location="end">
                        <template #activator="{ props }">
                            <v-avatar
                                v-bind="props"
                                color="rgba(198, 161, 91, 0.18)"
                                size="36"
                                rounded="lg"
                                style="border: 1px solid rgba(198, 161, 91, 0.45);"
                            >
                                <span class="text-caption font-weight-bold" style="color: #C6A15B;">
                                    {{ userInitials }}
                                </span>
                            </v-avatar>
                        </template>
                        <div>
                            <div class="font-weight-bold">{{ authStore.user?.name || 'Staff Account' }}</div>
                            <div class="text-caption">{{ authStore.user?.email || '' }}</div>
                        </div>
                    </v-tooltip>

                    <v-sheet
                        v-else
                        rounded="lg"
                        class="pa-2 px-3 d-flex align-center ga-3"
                        color="rgba(255, 255, 255, 0.05)"
                        style="border: 1px solid rgba(198, 161, 91, 0.22);"
                    >
                        <v-avatar
                            color="rgba(198, 161, 91, 0.18)"
                            size="36"
                            rounded="lg"
                            class="flex-shrink-0"
                            style="border: 1px solid rgba(198, 161, 91, 0.45);"
                        >
                            <span class="text-caption font-weight-bold" style="color: #C6A15B;">
                                {{ userInitials }}
                            </span>
                        </v-avatar>
                        <div class="overflow-hidden flex-grow-1">
                            <div class="d-flex align-center justify-space-between ga-1">
                                <span
                                    class="text-caption text-uppercase font-weight-bold"
                                    style="color: #C6A15B; font-size: 0.62rem !important; letter-spacing: 0.08em;"
                                >
                                    Signed in as
                                </span>
                                <v-chip
                                    size="x-small"
                                    color="secondary"
                                    variant="tonal"
                                    class="text-capitalize font-weight-bold px-2"
                                    style="height: 18px; font-size: 0.62rem !important;"
                                >
                                    {{ authStore.user?.role || 'Staff' }}
                                </v-chip>
                            </div>
                            <div class="text-body-2 font-weight-bold text-white text-truncate" style="line-height: 1.25;">
                                {{ authStore.user?.name || 'Staff Account' }}
                            </div>
                            <div
                                class="text-caption text-truncate"
                                style="color: rgba(255, 255, 255, 0.65); font-size: 0.7rem !important; line-height: 1.2;"
                            >
                                {{ authStore.user?.email || '—' }}
                            </div>
                        </div>
                    </v-sheet>

                    <v-btn
                        v-if="isRail"
                        icon
                        variant="tonal"
                        color="error"
                        size="small"
                        aria-label="Logout"
                        @click="openLogoutDialog"
                    >
                        <v-icon icon="mdi-logout" />
                        <v-tooltip activator="parent" location="end">Logout ({{ authStore.user?.name || 'Staff' }})</v-tooltip>
                    </v-btn>
                    <v-btn
                        v-else
                        variant="tonal"
                        color="error"
                        block
                        size="small"
                        prepend-icon="mdi-logout"
                        @click="openLogoutDialog"
                    >
                        Logout
                    </v-btn>
                </div>
            </template>
        </v-navigation-drawer>

        <v-app-bar color="surface" elevation="0" height="68" class="d-print-none" style="border-bottom: 1px solid #E6E4DD;">
            <v-app-bar-nav-icon color="primary" @click="toggleSidebar" />
            <v-toolbar-title class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                {{ pageTitle }}
            </v-toolbar-title>
            <v-spacer />
            <v-chip
                size="small"
                :color="authStore.isAdmin ? 'primary' : 'secondary'"
                variant="tonal"
                :prepend-icon="authStore.isAdmin ? 'mdi-shield-crown-outline' : 'mdi-account-badge-outline'"
                class="mr-2 text-capitalize font-weight-bold"
            >
                {{ authStore.user?.role || 'Staff' }}
            </v-chip>
            <v-chip
                size="small"
                color="success"
                variant="tonal"
                prepend-icon="mdi-shield-check-outline"
                class="mr-4 d-none d-sm-inline-flex"
            >
                Auto-Lock Active
            </v-chip>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container fluid class="pa-5 pa-md-7">
                <router-view />
            </v-container>
        </v-main>

        <!-- Logout Confirmation Dialog -->
        <v-dialog v-model="logoutDialog" max-width="440" :persistent="loggingOut">
            <v-card class="luxury-card" style="border-top: 4px solid #C6A15B !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Confirm Sign Out
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Log Out of Account?
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" :disabled="loggingOut" @click="logoutDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <div class="text-body-2 mb-4" style="color: #555555;">
                        You are currently signed in with the following account:
                    </div>

                    <v-sheet
                        rounded="lg"
                        class="pa-4 d-flex align-center ga-3"
                        color="#F8F7F4"
                        style="border: 1px solid #E6E4DD;"
                    >
                        <v-avatar
                            color="primary"
                            size="46"
                            rounded="lg"
                            class="flex-shrink-0"
                            style="border: 1px solid rgba(198, 161, 91, 0.55);"
                        >
                            <span class="text-subtitle-2 font-weight-bold" style="color: #C6A15B;">
                                {{ userInitials }}
                            </span>
                        </v-avatar>
                        <div class="overflow-hidden flex-grow-1">
                            <div class="d-flex align-center flex-wrap ga-2 mb-1">
                                <span class="text-subtitle-2 font-weight-bold text-truncate" style="color: #101D32;">
                                    {{ authStore.user?.name || 'Staff Account' }}
                                </span>
                                <v-chip
                                    size="x-small"
                                    :color="authStore.isAdmin ? 'primary' : 'secondary'"
                                    variant="tonal"
                                    :prepend-icon="authStore.isAdmin ? 'mdi-shield-crown-outline' : 'mdi-account-badge-outline'"
                                    class="text-capitalize font-weight-bold"
                                >
                                    {{ authStore.user?.role || 'Staff' }}
                                </v-chip>
                            </div>
                            <div class="text-caption text-truncate" style="color: #666666;">
                                <v-icon icon="mdi-email-outline" size="13" class="mr-1" />
                                {{ authStore.user?.email || '—' }}
                            </div>
                        </div>
                    </v-sheet>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="loggingOut" @click="logoutDialog = false">
                        Cancel
                    </v-btn>
                    <v-btn
                        color="error"
                        variant="flat"
                        :loading="loggingOut"
                        prepend-icon="mdi-logout"
                        @click="handleLogout"
                    >
                        Confirm Logout
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-app>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useDisplay } from 'vuetify';
import { useAuthStore } from '@/stores/auth';

const IDLE_TIMEOUT_MS = 20 * 60 * 1000; // 20 minutes inactivity auto-logout

const drawer = ref(true);
const rail = ref(false);
const { mdAndUp } = useDisplay();
const isRail = computed(() => mdAndUp.value && rail.value);

function toggleSidebar() {
    if (mdAndUp.value) {
        rail.value = !rail.value;
        drawer.value = true;
    } else {
        rail.value = false;
        drawer.value = !drawer.value;
    }
}
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

const logoutDialog = ref(false);
const loggingOut = ref(false);

const userInitials = computed(() => {
    const name = (authStore.user?.name || '').trim();
    if (!name) return 'ST';
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});

const allNavItems = [
    { title: 'Dashboard', icon: 'mdi-view-dashboard-outline', to: '/admin', exact: true },
    { title: 'Vehicles', icon: 'mdi-car-multiple', to: '/admin/vehicles', exact: false },
    { title: 'Categories', icon: 'mdi-shape-outline', to: '/admin/categories', exact: false, adminOnly: true },
    { title: 'Bookings', icon: 'mdi-calendar-check-outline', to: '/admin/bookings', exact: false },
    { title: 'Rentals', icon: 'mdi-key-chain-variant', to: '/admin/rentals', exact: false },
    { title: 'Payments', icon: 'mdi-cash-multiple', to: '/admin/payments', exact: false },
    { title: 'Maintenance', icon: 'mdi-wrench-outline', to: '/admin/maintenance', exact: false },
    { title: 'Staff Accounts', icon: 'mdi-account-tie-outline', to: '/admin/employees', exact: false, adminOnly: true },
    { title: 'Reports', icon: 'mdi-chart-box-outline', to: '/admin/reports', exact: false, adminOnly: true },
    { title: 'Security Logs', icon: 'mdi-shield-check-outline', to: '/admin/security', exact: false, adminOnly: true },
];

const navItems = computed(() =>
    allNavItems.filter((item) => !item.adminOnly || authStore.isAdmin)
);

const pageTitle = computed(() => route.meta.pageTitle || 'Admin Panel');

let idleTimer = null;
const activityEvents = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'];

function resetIdleTimer() {
    if (idleTimer) {
        clearTimeout(idleTimer);
    }
    idleTimer = setTimeout(async () => {
        await authStore.logout();
        await router.push({ name: 'staff-portal', query: { reason: 'timeout' } });
    }, IDLE_TIMEOUT_MS);
}

function openLogoutDialog() {
    logoutDialog.value = true;
}

async function handleLogout() {
    loggingOut.value = true;
    try {
        await authStore.logout();
        logoutDialog.value = false;
        await router.push('/staff-portal');
    } finally {
        loggingOut.value = false;
    }
}

onMounted(() => {
    resetIdleTimer();
    activityEvents.forEach((evt) => window.addEventListener(evt, resetIdleTimer, { passive: true }));
});

onBeforeUnmount(() => {
    if (idleTimer) {
        clearTimeout(idleTimer);
    }
    activityEvents.forEach((evt) => window.removeEventListener(evt, resetIdleTimer));
});
</script>

<style scoped>
.admin-sidebar :deep(.v-navigation-drawer__content) {
    overflow-y: hidden;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.admin-sidebar :deep(.v-navigation-drawer__content::-webkit-scrollbar) {
    display: none;
}

.admin-nav-item {
    min-height: 36px !important;
    margin-bottom: 2px;
    color: rgba(255, 255, 255, 0.84) !important;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.admin-nav-item :deep(.v-icon) {
    color: #C6A15B !important;
    opacity: 1 !important;
}

.admin-nav-item:hover {
    background-color: rgba(198, 161, 91, 0.14) !important;
}

.admin-nav-item.v-list-item--active {
    background-color: #C6A15B !important;
    color: #101D32 !important;
    font-weight: 700 !important;
}

.admin-nav-item.v-list-item--active :deep(.v-list-item-title) {
    font-weight: 700 !important;
}

.admin-nav-item.v-list-item--active :deep(.v-icon) {
    color: #101D32 !important;
}
</style>
