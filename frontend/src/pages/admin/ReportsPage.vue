<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7 d-print-none">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Analytics &amp; Insights
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Reports
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Visualize income trends, fleet performance, and overdue alerts—and export reports in PDF, Word, Excel, or CSV.
                </p>
            </div>

            <div class="d-flex flex-wrap align-center ga-2">
                <!-- Export Report Dropdown Menu -->
                <v-menu location="bottom end" offset="6">
                    <template #activator="{ props: menuProps }">
                        <v-btn
                            v-bind="menuProps"
                            color="secondary"
                            variant="flat"
                            prepend-icon="mdi-export-variant"
                            append-icon="mdi-chevron-down"
                            class="font-weight-bold text-primary px-5"
                        >
                            Export Report
                        </v-btn>
                    </template>

                    <v-card class="luxury-card" width="270" style="border-top: 3px solid #C6A15B !important;">
                        <div class="px-4 pt-3 pb-1 text-caption font-weight-bold text-uppercase" style="color: #777777; letter-spacing: 0.1em;">
                            Choose Export Format
                        </div>
                        <v-list density="comfortable" nav class="pa-2">
                            <v-list-item
                                v-for="fmt in exportFormats"
                                :key="fmt.value"
                                rounded="lg"
                                @click="openExportDialog(fmt.value)"
                            >
                                <template #prepend>
                                    <v-avatar size="34" rounded="lg" :color="fmt.bg" class="mr-1">
                                        <v-icon :icon="fmt.icon" :color="fmt.color" size="20" />
                                    </v-avatar>
                                </template>
                                <v-list-item-title class="font-weight-bold text-body-2" style="color: #101D32;">
                                    {{ fmt.label }}
                                </v-list-item-title>
                                <v-list-item-subtitle class="text-caption">
                                    {{ fmt.subtitle }}
                                </v-list-item-subtitle>
                            </v-list-item>
                        </v-list>
                    </v-card>
                </v-menu>

                <v-btn
                    variant="outlined"
                    color="primary"
                    prepend-icon="mdi-refresh"
                    :loading="loading"
                    @click="fetchAllReports"
                >
                    Refresh
                </v-btn>
            </div>
        </div>

        <v-card class="luxury-card overflow-hidden mb-6">
            <v-tabs v-model="activeTab" color="primary" bg-color="surface" class="d-print-none" style="border-bottom: 1px solid #EFECE6;">
                <v-tab value="income" prepend-icon="mdi-chart-areaspline">Income &amp; Analytics</v-tab>
                <v-tab value="most-rented" prepend-icon="mdi-trophy-outline">Most Rented Vehicles</v-tab>
                <v-tab value="overdue" prepend-icon="mdi-alert-circle-outline">
                    Overdue Rentals
                    <v-chip v-if="overdueRentals.length" size="x-small" color="error" variant="flat" class="ml-2">
                        {{ overdueRentals.length }}
                    </v-chip>
                </v-tab>
            </v-tabs>

            <v-window v-model="activeTab">
                <!-- Income & Analytics Tab -->
                <v-window-item value="income" class="pa-6">
                    <v-row dense align="center" class="mb-5 d-print-none">
                        <v-col cols="12" sm="4" md="3">
                            <v-text-field
                                v-model="incomeFilters.date_from"
                                label="From Date"
                                type="date"
                                density="compact"
                                hide-details
                            />
                        </v-col>
                        <v-col cols="12" sm="4" md="3">
                            <v-text-field
                                v-model="incomeFilters.date_to"
                                label="To Date"
                                type="date"
                                density="compact"
                                hide-details
                            />
                        </v-col>
                        <v-col cols="12" sm="4" md="4" class="d-flex ga-2">
                            <v-btn color="primary" variant="flat" @click="applyIncomeFilter">
                                Apply Filter
                            </v-btn>
                            <v-btn variant="text" color="primary" @click="resetIncomeFilter">
                                Reset
                            </v-btn>
                        </v-col>
                    </v-row>

                    <!-- KPI Cards -->
                    <v-row class="mb-6">
                        <v-col cols="12" md="4">
                            <v-card color="primary" rounded="lg" class="pa-5 text-white h-100" style="border-bottom: 3px solid #C6A15B;">
                                <div class="text-caption text-uppercase font-weight-bold" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    Total Income
                                </div>
                                <div class="font-display text-h3 font-weight-bold mt-2">
                                    PHP {{ formatMoney(incomeReport.total_income) }}
                                </div>
                                <div class="text-caption mt-2" style="color: rgba(255,255,255,0.75);">
                                    {{ incomeReport.payments?.length || 0 }} payment transaction(s)
                                </div>
                            </v-card>
                        </v-col>

                        <v-col cols="12" sm="6" md="4">
                            <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                                <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    By Payment Type
                                </div>
                                <div class="d-flex justify-space-between text-body-2 mb-2">
                                    <span style="color: #777777;">Deposit</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_type?.deposit) }}</strong>
                                </div>
                                <div class="d-flex justify-space-between text-body-2 mb-2">
                                    <span style="color: #777777;">Rental</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_type?.rental) }}</strong>
                                </div>
                                <div class="d-flex justify-space-between text-body-2 mb-2">
                                    <span style="color: #777777;">Penalty</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_type?.penalty) }}</strong>
                                </div>
                                <div class="d-flex justify-space-between text-body-2">
                                    <span style="color: #B83B3B;">Refunds</span>
                                    <strong style="color: #B83B3B;">PHP {{ formatMoney(incomeReport.by_type?.refund) }}</strong>
                                </div>
                            </v-card>
                        </v-col>

                        <v-col cols="12" sm="6" md="4">
                            <v-card variant="outlined" rounded="lg" class="pa-5 h-100" style="border-color: #E6E4DD;">
                                <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    By Payment Method
                                </div>
                                <div class="d-flex justify-space-between text-body-2 mb-2">
                                    <span style="color: #777777;">Cash</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_method?.cash) }}</strong>
                                </div>
                                <div class="d-flex justify-space-between text-body-2 mb-2">
                                    <span style="color: #777777;">GCash</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_method?.gcash) }}</strong>
                                </div>
                                <div class="d-flex justify-space-between text-body-2">
                                    <span style="color: #777777;">Card</span>
                                    <strong>PHP {{ formatMoney(incomeReport.by_method?.card) }}</strong>
                                </div>
                            </v-card>
                        </v-col>
                    </v-row>

                    <!-- Interactive Charts Dashboard -->
                    <ReportsAnalyticsCharts
                        mode="overview"
                        :payments="incomeReport.payments || []"
                        :by-method="incomeReport.by_method"
                        :summary="overviewSummary"
                        class="mb-6"
                    />

                    <!-- Transactions Table -->
                    <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                        Payment Transactions
                    </div>
                    <v-table hover>
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Booking Ref</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Paid At</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!incomeReport.payments?.length">
                                <td colspan="7" class="text-center py-8" style="color: #777777;">
                                    No payments recorded for the selected period.
                                </td>
                            </tr>
                            <tr v-for="p in incomeReport.payments" :key="p.id">
                                <td class="font-weight-bold" style="color: #101D32;">{{ p.receipt_number }}</td>
                                <td>{{ p.booking?.reference_code || '—' }}</td>
                                <td>{{ p.booking?.customer?.name || '—' }}</td>
                                <td class="text-capitalize">{{ p.type }}</td>
                                <td class="text-uppercase">{{ p.method }}</td>
                                <td>{{ formatDateTime(p.paid_at) }}</td>
                                <td class="text-right font-weight-bold">PHP {{ formatMoney(p.amount) }}</td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-window-item>

                <!-- Most Rented Vehicles Tab -->
                <v-window-item value="most-rented" class="pa-6">
                    <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-5 d-print-none">
                        <div class="text-body-2" style="color: #777777;">
                            Basis controls whether unreturned confirmed bookings count toward rentals and revenue.
                        </div>
                        <v-btn-toggle
                            v-model="mostRentedBasis"
                            mandatory
                            color="primary"
                            density="compact"
                            variant="outlined"
                            @update:model-value="fetchMostRented"
                        >
                            <v-btn value="completed" size="small">Completed Only</v-btn>
                            <v-btn value="confirmed_and_completed" size="small">Confirmed &amp; Completed</v-btn>
                        </v-btn-toggle>
                    </div>

                    <!-- Top Vehicles Horizontal Bar Chart -->
                    <ReportsAnalyticsCharts
                        mode="vehicles"
                        :vehicles="mostRented"
                    />

                    <v-table hover>
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Vehicle</th>
                                <th>Category</th>
                                <th>Daily Rate</th>
                                <th class="text-center">Total Rentals</th>
                                <th class="text-right">Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!mostRented.length">
                                <td colspan="6" class="text-center py-8" style="color: #777777;">
                                    No vehicle data available.
                                </td>
                            </tr>
                            <tr v-for="(v, index) in mostRented" :key="v.id">
                                <td>
                                    <v-chip
                                        size="small"
                                        :color="index === 0 ? 'secondary' : 'primary'"
                                        :variant="index === 0 ? 'flat' : 'tonal'"
                                        class="font-weight-bold"
                                    >
                                        #{{ index + 1 }}
                                    </v-chip>
                                </td>
                                <td>
                                    <div class="d-flex align-center ga-3 py-2">
                                        <v-avatar rounded="lg" size="46" color="#EFECE6">
                                            <v-img v-if="v.image_url" :src="v.image_url" cover />
                                            <v-icon v-else icon="mdi-car" color="primary" />
                                        </v-avatar>
                                        <div>
                                            <div class="font-weight-bold" style="color: #101D32;">
                                                {{ v.brand }} {{ v.model }} ({{ v.year }})
                                            </div>
                                            <div class="text-caption" style="color: #777777;">{{ v.plate_number }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ v.category?.name || '—' }}</td>
                                <td>PHP {{ formatMoney(v.daily_rate) }}</td>
                                <td class="text-center font-weight-bold">{{ v.rental_count ?? 0 }}</td>
                                <td class="text-right font-weight-bold" style="color: #101D32;">
                                    PHP {{ formatMoney(v.total_revenue || 0) }}
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-window-item>

                <!-- Overdue Rentals Tab -->
                <v-window-item value="overdue" class="pa-6">
                    <v-alert v-if="!overdueRentals.length" type="success" variant="tonal">
                        Great news — there are currently no overdue rentals!
                    </v-alert>

                    <v-table v-else hover>
                        <thead>
                            <tr>
                                <th>Booking Ref</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Date Out</th>
                                <th>Scheduled Return</th>
                                <th>Days Overdue</th>
                                <th class="text-right">Est. Penalty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="r in overdueRentals" :key="r.id">
                                <td class="font-weight-bold" style="color: #B83B3B;">
                                    {{ r.booking?.reference_code }}
                                </td>
                                <td>
                                    <div class="font-weight-medium">{{ r.booking?.customer?.name }}</div>
                                    <div class="text-caption" style="color: #777777;">{{ r.booking?.customer?.contact_number }}</div>
                                </td>
                                <td>
                                    {{ r.booking?.vehicle?.brand }} {{ r.booking?.vehicle?.model }}
                                    <div class="text-caption" style="color: #777777;">{{ r.booking?.vehicle?.plate_number }}</div>
                                </td>
                                <td>{{ formatDateTime(r.date_out) }}</td>
                                <td>{{ formatDateTime(r.booking?.return_date) }}</td>
                                <td>
                                    <v-chip color="error" size="small" variant="tonal" class="font-weight-bold">
                                        {{ overdueDays(r) }} day(s)
                                    </v-chip>
                                </td>
                                <td class="text-right font-weight-bold" style="color: #B83B3B;">
                                    PHP {{ formatMoney(overdueDays(r) * Number(r.booking?.daily_rate || 0)) }}
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-window-item>
            </v-window>
        </v-card>

        <!-- Multi-Format Export Report Dialog -->
        <v-dialog v-model="exportDialog" max-width="960" scrollable>
            <v-card class="luxury-card" style="border-top: 4px solid #C6A15B !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between d-print-none">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Submission-Ready Analytics
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Export Report ({{ activeFormatMeta.shortLabel }})
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" @click="exportDialog = false" />
                </v-card-title>
                <v-divider class="d-print-none" style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <!-- Format Selector Row -->
                    <div class="mb-5 d-print-none">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #777777; letter-spacing: 0.08em;">
                            Export Format
                        </div>
                        <v-row dense>
                            <v-col v-for="fmt in exportFormats" :key="fmt.value" cols="6" sm="3">
                                <v-card
                                    variant="outlined"
                                    rounded="lg"
                                    class="pa-3 cursor-pointer d-flex align-center ga-3 h-100"
                                    :style="selectedFormat === fmt.value
                                        ? 'border: 2px solid #101D32; background-color: #FAF9F6;'
                                        : 'border-color: #E6E4DD;'"
                                    @click="selectedFormat = fmt.value"
                                >
                                    <v-avatar size="36" rounded="lg" :color="fmt.bg">
                                        <v-icon :icon="fmt.icon" :color="fmt.color" size="20" />
                                    </v-avatar>
                                    <div>
                                        <div class="text-body-2 font-weight-bold" style="color: #101D32; line-height: 1.2;">
                                            {{ fmt.shortLabel }}
                                        </div>
                                        <div class="text-caption" style="color: #777777;">
                                            .{{ fmt.value }}
                                        </div>
                                    </div>
                                </v-card>
                            </v-col>
                        </v-row>
                    </div>

                    <!-- Report Configuration Controls -->
                    <v-row dense class="mb-4 d-print-none">
                        <v-col cols="12" sm="6" md="4">
                            <v-select
                                v-model="summaryFilters.period"
                                :items="periodOptions"
                                label="Reporting Period *"
                                density="comfortable"
                                hide-details
                                @update:model-value="fetchSummaryReport"
                            />
                        </v-col>
                        <v-col cols="12" sm="6" md="4">
                            <v-select
                                v-model="summaryFilters.basis"
                                :items="basisOptions"
                                label="Report Basis *"
                                density="comfortable"
                                hide-details
                                @update:model-value="fetchSummaryReport"
                            />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field
                                v-model="summaryOptions.title"
                                label="Custom Report Title (Optional)"
                                placeholder="e.g. Monthly Summary — Dec 2026"
                                density="comfortable"
                                hide-details
                            />
                        </v-col>

                        <template v-if="summaryFilters.period === 'custom'">
                            <v-col cols="12" sm="5" class="mt-2">
                                <v-text-field
                                    v-model="summaryFilters.date_from"
                                    label="From Date"
                                    type="date"
                                    density="comfortable"
                                    hide-details
                                />
                            </v-col>
                            <v-col cols="12" sm="5" class="mt-2">
                                <v-text-field
                                    v-model="summaryFilters.date_to"
                                    label="To Date"
                                    type="date"
                                    density="comfortable"
                                    hide-details
                                />
                            </v-col>
                            <v-col cols="12" sm="2" class="mt-2 d-flex align-center">
                                <v-btn color="primary" variant="flat" block @click="fetchSummaryReport">
                                    Load
                                </v-btn>
                            </v-col>
                        </template>

                        <v-col cols="12" class="mt-2">
                            <v-text-field
                                v-model="summaryOptions.notes"
                                label="Remarks / Management Notes (included in exported report)"
                                density="comfortable"
                                hide-details
                            />
                        </v-col>
                    </v-row>

                    <v-progress-linear v-if="loadingSummary" indeterminate color="secondary" class="mb-4" />

                    <v-alert v-if="summaryError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ summaryError }}
                    </v-alert>

                    <!-- Live Summary Preview -->
                    <div v-if="summaryData">
                        <v-card color="primary" rounded="lg" class="pa-5 text-white mb-5" style="border-bottom: 3px solid #C6A15B;">
                            <div class="d-flex flex-wrap justify-space-between align-start ga-3">
                                <div>
                                    <div class="text-caption text-uppercase font-weight-bold" style="color: #C6A15B; letter-spacing: 0.12em;">
                                        Car Rental — Executive Summary
                                    </div>
                                    <div class="font-display text-h5 font-weight-bold mt-1">
                                        {{ summaryOptions.title?.trim() || `Summary Report (${summaryData.meta?.period_label})` }}
                                    </div>
                                    <div class="text-caption mt-1" style="color: rgba(255,255,255,0.78);">
                                        Period: <strong>{{ summaryData.meta?.period_label }}</strong> &bull;
                                        Basis: <strong>{{ summaryData.meta?.basis_label }}</strong>
                                    </div>
                                </div>
                                <div class="text-right text-caption" style="color: rgba(255,255,255,0.78);">
                                    <div>Prepared by: <strong>{{ summaryData.meta?.prepared_by }}</strong></div>
                                    <div>Generated: {{ formatDateTime(summaryData.meta?.generated_at) }}</div>
                                </div>
                            </div>
                        </v-card>

                        <v-row dense class="mb-4">
                            <v-col cols="6" sm="3">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                    <div class="text-caption text-uppercase font-weight-bold" style="color: #777777;">Settled / Basis Bookings</div>
                                    <div class="font-display text-h4 font-weight-bold mt-1" style="color: #101D32;">
                                        {{ summaryData.bookings_summary?.basis_included ?? 0 }}
                                    </div>
                                    <div class="text-caption" style="color: #777777;">
                                        of {{ summaryData.bookings_summary?.total ?? 0 }} total created
                                    </div>
                                </v-card>
                            </v-col>
                            <v-col cols="6" sm="3">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                    <div class="text-caption text-uppercase font-weight-bold" style="color: #777777;">Gross Collected</div>
                                    <div class="font-display text-h5 font-weight-bold mt-1" style="color: #101D32;">
                                        PHP {{ formatMoney(summaryData.financial_summary?.gross_collected) }}
                                    </div>
                                    <div class="text-caption" style="color: #777777;">
                                        {{ summaryData.financial_summary?.transaction_count ?? 0 }} transaction(s)
                                    </div>
                                </v-card>
                            </v-col>
                            <v-col cols="6" sm="3">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                    <div class="text-caption text-uppercase font-weight-bold" style="color: #B83B3B;">Maintenance Cost</div>
                                    <div class="font-display text-h5 font-weight-bold mt-1" style="color: #B83B3B;">
                                        PHP {{ formatMoney(summaryData.financial_summary?.maintenance_cost) }}
                                    </div>
                                    <div class="text-caption" style="color: #777777;">
                                        {{ summaryData.operations_summary?.maintenance_logs ?? 0 }} log(s) started
                                    </div>
                                </v-card>
                            </v-col>
                            <v-col cols="6" sm="3">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #C6A15B; background-color: #FDFBF7;">
                                    <div class="text-caption text-uppercase font-weight-bold" style="color: #9E7B3B;">Net Operating Income</div>
                                    <div class="font-display text-h5 font-weight-bold mt-1" style="color: #101D32;">
                                        PHP {{ formatMoney(summaryData.financial_summary?.net_operating_income) }}
                                    </div>
                                    <div class="text-caption" style="color: #777777;">
                                        Net Cash - Maintenance
                                    </div>
                                </v-card>
                            </v-col>
                        </v-row>

                        <v-row dense class="mb-4">
                            <v-col cols="12" md="6">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                    <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                                        Bookings &amp; Fleet Operations
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Completed Bookings</span>
                                        <strong>{{ summaryData.bookings_summary?.completed ?? 0 }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Confirmed Bookings</span>
                                        <strong>{{ summaryData.bookings_summary?.confirmed ?? 0 }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Pending Bookings</span>
                                        <strong>{{ summaryData.bookings_summary?.pending ?? 0 }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-2">
                                        <span style="color: #777777;">Cancelled Bookings</span>
                                        <strong>{{ summaryData.bookings_summary?.cancelled ?? 0 }}</strong>
                                    </div>
                                    <v-divider class="my-2" style="border-color: #EFECE6;" />
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Vehicles Released / Returned</span>
                                        <strong>{{ summaryData.operations_summary?.rentals_released ?? 0 }} / {{ summaryData.operations_summary?.rentals_returned ?? 0 }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2">
                                        <span style="color: #777777;">Currently Overdue Rentals</span>
                                        <strong :style="{ color: (summaryData.operations_summary?.overdue_active ?? 0) > 0 ? '#B83B3B' : '#101D32' }">
                                            {{ summaryData.operations_summary?.overdue_active ?? 0 }}
                                        </strong>
                                    </div>
                                </v-card>
                            </v-col>

                            <v-col cols="12" md="6">
                                <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                    <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                                        Financial Breakdown (Basis-Filtered)
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Deposits</span>
                                        <strong>PHP {{ formatMoney(summaryData.financial_summary?.by_type?.deposit) }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Rental Payments</span>
                                        <strong>PHP {{ formatMoney(summaryData.financial_summary?.by_type?.rental) }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span style="color: #777777;">Penalties</span>
                                        <strong>PHP {{ formatMoney(summaryData.financial_summary?.by_type?.penalty) }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-body-2 mb-2">
                                        <span style="color: #B83B3B;">Refunds</span>
                                        <strong style="color: #B83B3B;">PHP {{ formatMoney(summaryData.financial_summary?.refunds) }}</strong>
                                    </div>
                                    <v-divider class="my-2" style="border-color: #EFECE6;" />
                                    <div class="d-flex justify-space-between text-body-2 mb-1">
                                        <span class="font-weight-bold" style="color: #101D32;">Net Cash Collected</span>
                                        <strong>PHP {{ formatMoney(summaryData.financial_summary?.net_cash_collected) }}</strong>
                                    </div>
                                    <div class="d-flex justify-space-between text-caption mt-2" style="color: #777777;">
                                        <span>Cash: PHP {{ formatMoney(summaryData.financial_summary?.by_method?.cash) }}</span>
                                        <span>GCash: PHP {{ formatMoney(summaryData.financial_summary?.by_method?.gcash) }}</span>
                                        <span>Card: PHP {{ formatMoney(summaryData.financial_summary?.by_method?.card) }}</span>
                                    </div>
                                </v-card>
                            </v-col>
                        </v-row>

                        <v-alert type="info" variant="tonal" density="compact" :icon="activeFormatMeta.icon" class="d-print-none">
                            {{ activeFormatMeta.detail }}
                        </v-alert>
                    </div>
                </v-card-text>

                <v-divider class="d-print-none" style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4 d-print-none">
                    <v-btn variant="text" color="primary" @click="exportDialog = false">
                        Close
                    </v-btn>
                    <v-spacer />
                    <v-btn
                        variant="outlined"
                        color="primary"
                        prepend-icon="mdi-printer"
                        :disabled="!summaryData"
                        @click="printReport"
                    >
                        Print
                    </v-btn>
                    <v-btn
                        color="secondary"
                        variant="flat"
                        :prepend-icon="activeFormatMeta.icon"
                        class="font-weight-bold text-primary px-5"
                        :loading="exporting"
                        :disabled="!summaryData || loadingSummary"
                        @click="downloadSelectedReport"
                    >
                        Download {{ activeFormatMeta.shortLabel }} (.{{ selectedFormat }})
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snackbar.show" :color="snackbar.color" timeout="4000">
            {{ snackbar.text }}
        </v-snackbar>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import ReportsAnalyticsCharts from '@/components/ReportsAnalyticsCharts.vue';
import { exportSummaryReport } from '@/utils/exportSummaryFormats';

const activeTab = ref('income');
const loading = ref(false);
const mostRentedBasis = ref('completed');

const exportDialog = ref(false);
const selectedFormat = ref('pdf');
const loadingSummary = ref(false);
const exporting = ref(false);
const summaryError = ref('');
const summaryData = ref(null);
const overviewSummary = ref(null);

const summaryFilters = reactive({
    period: 'this_month',
    basis: 'confirmed_and_completed',
    date_from: '',
    date_to: '',
});
const summaryOptions = reactive({
    title: '',
    notes: '',
});
const snackbar = reactive({
    show: false,
    text: '',
    color: 'success',
});

const exportFormats = [
    {
        value: 'pdf',
        label: 'PDF Document (.pdf)',
        shortLabel: 'PDF',
        subtitle: 'Formatted executive report',
        detail: 'Generates a print-ready A4 PDF with Navy & Gold branding, executive KPIs, vehicle performance, and payment transactions.',
        icon: 'mdi-file-pdf-box',
        color: '#B83B3B',
        bg: 'rgba(184, 59, 59, 0.12)',
    },
    {
        value: 'docx',
        label: 'Word Document (.docx)',
        shortLabel: 'Word',
        subtitle: 'Editable Microsoft Word file',
        detail: 'Generates an editable Microsoft Word (.docx) document with formatted headings and structured tables.',
        icon: 'mdi-file-word-box',
        color: '#1D4ED8',
        bg: 'rgba(29, 78, 216, 0.12)',
    },
    {
        value: 'xlsx',
        label: 'Excel Workbook (.xlsx)',
        shortLabel: 'Excel',
        subtitle: 'Multi-sheet styled workbook',
        detail: 'Generates a styled 3-sheet Excel workbook: Summary Report, Transactions, and Vehicle Performance.',
        icon: 'mdi-file-excel-box',
        color: '#2E7D5B',
        bg: 'rgba(46, 125, 91, 0.12)',
    },
    {
        value: 'csv',
        label: 'CSV File (.csv)',
        shortLabel: 'CSV',
        subtitle: 'Plain spreadsheet data',
        detail: 'Generates a UTF-8 CSV file containing summary metrics, vehicle performance, and payment transactions.',
        icon: 'mdi-file-delimited-outline',
        color: '#101D32',
        bg: 'rgba(16, 29, 50, 0.1)',
    },
];

const activeFormatMeta = computed(
    () => exportFormats.find((f) => f.value === selectedFormat.value) || exportFormats[0]
);

const periodOptions = [
    { title: 'This Month', value: 'this_month' },
    { title: 'Last Month', value: 'last_month' },
    { title: 'This Week', value: 'this_week' },
    { title: 'Custom Date Range', value: 'custom' },
    { title: 'All Time', value: 'all_time' },
];

const basisOptions = [
    { title: 'Completed Rentals Only (Official)', value: 'completed' },
    { title: 'Confirmed & Completed Bookings', value: 'confirmed_and_completed' },
];

const incomeFilters = reactive({
    date_from: '',
    date_to: '',
});

const incomeReport = ref({
    total_income: 0,
    by_type: { deposit: 0, rental: 0, penalty: 0, refund: 0 },
    by_method: { cash: 0, gcash: 0, card: 0 },
    payments: [],
});

const mostRented = ref([]);
const overdueRentals = ref([]);

function formatMoney(value) {
    return Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function overdueDays(rental) {
    const due = new Date(rental.booking?.return_date);
    const diffMs = Date.now() - due.getTime();
    return Math.max(1, Math.ceil(diffMs / (1000 * 60 * 60 * 24)));
}

function printReport() {
    window.print();
}

async function fetchIncome() {
    const params = {};
    if (incomeFilters.date_from) params.date_from = incomeFilters.date_from;
    if (incomeFilters.date_to) params.date_to = incomeFilters.date_to;
    const { data } = await api.get('/admin/reports/income', { params });
    incomeReport.value = data;
}

async function fetchOverviewSummary() {
    const params = {
        basis: 'confirmed_and_completed',
    };
    if (incomeFilters.date_from || incomeFilters.date_to) {
        params.period = 'custom';
        if (incomeFilters.date_from) params.date_from = incomeFilters.date_from;
        if (incomeFilters.date_to) params.date_to = incomeFilters.date_to;
    } else {
        params.period = 'all_time';
    }
    const { data } = await api.get('/admin/reports/summary', { params });
    overviewSummary.value = data;
}

async function applyIncomeFilter() {
    loading.value = true;
    try {
        await Promise.all([fetchIncome(), fetchOverviewSummary()]);
    } finally {
        loading.value = false;
    }
}

function resetIncomeFilter() {
    incomeFilters.date_from = '';
    incomeFilters.date_to = '';
    applyIncomeFilter();
}

async function fetchMostRented() {
    const { data } = await api.get('/admin/reports/most-rented', {
        params: { basis: mostRentedBasis.value },
    });
    mostRented.value = data;
}

function openExportDialog(format = 'pdf') {
    selectedFormat.value = format;
    exportDialog.value = true;
    fetchSummaryReport();
}

async function fetchSummaryReport() {
    loadingSummary.value = true;
    summaryError.value = '';
    try {
        const params = {
            period: summaryFilters.period,
            basis: summaryFilters.basis,
        };
        if (summaryFilters.period === 'custom') {
            if (summaryFilters.date_from) params.date_from = summaryFilters.date_from;
            if (summaryFilters.date_to) params.date_to = summaryFilters.date_to;
        }
        const { data } = await api.get('/admin/reports/summary', { params });
        summaryData.value = data;
    } catch (error) {
        summaryError.value = error.response?.data?.message || 'Failed to load summary report.';
    } finally {
        loadingSummary.value = false;
    }
}

async function downloadSelectedReport() {
    if (!summaryData.value) return;
    exporting.value = true;
    try {
        const filename = await exportSummaryReport(selectedFormat.value, summaryData.value, {
            title: summaryOptions.title,
            notes: summaryOptions.notes,
        });
        snackbar.color = 'success';
        snackbar.text = `${activeFormatMeta.value.shortLabel} report downloaded: ${filename}`;
        snackbar.show = true;
    } catch (error) {
        snackbar.color = 'error';
        snackbar.text = `Failed to export ${activeFormatMeta.value.shortLabel} report.`;
        snackbar.show = true;
    } finally {
        exporting.value = false;
    }
}

async function fetchAllReports() {
    loading.value = true;
    try {
        const [, , , overdueRes] = await Promise.all([
            fetchIncome(),
            fetchOverviewSummary(),
            fetchMostRented(),
            api.get('/admin/reports/overdue'),
        ]);
        overdueRentals.value = overdueRes.data;
    } finally {
        loading.value = false;
    }
}

onMounted(fetchAllReports);
</script>
