<template>
    <v-menu
        v-model="menuOpen"
        :close-on-content-click="false"
        location="bottom start"
        offset="6"
    >
        <template #activator="{ props: activatorProps }">
            <v-text-field
                v-bind="activatorProps"
                :model-value="displayValue"
                :label="label"
                prepend-inner-icon="mdi-calendar-clock"
                append-inner-icon="mdi-chevron-down"
                density="comfortable"
                readonly
                :rules="rules"
                class="cursor-pointer"
            />
        </template>

        <v-card width="360" max-width="95vw" class="luxury-card pa-4" style="border-top: 3px solid #C6A15B !important;">
            <!-- Header -->
            <div class="d-flex align-center justify-space-between mb-2">
                <v-btn icon="mdi-chevron-left" size="x-small" variant="text" color="primary" aria-label="Previous month" @click="prevMonth" />
                <span class="text-body-2 font-weight-bold" style="color: #101D32;">
                    {{ monthLabel }}
                </span>
                <v-btn icon="mdi-chevron-right" size="x-small" variant="text" color="primary" aria-label="Next month" @click="nextMonth" />
            </div>

            <!-- Legend -->
            <div class="d-flex flex-wrap ga-3 mb-2" style="font-size: 0.7rem; color: #555555;">
                <div class="d-flex align-center ga-1">
                    <span class="picker-dot picker-dot--available" />
                    <span>Available</span>
                </div>
                <div class="d-flex align-center ga-1">
                    <span class="picker-dot picker-dot--partial" />
                    <span>Partial</span>
                </div>
                <div class="d-flex align-center ga-1">
                    <span class="picker-dot picker-dot--booked" />
                    <span>Booked</span>
                </div>
            </div>

            <!-- Weekdays -->
            <div class="picker-grid mb-1">
                <div v-for="d in weekdays" :key="d" class="picker-weekday">{{ d }}</div>
            </div>

            <!-- Day Cells -->
            <div class="picker-grid mb-3">
                <button
                    v-for="(cell, idx) in calendarCells"
                    :key="idx"
                    type="button"
                    class="picker-cell"
                    :class="cellClasses(cell)"
                    :disabled="!cell.day || cell.isBeforeMin || cell.status === 'booked' || cell.status === 'closed' || maintenanceBlocked"
                    :title="cellTooltip(cell)"
                    @click="selectDay(cell)"
                >
                    <span v-if="cell.day">{{ cell.day }}</span>
                </button>
            </div>

            <v-divider class="mb-3" style="border-color: #EFECE6;" />

            <!-- Time Selection -->
            <div class="mb-2 d-flex align-center justify-space-between">
                <span class="text-caption font-weight-bold text-uppercase" style="color: #101D32;">
                    Select Time ({{ selectedDateLabel }})
                </span>
                <input
                    v-model="selectedTime"
                    type="time"
                    class="picker-time-input"
                    aria-label="Custom time"
                    @change="emitDateTime(false)"
                />
            </div>

            <div class="d-flex flex-wrap ga-1 mb-3">
                <v-chip
                    v-for="slot in dayTimeSlots"
                    :key="slot.time"
                    size="x-small"
                    :color="slotChipColor(slot)"
                    :variant="slot.time === selectedTime ? 'flat' : (slot.disabled ? 'tonal' : 'outlined')"
                    :disabled="slot.disabled || maintenanceBlocked"
                    :class="!slot.disabled && !maintenanceBlocked ? 'cursor-pointer font-weight-medium' : ''"
                    @click="selectTimeSlot(slot)"
                >
                    {{ slot.label }}
                    <span v-if="slot.isBooked" class="ml-1">(Booked)</span>
                    <span v-else-if="slot.isPast" class="ml-1">(Past)</span>
                </v-chip>
            </div>

            <div class="d-flex justify-end">
                <v-btn size="small" color="primary" variant="flat" @click="menuOpen = false">
                    Done
                </v-btn>
            </div>
        </v-card>
    </v-menu>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
    formatScheduleDateTime,
    getDayAvailabilityStatus,
    getQuickSlotsForDate,
    toDateKey,
} from '@/utils/scheduleAvailability';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    label: {
        type: String,
        required: true,
    },
    reservedSlots: {
        type: Array,
        default: () => [],
    },
    maintenanceBlocked: {
        type: Boolean,
        default: false,
    },
    minDateTime: {
        type: String,
        default: '',
    },
    rules: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['update:modelValue']);

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const menuOpen = ref(false);

const parsedInitial = computed(() => {
    if (props.modelValue && props.modelValue.includes('T')) {
        return {
            date: props.modelValue.slice(0, 10),
            time: props.modelValue.slice(11, 16),
        };
    }
    return {
        date: toDateKey(new Date()),
        time: '09:00',
    };
});

const selectedDate = ref(parsedInitial.value.date);
const selectedTime = ref(parsedInitial.value.time);

const initMonthDate = new Date(`${selectedDate.value}T00:00:00`);
const viewYear = ref(Number.isNaN(initMonthDate.getTime()) ? new Date().getFullYear() : initMonthDate.getFullYear());
const viewMonth = ref(Number.isNaN(initMonthDate.getTime()) ? new Date().getMonth() : initMonthDate.getMonth());

watch(
    () => props.modelValue,
    (val) => {
        if (val && val.includes('T')) {
            selectedDate.value = val.slice(0, 10);
            selectedTime.value = val.slice(11, 16);
        }
    }
);

const minTimestampMs = computed(() => {
    if (!props.minDateTime) return null;
    const ms = new Date(props.minDateTime).getTime();
    return Number.isNaN(ms) ? null : ms;
});

const displayValue = computed(() =>
    props.modelValue ? formatScheduleDateTime(props.modelValue) : ''
);

const selectedDateLabel = computed(() => {
    if (!selectedDate.value) return '';
    return new Date(`${selectedDate.value}T00:00:00`).toLocaleDateString('en-PH', {
        month: 'short',
        day: 'numeric',
    });
});

const monthLabel = computed(() =>
    new Date(viewYear.value, viewMonth.value, 1).toLocaleString('en-PH', {
        month: 'long',
        year: 'numeric',
    })
);

const dayTimeSlots = computed(() =>
    getQuickSlotsForDate(selectedDate.value, props.reservedSlots, minTimestampMs.value)
);

const calendarCells = computed(() => {
    const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const todayKey = toDateKey(new Date());
    const minDayKey = props.minDateTime ? props.minDateTime.slice(0, 10) : todayKey;
    const effectiveMinKey = minDayKey > todayKey ? minDayKey : todayKey;

    const cells = [];
    for (let i = 0; i < firstDay; i++) {
        cells.push({ day: null });
    }

    const pad = (n) => String(n).padStart(2, '0');
    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${viewYear.value}-${pad(viewMonth.value + 1)}-${pad(day)}`;
        const isBeforeMin = dateKey < effectiveMinKey;
        const status = getDayAvailabilityStatus(dateKey, props.reservedSlots, minTimestampMs.value);
        cells.push({
            day,
            dateKey,
            isBeforeMin,
            status,
            isSelected: selectedDate.value === dateKey,
        });
    }

    return cells;
});

function cellClasses(cell) {
    if (!cell.day) return 'picker-cell--empty';
    const classes = [];
    if (cell.isBeforeMin || cell.status === 'closed' || props.maintenanceBlocked) {
        classes.push('picker-cell--disabled');
    } else if (cell.status === 'booked') {
        classes.push('picker-cell--booked');
    } else if (cell.status === 'partial') {
        classes.push('picker-cell--partial');
    } else {
        classes.push('picker-cell--available');
    }

    if (cell.isSelected && !cell.isBeforeMin) {
        classes.push('picker-cell--selected');
    }
    return classes.join(' ');
}

function cellTooltip(cell) {
    if (!cell.day) return '';
    if (cell.isBeforeMin) return 'Before minimum allowed date';
    if (cell.status === 'closed') return 'No available time slots left on this day';
    if (props.maintenanceBlocked) return 'Vehicle under maintenance';
    if (cell.status === 'booked') return 'Fully reserved on this date';
    if (cell.status === 'partial') return 'Partially booked — click to choose an open time slot';
    return 'Available';
}

function slotChipColor(slot) {
    if (slot.isBooked) return 'error';
    if (slot.isPast) return 'default';
    if (slot.time === selectedTime.value) return 'primary';
    return 'success';
}

function selectDay(cell) {
    if (!cell.day || cell.isBeforeMin || cell.status === 'booked' || cell.status === 'closed' || props.maintenanceBlocked) {
        return;
    }
    selectedDate.value = cell.dateKey;

    const slots = getQuickSlotsForDate(cell.dateKey, props.reservedSlots, minTimestampMs.value);
    const currentStillOpen = slots.some((s) => s.time === selectedTime.value && !s.disabled);
    if (!currentStillOpen) {
        const firstOpen = slots.find((s) => !s.disabled);
        if (firstOpen) {
            selectedTime.value = firstOpen.time;
        }
    }

    emitDateTime(false);
}

function selectTimeSlot(slot) {
    if (slot.disabled || props.maintenanceBlocked) return;
    selectedTime.value = slot.time;
    emitDateTime(true);
}

function emitDateTime(closeAfter) {
    if (!selectedDate.value || !selectedTime.value) return;
    emit('update:modelValue', `${selectedDate.value}T${selectedTime.value}`);
    if (closeAfter) {
        menuOpen.value = false;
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
</script>

<style scoped>
.picker-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 5px;
}

.picker-weekday {
    text-align: center;
    font-size: 0.68rem;
    font-weight: 700;
    color: #777777;
    text-transform: uppercase;
}

.picker-cell {
    height: 34px;
    border-radius: 7px;
    font-size: 0.78rem;
    font-weight: 600;
    border: 1px solid transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.1s ease;
}

.picker-cell--empty {
    pointer-events: none;
    background: transparent;
}

.picker-cell--disabled {
    background-color: #F3F4F6;
    color: #9CA3AF;
    cursor: not-allowed;
}

.picker-cell--available {
    background-color: #ECFDF5;
    border-color: #A7F3D0;
    color: #065F46;
    cursor: pointer;
}

.picker-cell--available:hover {
    transform: translateY(-1px);
}

.picker-cell--partial {
    background-color: #FFFBEB;
    border-color: #F59E0B;
    color: #92400E;
    cursor: pointer;
}

.picker-cell--booked {
    background-color: #FEF2F2;
    border-color: #EF4444;
    color: #B91C1C;
    text-decoration: line-through;
    cursor: not-allowed;
}

.picker-cell--selected {
    background-color: #101D32 !important;
    border-color: #C6A15B !important;
    color: #FFFFFF !important;
}

.picker-dot {
    width: 9px;
    height: 9px;
    border-radius: 9999px;
    display: inline-block;
}

.picker-dot--available {
    background-color: #10B981;
}

.picker-dot--partial {
    background-color: #F59E0B;
}

.picker-dot--booked {
    background-color: #EF4444;
}

.picker-time-input {
    border: 1px solid #D6D3CB;
    border-radius: 6px;
    padding: 2px 6px;
    font-size: 0.78rem;
    color: #101D32;
    background: #FFFFFF;
}
</style>
