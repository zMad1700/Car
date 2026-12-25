<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Fleet Dispatch
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Rentals
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Release confirmed reservations and process vehicle returns with automatic late-penalty calculation.
                </p>
            </div>

            <div class="d-flex align-center ga-2">
                <v-btn
                    color="secondary"
                    variant="flat"
                    prepend-icon="mdi-car-key"
                    class="font-weight-bold text-primary px-5"
                    @click="openReleaseDialog"
                >
                    Release Vehicle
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

        <!-- Filters -->
        <v-card class="luxury-card overflow-hidden">
            <v-card-title class="pa-4">
                <v-row dense align="center">
                    <v-col cols="12" sm="6" md="5">
                        <v-text-field
                            v-model="search"
                            prepend-inner-icon="mdi-magnify"
                            label="Search reference, customer, or vehicle"
                            density="compact"
                            hide-details
                            clearable
                        />
                    </v-col>
                    <v-col cols="12" sm="6" md="3">
                        <v-select
                            v-model="statusFilter"
                            :items="statusFilterOptions"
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
                :items="filteredRentals"
                :loading="loading"
                item-value="id"
                hover
            >
                <template #item.reference="{ item }">
                    <div class="py-2">
                        <div class="font-weight-bold" style="color: #101D32;">
                            {{ item.booking?.reference_code || '—' }}
                        </div>
                        <div class="text-caption" style="color: #777777;">
                            Due: {{ formatDateTime(item.booking?.return_date) }}
                        </div>
                    </div>
                </template>

                <template #item.customer="{ item }">
                    <div class="py-2">
                        <div class="font-weight-medium" style="color: #252525;">
                            {{ item.booking?.customer?.name || '—' }}
                        </div>
                        <div class="text-caption" style="color: #777777;">
                            {{ item.booking?.customer?.contact_number }}
                        </div>
                    </div>
                </template>

                <template #item.vehicle="{ item }">
                    <div class="py-2">
                        <div class="font-weight-medium" style="color: #252525;">
                            {{ item.booking?.vehicle?.brand }} {{ item.booking?.vehicle?.model }}
                        </div>
                        <div class="text-caption" style="color: #777777;">
                            {{ item.booking?.vehicle?.plate_number }}
                        </div>
                    </div>
                </template>

                <template #item.odometer="{ item }">
                    <div class="text-body-2 py-2">
                        <div>Out: <strong>{{ Number(item.odometer_out).toLocaleString() }} km</strong></div>
                        <div class="text-caption" style="color: #777777;">
                            In: {{ item.odometer_in !== null ? `${Number(item.odometer_in).toLocaleString()} km` : 'Pending return' }}
                        </div>
                    </div>
                </template>

                <template #item.schedule="{ item }">
                    <div class="text-body-2 py-2">
                        <div>Out: {{ formatDateTime(item.date_out) }}</div>
                        <div class="text-caption" style="color: #777777;">
                            In: {{ item.date_in ? formatDateTime(item.date_in) : 'Active' }}
                        </div>
                    </div>
                </template>

                <template #item.penalty_amount="{ item }">
                    <span
                        class="font-weight-bold"
                        :style="Number(item.penalty_amount) > 0 ? 'color: #B83B3B;' : 'color: #777777;'"
                    >
                        PHP {{ formatMoney(item.penalty_amount) }}
                    </span>
                </template>

                <template #item.status="{ item }">
                    <div class="d-flex align-center ga-1">
                        <v-chip
                            :color="effectiveStatusColor(item)"
                            size="small"
                            variant="tonal"
                            class="text-capitalize font-weight-medium"
                        >
                            {{ effectiveStatusLabel(item) }}
                        </v-chip>
                    </div>
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex justify-end align-center ga-1">
                        <v-btn
                            icon="mdi-eye-outline"
                            size="small"
                            variant="text"
                            color="primary"
                            title="View Details"
                            @click="openViewDialog(item)"
                        />
                        <v-btn
                            v-if="item.status !== 'returned' && item.status !== 'pending_return'"
                            icon="mdi-swap-horizontal"
                            size="small"
                            variant="text"
                            color="warning"
                            :title="item.status === 'overdue' ? 'Mark Active' : 'Mark Overdue'"
                            @click="toggleRentalStatus(item)"
                        />
                        <v-btn
                            v-if="item.status !== 'returned' && item.status !== 'pending_return'"
                            size="small"
                            color="secondary"
                            variant="flat"
                            class="font-weight-bold text-primary"
                            prepend-icon="mdi-car-arrow-left"
                            @click="openReturnDialog(item)"
                        >
                            Return
                        </v-btn>
                        <v-btn
                            v-if="item.status === 'pending_return' && authStore.isAdmin"
                            size="small"
                            color="success"
                            variant="flat"
                            class="font-weight-bold"
                            prepend-icon="mdi-check-decagram"
                            @click="openApproveDialog(item)"
                        >
                            Approve Return
                        </v-btn>
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <!-- Release Vehicle Dialog -->
        <v-dialog v-model="releaseDialog" max-width="620" persistent>
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Release Vehicle
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="releaseFormRef" @submit.prevent="submitRelease">
                    <v-card-text class="pa-5">
                        <v-alert v-if="releaseError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ releaseError }}
                        </v-alert>

                        <v-alert v-if="!releasableBookings.length" type="info" variant="tonal" class="mb-4">
                            No confirmed bookings waiting for release. Confirm a pending booking first in Bookings.
                        </v-alert>

                        <v-select
                            v-model="releaseForm.booking_id"
                            :items="releasableBookings"
                            :item-title="bookingLabel"
                            item-value="id"
                            label="Confirmed Booking *"
                            density="comfortable"
                            :rules="[(v) => !!v || 'Please select a confirmed booking.']"
                            class="mb-3"
                        />

                        <!-- Payment Verification Card (Full Payment Required Before Release) -->
                        <v-card
                            v-if="selectedReleasePayment"
                            variant="outlined"
                            rounded="lg"
                            class="pa-4 mb-4"
                            :style="selectedReleasePayment.isFullyPaid
                                ? 'border-color: #2E7D5B; background-color: #F0FDF4;'
                                : 'border-color: #B83B3B; background-color: #FEF2F2;'"
                        >
                            <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
                                <div class="text-caption font-weight-bold text-uppercase" :style="{ color: selectedReleasePayment.isFullyPaid ? '#166534' : '#991B1B', letterSpacing: '0.08em' }">
                                    Payment Verification
                                </div>
                                <v-chip
                                    size="x-small"
                                    :color="selectedReleasePayment.isFullyPaid ? 'success' : 'error'"
                                    variant="flat"
                                    :prepend-icon="selectedReleasePayment.isFullyPaid ? 'mdi-check-circle' : 'mdi-alert-circle'"
                                    class="font-weight-bold"
                                >
                                    {{ selectedReleasePayment.isFullyPaid ? 'Fully Paid — Ready to Release' : 'Balance Unpaid — Release Blocked' }}
                                </v-chip>
                            </div>

                            <v-row dense class="text-body-2">
                                <v-col cols="4">
                                    <div class="text-caption" style="color: #555555;">Total Rental</div>
                                    <div class="font-weight-bold" style="color: #101D32;">
                                        PHP {{ formatMoney(selectedReleasePayment.totalAmount) }}
                                    </div>
                                </v-col>
                                <v-col cols="4">
                                    <div class="text-caption" style="color: #555555;">Total Paid</div>
                                    <div class="font-weight-bold text-success">
                                        PHP {{ formatMoney(selectedReleasePayment.totalPaid) }}
                                    </div>
                                </v-col>
                                <v-col cols="4">
                                    <div class="text-caption" style="color: #555555;">Remaining Balance</div>
                                    <div class="font-weight-bold" :style="{ color: selectedReleasePayment.isFullyPaid ? '#166534' : '#B83B3B' }">
                                        PHP {{ formatMoney(selectedReleasePayment.remaining) }}
                                    </div>
                                </v-col>
                            </v-row>

                            <!-- Quick Settle Remaining Balance -->
                            <div v-if="!selectedReleasePayment.isFullyPaid" class="mt-3 pt-3" style="border-top: 1px solid rgba(184, 59, 59, 0.2);">
                                <div class="text-caption mb-2" style="color: #991B1B;">
                                    Customer must settle the remaining balance of <strong>PHP {{ formatMoney(selectedReleasePayment.remaining) }}</strong> before this vehicle can be released.
                                </div>
                                <div class="d-flex flex-wrap align-center ga-2">
                                    <v-select
                                        v-model="settleMethod"
                                        :items="[
                                            { title: 'Cash', value: 'cash' },
                                            { title: 'GCash', value: 'gcash' },
                                            { title: 'Card', value: 'card' },
                                        ]"
                                        label="Method"
                                        density="compact"
                                        hide-details
                                        style="max-width: 140px; background: #FFFFFF;"
                                    />
                                    <v-btn
                                        size="small"
                                        color="success"
                                        variant="flat"
                                        prepend-icon="mdi-cash-check"
                                        class="font-weight-bold"
                                        :loading="settlingBalance"
                                        @click="settleRemainingBalance"
                                    >
                                        Record Full Balance (PHP {{ formatMoney(selectedReleasePayment.remaining) }})
                                    </v-btn>
                                </div>
                            </div>
                        </v-card>

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="releaseForm.date_out"
                                    label="Date & Time Out *"
                                    type="datetime-local"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Date out is required.']"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model.number="releaseForm.odometer_out"
                                    label="Odometer Out (km) *"
                                    type="number"
                                    min="0"
                                    density="comfortable"
                                    :rules="[(v) => (v !== '' && v !== null && Number(v) >= 0) || 'Valid odometer reading required.']"
                                />
                            </v-col>
                        </v-row>

                        <v-textarea
                            v-model="releaseForm.remarks"
                            label="Release Remarks (optional)"
                            rows="2"
                            auto-grow
                            density="comfortable"
                            placeholder="Fuel level, exterior condition, accessories..."
                            class="mt-2 mb-3"
                        />

                        <v-file-input
                            v-model="releaseForm.pickup_inspection_photo"
                            label="Pickup Inspection Photo (optional)"
                            accept="image/*"
                            prepend-icon="mdi-camera-outline"
                            density="comfortable"
                            show-size
                            clearable
                        />
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="submitting" @click="releaseDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn
                            type="submit"
                            color="primary"
                            variant="flat"
                            class="px-5"
                            :loading="submitting"
                            :disabled="!releasableBookings.length || (selectedReleasePayment && !selectedReleasePayment.isFullyPaid)"
                        >
                            Confirm Release
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Return Vehicle Dialog -->
        <v-dialog v-model="returnDialog" max-width="620" persistent>
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Process Vehicle Return
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="returnFormRef" @submit.prevent="submitReturn">
                    <v-card-text class="pa-5">
                        <v-alert v-if="returnError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ returnError }}
                        </v-alert>

                        <v-card v-if="returningRental" variant="outlined" rounded="lg" class="pa-4 mb-4" style="border-color: #E6E4DD;">
                            <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B;">
                                {{ returningRental.booking?.reference_code }}
                            </div>
                            <div class="font-weight-bold" style="color: #101D32;">
                                {{ returningRental.booking?.vehicle?.brand }} {{ returningRental.booking?.vehicle?.model }}
                                ({{ returningRental.booking?.vehicle?.plate_number }})
                            </div>
                            <div class="text-caption mt-1" style="color: #777777;">
                                Customer: {{ returningRental.booking?.customer?.name }} &bull;
                                Odometer Out: {{ Number(returningRental.odometer_out).toLocaleString() }} km &bull;
                                Scheduled Return: {{ formatDateTime(returningRental.booking?.return_date) }}
                            </div>
                        </v-card>

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="returnForm.date_in"
                                    label="Actual Date & Time In *"
                                    type="datetime-local"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Return date & time is required.']"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model.number="returnForm.odometer_in"
                                    label="Odometer In (km) *"
                                    type="number"
                                    density="comfortable"
                                    :rules="odometerInRules"
                                />
                            </v-col>
                        </v-row>

                        <v-textarea
                            v-model="returnForm.remarks"
                            label="Return Remarks (optional)"
                            rows="2"
                            auto-grow
                            density="comfortable"
                            class="mt-2 mb-3"
                        />

                        <v-file-input
                            v-model="returnForm.return_inspection_photo"
                            label="Return Inspection Photo (optional)"
                            accept="image/*"
                            prepend-icon="mdi-camera-outline"
                            density="comfortable"
                            show-size
                            clearable
                            class="mb-3"
                        />

                        <v-alert
                            :type="estimatedPenalty > 0 ? 'warning' : 'success'"
                            variant="tonal"
                            density="comfortable"
                            class="mb-3"
                        >
                            <template v-if="estimatedPenalty > 0">
                                <strong>Late Return Penalty:</strong>
                                PHP {{ formatMoney(estimatedPenalty) }} (auto-calculated at PHP {{ formatMoney(returningRental?.booking?.daily_rate) }}/day).
                            </template>
                            <template v-else>
                                Returned on time — <strong>No late penalty (PHP 0.00)</strong>.
                            </template>
                        </v-alert>

                        <!-- Admin Post-Rental Maintenance Schedule -->
                        <v-card
                            v-if="authStore.isAdmin"
                            variant="outlined"
                            rounded="lg"
                            class="pa-4 mb-3"
                            style="border-color: #C6A15B; background-color: #FAF9F6;"
                        >
                            <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-2">
                                <div>
                                    <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                        Post-Rental Maintenance Schedule
                                    </div>
                                    <div class="text-body-2 font-weight-bold" style="color: #101D32;">
                                        Next Available Date &amp; Time (Optional)
                                    </div>
                                </div>
                                <v-btn
                                    v-if="returnForm.scheduled_available_at"
                                    size="x-small"
                                    variant="text"
                                    color="primary"
                                    @click="returnForm.scheduled_available_at = ''"
                                >
                                    Clear (Manual)
                                </v-btn>
                            </div>

                            <v-text-field
                                v-model="returnForm.scheduled_available_at"
                                label="Automatically Change to Available At"
                                type="datetime-local"
                                density="comfortable"
                                :rules="returnScheduledRules"
                                hint="Leave empty to keep the vehicle under Maintenance until you mark it Available manually."
                                persistent-hint
                                class="mb-2"
                            />

                            <div class="d-flex flex-wrap align-center ga-1">
                                <span class="text-caption font-weight-bold mr-1" style="color: #777777;">Quick Duration:</span>
                                <v-chip
                                    v-for="preset in maintenancePresets"
                                    :key="preset.label"
                                    size="x-small"
                                    color="primary"
                                    variant="tonal"
                                    class="cursor-pointer font-weight-medium"
                                    @click="applyReturnPreset(preset.hours)"
                                >
                                    {{ preset.label }}
                                </v-chip>
                            </div>
                        </v-card>

                        <v-alert type="info" variant="tonal" density="compact">
                            <template v-if="authStore.isAdmin">
                                <template v-if="returnForm.scheduled_available_at">
                                    Vehicle will enter <strong>Maintenance</strong> starting <strong>{{ formatDateTime(returnForm.date_in) }}</strong> and automatically become <strong>Available</strong> on <strong>{{ formatDateTime(returnForm.scheduled_available_at) }}</strong>.
                                </template>
                                <template v-else>
                                    Vehicle will automatically enter <strong>Maintenance</strong> starting <strong>{{ formatDateTime(returnForm.date_in) }}</strong> and stay unavailable until an Admin marks it <strong>Available</strong>.
                                </template>
                            </template>
                            <template v-else>
                                Submitting return details immediately places the vehicle under <strong>Maintenance</strong> and awaits Administrator approval &amp; availability scheduling.
                            </template>
                        </v-alert>
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="submitting" @click="returnDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn type="submit" color="secondary" variant="flat" class="font-weight-bold text-primary px-5" :loading="submitting">
                            {{ authStore.isAdmin ? 'Approve & Mark Returned' : 'Submit for Admin Approval' }}
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Admin Approve Return Dialog -->
        <v-dialog v-model="approveDialog" max-width="540" persistent>
            <v-card v-if="approvingRental" class="luxury-card" style="border-top: 4px solid #10B981 !important;">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Approve Vehicle Return
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="approveError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ approveError }}
                    </v-alert>

                    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4" style="border-color: #E6E4DD;">
                        <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B;">
                            {{ approvingRental.booking?.reference_code }}
                        </div>
                        <div class="font-weight-bold" style="color: #101D32;">
                            {{ approvingRental.booking?.vehicle?.brand }} {{ approvingRental.booking?.vehicle?.model }}
                            ({{ approvingRental.booking?.vehicle?.plate_number }})
                        </div>
                        <div class="text-caption mt-1" style="color: #555555;">
                            Customer: <strong>{{ approvingRental.booking?.customer?.name }}</strong>
                            ({{ approvingRental.booking?.customer?.email }})
                        </div>
                        <div class="text-caption mt-1" style="color: #555555;">
                            Returned At: <strong>{{ formatDateTime(approvingRental.date_in) }}</strong> &bull;
                            Odometer: <strong>{{ Number(approvingRental.odometer_out).toLocaleString() }} &rarr; {{ Number(approvingRental.odometer_in).toLocaleString() }} km</strong>
                        </div>
                        <div class="text-caption mt-1" :style="Number(approvingRental.penalty_amount) > 0 ? 'color: #B83B3B;' : 'color: #166534;'">
                            Late Penalty: <strong>PHP {{ formatMoney(approvingRental.penalty_amount) }}</strong>
                        </div>
                    </v-card>

                    <v-img
                        v-if="approvingRental.return_inspection_photo_url"
                        :src="approvingRental.return_inspection_photo_url"
                        height="160"
                        cover
                        class="rounded-lg border mb-4"
                    />

                    <v-textarea
                        v-model="approveRemarks"
                        label="Final Inspection Remarks (Optional)"
                        rows="2"
                        auto-grow
                        density="comfortable"
                        class="mb-3"
                    />

                    <!-- Admin Post-Rental Maintenance Schedule -->
                    <v-card
                        variant="outlined"
                        rounded="lg"
                        class="pa-4 mb-3"
                        style="border-color: #C6A15B; background-color: #FAF9F6;"
                    >
                        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-2">
                            <div>
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                                    Post-Rental Maintenance Schedule
                                </div>
                                <div class="text-body-2 font-weight-bold" style="color: #101D32;">
                                    Next Available Date &amp; Time (Optional)
                                </div>
                            </div>
                            <v-btn
                                v-if="approveScheduledAvailableAt"
                                size="x-small"
                                variant="text"
                                color="primary"
                                @click="approveScheduledAvailableAt = ''"
                            >
                                Clear (Manual)
                            </v-btn>
                        </div>

                        <v-text-field
                            v-model="approveScheduledAvailableAt"
                            label="Automatically Change to Available At"
                            type="datetime-local"
                            density="comfortable"
                            hint="Leave empty to keep the vehicle under Maintenance until you mark it Available manually."
                            persistent-hint
                            class="mb-2"
                        />

                        <div class="d-flex flex-wrap align-center ga-1">
                            <span class="text-caption font-weight-bold mr-1" style="color: #777777;">Quick Duration:</span>
                            <v-chip
                                v-for="preset in maintenancePresets"
                                :key="preset.label"
                                size="x-small"
                                color="primary"
                                variant="tonal"
                                class="cursor-pointer font-weight-medium"
                                @click="applyApprovePreset(preset.hours)"
                            >
                                {{ preset.label }}
                            </v-chip>
                        </div>
                    </v-card>

                    <v-alert type="success" variant="tonal" density="compact" icon="mdi-email-check-outline">
                        <template v-if="approveScheduledAvailableAt">
                            Approving keeps the vehicle in <strong>Maintenance</strong> until <strong>{{ formatDateTime(approveScheduledAvailableAt) }}</strong> (when it auto-becomes Available) and sends the Thank-You email.
                        </template>
                        <template v-else>
                            Approving keeps the vehicle in <strong>Maintenance</strong> until an Admin marks it Available, and sends a <strong>Thank-You email</strong> to the customer's Gmail.
                        </template>
                    </v-alert>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="submitting" @click="approveDialog = false">
                        Cancel
                    </v-btn>
                    <v-btn
                        color="success"
                        variant="flat"
                        class="font-weight-bold px-5"
                        prepend-icon="mdi-check-decagram"
                        :loading="submitting"
                        @click="confirmApproveReturn"
                    >
                        Approve &amp; Send Email
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- View Rental Details Dialog -->
        <v-dialog v-model="viewDialog" max-width="640">
            <v-card v-if="viewingRental" class="luxury-card">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Rental Record
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            {{ viewingRental.booking?.reference_code }}
                        </div>
                    </div>
                    <v-chip
                        :color="effectiveStatusColor(viewingRental)"
                        size="small"
                        variant="tonal"
                        class="text-capitalize font-weight-medium"
                    >
                        {{ effectiveStatusLabel(viewingRental) }}
                    </v-chip>
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-row dense>
                        <v-col cols="12" sm="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Customer</div>
                            <div class="font-weight-bold">{{ viewingRental.booking?.customer?.name }}</div>
                            <div class="text-caption" style="color: #777777;">{{ viewingRental.booking?.customer?.contact_number }}</div>
                        </v-col>
                        <v-col cols="12" sm="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Vehicle</div>
                            <div class="font-weight-bold">
                                {{ viewingRental.booking?.vehicle?.brand }} {{ viewingRental.booking?.vehicle?.model }}
                            </div>
                            <div class="text-caption" style="color: #777777;">Plate: {{ viewingRental.booking?.vehicle?.plate_number }}</div>
                        </v-col>
                        <v-col cols="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Date Out</div>
                            <div class="font-weight-medium">{{ formatDateTime(viewingRental.date_out) }}</div>
                        </v-col>
                        <v-col cols="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Date In</div>
                            <div class="font-weight-medium">{{ viewingRental.date_in ? formatDateTime(viewingRental.date_in) : 'Still out' }}</div>
                        </v-col>
                        <v-col cols="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Odometer Out / In</div>
                            <div class="font-weight-medium">
                                {{ Number(viewingRental.odometer_out).toLocaleString() }} km
                                <span v-if="viewingRental.odometer_in !== null">
                                    → {{ Number(viewingRental.odometer_in).toLocaleString() }} km
                                </span>
                            </div>
                        </v-col>
                        <v-col cols="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Released By</div>
                            <div class="font-weight-medium">{{ viewingRental.released_by?.name || 'Admin' }}</div>
                        </v-col>
                        <v-col cols="6" class="mb-3">
                            <div class="text-caption" style="color: #777777;">Late Penalty</div>
                            <div class="font-weight-bold" :style="Number(viewingRental.penalty_amount) > 0 ? 'color: #B83B3B;' : ''">
                                PHP {{ formatMoney(viewingRental.penalty_amount) }}
                            </div>
                        </v-col>
                        <v-col cols="12" class="mb-4">
                            <div class="text-caption" style="color: #777777;">Remarks</div>
                            <div class="text-body-2">{{ viewingRental.remarks || '—' }}</div>
                        </v-col>

                        <!-- Vehicle Inspection Photos -->
                        <v-col cols="12">
                            <v-divider class="mb-4" style="border-color: #EFECE6;" />
                            <div class="text-caption font-weight-bold text-uppercase mb-3" style="color: #C6A15B; letter-spacing: 0.1em;">
                                Vehicle Inspection Photos
                            </div>
                            <v-row dense>
                                <v-col cols="12" sm="6">
                                    <div class="text-caption mb-1" style="color: #777777;">Pickup Inspection</div>
                                    <v-img
                                        v-if="viewingRental.pickup_inspection_photo_url"
                                        :src="viewingRental.pickup_inspection_photo_url"
                                        height="150"
                                        cover
                                        class="rounded-lg border mb-2"
                                    />
                                    <v-sheet v-else height="110" color="#F5F5F2" class="rounded-lg d-flex align-center justify-center mb-2 text-caption text-medium-emphasis">
                                        No pickup photo uploaded
                                    </v-sheet>
                                    <v-file-input
                                        v-model="inspectionUpload.pickup"
                                        label="Upload Pickup Photo"
                                        accept="image/*"
                                        prepend-icon="mdi-camera-plus-outline"
                                        density="compact"
                                        hide-details
                                        clearable
                                    />
                                </v-col>
                                <v-col cols="12" sm="6">
                                    <div class="text-caption mb-1" style="color: #777777;">Return Inspection</div>
                                    <v-img
                                        v-if="viewingRental.return_inspection_photo_url"
                                        :src="viewingRental.return_inspection_photo_url"
                                        height="150"
                                        cover
                                        class="rounded-lg border mb-2"
                                    />
                                    <v-sheet v-else height="110" color="#F5F5F2" class="rounded-lg d-flex align-center justify-center mb-2 text-caption text-medium-emphasis">
                                        No return photo uploaded
                                    </v-sheet>
                                    <v-file-input
                                        v-model="inspectionUpload.return"
                                        label="Upload Return Photo"
                                        accept="image/*"
                                        prepend-icon="mdi-camera-plus-outline"
                                        density="compact"
                                        hide-details
                                        clearable
                                    />
                                </v-col>
                            </v-row>
                            <div class="d-flex justify-end mt-3">
                                <v-btn
                                    size="small"
                                    color="primary"
                                    variant="tonal"
                                    prepend-icon="mdi-upload"
                                    :loading="uploadingPhotos"
                                    :disabled="!inspectionUpload.pickup && !inspectionUpload.return"
                                    @click="submitInspectionPhotos"
                                >
                                    Save Inspection Photos
                                </v-btn>
                            </div>
                        </v-col>
                    </v-row>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" @click="viewDialog = false">
                        Close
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
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const rentals = ref([]);
const confirmedBookings = ref([]);
const loading = ref(false);
const search = ref('');
const statusFilter = ref(null);

const statusFilterOptions = [
    { title: 'Active', value: 'active' },
    { title: 'Pending Approval', value: 'pending_return' },
    { title: 'Returned', value: 'returned' },
    { title: 'Overdue', value: 'overdue' },
];

const releaseDialog = ref(false);
const returnDialog = ref(false);
const approveDialog = ref(false);
const viewDialog = ref(false);
const releaseFormRef = ref(null);
const returnFormRef = ref(null);

const submitting = ref(false);
const settlingBalance = ref(false);
const settleMethod = ref('cash');
const releaseError = ref('');
const returnError = ref('');
const approveError = ref('');
const returningRental = ref(null);
const approvingRental = ref(null);
const approveRemarks = ref('');
const approveScheduledAvailableAt = ref('');
const viewingRental = ref(null);

const maintenancePresets = [
    { label: '+12 hrs', hours: 12 },
    { label: '+24 hrs (1 day)', hours: 24 },
    { label: '+48 hrs (2 days)', hours: 48 },
    { label: '+72 hrs (3 days)', hours: 72 },
];

const releaseForm = reactive({
    booking_id: null,
    date_out: '',
    odometer_out: 0,
    remarks: '',
    pickup_inspection_photo: null,
});

const returnForm = reactive({
    date_in: '',
    odometer_in: 0,
    remarks: '',
    return_inspection_photo: null,
    scheduled_available_at: '',
});

const inspectionUpload = reactive({
    pickup: null,
    return: null,
});
const uploadingPhotos = ref(false);

const snackbar = reactive({
    show: false,
    text: '',
    color: 'success',
});

const headers = [
    { title: 'Booking Ref', key: 'reference', sortable: false },
    { title: 'Customer', key: 'customer', sortable: false },
    { title: 'Vehicle', key: 'vehicle', sortable: false },
    { title: 'Odometer', key: 'odometer', sortable: false },
    { title: 'Schedule', key: 'schedule', sortable: false },
    { title: 'Penalty', key: 'penalty_amount' },
    { title: 'Status', key: 'status' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const releasableBookings = computed(() =>
    confirmedBookings.value.filter((b) => b.status === 'confirmed' && !b.rental)
);

const selectedReleaseBooking = computed(() =>
    releasableBookings.value.find((b) => b.id === releaseForm.booking_id) || null
);

const selectedReleasePayment = computed(() => {
    const b = selectedReleaseBooking.value;
    if (!b) return null;
    const totalAmount = Number(b.total_amount || 0);
    const grossPaid = (b.payments || [])
        .filter((p) => p.type !== 'refund')
        .reduce((sum, p) => sum + Number(p.amount || 0), 0);
    const refunded = (b.payments || [])
        .filter((p) => p.type === 'refund')
        .reduce((sum, p) => sum + Math.abs(Number(p.amount || 0)), 0);
    const totalPaid = Math.max(0, grossPaid - refunded);
    const remaining = Math.max(0, Number((totalAmount - totalPaid).toFixed(2)));
    return {
        totalAmount,
        totalPaid,
        remaining,
        isFullyPaid: remaining <= 0,
    };
});

async function settleRemainingBalance() {
    if (!selectedReleaseBooking.value || !selectedReleasePayment.value || selectedReleasePayment.value.remaining <= 0) {
        return;
    }
    releaseError.value = '';
    settlingBalance.value = true;
    try {
        await api.post('/admin/payments', {
            booking_id: selectedReleaseBooking.value.id,
            amount: selectedReleasePayment.value.remaining,
            type: 'rental',
            method: settleMethod.value,
        });
        notify(`Full balance of PHP ${formatMoney(selectedReleasePayment.value.remaining)} verified and recorded!`);
        await fetchData();
    } catch (error) {
        releaseError.value = error.response?.data?.message || 'Failed to record remaining balance.';
    } finally {
        settlingBalance.value = false;
    }
}

const filteredRentals = computed(() => {
    return rentals.value.filter((item) => {
        if (statusFilter.value) {
            if (statusFilter.value === 'overdue') {
                if (!isOverdue(item)) return false;
            } else if (item.status !== statusFilter.value) {
                return false;
            }
        }
        if (search.value?.trim()) {
            const q = search.value.trim().toLowerCase();
            const refCode = item.booking?.reference_code?.toLowerCase() || '';
            const cust = item.booking?.customer?.name?.toLowerCase() || '';
            const veh = `${item.booking?.vehicle?.brand || ''} ${item.booking?.vehicle?.model || ''} ${item.booking?.vehicle?.plate_number || ''}`.toLowerCase();
            return refCode.includes(q) || cust.includes(q) || veh.includes(q);
        }
        return true;
    });
});

const odometerInRules = computed(() => [
    (v) => (v !== '' && v !== null) || 'Odometer in is required.',
    (v) => !returningRental.value || Number(v) >= Number(returningRental.value.odometer_out) || `Must be at least ${returningRental.value.odometer_out} km.`,
]);

const returnScheduledRules = [
    (v) => !v || !returnForm.date_in || new Date(v) > new Date(returnForm.date_in) || 'Must be after the return date & time.',
    (v) => !v || new Date(v) > new Date() || 'Must be in the future.',
];

function applyReturnPreset(hours) {
    const base = returnForm.date_in ? new Date(returnForm.date_in) : new Date();
    const start = Number.isNaN(base.getTime()) ? new Date() : base;
    const target = new Date(start.getTime() + hours * 60 * 60 * 1000);
    returnForm.scheduled_available_at = toLocalInput(target <= new Date() ? new Date(Date.now() + hours * 60 * 60 * 1000) : target);
}

function applyApprovePreset(hours) {
    const base = approvingRental.value?.date_in ? new Date(approvingRental.value.date_in) : new Date();
    const start = Number.isNaN(base.getTime()) ? new Date() : base;
    const target = new Date(start.getTime() + hours * 60 * 60 * 1000);
    approveScheduledAvailableAt.value = toLocalInput(target <= new Date() ? new Date(Date.now() + hours * 60 * 60 * 1000) : target);
}

const estimatedPenalty = computed(() => {
    if (!returningRental.value || !returnForm.date_in) return 0;
    const actualIn = new Date(returnForm.date_in);
    const scheduledReturn = new Date(returningRental.value.booking?.return_date);
    if (Number.isNaN(actualIn.getTime()) || Number.isNaN(scheduledReturn.getTime())) return 0;
    if (actualIn <= scheduledReturn) return 0;
    const lateDays = Math.max(1, Math.ceil((actualIn - scheduledReturn) / (1000 * 60 * 60 * 24)));
    return lateDays * Number(returningRental.value.booking?.daily_rate || 0);
});

function toLocalInput(date = new Date()) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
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
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function bookingLabel(b) {
    return `${b.reference_code} — ${b.customer?.name} (${b.vehicle?.brand} ${b.vehicle?.model} • ${b.vehicle?.plate_number})`;
}

function isOverdue(rental) {
    if (rental.status === 'overdue') return true;
    if (rental.status === 'active' && rental.booking?.return_date) {
        return new Date(rental.booking.return_date) < new Date();
    }
    return false;
}

function effectiveStatusLabel(rental) {
    if (rental.status === 'pending_return') return 'Pending Approval';
    return isOverdue(rental) ? 'overdue' : rental.status;
}

function effectiveStatusColor(rental) {
    if (rental.status === 'pending_return') return 'warning';
    if (isOverdue(rental)) return 'error';
    if (rental.status === 'returned') return 'success';
    return 'info';
}

function notify(text, color = 'success') {
    snackbar.text = text;
    snackbar.color = color;
    snackbar.show = true;
}

async function fetchData() {
    loading.value = true;
    try {
        const [rentalsRes, bookingsRes] = await Promise.all([
            api.get('/admin/rentals'),
            api.get('/admin/bookings', { params: { status: 'confirmed' } }),
        ]);
        rentals.value = rentalsRes.data;
        confirmedBookings.value = bookingsRes.data;
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to load rentals.', 'error');
    } finally {
        loading.value = false;
    }
}

function openReleaseDialog() {
    releaseError.value = '';
    releaseForm.booking_id = releasableBookings.value[0]?.id ?? null;
    releaseForm.date_out = toLocalInput();
    releaseForm.odometer_out = 0;
    releaseForm.remarks = '';
    releaseForm.pickup_inspection_photo = null;
    releaseDialog.value = true;
}

function openReturnDialog(item) {
    returnError.value = '';
    returningRental.value = item;
    returnForm.date_in = toLocalInput();
    returnForm.odometer_in = item.odometer_out;
    returnForm.remarks = item.remarks || '';
    returnForm.return_inspection_photo = null;
    returnForm.scheduled_available_at = '';
    returnDialog.value = true;
}

function openViewDialog(item) {
    viewingRental.value = item;
    inspectionUpload.pickup = null;
    inspectionUpload.return = null;
    viewDialog.value = true;
}

function extractFile(val) {
    if (!val) return null;
    return Array.isArray(val) ? val[0] || null : val;
}

async function submitRelease() {
    releaseError.value = '';
    const { valid } = await releaseFormRef.value.validate();
    if (!valid) return;

    submitting.value = true;
    try {
        const fd = new FormData();
        fd.append('booking_id', releaseForm.booking_id);
        fd.append('date_out', releaseForm.date_out.replace('T', ' '));
        fd.append('odometer_out', releaseForm.odometer_out);
        if (releaseForm.remarks?.trim()) {
            fd.append('remarks', releaseForm.remarks.trim());
        }
        const pickupFile = extractFile(releaseForm.pickup_inspection_photo);
        if (pickupFile) {
            fd.append('pickup_inspection_photo', pickupFile);
        }

        await api.post('/admin/rentals/release', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        releaseDialog.value = false;
        notify('Vehicle released successfully (status updated to rented).');
        await fetchData();
    } catch (error) {
        releaseError.value = error.response?.data?.message || 'Unable to release vehicle.';
    } finally {
        submitting.value = false;
    }
}

async function submitReturn() {
    returnError.value = '';
    const { valid } = await returnFormRef.value.validate();
    if (!valid || !returningRental.value) return;

    submitting.value = true;
    try {
        const fd = new FormData();
        fd.append('date_in', returnForm.date_in.replace('T', ' '));
        fd.append('odometer_in', returnForm.odometer_in);
        if (returnForm.remarks?.trim()) {
            fd.append('remarks', returnForm.remarks.trim());
        }
        const returnFile = extractFile(returnForm.return_inspection_photo);
        if (returnFile) {
            fd.append('return_inspection_photo', returnFile);
        }
        if (authStore.isAdmin && returnForm.scheduled_available_at) {
            fd.append('scheduled_available_at', returnForm.scheduled_available_at.replace('T', ' '));
        }

        const { data } = await api.post(`/admin/rentals/${returningRental.value.id}/return`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        returnDialog.value = false;
        if (data.status === 'pending_return') {
            notify('Return submitted — vehicle moved to Maintenance pending Admin approval.', 'warning');
        } else if (returnForm.scheduled_available_at) {
            notify(`Return approved! Vehicle is in Maintenance until ${formatDateTime(returnForm.scheduled_available_at)}.`);
        } else {
            notify('Return approved, vehicle moved to Maintenance, and thank-you email sent!');
        }
        await fetchData();
    } catch (error) {
        const errors = error.response?.data?.errors;
        returnError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to process return.');
    } finally {
        submitting.value = false;
    }
}

function openApproveDialog(item) {
    approveError.value = '';
    approvingRental.value = item;
    approveRemarks.value = item.remarks || '';
    approveScheduledAvailableAt.value = '';
    approveDialog.value = true;
}

async function confirmApproveReturn() {
    if (!approvingRental.value) return;
    approveError.value = '';
    submitting.value = true;
    try {
        await api.post(`/admin/rentals/${approvingRental.value.id}/approve-return`, {
            remarks: approveRemarks.value.trim() || null,
            scheduled_available_at: approveScheduledAvailableAt.value
                ? approveScheduledAvailableAt.value.replace('T', ' ')
                : null,
        });
        approveDialog.value = false;
        notify(
            approveScheduledAvailableAt.value
                ? `Return approved! Vehicle stays in Maintenance until ${formatDateTime(approveScheduledAvailableAt.value)}.`
                : 'Return approved, vehicle stays in Maintenance, and thank-you email sent to customer!'
        );
        await fetchData();
    } catch (error) {
        const errors = error.response?.data?.errors;
        approveError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to approve return.');
    } finally {
        submitting.value = false;
    }
}

async function toggleRentalStatus(item) {
    const nextStatus = item.status === 'overdue' ? 'active' : 'overdue';
    try {
        await api.patch(`/admin/rentals/${item.id}/status`, { status: nextStatus });
        notify(`Rental status updated to ${nextStatus}.`);
        await fetchData();
    } catch (error) {
        notify(error.response?.data?.message || 'Unable to update rental status.', 'error');
    }
}

async function submitInspectionPhotos() {
    if (!viewingRental.value) return;
    const pickupFile = extractFile(inspectionUpload.pickup);
    const returnFile = extractFile(inspectionUpload.return);
    if (!pickupFile && !returnFile) return;

    uploadingPhotos.value = true;
    try {
        const fd = new FormData();
        if (pickupFile) fd.append('pickup_inspection_photo', pickupFile);
        if (returnFile) fd.append('return_inspection_photo', returnFile);

        const { data } = await api.post(`/admin/rentals/${viewingRental.value.id}/inspection-photos`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        viewingRental.value = data;
        inspectionUpload.pickup = null;
        inspectionUpload.return = null;
        notify('Inspection photo(s) uploaded successfully.');
        await fetchData();
    } catch (error) {
        notify(error.response?.data?.message || 'Unable to upload inspection photos.', 'error');
    } finally {
        uploadingPhotos.value = false;
    }
}

onMounted(fetchData);
</script>
