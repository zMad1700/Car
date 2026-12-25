<template>
    <v-app>
        <v-main>
            <v-sheet color="primary" class="force-pw-stage d-flex align-center py-10 py-md-14">
                <FleetBackdrop
                    :image-opacity="0.38"
                    overlay-gradient="linear-gradient(135deg, rgba(10, 18, 34, 0.88) 0%, rgba(16, 29, 50, 0.76) 50%, rgba(10, 18, 34, 0.9) 100%)"
                />

                <v-container class="force-pw-stage__content">
                    <v-row justify="center" align="center">
                        <v-col cols="12" sm="9" md="7" lg="5">
                            <v-fade-transition appear>
                                <v-card
                                    rounded="xl"
                                    elevation="16"
                                    class="bg-surface pa-7 pa-sm-9 mx-auto"
                                    max-width="520"
                                    style="border-top: 4px solid #C6A15B !important; border: 1px solid rgba(198, 161, 91, 0.35);"
                                >
                                    <div class="text-center mb-5">
                                        <v-avatar
                                            color="primary"
                                            size="62"
                                            rounded="lg"
                                            class="mb-4 elevation-2"
                                            style="border: 1px solid rgba(198, 161, 91, 0.55);"
                                        >
                                            <v-icon icon="mdi-key-change" size="30" color="secondary" />
                                        </v-avatar>

                                        <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                                            First-Time Login Security
                                        </div>
                                        <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                                            Change Default Password
                                        </h1>
                                        <p class="text-body-2 mt-2 mb-3" style="color: #777777;">
                                            Welcome, <strong>{{ authStore.user?.name }}</strong> ({{ authStore.user?.email }}).
                                        </p>

                                        <v-chip
                                            size="small"
                                            :color="authStore.isAdmin ? 'primary' : 'secondary'"
                                            variant="tonal"
                                            :prepend-icon="authStore.isAdmin ? 'mdi-shield-crown-outline' : 'mdi-badge-account-outline'"
                                            class="text-capitalize font-weight-bold"
                                        >
                                            {{ authStore.user?.role || 'Staff' }} Account
                                        </v-chip>
                                    </div>

                                    <v-alert
                                        type="warning"
                                        variant="tonal"
                                        density="comfortable"
                                        rounded="lg"
                                        icon="mdi-shield-alert-outline"
                                        class="mb-5"
                                    >
                                        For your security, you must set a new personal password before accessing your dashboard or any system features.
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

                                    <v-form ref="formRef" @submit.prevent="submitPasswordChange">
                                        <v-text-field
                                            v-model="form.current_password"
                                            label="Default / Current Password *"
                                            :type="showCurrent ? 'text' : 'password'"
                                            variant="outlined"
                                            color="primary"
                                            rounded="lg"
                                            prepend-inner-icon="mdi-key-outline"
                                            :append-inner-icon="showCurrent ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            density="comfortable"
                                            :rules="[(v) => !!v || 'Current default password is required.']"
                                            autocomplete="current-password"
                                            class="mb-3"
                                            @click:append-inner="showCurrent = !showCurrent"
                                        />

                                        <v-text-field
                                            v-model="form.password"
                                            label="New Personal Password *"
                                            :type="showNew ? 'text' : 'password'"
                                            variant="outlined"
                                            color="primary"
                                            rounded="lg"
                                            prepend-inner-icon="mdi-lock-plus-outline"
                                            :append-inner-icon="showNew ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            density="comfortable"
                                            :rules="newPasswordRules"
                                            autocomplete="new-password"
                                            class="mb-3"
                                            @click:append-inner="showNew = !showNew"
                                        />

                                        <v-text-field
                                            v-model="form.password_confirmation"
                                            label="Confirm New Password *"
                                            :type="showNew ? 'text' : 'password'"
                                            variant="outlined"
                                            color="primary"
                                            rounded="lg"
                                            prepend-inner-icon="mdi-lock-check-outline"
                                            density="comfortable"
                                            :rules="confirmRules"
                                            autocomplete="new-password"
                                            class="mb-3"
                                        />

                                        <!-- Live Password Checklist -->
                                        <div class="d-flex flex-wrap ga-1 mb-5">
                                            <v-chip
                                                v-for="check in passwordChecks"
                                                :key="check.label"
                                                size="x-small"
                                                :color="check.ok ? 'success' : 'default'"
                                                :variant="check.ok ? 'tonal' : 'outlined'"
                                                :prepend-icon="check.ok ? 'mdi-check-circle' : 'mdi-circle-outline'"
                                            >
                                                {{ check.label }}
                                            </v-chip>
                                        </div>

                                        <v-btn
                                            type="submit"
                                            color="secondary"
                                            size="large"
                                            rounded="lg"
                                            block
                                            variant="flat"
                                            prepend-icon="mdi-shield-check-outline"
                                            append-icon="mdi-arrow-right"
                                            :loading="saving"
                                            class="luxury-cta-btn font-weight-bold text-primary"
                                        >
                                            Update Password &amp; Continue
                                        </v-btn>
                                    </v-form>

                                    <v-divider class="my-5" style="border-color: #EFECE6;" />

                                    <div class="text-center">
                                        <v-btn
                                            variant="text"
                                            size="small"
                                            color="error"
                                            prepend-icon="mdi-logout"
                                            :disabled="saving"
                                            @click="handleLogout"
                                        >
                                            Sign Out Instead
                                        </v-btn>
                                    </div>
                                </v-card>
                            </v-fade-transition>
                        </v-col>
                    </v-row>
                </v-container>
            </v-sheet>
        </v-main>
    </v-app>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import FleetBackdrop from '@/components/FleetBackdrop.vue';

const router = useRouter();
const authStore = useAuthStore();

const formRef = ref(null);
const saving = ref(false);
const errorMessage = ref('');
const showCurrent = ref(false);
const showNew = ref(false);

const form = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const passwordChecks = computed(() => [
    { label: '8+ characters', ok: form.password.length >= 8 },
    { label: 'Has letter', ok: /[A-Za-z]/.test(form.password) },
    { label: 'Has number', ok: /\d/.test(form.password) },
    {
        label: 'Different from default',
        ok: Boolean(form.password) && form.password !== form.current_password,
    },
    {
        label: 'Matches confirmation',
        ok: Boolean(form.password) && form.password === form.password_confirmation,
    },
]);

const newPasswordRules = [
    (v) => !!v || 'New password is required.',
    (v) => v.length >= 8 || 'Must be at least 8 characters.',
    (v) => (/[A-Za-z]/.test(v) && /\d/.test(v)) || 'Must include both letters and numbers.',
    (v) => v !== form.current_password || 'New password must be different from the default password.',
];

const confirmRules = [
    (v) => !!v || 'Please confirm your new password.',
    (v) => v === form.password || 'Passwords do not match.',
];

async function submitPasswordChange() {
    errorMessage.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    saving.value = true;
    try {
        await authStore.changePassword({ ...form });
        await router.replace({ name: 'admin.dashboard' });
    } catch (error) {
        const errors = error.response?.data?.errors;
        errorMessage.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to update password. Please verify your default password.');
    } finally {
        saving.value = false;
    }
}

async function handleLogout() {
    await authStore.logout();
    await router.replace({ name: 'staff-portal' });
}
</script>

<style scoped>
.force-pw-stage {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    min-height: 100vh;
}

.force-pw-stage__content {
    position: relative;
    z-index: 2;
}
</style>
