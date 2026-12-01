<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-4 mb-6">
            <div>
                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Protection &amp; Audit Trail
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Security &amp; Activity Logs
                </h1>
                <p class="text-body-2 mb-0" style="color: #777777;">
                    Monitor admin sign-ins, failed authentication attempts, password updates, and critical fleet actions.
                </p>
            </div>
            <v-btn
                variant="outlined"
                color="primary"
                prepend-icon="mdi-refresh"
                :loading="loading"
                @click="fetchLogs"
            >
                Refresh
            </v-btn>
        </div>

        <!-- Summary Cards -->
        <v-row class="mb-6">
            <v-col v-for="card in summaryCards" :key="card.title" cols="12" sm="6" lg="3">
                <v-card class="luxury-card pa-5 h-100">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <span class="text-caption font-weight-bold text-uppercase" style="color: #777777; letter-spacing: 0.08em;">
                            {{ card.title }}
                        </span>
                        <v-avatar :color="card.bg" size="36" rounded="lg">
                            <v-icon :icon="card.icon" :color="card.iconColor" size="20" />
                        </v-avatar>
                    </div>
                    <div class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                        {{ card.value }}
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-alert v-if="errorMessage" type="error" variant="tonal" class="mb-5">
            {{ errorMessage }}
        </v-alert>

        <v-card class="luxury-card pa-5">
            <v-row dense class="mb-4">
                <v-col cols="12" md="5">
                    <v-text-field
                        v-model="filters.search"
                        label="Search description, email, or IP address"
                        prepend-inner-icon="mdi-magnify"
                        density="comfortable"
                        clearable
                        hide-details
                        @update:model-value="fetchLogs"
                    />
                </v-col>
                <v-col cols="12" sm="6" md="3">
                    <v-select
                        v-model="filters.severity"
                        :items="severityOptions"
                        label="Filter by Severity"
                        density="comfortable"
                        clearable
                        hide-details
                        @update:model-value="fetchLogs"
                    />
                </v-col>
                <v-col cols="12" sm="6" md="4">
                    <v-select
                        v-model="filters.event"
                        :items="eventOptions"
                        label="Filter by Event"
                        density="comfortable"
                        clearable
                        hide-details
                        @update:model-value="fetchLogs"
                    />
                </v-col>
            </v-row>

            <v-data-table
                :headers="headers"
                :items="logs"
                :loading="loading"
                :items-per-page="15"
                class="elevation-0"
            >
                <template #item.created_at="{ item }">
                    <span class="text-body-2">{{ formatDateTime(item.created_at) }}</span>
                </template>

                <template #item.event="{ item }">
                    <v-chip size="x-small" :color="eventColor(item.event)" variant="tonal" class="font-weight-semibold">
                        {{ formatEventLabel(item.event) }}
                    </v-chip>
                </template>

                <template #item.severity="{ item }">
                    <v-chip size="x-small" :color="severityColor(item.severity)" variant="flat" class="text-uppercase font-weight-bold">
                        {{ item.severity }}
                    </v-chip>
                </template>

                <template #item.actor_email="{ item }">
                    <span class="text-body-2 font-weight-medium" style="color: #101D32;">
                        {{ item.actor_email || item.user?.email || 'System / Public' }}
                    </span>
                </template>

                <template #item.ip_address="{ item }">
                    <code class="text-caption">{{ item.ip_address || '—' }}</code>
                </template>

                <template #no-data>
                    <div class="py-8 text-center text-body-2" style="color: #777777;">
                        No security events recorded yet.
                    </div>
                </template>
            </v-data-table>
        </v-card>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';

const logs = ref([]);
const summary = ref({
    total_events: 0,
    failed_logins_24h: 0,
    warnings_count: 0,
    token_ttl_minutes: 240,
});
const loading = ref(true);
const errorMessage = ref('');

const filters = reactive({
    search: '',
    severity: null,
    event: null,
});

const severityOptions = [
    { title: 'Info', value: 'info' },
    { title: 'Warning', value: 'warning' },
    { title: 'Critical', value: 'critical' },
];

const eventOptions = [
    { title: 'Admin Login Success', value: 'login_success' },
    { title: 'Failed Login Attempt', value: 'login_failed' },
    { title: 'Admin Logout', value: 'logout' },
    { title: 'Password Changed', value: 'password_changed' },
    { title: 'Password Change Failed', value: 'password_change_failed' },
    { title: 'Booking Confirmed', value: 'booking_confirmed' },
    { title: 'Booking Cancelled', value: 'booking_cancelled' },
    { title: 'Spam Booking Blocked', value: 'booking_spam_blocked' },
    { title: 'Vehicle Released', value: 'rental_released' },
    { title: 'Vehicle Returned', value: 'rental_returned' },
    { title: 'Payment Recorded', value: 'payment_recorded' },
];

const headers = [
    { title: 'TIMESTAMP', key: 'created_at' },
    { title: 'EVENT', key: 'event' },
    { title: 'SEVERITY', key: 'severity' },
    { title: 'ACTOR / EMAIL', key: 'actor_email' },
    { title: 'DESCRIPTION', key: 'description' },
    { title: 'IP ADDRESS', key: 'ip_address' },
];

const summaryCards = computed(() => [
    {
        title: 'Total Logged Events',
        value: summary.value.total_events,
        icon: 'mdi-shield-check-outline',
        bg: 'rgba(16, 29, 50, 0.08)',
        iconColor: '#101D32',
    },
    {
        title: 'Failed Logins (24h)',
        value: summary.value.failed_logins_24h,
        icon: 'mdi-account-alert-outline',
        bg: 'rgba(220, 38, 38, 0.1)',
        iconColor: '#DC2626',
    },
    {
        title: 'Warnings & Blocks',
        value: summary.value.warnings_count,
        icon: 'mdi-alert-outline',
        bg: 'rgba(217, 119, 6, 0.12)',
        iconColor: '#D97706',
    },
    {
        title: 'Session Token Expiry',
        value: `${summary.value.token_ttl_minutes} min`,
        icon: 'mdi-timer-lock-outline',
        bg: 'rgba(198, 161, 91, 0.16)',
        iconColor: '#9E7B3B',
    },
]);

function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        second: '2-digit',
    });
}

function formatEventLabel(event) {
    return (event || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

function severityColor(severity) {
    if (severity === 'critical') return 'error';
    if (severity === 'warning') return 'warning';
    return 'info';
}

function eventColor(event) {
    if (['login_failed', 'password_change_failed', 'booking_spam_blocked'].includes(event)) return 'error';
    if (['booking_cancelled', 'password_changed'].includes(event)) return 'warning';
    if (['login_success', 'booking_confirmed', 'payment_recorded'].includes(event)) return 'success';
    return 'primary';
}

async function fetchLogs() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const params = {};
        if (filters.search) params.search = filters.search;
        if (filters.severity) params.severity = filters.severity;
        if (filters.event) params.event = filters.event;

        const { data } = await api.get('/admin/security-logs', { params });
        logs.value = data.logs || [];
        summary.value = data.summary || summary.value;
    } catch (error) {
        errorMessage.value = error.response?.data?.message || 'Failed to load security logs.';
    } finally {
        loading.value = false;
    }
}

onMounted(fetchLogs);
</script>
