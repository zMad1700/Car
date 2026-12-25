<template>
    <div>
        <!-- Overview / Income Charts -->
        <template v-if="mode === 'overview'">
            <v-row class="mb-5">
                <!-- 1. Revenue Trend Over Time (Area Line Chart) -->
                <v-col cols="12" lg="8">
                    <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-4">
                            <div>
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    Cash Flow Trend
                                </div>
                                <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                                    Income Over Time
                                </div>
                            </div>
                            <v-chip size="x-small" color="primary" variant="tonal" class="font-weight-bold">
                                {{ payments.length }} Transaction(s)
                            </v-chip>
                        </div>

                        <div v-if="revenueTrendData.labels.length" style="height: 250px; position: relative;">
                            <Line :data="revenueTrendData" :options="lineOptions" />
                        </div>
                        <v-sheet v-else height="250" color="#FAF9F6" rounded="lg" class="d-flex flex-column align-center justify-center text-caption" style="color: #777777;">
                            <v-icon icon="mdi-chart-line" size="34" color="primary" class="mb-2" />
                            No payment activity yet for the selected period.
                        </v-sheet>
                    </v-card>
                </v-col>

                <!-- 2. Payment Method Breakdown (Donut Chart) -->
                <v-col cols="12" lg="4">
                    <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                        <div class="mb-4">
                            <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                Payment Channels
                            </div>
                            <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                                By Payment Method
                            </div>
                        </div>

                        <div v-if="hasPaymentMethods" style="height: 250px; position: relative;">
                            <Doughnut :data="paymentMethodData" :options="donutMoneyOptions" />
                        </div>
                        <v-sheet v-else height="250" color="#FAF9F6" rounded="lg" class="d-flex flex-column align-center justify-center text-caption" style="color: #777777;">
                            <v-icon icon="mdi-chart-donut" size="34" color="primary" class="mb-2" />
                            No method totals recorded yet.
                        </v-sheet>
                    </v-card>
                </v-col>
            </v-row>

            <v-row v-if="summary">
                <!-- 3. Financial Breakdown & Net Profit (Bar Chart) -->
                <v-col cols="12" lg="7">
                    <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-4">
                            <div>
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    Profitability Analysis
                                </div>
                                <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                                    Revenue Breakdown vs. Maintenance Cost
                                </div>
                            </div>
                            <v-chip size="x-small" color="secondary" variant="flat" class="text-primary font-weight-bold">
                                {{ summary.meta?.period_label || 'Overview' }}
                            </v-chip>
                        </div>

                        <div style="height: 250px; position: relative;">
                            <Bar :data="financialBarData" :options="verticalMoneyBarOptions" />
                        </div>
                    </v-card>
                </v-col>

                <!-- 4. Booking Status Distribution (Donut Chart) -->
                <v-col cols="12" lg="5">
                    <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-4">
                            <div>
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    Reservation Health
                                </div>
                                <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                                    Booking Status Distribution
                                </div>
                            </div>
                            <v-chip size="x-small" color="primary" variant="tonal" class="font-weight-bold">
                                {{ summary.bookings_summary?.total ?? 0 }} Total
                            </v-chip>
                        </div>

                        <div v-if="hasBookings" style="height: 250px; position: relative;">
                            <Doughnut :data="bookingStatusData" :options="donutCountOptions" />
                        </div>
                        <v-sheet v-else height="250" color="#FAF9F6" rounded="lg" class="d-flex flex-column align-center justify-center text-caption" style="color: #777777;">
                            <v-icon icon="mdi-calendar-blank-outline" size="34" color="primary" class="mb-2" />
                            No bookings created in this period.
                        </v-sheet>
                    </v-card>
                </v-col>
            </v-row>
        </template>

        <!-- 5. Top-Performing Vehicles Horizontal Bar Chart -->
        <template v-else-if="mode === 'vehicles'">
            <v-card variant="outlined" rounded="lg" class="pa-5 mb-6" style="border-color: #E6E4DD;">
                <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                            Fleet Performance
                        </div>
                        <div class="font-display text-h6 font-weight-bold" style="color: #101D32;">
                            Top Vehicles by {{ vehicleMetric === 'revenue' ? 'Total Revenue (PHP)' : 'Rental Count' }}
                        </div>
                    </div>

                    <v-btn-toggle
                        v-model="vehicleMetric"
                        mandatory
                        density="compact"
                        color="primary"
                        variant="outlined"
                    >
                        <v-btn value="revenue" size="x-small" prepend-icon="mdi-cash">Revenue</v-btn>
                        <v-btn value="rentals" size="x-small" prepend-icon="mdi-car-key">Rentals</v-btn>
                    </v-btn-toggle>
                </div>

                <div v-if="vehicles.length" :style="{ height: `${Math.max(220, Math.min(vehicles.length, 8) * 42)}px`, position: 'relative' }">
                    <Bar :data="vehicleBarData" :options="horizontalVehicleBarOptions" />
                </div>
                <v-sheet v-else height="220" color="#FAF9F6" rounded="lg" class="d-flex flex-column align-center justify-center text-caption" style="color: #777777;">
                    <v-icon icon="mdi-car-off" size="34" color="primary" class="mb-2" />
                    No vehicle performance data yet.
                </v-sheet>
            </v-card>
        </template>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
    Title,
    Tooltip,
} from 'chart.js';
import { Bar, Doughnut, Line } from 'vue-chartjs';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    Filler
);

const props = defineProps({
    mode: {
        type: String,
        default: 'overview',
    },
    payments: {
        type: Array,
        default: () => [],
    },
    byMethod: {
        type: Object,
        default: () => ({ cash: 0, gcash: 0, card: 0 }),
    },
    summary: {
        type: Object,
        default: null,
    },
    vehicles: {
        type: Array,
        default: () => [],
    },
});

const vehicleMetric = ref('revenue');

function formatPhp(value) {
    return `PHP ${Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

// 1. Revenue Trend Over Time
const revenueTrendData = computed(() => {
    const totalsByDay = new Map();
    const sorted = [...props.payments].sort(
        (a, b) => new Date(a.paid_at || 0).getTime() - new Date(b.paid_at || 0).getTime()
    );

    sorted.forEach((p) => {
        if (!p.paid_at) return;
        const d = new Date(p.paid_at);
        if (Number.isNaN(d.getTime())) return;
        const label = d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
        totalsByDay.set(label, (totalsByDay.get(label) || 0) + Number(p.amount || 0));
    });

    return {
        labels: Array.from(totalsByDay.keys()),
        datasets: [
            {
                label: 'Net Income (PHP)',
                data: Array.from(totalsByDay.values()),
                borderColor: '#101D32',
                backgroundColor: 'rgba(198, 161, 91, 0.24)',
                pointBackgroundColor: '#C6A15B',
                pointBorderColor: '#101D32',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                tension: 0.35,
                fill: true,
            },
        ],
    };
});

// 2. Payment Method Donut
const hasPaymentMethods = computed(() => {
    const m = props.byMethod || {};
    return Math.abs(Number(m.cash || 0)) + Math.abs(Number(m.gcash || 0)) + Math.abs(Number(m.card || 0)) > 0;
});

const paymentMethodData = computed(() => {
    const m = props.byMethod || {};
    return {
        labels: ['GCash', 'Cash', 'Card'],
        datasets: [
            {
                data: [
                    Math.max(0, Number(m.gcash || 0)),
                    Math.max(0, Number(m.cash || 0)),
                    Math.max(0, Number(m.card || 0)),
                ],
                backgroundColor: ['#101D32', '#C6A15B', '#2E7D5B'],
                borderColor: '#FFFFFF',
                borderWidth: 3,
                hoverOffset: 8,
            },
        ],
    };
});

// 3. Financial Breakdown Bar Chart
const financialBarData = computed(() => {
    const fin = props.summary?.financial_summary || {};
    return {
        labels: ['Deposits', 'Rentals', 'Penalties', 'Refunds', 'Maintenance', 'Net Profit'],
        datasets: [
            {
                label: 'Amount (PHP)',
                data: [
                    Number(fin.by_type?.deposit || 0),
                    Number(fin.by_type?.rental || 0),
                    Number(fin.by_type?.penalty || 0),
                    Math.abs(Number(fin.refunds || 0)),
                    Number(fin.maintenance_cost || 0),
                    Number(fin.net_operating_income || 0),
                ],
                backgroundColor: [
                    '#101D32',
                    '#253B5E',
                    '#C6A15B',
                    '#B83B3B',
                    '#D97706',
                    '#2E7D5B',
                ],
                borderRadius: 6,
                maxBarThickness: 42,
            },
        ],
    };
});

// 4. Booking Status Donut
const hasBookings = computed(() => Number(props.summary?.bookings_summary?.total || 0) > 0);

const bookingStatusData = computed(() => {
    const b = props.summary?.bookings_summary || {};
    return {
        labels: ['Completed', 'Confirmed', 'Pending', 'Cancelled'],
        datasets: [
            {
                data: [
                    Number(b.completed || 0),
                    Number(b.confirmed || 0),
                    Number(b.pending || 0),
                    Number(b.cancelled || 0),
                ],
                backgroundColor: ['#2E7D5B', '#101D32', '#C6A15B', '#B83B3B'],
                borderColor: '#FFFFFF',
                borderWidth: 3,
                hoverOffset: 8,
            },
        ],
    };
});

// 5. Top Vehicles Horizontal Bar Chart
const vehicleBarData = computed(() => {
    const top = [...props.vehicles].slice(0, 8);
    const isRev = vehicleMetric.value === 'revenue';
    return {
        labels: top.map((v) => `${v.brand} ${v.model} (${v.plate_number})`),
        datasets: [
            {
                label: isRev ? 'Total Revenue (PHP)' : 'Total Rentals',
                data: top.map((v) => (isRev ? Number(v.total_revenue || 0) : Number(v.rental_count || 0))),
                backgroundColor: top.map((_, idx) => (idx === 0 ? '#C6A15B' : '#101D32')),
                borderRadius: 6,
                maxBarThickness: 28,
            },
        ],
    };
});

const baseFont = { family: "'Plus Jakarta Sans', sans-serif", size: 11 };

const lineOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (ctx) => formatPhp(ctx.parsed.y),
            },
        },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: baseFont, color: '#777777' } },
        y: {
            beginAtZero: true,
            grid: { color: '#EFECE6' },
            ticks: {
                font: baseFont,
                color: '#777777',
                callback: (v) => `PHP ${Number(v).toLocaleString()}`,
            },
        },
    },
};

const verticalMoneyBarOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (ctx) => formatPhp(ctx.parsed.y),
            },
        },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: baseFont, color: '#555555' } },
        y: {
            beginAtZero: true,
            grid: { color: '#EFECE6' },
            ticks: {
                font: baseFont,
                color: '#777777',
                callback: (v) => `PHP ${Number(v).toLocaleString()}`,
            },
        },
    },
};

const horizontalVehicleBarOptions = computed(() => ({
    indexAxis: 'y',
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (ctx) =>
                    vehicleMetric.value === 'revenue'
                        ? formatPhp(ctx.parsed.x)
                        : `${ctx.parsed.x} rental(s)`,
            },
        },
    },
    scales: {
        x: {
            beginAtZero: true,
            grid: { color: '#EFECE6' },
            ticks: {
                font: baseFont,
                color: '#777777',
                precision: 0,
                callback: (v) =>
                    vehicleMetric.value === 'revenue'
                        ? `PHP ${Number(v).toLocaleString()}`
                        : v,
            },
        },
        y: { grid: { display: false }, ticks: { font: baseFont, color: '#101D32' } },
    },
}));

const donutMoneyOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '64%',
    plugins: {
        legend: { position: 'bottom', labels: { font: baseFont, usePointStyle: true, padding: 14 } },
        tooltip: {
            callbacks: {
                label: (ctx) => ` ${ctx.label}: ${formatPhp(ctx.parsed)}`,
            },
        },
    },
};

const donutCountOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '64%',
    plugins: {
        legend: { position: 'bottom', labels: { font: baseFont, usePointStyle: true, padding: 14 } },
        tooltip: {
            callbacks: {
                label: (ctx) => ` ${ctx.label}: ${ctx.parsed} booking(s)`,
            },
        },
    },
};
</script>
