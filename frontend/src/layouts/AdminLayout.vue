<template>
    <v-app>
        <v-navigation-drawer
            v-model="drawer"
            color="#101D32"
            width="264"
            class="border-0 admin-sidebar d-print-none"
        >
            <!-- Brand Header -->
            <div class="pa-5 d-flex align-center">
                <v-avatar
                    color="rgba(198, 161, 91, 0.16)"
                    size="42"
                    rounded="lg"
                    class="mr-3"
                    style="border: 1px solid rgba(198, 161, 91, 0.45);"
                >
                    <v-icon icon="mdi-car-sports" color="#C6A15B" size="24" />
                </v-avatar>
                <div>
                    <div class="font-display text-h6 font-weight-bold text-white" style="line-height: 1.15;">
                        Car Rental
                    </div>
                    <div class="text-caption" style="color: #C6A15B; letter-spacing: 0.14em; font-size: 0.65rem !important; text-transform: uppercase;">
                        Executive Suite
                    </div>
                </div>
            </div>

            <v-divider style="border-color: rgba(198, 161, 91, 0.22);" />

            <div class="px-4 pt-4 pb-1 text-caption font-weight-bold" style="color: rgba(255, 255, 255, 0.5); letter-spacing: 0.12em; text-transform: uppercase;">
                Management
            </div>

            <v-list nav density="comfortable" class="px-3">
                <v-list-item
                    v-for="item in navItems"
                    :key="item.to"
                    :to="item.to"
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :exact="item.exact"
                    rounded="lg"
                    class="mb-1 admin-nav-item"
                />
            </v-list>

            <template #append>
                <v-divider style="border-color: rgba(198, 161, 91, 0.2);" />
                <div class="pa-4 d-flex flex-column ga-2">
                    <v-btn
                        variant="outlined"
                        color="white"
                        block
                        size="small"
                        prepend-icon="mdi-key-change"
                        @click="openPasswordDialog"
                    >
                        Change Password
                    </v-btn>
                    <v-btn
                        to="/"
                        variant="outlined"
                        color="secondary"
                        block
                        size="small"
                        prepend-icon="mdi-open-in-new"
                    >
                        Public Site
                    </v-btn>
                    <v-btn
                        variant="tonal"
                        color="error"
                        block
                        size="small"
                        prepend-icon="mdi-logout"
                        @click="handleLogout"
                    >
                        Logout
                    </v-btn>
                </div>
            </template>
        </v-navigation-drawer>

        <v-app-bar color="surface" elevation="0" height="68" class="d-print-none" style="border-bottom: 1px solid #E6E4DD;">
            <v-app-bar-nav-icon color="primary" @click="drawer = !drawer" />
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

        <!-- Change Password Dialog -->
        <v-dialog v-model="passwordDialog" max-width="460" persistent>
            <v-card class="luxury-card" style="border-top: 4px solid #C6A15B !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Account Security
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Change Account Password
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" @click="passwordDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="passwordError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ passwordError }}
                    </v-alert>
                    <v-alert v-if="passwordSuccess" type="success" variant="tonal" density="compact" class="mb-4">
                        {{ passwordSuccess }}
                    </v-alert>

                    <v-form ref="passwordFormRef" @submit.prevent="submitPasswordChange">
                        <v-text-field
                            v-model="passwordForm.current_password"
                            label="Current Password *"
                            :type="showCurrent ? 'text' : 'password'"
                            prepend-inner-icon="mdi-lock-outline"
                            :append-inner-icon="showCurrent ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                            density="comfortable"
                            :rules="[(v) => !!v || 'Current password is required.']"
                            class="mb-3"
                            @click:append-inner="showCurrent = !showCurrent"
                        />
                        <v-text-field
                            v-model="passwordForm.password"
                            label="New Password *"
                            :type="showNew ? 'text' : 'password'"
                            prepend-inner-icon="mdi-lock-plus-outline"
                            :append-inner-icon="showNew ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                            density="comfortable"
                            :rules="newPasswordRules"
                            hint="At least 8 characters with letters and numbers."
                            persistent-hint
                            class="mb-3"
                            @click:append-inner="showNew = !showNew"
                        />
                        <v-text-field
                            v-model="passwordForm.password_confirmation"
                            label="Confirm New Password *"
                            :type="showNew ? 'text' : 'password'"
                            prepend-inner-icon="mdi-lock-check-outline"
                            density="comfortable"
                            :rules="[(v) => v === passwordForm.password || 'Passwords do not match.']"
                        />
                    </v-form>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="savingPassword" @click="passwordDialog = false">
                        Close
                    </v-btn>
                    <v-btn
                        color="primary"
                        variant="flat"
                        :loading="savingPassword"
                        prepend-icon="mdi-shield-key-outline"
                        @click="submitPasswordChange"
                    >
                        Update Password
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-app>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const IDLE_TIMEOUT_MS = 20 * 60 * 1000; // 20 minutes inactivity auto-logout

const drawer = ref(true);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

const passwordDialog = ref(false);
const passwordFormRef = ref(null);
const savingPassword = ref(false);
const passwordError = ref('');
const passwordSuccess = ref('');
const showCurrent = ref(false);
const showNew = ref(false);

const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const newPasswordRules = [
    (v) => !!v || 'New password is required.',
    (v) => v.length >= 8 || 'Must be at least 8 characters.',
    (v) => (/[A-Za-z]/.test(v) && /\d/.test(v)) || 'Must include both letters and numbers.',
    (v) => v !== passwordForm.current_password || 'Must be different from current password.',
];

const allNavItems = [
    { title: 'Dashboard', icon: 'mdi-view-dashboard-outline', to: '/admin', exact: true },
    { title: 'Vehicles', icon: 'mdi-car-multiple', to: '/admin/vehicles', exact: false },
    { title: 'Categories', icon: 'mdi-shape-outline', to: '/admin/categories', exact: false, adminOnly: true },
    { title: 'Bookings', icon: 'mdi-calendar-check-outline', to: '/admin/bookings', exact: false },
    { title: 'Rentals', icon: 'mdi-key-chain-variant', to: '/admin/rentals', exact: false },
    { title: 'Payments', icon: 'mdi-cash-multiple', to: '/admin/payments', exact: false },
    { title: 'Maintenance', icon: 'mdi-wrench-outline', to: '/admin/maintenance', exact: false },
    { title: 'Employees', icon: 'mdi-account-tie-outline', to: '/admin/employees', exact: false, adminOnly: true },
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

function openPasswordDialog() {
    passwordError.value = '';
    passwordSuccess.value = '';
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    passwordDialog.value = true;
}

async function submitPasswordChange() {
    passwordError.value = '';
    passwordSuccess.value = '';
    const { valid } = await passwordFormRef.value.validate();
    if (!valid) return;

    savingPassword.value = true;
    try {
        const res = await authStore.changePassword({ ...passwordForm });
        passwordSuccess.value = res.message || 'Password updated successfully.';
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';
    } catch (error) {
        const errors = error.response?.data?.errors;
        passwordError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Could not update password.');
    } finally {
        savingPassword.value = false;
    }
}

async function handleLogout() {
    await authStore.logout();
    await router.push('/staff-portal');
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
.admin-nav-item {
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
