<template>
    <v-card class="luxury-card pa-5" style="border-top: 3px solid #101D32 !important;">
        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
            <div>
                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                    Schedule &amp; Time Slots
                </div>
                <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                    Availability Calendar
                </div>
            </div>

            <div class="d-flex align-center ga-1">
                <v-btn icon="mdi-chevron-left" size="x-small" variant="text" color="primary" aria-label="Previous month" @click="prevMonth" />
                <span class="text-body-2 font-weight-bold px-2" style="color: #101D32; min-width: 120px; text-align: center;">
                    {{ monthLabel }}
                </span>
                <v-btn icon="mdi-chevron-right" size="x-small" variant="text" color="primary" aria-label="Next month" @click="nextMonth" />
                <v-btn icon="mdi-refresh" size="x-small" variant="text" color="primary" :loading="loading" aria-label="Refresh schedule" @click="fetchAvailability" />
            </div>
        </div>

        <v-progress-linear v-if="loading" indeterminate color="secondary" class="mb-3" />

        <v-alert v-if="maintenanceBlocked" type="error" variant="tonal" density="compact" class="mb-3">
            <template v-if="maintenanceAvailableAt">
                This vehicle is currently under maintenance and is scheduled to become available on
                <strong>{{ formatDateTime(maintenanceAvailableAt) }}</strong>.
            </template>
            <template v-else>
                This vehicle is currently under maintenance and cannot be booked until the administrator marks it as available.
            </template>
        </v-alert>

        <div v-if="selectable && !maintenanceBlocked" class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
            <span class="text-caption" style="color: #777777;">
                Click a green or amber date to set:
            </span>
            <v-btn-toggle v-model="pickTarget" mandatory density="compact" color="primary" variant="outlined">
                <v-btn value="pickup" size="x-small">Pickup Date</v-btn>
                <v-btn value="return" size="x-small">Return Date</v-btn>
            </v-btn-toggle>
        </div>

        <!-- Legend -->
        <div class="d-flex flex-wrap ga-3 mb-3 text-caption">
            <div class="d-flex align-center ga-1">
                <span class="cal-dot cal-dot--available" />
                <span>Available</span>
            </div>
            <div class="d-flex align-center ga-1">
                <span class="cal-dot cal-dot--partial" />
                <span>Time-Slot Limited</span>
            </div>
            <div class="d-flex align-center ga-1">
                <span class="cal-dot cal-dot--booked" />
                <span>Fully Booked</span>
            </div>
            <div v-if="pickupDate || returnDate" class="d-flex align-center ga-1">
                <span class="cal-dot cal-dot--selected" />
                <span>Your Selection</span>
            </div>
        </div>

        <!-- Weekday Headers -->
        <div class="cal-grid cal-grid--header mb-1">
            <div v-for="dayName in weekdays" :key="dayName" class="cal-weekday">
                {{ dayName }}
            </div>
        </div>

        <!-- Calendar Cells -->
        <div class="cal-grid mb-4">
            <button
                v-for="(cell, idx) in calendarCells"
                :key="idx"
                type="button"
                class="cal-cell"
                :class="cellClasses(cell)"
                :disabled="!cell.day || cell.isPast || cell.status === 'booked' || cell.status === 'closed' || maintenanceBlocked"
                :title="cellTooltip(cell)"
                @click="handleDayClick(cell)"
            >
                <span v-if="cell.day">{{ cell.day }}</span>
            </button>
        </div>

        <!-- Selected Day Time Slots Inspector -->
        <div v-if="focusedDateKey && !maintenanceBlocked" class="pa-3 rounded-lg mb-4" style="background-color: #FAF9F6; border: 1px solid #E6E4DD;">
            <div class="d-flex align-center justify-space-between mb-2">
                <span class="text-caption font-weight-bold text-uppercase" style="color: #101D32;">
                    Time Slots on {{ formatDateOnly(focusedDateKey) }}
                </span>
                <v-chip
                    size="x-small"
                    :color="focusedStatusChip.color"
                    variant="tonal"
                    class="font-weight-bold text-uppercase"
                >
                    {{ focusedStatusChip.label }}
                </v-chip>
            </div>

            <div class="d-flex flex-wrap ga-1">
                <v-chip
                    v-for="slot in dayTimeSlots"
                    :key="slot.time"
                    size="x-small"
                    :color="slot.isBooked ? 'error' : (slot.isPast ? 'default' : 'success')"
                    :variant="slot.disabled ? 'tonal' : 'outlined'"
                    :disabled="slot.disabled || !selectable"
                    :class="selectable && !slot.disabled ? 'cursor-pointer' : ''"
                    @click="handleTimeSlotClick(slot)"
                >
                    {{ slot.label }}
                    <span v-if="slot.isBooked" class="ml-1">(Booked)</span>
                    <span v-else-if="slot.isPast" class="ml-1">(Past)</span>
                </v-chip>
            </div>
        </div>

        <!-- Upcoming Reserved Slots Summary -->
        <div>
            <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #777777; letter-spacing: 0.08em;">
                Reserved Schedules ({{ reservedSlots.length }})
            </div>
            <div v-if="!reservedSlots.length" class="text-caption pa-3 rounded-lg" style="background-color: #F0FDF4; color: #166534;">
                No upcoming reservations — all future dates and time slots are currently open.
            </div>
            <div v-else class="d-flex flex-column ga-2" style="max-height: 180px; overflow-y: auto;">
                <div
                    v-for="slot in reservedSlots"
                    :key="slot.id"
                    class="d-flex flex-wrap align-center justify-space-between ga-2 pa-2 rounded-lg text-caption"
                    style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;"
                >
                    <div>
                        <div>
                            <strong>{{ formatDateTime(slot.pickup_date) }}</strong>
                            &rarr;
                            <strong>{{ formatDateTime(slot.return_date) }}</strong>
                        </div>
                        <div style="font-size: 0.7rem; opacity: 0.85;">
                            +1 day inspection buffer (open {{ formatBufferOpenDate(slot.blocked_until || slot.return_date) }} onwards)
                        </div>
                    </div>
                    <v-chip size="x-small" :color="slot.status === 'confirmed' ? 'error' : 'warning'" variant="flat" class="text-uppercase font-weight-bold">
                        {{ slot.status }}
                    </v-chip>
                </div>
            </div>
        </div>
    </v-card>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import api from '@/plugins/axios';
import {
    formatScheduleDateTime,
    getDayAvailabilityStatus,
    getQuickSlotsForDate,
    toDateKey,
} from '@/utils/scheduleAvailability';

const props = defineProps({
    vehicleId: {
        type: [Number, String, null],
        default: null,
    },
    pickupDate: {
        type: String,
        default: '',
    },
    returnDate: {
        type: String,
        default: '',
    },
    selectable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits([
    'select-pickup-date',
    'select-return-date',
    'availability-loaded',
]);

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const loading = ref(false);
const maintenanceBlocked = ref(false);
const maintenanceAvailableAt = ref(null);
const reservedSlots = ref([]);
const pickTarget = ref('pickup');

const initialDate = props.pickupDate ? new Date(props.pickupDate) : new Date();
const viewYear = ref(Number.isNaN(initialDate.getTime()) ? new Date().getFullYear() : initialDate.getFullYear());
const viewMonth = ref(Number.isNaN(initialDate.getTime()) ? new Date().getMonth() : initialDate.getMonth());
const focusedDateKey = ref(toDateKey(new Date()));

function parseDateOnlyKey(str) {
    if (!str) return '';
    return str.slice(0, 10);
}

const monthLabel = computed(() =>
    new Date(viewYear.value, viewMonth.value, 1).toLocaleString('en-PH', {
        month: 'long',
        year: 'numeric',
    })
);

function getQuickSlotsForDateLocal(dateKey) {
    return getQuickSlotsForDate(dateKey, reservedSlots.value);
}

function getDayStatus(dateKey) {
    return getDayAvailabilityStatus(dateKey, reservedSlots.value);
}

const calendarCells = computed(() => {
    const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const todayKey = toDateKey(new Date());
    const pickupKey = parseDateOnlyKey(props.pickupDate);
    const returnKey = parseDateOnlyKey(props.returnDate);

    const cells = [];
    for (let i = 0; i < firstDay; i++) {
        cells.push({ day: null });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const pad = (n) => String(n).padStart(2, '0');
        const dateKey = `${viewYear.value}-${pad(viewMonth.value + 1)}-${pad(day)}`;
        const isPast = dateKey < todayKey;
        const status = getDayStatus(dateKey);
        const isSelected = Boolean(
            (pickupKey && returnKey && dateKey >= pickupKey && dateKey <= returnKey) ||
            (pickupKey && dateKey === pickupKey) ||
            (returnKey && dateKey === returnKey)
        );

        cells.push({
            day,
            dateKey,
            isPast,
            status,
            isSelected,
            isFocused: focusedDateKey.value === dateKey,
        });
    }

    return cells;
});

const focusedDayStatus = computed(() => {
    if (!focusedDateKey.value) return 'available';
    return getDayStatus(focusedDateKey.value);
});

const focusedStatusChip = computed(() => {
    if (focusedDayStatus.value === 'booked') return { color: 'error', label: 'Fully Booked' };
    if (focusedDayStatus.value === 'closed') return { color: 'default', label: 'No Slots Left Today' };
    if (focusedDayStatus.value === 'partial') return { color: 'warning', label: 'Partial Slots Open' };
    return { color: 'success', label: 'Available' };
});

const dayTimeSlots = computed(() => getQuickSlotsForDateLocal(focusedDateKey.value));

function cellClasses(cell) {
    if (!cell.day) return 'cal-cell--empty';
    const classes = [];
    if (cell.isPast || cell.status === 'closed' || maintenanceBlocked.value) {
        classes.push('cal-cell--disabled');
    } else if (cell.status === 'booked') {
        classes.push('cal-cell--booked');
    } else if (cell.status === 'partial') {
        classes.push('cal-cell--partial');
    } else {
        classes.push('cal-cell--available');
    }

    if (cell.isSelected && !cell.isPast) {
        classes.push('cal-cell--selected');
    }
    if (cell.isFocused) {
        classes.push('cal-cell--focused');
    }
    return classes.join(' ');
}

function cellTooltip(cell) {
    if (!cell.day) return '';
    if (cell.isPast) return 'Past date';
    if (cell.status === 'closed') return 'No available time slots left today';
    if (maintenanceBlocked.value) return 'Vehicle under maintenance';
    if (cell.status === 'booked') return 'Fully reserved on this date';
    if (cell.status === 'partial') return 'Partially open — click to view available time slots';
    return 'Available — click to select';
}

function handleDayClick(cell) {
    if (!cell.day || cell.isPast || maintenanceBlocked.value) return;
    focusedDateKey.value = cell.dateKey;
    if (!props.selectable || cell.status === 'booked' || cell.status === 'closed') return;

    const firstOpenTime = dayTimeSlots.value.find((s) => !s.disabled)?.time || '09:00';
    const currentTargetTime = pickTarget.value === 'pickup'
        ? (props.pickupDate?.slice(11, 16) || firstOpenTime)
        : (props.returnDate?.slice(11, 16) || firstOpenTime);

    const chosenPointMs = new Date(`${cell.dateKey}T${currentTargetTime}:00`).getTime();
    const isChosenTimeBlocked = reservedSlots.value.some((slot) => {
        const sStart = new Date(slot.pickup_date).getTime();
        const sEnd = new Date(slot.return_date).getTime();
        return chosenPointMs >= sStart && chosenPointMs < sEnd;
    });

    const safeTime = isChosenTimeBlocked ? firstOpenTime : currentTargetTime;
    const formatted = `${cell.dateKey}T${safeTime}`;

    if (pickTarget.value === 'pickup') {
        emit('select-pickup-date', formatted);
        pickTarget.value = 'return';
    } else {
        emit('select-return-date', formatted);
        pickTarget.value = 'pickup';
    }
}

function handleTimeSlotClick(slot) {
    if (!props.selectable || slot.disabled || !focusedDateKey.value) return;
    const formatted = `${focusedDateKey.value}T${slot.time}`;
    if (pickTarget.value === 'pickup') {
        emit('select-pickup-date', formatted);
        pickTarget.value = 'return';
    } else {
        emit('select-return-date', formatted);
    }
}

function prevMonth() {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
}

function nextMonth() {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
}

function formatDateOnly(dateKey) {
    return new Date(`${dateKey}T00:00:00`).toLocaleDateString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

function formatDateTime(value) {
    return formatScheduleDateTime(value);
}

function formatBufferOpenDate(blockedUntil) {
    if (!blockedUntil) return 'next available day';
    const d = new Date(blockedUntil);
    d.setDate(d.getDate() + 1);
    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
}

async function fetchAvailability() {
    if (!props.vehicleId) {
        reservedSlots.value = [];
        maintenanceBlocked.value = false;
        maintenanceAvailableAt.value = null;
        return;
    }

    loading.value = true;
    try {
        const { data } = await api.get(`/vehicles/${props.vehicleId}/availability`);
        maintenanceBlocked.value = Boolean(data.maintenance_blocked);
        maintenanceAvailableAt.value = data.maintenance_available_at || null;
        reservedSlots.value = data.reserved_slots || [];
        emit('availability-loaded', {
            maintenance_blocked: maintenanceBlocked.value,
            maintenance_available_at: maintenanceAvailableAt.value,
            reserved_slots: reservedSlots.value,
        });
    } finally {
        loading.value = false;
    }
}

watch(() => props.vehicleId, fetchAvailability, { immediate: true });

watch(
    () => props.pickupDate,
    (newVal) => {
        if (newVal) {
            focusedDateKey.value = parseDateOnlyKey(newVal);
        }
    }
);

defineExpose({ fetchAvailability });
</script>

<style scoped>
.cal-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 6px;
}

.cal-weekday {
    text-align: center;
    font-size: 0.7rem;
    font-weight: 700;
    color: #777777;
    text-transform: uppercase;
}

.cal-cell {
    height: 36px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.12s ease, box-shadow 0.12s ease;
}

.cal-cell--empty {
    pointer-events: none;
    background: transparent;
}

.cal-cell--disabled {
    background-color: #F3F4F6;
    color: #9CA3AF;
    cursor: not-allowed;
}

.cal-cell--available {
    background-color: #ECFDF5;
    border-color: #A7F3D0;
    color: #065F46;
    cursor: pointer;
}

.cal-cell--available:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(16, 29, 50, 0.1);
}

.cal-cell--partial {
    background-color: #FFFBEB;
    border-color: #FCD34D;
    color: #92400E;
    cursor: pointer;
}

.cal-cell--booked {
    background-color: #FEF2F2;
    border-color: #FECACA;
    color: #B91C1C;
    text-decoration: line-through;
    cursor: not-allowed;
}

.cal-cell--selected {
    background-color: #101D32 !important;
    border-color: #C6A15B !important;
    color: #FFFFFF !important;
}

.cal-cell--focused {
    outline: 2px solid #C6A15B;
    outline-offset: 1px;
}

.cal-dot {
    width: 10px;
    height: 10px;
    border-radius: 9999px;
    display: inline-block;
}

.cal-dot--available {
    background-color: #10B981;
}

.cal-dot--partial {
    background-color: #F59E0B;
}

.cal-dot--booked {
    background-color: #EF4444;
}

.cal-dot--selected {
    background-color: #101D32;
    border: 2px solid #C6A15B;
}
</style>
