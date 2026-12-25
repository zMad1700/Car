<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Fleet Care &amp; Service
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Maintenance
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Returned vehicles automatically enter Maintenance. Admins control the exact date &amp; time each vehicle becomes available again.
                </p>
            </div>

            <div class="d-flex align-center ga-2">
                <v-btn
                    color="secondary"
                    variant="flat"
                    prepend-icon="mdi-wrench-plus"
                    class="font-weight-bold text-primary px-5"
                    @click="openCreateDialog"
                >
                    Log Maintenance
                </v-btn>
                <v-btn
                    variant="outlined"
                    color="primary"
                    prepend-icon="mdi-refresh"
                    :loading="loading"
                    @click="fetchData"
                >
                    Refresh
                </v-btn>
            </div>
        </div>

        <!-- Summary Cards -->
        <v-row class="mb-4">
            <v-col v-for="card in summaryCards" :key="card.label" cols="12" sm="6" md="3">
                <v-card class="luxury-card luxury-card-hover pa-5 h-100">
                    <div class="d-flex align-start justify-space-between mb-2">
                        <span class="text-caption font-weight-bold text-uppercase" style="color: #777777; letter-spacing: 0.08em;">
                            {{ card.label }}
                        </span>
                        <v-avatar size="36" rounded="lg" :color="card.iconBg">
                            <v-icon :icon="card.icon" :color="card.iconColor" size="18" />
                        </v-avatar>
                    </div>
                    <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                        {{ card.value }}
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <!-- Filters & Table -->
        <v-card class="luxury-card overflow-hidden">
            <v-card-title class="pa-4">
                <v-row dense align="center">
                    <v-col cols="12" sm="6" md="5">
                        <v-text-field
                            v-model="search"
                            prepend-inner-icon="mdi-magnify"
                            label="Search vehicle, plate, or description"
                            density="compact"
                            hide-details
                            clearable
                        />
                    </v-col>
                    <v-col cols="12" sm="6" md="3">
                        <v-select
                            v-model="statusFilter"
                            :items="['ongoing', 'done']"
                            label="Filter by Status"
                            density="compact"
                            hide-details
                            clearable
                        />
                    </v-col>
                </v-row>
            </v-card-title>

            <v-data-table
                :headers="headers"
                :items="filteredRecords"
                :loading="loading"
                item-value="id"
                hover
            >
                <template #item.vehicle="{ item }">
                    <div class="d-flex align-center ga-3 py-2">
                        <v-avatar rounded="lg" size="48" color="#EFECE6">
                            <v-img v-if="item.vehicle?.image_url" :src="item.vehicle.image_url" cover />
                            <v-icon v-else icon="mdi-car" color="primary" />
                        </v-avatar>
                        <div>
                            <div class="font-weight-bold" style="color: #101D32;">
                                {{ item.vehicle?.brand }} {{ item.vehicle?.model }}
                            </div>
                            <div class="text-caption" style="color: #777777;">
                                {{ item.vehicle?.plate_number }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #item.description="{ item }">
                    <div class="text-body-2 py-2" style="max-width: 280px; white-space: normal;">
                        {{ item.description }}
                    </div>
                </template>

                <template #item.dates="{ item }">
                    <div class="text-body-2 py-2">
                        <div>
                            <strong>Started:</strong> {{ formatDateTime(item.date_started) }}
                        </div>
                        <div v-if="item.status === 'ongoing'" class="mt-1">
                            <v-chip
                                v-if="item.scheduled_available_at"
                                size="x-small"
                                color="warning"
                                variant="tonal"
                                prepend-icon="mdi-clock-check-outline"
                                class="font-weight-medium"
                            >
                                Auto-Available: {{ formatDateTime(item.scheduled_available_at) }}
                            </v-chip>
                            <v-chip
                                v-else
                                size="x-small"
                                color="primary"
                                variant="tonal"
                                prepend-icon="mdi-hand-back-right-outline"
                            >
                                Manual release (Admin decides)
                            </v-chip>
                        </div>
                        <div v-else class="text-caption mt-1" style="color: #2E7D5B;">
                            Finished: {{ item.date_finished ? formatDateTime(item.date_finished) : '—' }}
                        </div>
                    </div>
                </template>

                <template #item.cost="{ item }">
                    <span class="font-weight-bold" style="color: #101D32;">
                        PHP {{ formatMoney(item.cost) }}
                    </span>
                </template>

                <template #item.status="{ item }">
                    <v-chip
                        :color="item.status === 'ongoing' ? 'error' : 'success'"
                        size="small"
                        variant="tonal"
                        class="text-capitalize font-weight-medium"
                    >
                        {{ item.status }}
                    </v-chip>
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex justify-end align-center ga-1">
                        <v-btn
                            v-if="item.status === 'ongoing' && authStore.isAdmin"
                            size="small"
                            color="primary"
                            variant="outlined"
                            prepend-icon="mdi-calendar-clock"
                            @click="openEditDialog(item)"
                        >
                            Schedule
                        </v-btn>
                        <v-btn
                            v-if="item.status === 'ongoing' && authStore.isAdmin"
                            size="small"
                            color="success"
                            variant="tonal"
                            prepend-icon="mdi-check"
                            @click="markDone(item)"
                        >
                            Set Available
                        </v-btn>
                        <v-btn
                            icon="mdi-pencil-outline"
                            size="small"
                            variant="text"
                            color="primary"
                            title="Edit"
                            @click="openEditDialog(item)"
                        />
                        <v-btn
                            v-if="authStore.isAdmin"
                            icon="mdi-delete-outline"
                            size="small"
                            variant="text"
                            color="error"
                            title="Delete"
                            @click="openDeleteDialog(item)"
                        />
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <!-- Create / Edit Maintenance Dialog -->
        <v-dialog v-model="formDialog" max-width="660" persistent>
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    {{ editingId ? 'Edit Maintenance & Availability Schedule' : 'Log Maintenance' }}
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="formRef" @submit.prevent="saveRecord">
                    <v-card-text class="pa-5">
                        <v-alert v-if="formError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ formError }}
                        </v-alert>

                        <v-select
                            v-model="form.vehicle_id"
                            :items="vehicles"
                            :item-title="(v) => `${v.brand} ${v.model} (${v.plate_number}) — ${v.status}`"
                            item-value="id"
                            label="Select Vehicle *"
                            density="comfortable"
                            :rules="[(v) => !!v || 'Vehicle is required.']"
                            class="mb-3"
                        />

                        <v-textarea
                            v-model="form.description"
                            label="Service / Repair Description *"
                            rows="2"
                            auto-grow
                            density="comfortable"
                            :rules="[(v) => !!v?.trim() || 'Description is required.']"
                            class="mb-3"
                        />

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model.number="form.cost"
                                    label="Cost (PHP) *"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    density="comfortable"
                                    :rules="[(v) => (v !== '' && v !== null && Number(v) >= 0) || 'Cost must be 0 or higher.']"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.status"
                                    :items="authStore.isAdmin ? ['ongoing', 'done'] : ['ongoing']"
                                    label="Status *"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Status is required.']"
                                />
                            </v-col>
                        </v-row>

                        <v-row dense class="mt-1">
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.date_started"
                                    label="Maintenance Start Date & Time *"
                                    type="datetime-local"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Start date & time is required.']"
                                />
                            </v-col>
                            <v-col v-if="form.status === 'done'" cols="12" sm="6">
                                <v-text-field
                                    v-model="form.date_finished"
                                    label="Date & Time Finished"
                                    type="datetime-local"
                                    density="comfortable"
                                    :rules="dateFinishedRules"
                                />
                            </v-col>
                        </v-row>

                        <!-- Admin Flexible Next Available Date & Time Control -->
                        <v-card
                            v-if="authStore.isAdmin && form.status === 'ongoing'"
                            variant="outlined"
                            rounded="lg"
                            class="pa-4 mt-2"
                            style="border-color: #C6A15B; background-color: #FAF9F6;"
                        >
                            <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-2">
                                <div>
                                    <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                        Admin Availability Schedule
                                    </div>
                                    <div class="text-body-2 font-weight-bold" style="color: #101D32;">
                                        Next Available Date &amp; Time (Optional)
                                    </div>
                                </div>
                                <v-btn
                                    v-if="form.scheduled_available_at"
                                    size="x-small"
                                    variant="text"
                                    color="primary"
                                    @click="form.scheduled_available_at = ''"
                                >
                                    Clear (Manual)
                                </v-btn>
                            </div>

                            <v-text-field
                                v-model="form.scheduled_available_at"
                                label="Automatically Change to Available At"
                                type="datetime-local"
                                density="comfortable"
                                :rules="scheduledAvailableRules"
                                hint="Leave empty if you want to mark the vehicle Available manually."
                                persistent-hint
                                class="mb-3"
                            />

                            <div class="d-flex flex-wrap align-center ga-1 mb-3">
                                <span class="text-caption font-weight-bold mr-1" style="color: #777777;">Quick Duration:</span>
                                <v-chip
                                    v-for="preset in durationPresets"
                                    :key="preset.label"
                                    size="x-small"
                                    color="primary"
                                    variant="tonal"
                                    class="cursor-pointer font-weight-medium"
                                    @click="applyDurationPreset(preset.hours)"
                                >
                                    {{ preset.label }}
                                </v-chip>
                            </div>

                            <v-alert
                                :type="form.scheduled_available_at ? 'info' : 'warning'"
                                variant="tonal"
                                density="compact"
                                class="mb-0"
                            >
                                <template v-if="form.scheduled_available_at">
                                    Vehicle stays under <strong>Maintenance</strong> and will automatically change to <strong>Available</strong> on
                                    <strong>{{ formatDateTime(form.scheduled_available_at) }}</strong>.
                                </template>
                                <template v-else>
                                    No end time set — vehicle remains under <strong>Maintenance</strong> until an Admin sets a schedule or clicks <strong>Set Available</strong>.
                                </template>
                            </v-alert>
                        </v-card>
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="saving" @click="formDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn type="submit" color="secondary" variant="flat" class="font-weight-bold text-primary px-5" :loading="saving">
                            {{ editingId ? 'Save Schedule' : 'Save Record' }}
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Delete Dialog -->
        <v-dialog v-model="deleteDialog" max-width="440">
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h6 font-weight-bold" style="color: #101D32;">
                    Delete Maintenance Record
                </v-card-title>
                <v-card-text class="px-5 pb-4">
                    Are you sure you want to delete this maintenance log for
                    <strong>{{ selectedRecord?.vehicle?.brand }} {{ selectedRecord?.vehicle?.model }}</strong>?
                </v-card-text>
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="deleting" @click="deleteDialog = false">
                        Cancel
                    </v-btn>
                    <v-btn color="error" variant="flat" :loading="deleting" @click="confirmDelete">
                        Delete
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snackbar.show" :color="snackbar.color" timeout="3500">
            {{ snackbar.text }}
        </v-snackbar>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();

const records = ref([]);
const vehicles = ref([]);
const loading = ref(false);
const search = ref('');
const statusFilter = ref(null);

const formDialog = ref(false);
const deleteDialog = ref(false);
const formRef = ref(null);
const editingId = ref(null);
const selectedRecord = ref(null);
const saving = ref(false);
const deleting = ref(false);
const formError = ref('');

let autoRefreshTimer = null;

const durationPresets = [
    { label: '+6 hrs', hours: 6 },
    { label: '+12 hrs', hours: 12 },
    { label: '+24 hrs (1 day)', hours: 24 },
    { label: '+48 hrs (2 days)', hours: 48 },
    { label: '+72 hrs (3 days)', hours: 72 },
];

function toLocalDateTimeInput(value = new Date()) {
    const d = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(d.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const form = reactive({
    vehicle_id: null,
    description: '',
    cost: 0,
    date_started: toLocalDateTimeInput(),
    date_finished: '',
    scheduled_available_at: '',
    status: 'ongoing',
});

const snackbar = reactive({
    show: false,
    text: '',
    color: 'success',
});

const headers = [
    { title: 'Vehicle', key: 'vehicle', sortable: false },
    { title: 'Description', key: 'description', sortable: false },
    { title: 'Maintenance Schedule', key: 'dates', sortable: false },
    { title: 'Cost', key: 'cost' },
    { title: 'Status', key: 'status' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const summaryCards = computed(() => {
    const ongoing = records.value.filter((r) => r.status === 'ongoing').length;
    const done = records.value.filter((r) => r.status === 'done').length;
    const totalCost = records.value.reduce((sum, r) => sum + Number(r.cost || 0), 0);

    return [
        { label: 'Total Logs', value: records.value.length, icon: 'mdi-clipboard-text-outline', iconBg: 'rgba(16, 29, 50, 0.08)', iconColor: '#101D32' },
        { label: 'Ongoing', value: ongoing, icon: 'mdi-wrench-clock', iconBg: 'rgba(184, 59, 59, 0.12)', iconColor: '#B83B3B' },
        { label: 'Completed', value: done, icon: 'mdi-check-circle-outline', iconBg: 'rgba(46, 125, 91, 0.12)', iconColor: '#2E7D5B' },
        { label: 'Total Cost', value: `PHP ${formatMoney(totalCost)}`, icon: 'mdi-cash-minus', iconBg: '#101D32', iconColor: '#C6A15B' },
    ];
});

const filteredRecords = computed(() => {
    return records.value.filter((item) => {
        if (statusFilter.value && item.status !== statusFilter.value) return false;
        if (search.value?.trim()) {
            const q = search.value.trim().toLowerCase();
            const text = `${item.vehicle?.brand || ''} ${item.vehicle?.model || ''} ${item.vehicle?.plate_number || ''} ${item.description || ''}`.toLowerCase();
            return text.includes(q);
        }
        return true;
    });
});

const dateFinishedRules = [
    (v) => !v || !form.date_started || new Date(v) >= new Date(form.date_started) || 'Finish date & time cannot be before start.',
];

const scheduledAvailableRules = [
    (v) => !v || !form.date_started || new Date(v) > new Date(form.date_started) || 'Must be after the maintenance start date & time.',
    (v) => !v || new Date(v) > new Date() || 'Must be in the future (or click Set Available now).',
];

function applyDurationPreset(hours) {
    const base = form.date_started ? new Date(form.date_started) : new Date();
    const start = Number.isNaN(base.getTime()) ? new Date() : base;
    const target = new Date(start.getTime() + hours * 60 * 60 * 1000);
    // If the resulting preset is already in the past, base it on current time instead
    const finalDate = target <= new Date()
        ? new Date(Date.now() + hours * 60 * 60 * 1000)
        : target;
    form.scheduled_available_at = toLocalDateTimeInput(finalDate);
}

function formatMoney(value) {
    return Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function notify(text, color = 'success') {
    snackbar.text = text;
    snackbar.color = color;
    snackbar.show = true;
}

async function fetchData() {
    loading.value = true;
    try {
        const [maintRes, vehiclesRes] = await Promise.all([
            api.get('/admin/maintenance'),
            api.get('/admin/vehicles'),
        ]);
        records.value = maintRes.data;
        vehicles.value = vehiclesRes.data;
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to load maintenance logs.', 'error');
    } finally {
        loading.value = false;
    }
}

function openCreateDialog() {
    editingId.value = null;
    form.vehicle_id = vehicles.value[0]?.id ?? null;
    form.description = '';
    form.cost = 0;
    form.date_started = toLocalDateTimeInput();
    form.date_finished = '';
    form.scheduled_available_at = '';
    form.status = 'ongoing';
    formError.value = '';
    formDialog.value = true;
}

function openEditDialog(item) {
    editingId.value = item.id;
    form.vehicle_id = item.vehicle_id;
    form.description = item.description;
    form.cost = item.cost;
    form.date_started = item.date_started ? toLocalDateTimeInput(item.date_started) : toLocalDateTimeInput();
    form.date_finished = item.date_finished ? toLocalDateTimeInput(item.date_finished) : '';
    form.scheduled_available_at = item.scheduled_available_at ? toLocalDateTimeInput(item.scheduled_available_at) : '';
    form.status = item.status;
    formError.value = '';
    formDialog.value = true;
}

function openDeleteDialog(item) {
    selectedRecord.value = item;
    deleteDialog.value = true;
}

async function markDone(item) {
    const started = item.date_started ? toLocalDateTimeInput(item.date_started).replace('T', ' ') : toLocalDateTimeInput().replace('T', ' ');
    const nowStr = toLocalDateTimeInput().replace('T', ' ');
    const finished = new Date(nowStr) >= new Date(started) ? nowStr : started;

    try {
        await api.put(`/admin/maintenance/${item.id}`, {
            vehicle_id: item.vehicle_id,
            description: item.description,
            cost: item.cost,
            date_started: started,
            date_finished: finished,
            status: 'done',
        });
        notify('Maintenance completed — vehicle is now Available for booking.');
        await fetchData();
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to mark done.', 'error');
    }
}

async function saveRecord() {
    formError.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    saving.value = true;
    try {
        const payload = {
            vehicle_id: form.vehicle_id,
            description: form.description.trim(),
            cost: form.cost,
            date_started: form.date_started.replace('T', ' '),
            date_finished: form.status === 'done' && form.date_finished
                ? form.date_finished.replace('T', ' ')
                : null,
            status: form.status,
        };

        if (authStore.isAdmin) {
            payload.scheduled_available_at = form.status === 'ongoing' && form.scheduled_available_at
                ? form.scheduled_available_at.replace('T', ' ')
                : null;
        }

        if (editingId.value) {
            await api.put(`/admin/maintenance/${editingId.value}`, payload);
            notify(
                payload.status === 'done'
                    ? 'Maintenance completed — vehicle is now Available.'
                    : (payload.scheduled_available_at
                        ? `Maintenance updated — vehicle will auto-become Available on ${formatDateTime(payload.scheduled_available_at)}.`
                        : 'Maintenance record updated.')
            );
        } else {
            await api.post('/admin/maintenance', payload);
            notify(
                payload.scheduled_available_at
                    ? `Maintenance logged — vehicle will auto-become Available on ${formatDateTime(payload.scheduled_available_at)}.`
                    : 'Maintenance logged and vehicle marked as Maintenance.'
            );
        }
        formDialog.value = false;
        await fetchData();
    } catch (error) {
        const errors = error.response?.data?.errors;
        formError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to save maintenance record.');
    } finally {
        saving.value = false;
    }
}

async function confirmDelete() {
    if (!selectedRecord.value) return;
    deleting.value = true;
    try {
        await api.delete(`/admin/maintenance/${selectedRecord.value.id}`);
        deleteDialog.value = false;
        notify('Maintenance record deleted.');
        await fetchData();
    } catch (error) {
        deleteDialog.value = false;
        notify(error.response?.data?.message || 'Failed to delete record.', 'error');
    } finally {
        deleting.value = false;
    }
}

onMounted(() => {
    fetchData();
    autoRefreshTimer = setInterval(() => {
        if (!formDialog.value && !deleteDialog.value && records.value.some((r) => r.status === 'ongoing' && r.scheduled_available_at)) {
            fetchData();
        }
    }, 30000);
});

onBeforeUnmount(() => {
    if (autoRefreshTimer) {
        clearInterval(autoRefreshTimer);
    }
});
</script>
