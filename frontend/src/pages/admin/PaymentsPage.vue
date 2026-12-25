<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7 d-print-none">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Financial Ledger &amp; Refunds
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Payments &amp; Refunds
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Verify customer payments, review deposit refund requests, and inspect complete booking transaction histories.
                </p>
            </div>

            <div class="d-flex align-center ga-2">
                <v-btn
                    color="secondary"
                    variant="flat"
                    prepend-icon="mdi-cash-plus"
                    class="font-weight-bold text-primary px-5"
                    @click="openCreateDialog"
                >
                    Record Payment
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

        <!-- Tabs: Payment Ledger & Admin Refund Management -->
        <v-card class="luxury-card overflow-hidden d-print-none">
            <v-tabs v-model="activeTab" color="primary" bg-color="surface" style="border-bottom: 1px solid #EFECE6;">
                <v-tab value="ledger" prepend-icon="mdi-cash-multiple">
                    Payment Ledger
                </v-tab>
                <v-tab v-if="authStore.isAdmin" value="refunds" prepend-icon="mdi-cash-refund">
                    Refund Management
                    <v-chip
                        v-if="refundSummary.pending > 0"
                        size="x-small"
                        color="warning"
                        variant="flat"
                        class="ml-2 font-weight-bold"
                    >
                        {{ refundSummary.pending }}
                    </v-chip>
                </v-tab>
            </v-tabs>

            <v-window v-model="activeTab">
                <!-- TAB 1: PAYMENT LEDGER -->
                <v-window-item value="ledger" class="pa-5">
                    <!-- Summary KPI Cards -->
                    <v-row class="mb-4">
                        <v-col v-for="card in summaryCards" :key="card.label" cols="12" sm="6" md="3">
                            <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                <div class="d-flex align-start justify-space-between mb-2">
                                    <span class="text-caption font-weight-bold text-uppercase" style="color: #777777; letter-spacing: 0.08em;">
                                        {{ card.label }}
                                    </span>
                                    <v-avatar size="34" rounded="lg" :color="card.iconBg">
                                        <v-icon :icon="card.icon" :color="card.iconColor" size="18" />
                                    </v-avatar>
                                </div>
                                <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                                    PHP {{ formatMoney(card.amount) }}
                                </div>
                                <div class="text-caption mt-1" style="color: #777777;">
                                    {{ card.count }} transaction(s)
                                </div>
                            </v-card>
                        </v-col>
                    </v-row>

                    <!-- Filters -->
                    <v-row dense align="center" class="mb-4">
                        <v-col cols="12" md="5">
                            <v-text-field
                                v-model="search"
                                prepend-inner-icon="mdi-magnify"
                                label="Search receipt #, booking ref, or customer"
                                density="compact"
                                hide-details
                                clearable
                            />
                        </v-col>
                        <v-col cols="12" sm="6" md="3">
                            <v-select
                                v-model="typeFilter"
                                :items="typeOptions"
                                label="Payment Type"
                                density="compact"
                                hide-details
                                clearable
                            />
                        </v-col>
                        <v-col cols="12" sm="6" md="4">
                            <v-select
                                v-model="methodFilter"
                                :items="methodOptions"
                                label="Payment Method"
                                density="compact"
                                hide-details
                                clearable
                            />
                        </v-col>
                    </v-row>

                    <v-data-table
                        :headers="headers"
                        :items="filteredPayments"
                        :loading="loading"
                        item-value="id"
                        hover
                    >
                        <template #item.receipt_number="{ item }">
                            <div class="py-2">
                                <div class="font-weight-bold" style="color: #101D32;">
                                    {{ item.receipt_number }}
                                </div>
                                <div class="text-caption" style="color: #777777;">
                                    {{ formatDateTime(item.paid_at) }}
                                </div>
                            </div>
                        </template>

                        <template #item.booking="{ item }">
                            <div class="py-2">
                                <div class="font-weight-medium" style="color: #101D32;">
                                    {{ item.booking?.reference_code || '—' }}
                                </div>
                                <div class="text-caption" style="color: #777777;">
                                    {{ item.booking?.customer?.name || '—' }}
                                </div>
                            </div>
                        </template>

                        <template #item.vehicle="{ item }">
                            <span class="text-body-2" style="color: #252525;">
                                {{ item.booking?.vehicle?.brand }} {{ item.booking?.vehicle?.model }}
                            </span>
                        </template>

                        <template #item.type="{ item }">
                            <v-chip
                                size="small"
                                variant="tonal"
                                :color="typeColor(item.type)"
                                class="text-capitalize font-weight-medium"
                            >
                                {{ item.type }}
                            </v-chip>
                        </template>

                        <template #item.method="{ item }">
                            <v-chip
                                size="small"
                                variant="outlined"
                                :prepend-icon="methodIcon(item.method)"
                                class="text-uppercase font-weight-medium"
                                style="border-color: #E6E4DD; color: #252525;"
                            >
                                {{ item.method }}
                            </v-chip>
                        </template>

                        <template #item.amount="{ item }">
                            <span
                                class="font-weight-bold"
                                :style="{ color: Number(item.amount) < 0 ? '#B83B3B' : '#101D32' }"
                            >
                                PHP {{ formatMoney(item.amount) }}
                            </span>
                        </template>

                        <template #item.actions="{ item }">
                            <div class="d-flex justify-end ga-1">
                                <v-btn
                                    icon="mdi-history"
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    title="Booking Transaction History"
                                    @click="openBookingHistory(item.booking_id)"
                                />
                                <v-btn
                                    icon="mdi-receipt-text-outline"
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    title="View / Print Receipt"
                                    @click="openReceipt(item)"
                                />
                            </div>
                        </template>
                    </v-data-table>
                </v-window-item>

                <!-- TAB 2: ADMIN REFUND MANAGEMENT -->
                <v-window-item v-if="authStore.isAdmin" value="refunds" class="pa-5">
                    <!-- Cancellation Policy Info Banner -->
                    <v-alert
                        type="info"
                        variant="tonal"
                        density="compact"
                        icon="mdi-scale-balance"
                        class="mb-4"
                    >
                        <strong>Cancellation &amp; Refund Policy:</strong>
                        Pending / 48+ hrs before pickup = <strong>100% Refund</strong> &bull;
                        24–48 hrs before pickup = <strong>50% Partial Refund</strong> &bull;
                        Less than 24 hrs = <strong>Non-Refundable (0%)</strong>.
                    </v-alert>

                    <!-- Refund KPI Cards -->
                    <v-row class="mb-4">
                        <v-col cols="6" md="3">
                            <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #F59E0B; background-color: #FFFBEB;">
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #92400E;">Pending Review</div>
                                <div class="font-display text-h4 font-weight-bold mt-1" style="color: #92400E;">
                                    {{ refundSummary.pending }}
                                </div>
                            </v-card>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #2E7D5B;">Approved Refunds</div>
                                <div class="font-display text-h4 font-weight-bold mt-1" style="color: #101D32;">
                                    {{ refundSummary.approved }}
                                </div>
                            </v-card>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #B83B3B;">Rejected / Non-Ref.</div>
                                <div class="font-display text-h4 font-weight-bold mt-1" style="color: #101D32;">
                                    {{ (refundSummary.rejected || 0) + (refundSummary.non_refundable || 0) }}
                                </div>
                            </v-card>
                        </v-col>
                        <v-col cols="6" md="3">
                            <v-card color="primary" rounded="lg" class="pa-4 text-white h-100" style="border-bottom: 3px solid #C6A15B;">
                                <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B;">Total Refunded</div>
                                <div class="font-display text-h5 font-weight-bold mt-1">
                                    PHP {{ formatMoney(refundSummary.total_refunded) }}
                                </div>
                            </v-card>
                        </v-col>
                    </v-row>

                    <!-- Refund Filters -->
                    <v-row dense align="center" class="mb-4">
                        <v-col cols="12" sm="6" md="5">
                            <v-text-field
                                v-model="refundSearch"
                                prepend-inner-icon="mdi-magnify"
                                label="Search booking ref, customer, or policy"
                                density="compact"
                                hide-details
                                clearable
                            />
                        </v-col>
                        <v-col cols="12" sm="6" md="3">
                            <v-select
                                v-model="refundStatusFilter"
                                :items="refundStatusOptions"
                                label="Refund Status"
                                density="compact"
                                hide-details
                                clearable
                            />
                        </v-col>
                    </v-row>

                    <v-data-table
                        :headers="refundHeaders"
                        :items="filteredRefunds"
                        :loading="loading"
                        item-value="id"
                        hover
                    >
                        <template #item.booking="{ item }">
                            <div class="py-2">
                                <div class="font-weight-bold" style="color: #101D32;">
                                    {{ item.booking?.reference_code || '—' }}
                                </div>
                                <div class="text-caption" style="color: #555555;">
                                    {{ item.booking?.customer?.name }} ({{ item.booking?.customer?.email }})
                                </div>
                                <div class="text-caption" style="color: #777777;">
                                    {{ item.booking?.vehicle?.brand }} {{ item.booking?.vehicle?.model }}
                                </div>
                            </div>
                        </template>

                        <template #item.amounts="{ item }">
                            <div class="py-2 text-body-2">
                                <div>
                                    Paid: <strong>PHP {{ formatMoney(item.amount_paid) }}</strong>
                                </div>
                                <div :style="{ color: Number(item.refundable_amount) > 0 ? '#2E7D5B' : '#777777' }">
                                    Refundable ({{ item.refund_percentage }}%):
                                    <strong>PHP {{ formatMoney(item.refundable_amount) }}</strong>
                                </div>
                                <div class="text-caption" style="color: #777777;">
                                    {{ item.policy_tier }}
                                </div>
                            </div>
                        </template>

                        <template #item.method="{ item }">
                            <v-chip size="small" variant="outlined" :prepend-icon="methodIcon(item.payment_method)" class="text-uppercase">
                                {{ item.payment_method }}
                            </v-chip>
                            <div v-if="item.payment?.receipt_number" class="text-caption mt-1" style="color: #777777;">
                                {{ item.payment.receipt_number }}
                            </div>
                        </template>

                        <template #item.status="{ item }">
                            <v-chip
                                size="small"
                                :color="refundStatusColor(item.status)"
                                variant="tonal"
                                class="font-weight-bold"
                            >
                                {{ refundStatusLabel(item.status) }}
                            </v-chip>
                            <div v-if="item.refunded_at" class="text-caption mt-1" style="color: #777777;">
                                {{ formatDateTime(item.refunded_at) }}
                            </div>
                            <div v-else-if="item.reviewed_at" class="text-caption mt-1" style="color: #777777;">
                                Reviewed {{ formatDateTime(item.reviewed_at) }}
                            </div>
                        </template>

                        <template #item.actions="{ item }">
                            <div class="d-flex justify-end align-center ga-1">
                                <v-btn
                                    v-if="item.status === 'pending'"
                                    size="small"
                                    color="success"
                                    variant="flat"
                                    prepend-icon="mdi-check"
                                    class="font-weight-bold"
                                    @click="openApproveRefund(item)"
                                >
                                    Approve
                                </v-btn>
                                <v-btn
                                    v-if="item.status === 'pending'"
                                    size="small"
                                    color="error"
                                    variant="tonal"
                                    prepend-icon="mdi-close"
                                    @click="openRejectRefund(item)"
                                >
                                    Reject
                                </v-btn>
                                <v-btn
                                    icon="mdi-history"
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    title="Booking Transaction History"
                                    @click="openBookingHistory(item.booking_id)"
                                />
                            </div>
                        </template>
                    </v-data-table>
                </v-window-item>
            </v-window>
        </v-card>

        <!-- Record Payment Dialog -->
        <v-dialog v-model="formDialog" max-width="640" persistent>
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Record Payment
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="formRef" @submit.prevent="submitPayment">
                    <v-card-text class="pa-5">
                        <v-alert v-if="formError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ formError }}
                        </v-alert>

                        <v-alert v-if="!payableBookings.length" type="info" variant="tonal" class="mb-4">
                            No active bookings available to record a payment against.
                        </v-alert>

                        <v-select
                            v-model="form.booking_id"
                            :items="payableBookings"
                            :item-title="bookingLabel"
                            item-value="id"
                            label="Select Booking *"
                            density="comfortable"
                            :rules="[(v) => !!v || 'Please select a booking.']"
                            class="mb-3"
                            @update:model-value="onBookingSelected"
                        />

                        <!-- Balance Summary for Selected Booking -->
                        <v-card
                            v-if="selectedBookingSummary"
                            variant="outlined"
                            rounded="lg"
                            class="pa-4 mb-4"
                            style="border-color: #E6E4DD; background-color: #FAF9F6;"
                        >
                            <v-row dense class="text-body-2">
                                <v-col cols="6" sm="3">
                                    <div class="text-caption" style="color: #777777;">Rental Total</div>
                                    <div class="font-weight-bold">PHP {{ formatMoney(selectedBookingSummary.rentalTotal) }}</div>
                                </v-col>
                                <v-col cols="6" sm="3">
                                    <div class="text-caption" style="color: #777777;">Late Penalty</div>
                                    <div class="font-weight-bold">PHP {{ formatMoney(selectedBookingSummary.penalty) }}</div>
                                </v-col>
                                <v-col cols="6" sm="3">
                                    <div class="text-caption" style="color: #777777;">Already Paid</div>
                                    <div class="font-weight-bold text-success">PHP {{ formatMoney(selectedBookingSummary.paid) }}</div>
                                </v-col>
                                <v-col cols="6" sm="3">
                                    <div class="text-caption" style="color: #777777;">Balance</div>
                                    <div class="font-weight-bold" style="color: #101D32;">PHP {{ formatMoney(selectedBookingSummary.balance) }}</div>
                                </v-col>
                            </v-row>

                            <div class="d-flex flex-wrap align-center ga-2 mt-3 pt-3" style="border-top: 1px solid #EFECE6;">
                                <span class="text-caption font-weight-bold" style="color: #777777;">Quick Fill:</span>
                                <v-chip
                                    v-if="selectedBookingSummary.balance > 0"
                                    size="small"
                                    color="primary"
                                    variant="tonal"
                                    class="cursor-pointer"
                                    @click="quickFill('rental', selectedBookingSummary.balance)"
                                >
                                    Full Balance (PHP {{ formatMoney(selectedBookingSummary.balance) }})
                                </v-chip>
                                <v-chip
                                    size="small"
                                    color="secondary"
                                    variant="flat"
                                    class="cursor-pointer text-primary font-weight-medium"
                                    @click="quickFill('deposit', selectedBookingSummary.rentalTotal * 0.5)"
                                >
                                    50% Deposit (PHP {{ formatMoney(selectedBookingSummary.rentalTotal * 0.5) }})
                                </v-chip>
                                <v-chip
                                    v-if="selectedBookingSummary.penalty > 0"
                                    size="small"
                                    color="error"
                                    variant="tonal"
                                    class="cursor-pointer"
                                    @click="quickFill('penalty', selectedBookingSummary.penalty)"
                                >
                                    Penalty (PHP {{ formatMoney(selectedBookingSummary.penalty) }})
                                </v-chip>
                            </div>
                        </v-card>

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.type"
                                    :items="recordTypeOptions"
                                    label="Payment Type *"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Type is required.']"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.method"
                                    :items="methodOptions"
                                    label="Payment Method *"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Method is required.']"
                                />
                            </v-col>
                        </v-row>

                        <v-row dense class="mt-1">
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model.number="form.amount"
                                    label="Amount (PHP) *"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    density="comfortable"
                                    :rules="[(v) => (Number(v) > 0) || 'Amount must be greater than 0.']"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.paid_at"
                                    label="Paid Date & Time *"
                                    type="datetime-local"
                                    density="comfortable"
                                    :rules="[(v) => !!v || 'Paid date & time is required.']"
                                />
                            </v-col>
                        </v-row>
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="saving" @click="formDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn
                            type="submit"
                            color="secondary"
                            variant="flat"
                            class="font-weight-bold text-primary px-5"
                            :loading="saving"
                            :disabled="!payableBookings.length"
                        >
                            Save Payment
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Approve Refund Dialog -->
        <v-dialog v-model="approveRefundDialog" max-width="540" persistent>
            <v-card v-if="activeRefund" class="luxury-card" style="border-top: 4px solid #2E7D5B !important;">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Approve Deposit Refund
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="refundActionError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ refundActionError }}
                    </v-alert>

                    <v-card variant="outlined" rounded="lg" class="pa-4 mb-4" style="border-color: #E6E4DD; background-color: #FAF9F6;">
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B;">
                            {{ activeRefund.booking?.reference_code }}
                        </div>
                        <div class="font-weight-bold" style="color: #101D32;">
                            {{ activeRefund.booking?.customer?.name }} ({{ activeRefund.booking?.customer?.email }})
                        </div>
                        <div class="text-caption mt-1" style="color: #555555;">
                            Policy: <strong>{{ activeRefund.policy_tier }}</strong>
                        </div>
                        <div class="text-caption mt-1" style="color: #555555;">
                            Total Paid: <strong>PHP {{ formatMoney(activeRefund.amount_paid) }}</strong> &bull;
                            Policy Refundable: <strong>PHP {{ formatMoney(activeRefund.refundable_amount) }}</strong>
                        </div>
                        <div v-if="activeRefund.customer_reason" class="text-caption mt-1" style="color: #777777;">
                            Customer Reason: "{{ activeRefund.customer_reason }}"
                        </div>
                    </v-card>

                    <v-row dense class="mb-2">
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model.number="approveRefundForm.approved_amount"
                                label="Approved Refund Amount (PHP) *"
                                type="number"
                                step="0.01"
                                min="0.01"
                                :max="Number(activeRefund.amount_paid)"
                                density="comfortable"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-select
                                v-model="approveRefundForm.payment_method"
                                :items="methodOptions"
                                label="Refund Method *"
                                density="comfortable"
                            />
                        </v-col>
                    </v-row>

                    <v-textarea
                        v-model="approveRefundForm.admin_notes"
                        label="Admin Notes (Optional — included in customer email)"
                        rows="2"
                        auto-grow
                        density="comfortable"
                        class="mb-3"
                    />

                    <v-alert type="success" variant="tonal" density="compact" icon="mdi-email-check-outline">
                        Approving records the refund transaction in the ledger and emails the refund confirmation to the customer.
                    </v-alert>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="processingRefund" @click="approveRefundDialog = false">
                        Cancel
                    </v-btn>
                    <v-btn
                        color="success"
                        variant="flat"
                        class="font-weight-bold px-5"
                        prepend-icon="mdi-check-decagram"
                        :loading="processingRefund"
                        @click="submitApproveRefund"
                    >
                        Approve &amp; Notify Customer
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Reject Refund Dialog -->
        <v-dialog v-model="rejectRefundDialog" max-width="480" persistent>
            <v-card v-if="activeRefund" class="luxury-card" style="border-top: 4px solid #B83B3B !important;">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Reject Refund Request
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="refundActionError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ refundActionError }}
                    </v-alert>

                    <p class="text-body-2 mb-3">
                        Reject refund request for <strong>{{ activeRefund.booking?.reference_code }}</strong>
                        ({{ activeRefund.booking?.customer?.name }})?
                    </p>

                    <v-textarea
                        v-model="rejectReason"
                        label="Reason for Rejection *"
                        placeholder="Explain why this refund request was declined..."
                        rows="3"
                        auto-grow
                        density="comfortable"
                    />
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="processingRefund" @click="rejectRefundDialog = false">
                        Cancel
                    </v-btn>
                    <v-btn
                        color="error"
                        variant="flat"
                        class="font-weight-bold px-5"
                        :loading="processingRefund"
                        @click="submitRejectRefund"
                    >
                        Confirm Rejection
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Booking Full Transaction History Dialog -->
        <v-dialog v-model="historyDialog" max-width="680">
            <v-card v-if="historyBooking" class="luxury-card" style="border-top: 4px solid #101D32 !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Booking Transaction History
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            {{ historyBooking.reference_code }}
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" @click="historyDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <div class="text-body-2 mb-4" style="color: #555555;">
                        <strong>{{ historyBooking.customer?.name }}</strong> &bull;
                        {{ historyBooking.vehicle?.brand }} {{ historyBooking.vehicle?.model }} &bull;
                        Status: <strong class="text-capitalize">{{ historyBooking.status }}</strong>
                    </div>

                    <v-row dense class="mb-4">
                        <v-col cols="4">
                            <v-card variant="outlined" rounded="lg" class="pa-3" style="border-color: #E6E4DD;">
                                <div class="text-caption" style="color: #777777;">Total Cost</div>
                                <div class="font-weight-bold">PHP {{ formatMoney(historyBooking.total_amount) }}</div>
                            </v-card>
                        </v-col>
                        <v-col cols="4">
                            <v-card variant="outlined" rounded="lg" class="pa-3" style="border-color: #E6E4DD;">
                                <div class="text-caption" style="color: #777777;">Gross Paid</div>
                                <div class="font-weight-bold text-success">PHP {{ formatMoney(historyStats.grossPaid) }}</div>
                            </v-card>
                        </v-col>
                        <v-col cols="4">
                            <v-card variant="outlined" rounded="lg" class="pa-3" style="border-color: #E6E4DD;">
                                <div class="text-caption" style="color: #777777;">Refunded / Balance</div>
                                <div class="font-weight-bold" :style="{ color: historyStats.refunded > 0 ? '#B83B3B' : '#101D32' }">
                                    <template v-if="historyStats.refunded > 0">
                                        -PHP {{ formatMoney(historyStats.refunded) }}
                                    </template>
                                    <template v-else>
                                        PHP {{ formatMoney(historyStats.balance) }}
                                    </template>
                                </div>
                            </v-card>
                        </v-col>
                    </v-row>

                    <v-table density="comfortable" hover>
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="tx in historyBooking.payments || []" :key="tx.id">
                                <td class="font-weight-bold">{{ tx.receipt_number }}</td>
                                <td class="text-capitalize">{{ tx.type }}</td>
                                <td class="text-uppercase">{{ tx.method }}</td>
                                <td>{{ formatDateTime(tx.paid_at) }}</td>
                                <td class="text-right font-weight-bold" :style="{ color: Number(tx.amount) < 0 ? '#B83B3B' : '#101D32' }">
                                    PHP {{ formatMoney(tx.amount) }}
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card-text>
            </v-card>
        </v-dialog>

        <!-- Printable Official Payment Receipt Dialog -->
        <v-dialog v-model="receiptDialog" max-width="540">
            <v-card v-if="viewingPayment" class="luxury-card pa-6" style="border-top: 4px solid #101D32 !important;">
                <div class="d-flex justify-space-between align-start mb-4">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.14em;">
                            Official Payment Receipt
                        </div>
                        <h2 class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            {{ viewingPayment.receipt_number }}
                        </h2>
                        <div class="text-caption" style="color: #777777;">
                            Paid on {{ formatDateTime(viewingPayment.paid_at) }}
                        </div>
                    </div>
                    <v-chip size="small" :color="viewingPayment.type === 'refund' ? 'error' : 'success'" variant="tonal" class="font-weight-bold">
                        {{ viewingPayment.type === 'refund' ? 'REFUNDED' : 'PAID' }}
                    </v-chip>
                </div>

                <v-divider class="mb-4" style="border-color: #EFECE6;" />

                <div class="d-flex flex-column ga-2 text-body-2 mb-5">
                    <div class="d-flex justify-space-between">
                        <span style="color: #777777;">Booking Reference</span>
                        <span class="font-weight-bold" style="color: #101D32;">{{ viewingPayment.booking?.reference_code }}</span>
                    </div>
                    <div class="d-flex justify-space-between">
                        <span style="color: #777777;">Customer</span>
                        <span class="font-weight-medium">{{ viewingPayment.booking?.customer?.name }}</span>
                    </div>
                    <div class="d-flex justify-space-between">
                        <span style="color: #777777;">Vehicle</span>
                        <span>{{ viewingPayment.booking?.vehicle?.brand }} {{ viewingPayment.booking?.vehicle?.model }}</span>
                    </div>
                    <div class="d-flex justify-space-between">
                        <span style="color: #777777;">Payment Type</span>
                        <span class="text-capitalize font-weight-medium">{{ viewingPayment.type }}</span>
                    </div>
                    <div class="d-flex justify-space-between">
                        <span style="color: #777777;">Payment Method</span>
                        <span class="text-uppercase font-weight-medium">{{ viewingPayment.method }}</span>
                    </div>
                </div>

                <v-card color="primary" rounded="lg" class="pa-4 text-white d-flex justify-space-between align-baseline mb-5" style="border-bottom: 3px solid #C6A15B;">
                    <span class="text-subtitle-2 font-weight-bold">
                        {{ viewingPayment.type === 'refund' ? 'Amount Refunded' : 'Amount Paid' }}
                    </span>
                    <span class="font-display text-h5 font-weight-bold" style="color: #C6A15B;">
                        PHP {{ formatMoney(Math.abs(Number(viewingPayment.amount))) }}
                    </span>
                </v-card>

                <div class="d-flex justify-end ga-2 d-print-none">
                    <v-btn color="secondary" variant="flat" class="font-weight-bold text-primary" prepend-icon="mdi-printer" @click="printReceipt">
                        Print
                    </v-btn>
                    <v-btn variant="text" color="primary" @click="receiptDialog = false">
                        Close
                    </v-btn>
                </div>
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

const activeTab = ref('ledger');
const payments = ref([]);
const bookings = ref([]);
const refunds = ref([]);
const refundSummary = ref({
    total: 0,
    pending: 0,
    approved: 0,
    rejected: 0,
    non_refundable: 0,
    total_refunded: 0,
});
const loading = ref(false);
const search = ref('');
const typeFilter = ref(null);
const methodFilter = ref(null);
const refundSearch = ref('');
const refundStatusFilter = ref(null);

const formDialog = ref(false);
const receiptDialog = ref(false);
const historyDialog = ref(false);
const approveRefundDialog = ref(false);
const rejectRefundDialog = ref(false);
const formRef = ref(null);
const saving = ref(false);
const processingRefund = ref(false);
const formError = ref('');
const refundActionError = ref('');
const viewingPayment = ref(null);
const historyBooking = ref(null);
const activeRefund = ref(null);
const rejectReason = ref('');

const approveRefundForm = reactive({
    approved_amount: 0,
    payment_method: 'gcash',
    admin_notes: '',
});

const typeOptions = [
    { title: 'Deposit', value: 'deposit' },
    { title: 'Rental', value: 'rental' },
    { title: 'Penalty', value: 'penalty' },
    { title: 'Refund', value: 'refund' },
];

const recordTypeOptions = [
    { title: 'Deposit', value: 'deposit' },
    { title: 'Rental', value: 'rental' },
    { title: 'Penalty', value: 'penalty' },
];

const methodOptions = [
    { title: 'Cash', value: 'cash' },
    { title: 'GCash', value: 'gcash' },
    { title: 'Card', value: 'card' },
];

const refundStatusOptions = [
    { title: 'Pending Review', value: 'pending' },
    { title: 'Approved', value: 'approved' },
    { title: 'Rejected', value: 'rejected' },
    { title: 'Non-Refundable', value: 'non_refundable' },
];

const form = reactive({
    booking_id: null,
    amount: '',
    type: 'rental',
    method: 'cash',
    paid_at: '',
});

const snackbar = reactive({
    show: false,
    text: '',
    color: 'success',
});

const headers = [
    { title: 'Receipt #', key: 'receipt_number' },
    { title: 'Booking & Customer', key: 'booking', sortable: false },
    { title: 'Vehicle', key: 'vehicle', sortable: false },
    { title: 'Type', key: 'type' },
    { title: 'Method', key: 'method' },
    { title: 'Amount', key: 'amount' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const refundHeaders = [
    { title: 'Booking & Customer', key: 'booking', sortable: false },
    { title: 'Policy & Refundable Amount', key: 'amounts', sortable: false },
    { title: 'Method / Ref', key: 'method', sortable: false },
    { title: 'Status', key: 'status' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const payableBookings = computed(() =>
    bookings.value.filter((b) => b.status !== 'cancelled')
);

const selectedBooking = computed(() =>
    bookings.value.find((b) => b.id === form.booking_id) || null
);

const selectedBookingSummary = computed(() => {
    const b = selectedBooking.value;
    if (!b) return null;
    const rentalTotal = Number(b.total_amount || 0);
    const penalty = Number(b.rental?.penalty_amount || 0);
    const paid = (b.payments || []).reduce((sum, p) => sum + Number(p.amount || 0), 0);
    const balance = Math.max(0, rentalTotal + penalty - paid);
    return { rentalTotal, penalty, paid, balance };
});

const historyStats = computed(() => {
    const b = historyBooking.value;
    if (!b) return { grossPaid: 0, refunded: 0, balance: 0 };
    const grossPaid = (b.payments || [])
        .filter((p) => p.type !== 'refund')
        .reduce((sum, p) => sum + Number(p.amount || 0), 0);
    const refunded = (b.payments || [])
        .filter((p) => p.type === 'refund')
        .reduce((sum, p) => sum + Math.abs(Number(p.amount || 0)), 0);
    const balance = Math.max(0, Number(b.total_amount || 0) - grossPaid);
    return { grossPaid, refunded, balance };
});

const summaryCards = computed(() => {
    const sumBy = (method) => {
        const list = method ? payments.value.filter((p) => p.method === method) : payments.value;
        return {
            amount: list.reduce((sum, p) => sum + Number(p.amount || 0), 0),
            count: list.length,
        };
    };
    const total = sumBy(null);
    const cash = sumBy('cash');
    const gcash = sumBy('gcash');
    const card = sumBy('card');

    return [
        { label: 'Net Collected', ...total, icon: 'mdi-cash-multiple', iconBg: '#101D32', iconColor: '#C6A15B' },
        { label: 'Cash', ...cash, icon: 'mdi-cash', iconBg: 'rgba(46, 125, 91, 0.12)', iconColor: '#2E7D5B' },
        { label: 'GCash', ...gcash, icon: 'mdi-cellphone', iconBg: 'rgba(29, 78, 137, 0.12)', iconColor: '#1D4E89' },
        { label: 'Card', ...card, icon: 'mdi-credit-card-outline', iconBg: 'rgba(198, 161, 91, 0.18)', iconColor: '#C6A15B' },
    ];
});

const filteredPayments = computed(() => {
    return payments.value.filter((item) => {
        if (typeFilter.value && item.type !== typeFilter.value) return false;
        if (methodFilter.value && item.method !== methodFilter.value) return false;
        if (search.value?.trim()) {
            const q = search.value.trim().toLowerCase();
            const receipt = item.receipt_number?.toLowerCase() || '';
            const refCode = item.booking?.reference_code?.toLowerCase() || '';
            const cust = item.booking?.customer?.name?.toLowerCase() || '';
            return receipt.includes(q) || refCode.includes(q) || cust.includes(q);
        }
        return true;
    });
});

const filteredRefunds = computed(() => {
    return refunds.value.filter((item) => {
        if (refundStatusFilter.value && item.status !== refundStatusFilter.value) return false;
        if (refundSearch.value?.trim()) {
            const q = refundSearch.value.trim().toLowerCase();
            const text = `${item.booking?.reference_code || ''} ${item.booking?.customer?.name || ''} ${item.booking?.customer?.email || ''} ${item.policy_tier || ''}`.toLowerCase();
            return text.includes(q);
        }
        return true;
    });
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
    return `${b.reference_code} — ${b.customer?.name} (${b.vehicle?.brand} ${b.vehicle?.model})`;
}

function typeColor(type) {
    if (type === 'deposit') return 'info';
    if (type === 'rental') return 'success';
    if (type === 'penalty') return 'warning';
    if (type === 'refund') return 'error';
    return 'grey';
}

function refundStatusColor(status) {
    if (status === 'pending') return 'warning';
    if (status === 'approved') return 'success';
    if (status === 'rejected') return 'error';
    return 'default';
}

function refundStatusLabel(status) {
    if (status === 'pending') return 'Pending Review';
    if (status === 'approved') return 'Approved';
    if (status === 'rejected') return 'Rejected';
    return 'Non-Refundable';
}

function methodIcon(method) {
    if (method === 'gcash') return 'mdi-cellphone';
    if (method === 'card') return 'mdi-credit-card-outline';
    return 'mdi-cash';
}

function notify(text, color = 'success') {
    snackbar.text = text;
    snackbar.color = color;
    snackbar.show = true;
}

function quickFill(type, amount) {
    form.type = type;
    form.amount = Number(amount || 0).toFixed(2);
}

function onBookingSelected() {
    if (selectedBookingSummary.value && selectedBookingSummary.value.balance > 0) {
        form.type = 'rental';
        form.amount = selectedBookingSummary.value.balance.toFixed(2);
    }
}

async function fetchData() {
    loading.value = true;
    try {
        const requests = [
            api.get('/admin/payments'),
            api.get('/admin/bookings'),
        ];
        if (authStore.isAdmin) {
            requests.push(api.get('/admin/refunds'));
        }
        const [paymentsRes, bookingsRes, refundsRes] = await Promise.all(requests);
        payments.value = paymentsRes.data;
        bookings.value = bookingsRes.data;
        if (refundsRes) {
            refunds.value = refundsRes.data.refunds || [];
            refundSummary.value = refundsRes.data.summary || refundSummary.value;
        }
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to load payment records.', 'error');
    } finally {
        loading.value = false;
    }
}

function openCreateDialog() {
    formError.value = '';
    const first = payableBookings.value[0] || null;
    form.booking_id = first?.id ?? null;
    form.type = 'rental';
    form.method = 'cash';
    form.paid_at = toLocalInput();
    form.amount = '';
    formDialog.value = true;
    onBookingSelected();
}

function openBookingHistory(bookingId) {
    const match = bookings.value.find((b) => b.id === bookingId);
    if (!match) return;
    historyBooking.value = match;
    historyDialog.value = true;
}

function openApproveRefund(item) {
    activeRefund.value = item;
    refundActionError.value = '';
    approveRefundForm.approved_amount = Number(item.refundable_amount || 0);
    approveRefundForm.payment_method = item.payment_method || 'gcash';
    approveRefundForm.admin_notes = '';
    approveRefundDialog.value = true;
}

function openRejectRefund(item) {
    activeRefund.value = item;
    refundActionError.value = '';
    rejectReason.value = '';
    rejectRefundDialog.value = true;
}

async function submitApproveRefund() {
    if (!activeRefund.value) return;
    refundActionError.value = '';
    processingRefund.value = true;
    try {
        await api.post(`/admin/refunds/${activeRefund.value.id}/approve`, {
            approved_amount: approveRefundForm.approved_amount,
            payment_method: approveRefundForm.payment_method,
            admin_notes: approveRefundForm.admin_notes.trim() || null,
        });
        approveRefundDialog.value = false;
        notify('Refund approved, recorded in ledger, and customer notified via email!');
        await fetchData();
    } catch (error) {
        refundActionError.value = error.response?.data?.message || 'Unable to approve refund.';
    } finally {
        processingRefund.value = false;
    }
}

async function submitRejectRefund() {
    if (!activeRefund.value || !rejectReason.value.trim()) {
        refundActionError.value = 'Please provide a reason for rejecting this refund request.';
        return;
    }
    refundActionError.value = '';
    processingRefund.value = true;
    try {
        await api.post(`/admin/refunds/${activeRefund.value.id}/reject`, {
            admin_notes: rejectReason.value.trim(),
        });
        rejectRefundDialog.value = false;
        notify('Refund request rejected and customer notified via email.', 'warning');
        await fetchData();
    } catch (error) {
        refundActionError.value = error.response?.data?.message || 'Unable to reject refund.';
    } finally {
        processingRefund.value = false;
    }
}

function openReceipt(payment) {
    viewingPayment.value = payment;
    receiptDialog.value = true;
}

function printReceipt() {
    window.print();
}

async function submitPayment() {
    formError.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    saving.value = true;
    try {
        const { data } = await api.post('/admin/payments', {
            booking_id: form.booking_id,
            amount: form.amount,
            type: form.type,
            method: form.method,
            paid_at: form.paid_at.replace('T', ' '),
        });
        formDialog.value = false;
        notify(`Payment recorded (${data.receipt_number}).`);
        await fetchData();
    } catch (error) {
        const errors = error.response?.data?.errors;
        formError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to record payment.');
    } finally {
        saving.value = false;
    }
}

onMounted(fetchData);
</script>
