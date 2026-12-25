<template>
    <v-sheet color="primary" class="staff-login-stage d-flex align-center py-10 py-md-14">
        <!-- Homepage Fleet Background Visible Behind Login Card -->
        <FleetBackdrop
            :image-opacity="0.42"
            overlay-gradient="linear-gradient(135deg, rgba(10, 18, 34, 0.86) 0%, rgba(16, 29, 50, 0.72) 50%, rgba(10, 18, 34, 0.88) 100%)"
        />

        <v-container class="staff-login-stage__content">
            <v-row justify="center" align="center">
                <v-col cols="12" sm="10" md="10" lg="9" xl="8">
                    <v-fade-transition appear>
                        <v-card
                            rounded="xl"
                            elevation="16"
                            class="mx-auto overflow-hidden staff-login-card"
                            max-width="880"
                        >
                            <v-row no-gutters>
                                <!-- Left Executive Branding Panel -->
                                <v-col
                                    cols="12"
                                    md="5"
                                    class="staff-login-brand d-flex flex-column justify-center pa-7 pa-sm-9 text-white"
                                >
                                    <div class="mb-5">
                                        <v-chip
                                            color="secondary"
                                            variant="outlined"
                                            size="small"
                                            class="text-uppercase font-weight-bold px-3"
                                            style="background-color: rgba(198, 161, 91, 0.14); letter-spacing: 0.14em;"
                                        >
                                            Executive Access
                                        </v-chip>
                                    </div>

                                    <h2 class="font-display text-h4 font-weight-bold text-white mb-3" style="line-height: 1.2;">
                                        Executive Fleet Operations
                                    </h2>

                                    <div class="gold-divider mb-5" />

                                    <p class="text-body-2 mb-7" style="color: rgba(255, 255, 255, 0.78); line-height: 1.65;">
                                        Manage reservations, vehicle dispatch, and post-rental maintenance from one secure workspace.
                                    </p>

                                    <div class="d-flex flex-column ga-4">
                                        <div
                                            v-for="item in highlights"
                                            :key="item.text"
                                            class="d-flex align-center ga-3"
                                        >
                                            <v-avatar
                                                size="32"
                                                rounded="lg"
                                                color="rgba(198, 161, 91, 0.14)"
                                                style="border: 1px solid rgba(198, 161, 91, 0.35);"
                                            >
                                                <v-icon :icon="item.icon" size="17" color="secondary" />
                                            </v-avatar>
                                            <span class="text-body-2 font-weight-medium" style="color: rgba(255, 255, 255, 0.92);">
                                                {{ item.text }}
                                            </span>
                                        </div>
                                    </div>
                                </v-col>

                                <!-- Right Sign-In Form Panel -->
                                <v-col cols="12" md="7" class="bg-surface pa-7 pa-sm-9 d-flex flex-column justify-center">
                                    <div class="text-center mb-5">
                                        <v-avatar
                                            color="primary"
                                            size="60"
                                            rounded="lg"
                                            class="mb-4 elevation-2"
                                            style="border: 1px solid rgba(198, 161, 91, 0.55);"
                                        >
                                            <v-icon icon="mdi-car-key" size="28" color="secondary" />
                                        </v-avatar>

                                        <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                                            Staff Portal
                                        </h1>
                                        <p class="text-body-2 mt-1 mb-3" style="color: #777777;">
                                            Authorized administrator &amp; employee sign-in
                                        </p>

                                        <!-- Role Clarity Chips -->
                                        <div class="d-flex justify-center ga-2">
                                            <v-chip
                                                size="small"
                                                color="primary"
                                                variant="flat"
                                                prepend-icon="mdi-shield-crown-outline"
                                                class="font-weight-medium px-3"
                                            >
                                                Admin
                                            </v-chip>
                                            <v-chip
                                                size="small"
                                                color="primary"
                                                variant="outlined"
                                                prepend-icon="mdi-badge-account-outline"
                                                class="font-weight-medium px-3"
                                            >
                                                Employee
                                            </v-chip>
                                        </div>
                                    </div>

                                    <v-alert
                                        v-if="sessionNotice"
                                        type="warning"
                                        variant="tonal"
                                        density="compact"
                                        rounded="lg"
                                        class="mb-4"
                                        icon="mdi-timer-alert-outline"
                                    >
                                        {{ sessionNotice }}
                                    </v-alert>

                                    <v-alert
                                        v-if="errorMessage"
                                        type="error"
                                        variant="tonal"
                                        density="compact"
                                        rounded="lg"
                                        class="mb-4"
                                        closable
                                        @click:close="errorMessage = ''"
                                    >
                                        {{ errorMessage }}
                                    </v-alert>

                                    <v-form ref="formRef" v-model="formValid" @submit.prevent="handleLogin">
                                        <v-text-field
                                            v-model="email"
                                            label="Staff Email"
                                            type="email"
                                            variant="outlined"
                                            color="primary"
                                            rounded="lg"
                                            prepend-inner-icon="mdi-email-outline"
                                            density="comfortable"
                                            :rules="emailRules"
                                            autocomplete="email"
                                            class="mb-3"
                                        />

                                        <v-text-field
                                            v-model="password"
                                            label="Password"
                                            :type="showPassword ? 'text' : 'password'"
                                            variant="outlined"
                                            color="primary"
                                            rounded="lg"
                                            prepend-inner-icon="mdi-key-outline"
                                            :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            density="comfortable"
                                            :rules="passwordRules"
                                            autocomplete="current-password"
                                            class="mb-1"
                                            @click:append-inner="showPassword = !showPassword"
                                        />

                                        <v-checkbox
                                            v-model="rememberEmail"
                                            label="Remember my email"
                                            color="primary"
                                            density="compact"
                                            hide-details
                                            class="mb-5"
                                        />

                                        <v-btn
                                            type="submit"
                                            color="secondary"
                                            size="large"
                                            rounded="lg"
                                            block
                                            variant="flat"
                                            prepend-icon="mdi-login-variant"
                                            :loading="authStore.loading"
                                            class="font-weight-bold text-primary"
                                        >
                                            Sign In
                                        </v-btn>
                                    </v-form>

                                    <div class="text-center mt-4">
                                        <v-btn
                                            to="/"
                                            variant="text"
                                            size="small"
                                            color="primary"
                                            prepend-icon="mdi-arrow-left"
                                        >
                                            Back to Car Rental
                                        </v-btn>
                                    </div>

                                    <v-divider class="my-4" style="border-color: #EFECE6;" />

                                    <div class="d-flex align-center justify-center ga-1 text-caption" style="color: #777777;">
                                        <v-icon icon="mdi-shield-check-outline" size="15" color="primary" />
                                        <span>Protected session &bull; Auto-lock enabled</span>
                                    </div>
                                </v-col>
                            </v-row>
                        </v-card>
                    </v-fade-transition>
                </v-col>
            </v-row>
        </v-container>
    </v-sheet>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import FleetBackdrop from '@/components/FleetBackdrop.vue';

const REMEMBER_EMAIL_KEY = 'car_rental_staff_email';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

const highlights = [
    {
        icon: 'mdi-calendar-check-outline',
        text: 'Instant Booking & Gmail Receipts',
    },
    {
        icon: 'mdi-wrench-clock-outline',
        text: 'Dispatch & Scheduled Maintenance',
    },
    {
        icon: 'mdi-shield-check-outline',
        text: 'Role-Based Access & Audit Logs',
    },
];

const sessionNotice = computed(() => {
    if (route.query.reason === 'timeout') {
        return 'Your staff session timed out due to inactivity. Please sign in again.';
    }
    return '';
});

const formRef = ref(null);
const formValid = ref(false);
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const rememberEmail = ref(false);
const errorMessage = ref('');

const emailRules = [
    (v) => !!v || 'Email is required.',
    (v) => /.+@.+\..+/.test(v) || 'Please enter a valid email address.',
];

const passwordRules = [
    (v) => !!v || 'Password is required.',
];

onMounted(() => {
    const savedEmail = localStorage.getItem(REMEMBER_EMAIL_KEY);
    if (savedEmail) {
        email.value = savedEmail;
        rememberEmail.value = true;
    }
});

async function handleLogin() {
    errorMessage.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    const cleanEmail = email.value.trim();
    if (rememberEmail.value) {
        localStorage.setItem(REMEMBER_EMAIL_KEY, cleanEmail);
    } else {
        localStorage.removeItem(REMEMBER_EMAIL_KEY);
    }

    try {
        await authStore.login({
            email: cleanEmail,
            password: password.value,
        });
        if (authStore.mustChangePassword) {
            await router.replace({ name: 'force-change-password' });
            return;
        }
        const redirectTo = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/admin')
            ? route.query.redirect
            : '/admin';
        await router.push(redirectTo);
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message || 'Unable to sign in. Please check your credentials.';
    }
}
</script>

<style scoped>
.staff-login-stage {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    min-height: calc(100vh - 140px);
}

.staff-login-stage__content {
    position: relative;
    z-index: 2;
}

.staff-login-card {
    border-top: 4px solid #C6A15B !important;
    border: 1px solid rgba(198, 161, 91, 0.35);
}

.staff-login-brand {
    background: linear-gradient(160deg, #101D32 0%, #0B1525 100%);
    border-right: 1px solid rgba(198, 161, 91, 0.22);
}

@media (max-width: 959px) {
    .staff-login-brand {
        border-right: none;
        border-bottom: 1px solid rgba(198, 161, 91, 0.22);
    }
}
</style>
