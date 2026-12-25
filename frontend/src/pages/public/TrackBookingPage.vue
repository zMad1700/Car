<template>
    <v-container class="py-12">
        <div class="text-center mb-10">
            <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                Reservation Lookup
            </div>
            <h1 class="font-display text-h3 font-weight-bold mb-2" style="color: #101D32;">
                Track Your Booking
            </h1>
            <div class="gold-divider mx-auto mb-3" />
            <p class="text-body-1" style="color: #777777;">
                Enter your booking reference code and the email address used when reserving.
            </p>
        </div>

        <v-card max-width="640" class="luxury-card mx-auto pa-6 pa-sm-8 mb-8" style="border-top: 4px solid #C6A15B !important;">
            <v-alert
                v-if="errorMessage"
                type="error"
                variant="tonal"
                density="comfortable"
                class="mb-5"
                closable
                @click:close="errorMessage = ''"
            >
                {{ errorMessage }}
            </v-alert>

            <v-form ref="formRef" @submit.prevent="trackBooking">
                <v-row dense>
                    <v-col cols="12" sm="6">
                        <v-text-field
                            v-model="form.reference_code"
                            label="Reference Code *"
                            placeholder="BK-20261125-XXXX"
                            prepend-inner-icon="mdi-ticket-confirmation-outline"
                            density="comfortable"
                            :rules="[(v) => !!v?.trim() || 'Reference code is required.']"
                        />
                    </v-col>
                    <v-col cols="12" sm="6">
                        <v-text-field
                            v-model="form.email"
                            label="Email Address *"
                            type="email"
                            placeholder="you@gmail.com"
                            prepend-inner-icon="mdi-email-outline"
                            density="comfortable"
                            :rules="emailRules"
                        />
                    </v-col>
                </v-row>

                <v-btn
                    type="submit"
                    color="primary"
                    size="large"
                    block
                    variant="flat"
                    :loading="searching"
                    prepend-icon="mdi-magnify"
                    class="mt-3 font-weight-semibold"
                >
                    Check Booking Status
                </v-btn>
            </v-form>
        </v-card>

        <!-- Booking Result Card -->
        <v-card v-if="booking" max-width="820" class="luxury-card mx-auto pa-6 pa-sm-8">
            <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-5">
                <div>
                    <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                        Booking Found
                    </div>
                    <h2 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                        {{ booking.reference_code }}
                    </h2>
                    <div class="text-caption" style="color: #777777;">
                        Submitted on {{ formatDateTime(booking.created_at) }}
                    </div>
                </div>
                <BookingStatusChip :status="booking.status" />
            </div>

            <v-alert
                v-if="actionNotice"
                type="success"
                variant="tonal"
                border="start"
                class="mb-5"
                closable
                @click:close="actionNotice = ''"
            >
                {{ actionNotice }}
            </v-alert>

            <v-alert
                v-if="booking.status === 'cancelled' && (booking.cancellation_reason || refundPayment || latestRefundRequest)"
                :type="latestRefundRequest?.status === 'approved' ? 'success' : (latestRefundRequest?.status === 'pending' ? 'warning' : 'error')"
                variant="tonal"
                border="start"
                class="mb-5"
            >
                <div v-if="booking.cancellation_reason" class="mb-2">
                    <strong>Reason for Cancellation:</strong> {{ booking.cancellation_reason }}
                </div>
                <template v-if="latestRefundRequest">
                    <div>
                        <strong>Refund Status:</strong>
                        <span class="text-uppercase font-weight-bold ml-1">
                            {{ latestRefundRequest.status.replace('_', ' ') }}
                        </span>
                        &bull; {{ latestRefundRequest.policy_tier }}
                    </div>
                    <div class="mt-1">
                        <strong>Deposit Paid:</strong> PHP {{ formatMoney(latestRefundRequest.amount_paid) }} &bull;
                        <strong>Refundable Amount:</strong> PHP {{ formatMoney(latestRefundRequest.refundable_amount) }}
                        <span v-if="latestRefundRequest.payment?.receipt_number">
                            &bull; Ref: <code>{{ latestRefundRequest.payment.receipt_number }}</code>
                        </span>
                    </div>
                    <div v-if="latestRefundRequest.status === 'pending'" class="mt-1 text-caption">
                        Your refund request is awaiting Administrator review. You will receive a Gmail notification once processed.
                    </div>
                    <div v-if="latestRefundRequest.admin_notes" class="mt-1 text-caption">
                        <strong>Admin Notes:</strong> {{ latestRefundRequest.admin_notes }}
                    </div>
                </template>
                <div v-else-if="refundPayment" class="mt-1">
                    <strong>Refund Issued:</strong>
                    PHP {{ formatMoney(Math.abs(Number(refundPayment.amount))) }} via {{ refundPayment.method.toUpperCase() }}
                    ({{ refundPayment.receipt_number }})
                </div>
            </v-alert>

            <v-row class="mb-4">
                <v-col cols="12" sm="6">
                    <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B;">
                            Customer
                        </div>
                        <div class="text-body-2 mb-1"><strong>Name:</strong> {{ booking.customer?.name }}</div>
                        <div class="text-body-2 mb-1"><strong>Email:</strong> {{ booking.customer?.email }}</div>
                        <div class="text-body-2"><strong>Contact:</strong> {{ booking.customer?.contact_number }}</div>
                    </v-card>
                </v-col>

                <v-col cols="12" sm="6">
                    <v-card variant="outlined" rounded="lg" class="pa-4 h-100" style="border-color: #E6E4DD;">
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B;">
                            Vehicle
                        </div>
                        <div class="text-body-2 mb-1">
                            <strong>Model:</strong> {{ booking.vehicle?.brand }} {{ booking.vehicle?.model }} ({{ booking.vehicle?.year }})
                        </div>
                        <div class="text-body-2 mb-1">
                            <strong>Category:</strong> {{ booking.vehicle?.category?.name || '—' }}
                        </div>
                        <div class="text-body-2 text-capitalize">
                            <strong>Plate:</strong> {{ booking.vehicle?.plate_number }} &bull; {{ booking.vehicle?.transmission }}
                        </div>
                    </v-card>
                </v-col>
            </v-row>

            <v-card color="primary" rounded="lg" class="pa-5 text-white mb-5" style="border-bottom: 3px solid #C6A15B;">
                <v-row>
                    <v-col cols="12" sm="4">
                        <div class="text-caption text-uppercase font-weight-bold" style="color: #C6A15B;">Pickup</div>
                        <div class="text-body-2 font-weight-medium mt-1">{{ formatDateTime(booking.pickup_date) }}</div>
                    </v-col>
                    <v-col cols="12" sm="4">
                        <div class="text-caption text-uppercase font-weight-bold" style="color: #C6A15B;">Return</div>
                        <div class="text-body-2 font-weight-medium mt-1">{{ formatDateTime(booking.return_date) }}</div>
                    </v-col>
                    <v-col cols="12" sm="4">
                        <div class="text-caption text-uppercase font-weight-bold" style="color: #C6A15B;">Total Rental Cost</div>
                        <div class="font-display text-h5 font-weight-bold mt-1" style="color: #C6A15B;">
                            PHP {{ formatMoney(booking.total_amount) }}
                        </div>
                        <div class="text-caption" style="color: rgba(255,255,255,0.75);">
                            {{ booking.total_days }} day(s) &times; PHP {{ formatMoney(booking.daily_rate) }}
                        </div>
                        <div class="text-caption mt-1" style="color: #A7F3D0;">
                            Paid: PHP {{ formatMoney(totalPaid) }} &bull;
                            Balance: PHP {{ formatMoney(remainingBalance) }}
                        </div>
                    </v-col>
                </v-row>
            </v-card>

            <!-- Payment Transparency & Transaction History -->
            <v-card variant="outlined" rounded="lg" class="pa-4 mb-5" style="border-color: #E6E4DD;">
                <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
                    <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.1em;">
                        Payment Summary &amp; Transaction History
                    </div>
                    <v-chip
                        v-if="booking.status !== 'cancelled'"
                        size="x-small"
                        :color="remainingBalance <= 0 ? 'success' : 'warning'"
                        variant="tonal"
                        class="font-weight-bold"
                    >
                        {{ remainingBalance <= 0 ? 'Fully Paid — Ready for Release' : `PHP ${formatMoney(remainingBalance)} Due Before Release` }}
                    </v-chip>
                </div>

                <v-table v-if="booking.payments?.length" density="compact">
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
                        <tr v-for="tx in booking.payments" :key="tx.id">
                            <td class="font-weight-medium">{{ tx.receipt_number }}</td>
                            <td class="text-capitalize">{{ tx.type }}</td>
                            <td class="text-uppercase">{{ tx.method }}</td>
                            <td>{{ formatDateTime(tx.paid_at) }}</td>
                            <td class="text-right font-weight-bold" :style="{ color: Number(tx.amount) < 0 ? '#B83B3B' : '#101D32' }">
                                PHP {{ formatMoney(tx.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </v-table>
            </v-card>

            <div class="d-flex flex-wrap justify-space-between align-center ga-3">
                <div class="text-body-2" style="color: #777777;">
                    <span v-if="booking.rental">
                        <strong>Rental Status:</strong>
                        <span class="text-capitalize">
                            {{ booking.rental.status === 'pending_return' ? 'Pending Return Approval' : booking.rental.status }}
                        </span>
                    </span>
                </div>
                <div class="d-flex flex-wrap align-center ga-2">
                    <v-btn
                        v-if="canExtend"
                        color="primary"
                        variant="outlined"
                        prepend-icon="mdi-calendar-plus"
                        @click="openExtendDialog"
                    >
                        Extend Dates
                    </v-btn>
                    <v-btn
                        v-if="canCancel"
                        color="error"
                        variant="tonal"
                        prepend-icon="mdi-cancel"
                        @click="openCancelDialog"
                    >
                        Cancel Booking
                    </v-btn>
                    <v-btn
                        :to="{
                            name: 'receipt',
                            params: { referenceCode: booking.reference_code },
                            query: booking.receipt_token ? { token: booking.receipt_token } : undefined,
                        }"
                        color="secondary"
                        variant="flat"
                        class="font-weight-bold text-primary"
                        prepend-icon="mdi-printer"
                    >
                        View / Print Receipt
                    </v-btn>
                </div>
            </div>
        </v-card>

        <!-- Extend Return Date Dialog -->
        <v-dialog v-model="extendDialog" max-width="500" persistent>
            <v-card class="luxury-card" style="border-top: 4px solid #C6A15B !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #C6A15B; letter-spacing: 0.12em;">
                            Modify Schedule
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Extend Return Date
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" :disabled="extendSubmitting" @click="extendDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="extendError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ extendError }}
                    </v-alert>

                    <div class="text-body-2 mb-3" style="color: #777777;">
                        Current Return: <strong style="color: #101D32;">{{ formatDateTime(booking?.return_date) }}</strong>
                    </div>

                    <v-form ref="extendFormRef" @submit.prevent="submitExtend">
                        <v-text-field
                            v-model="extendForm.new_return_date"
                            label="New Return Date & Time *"
                            type="datetime-local"
                            :min="minExtendInput"
                            prepend-inner-icon="mdi-calendar-clock"
                            density="comfortable"
                            :rules="extendDateRules"
                            class="mb-4"
                        />
                    </v-form>

                    <v-card color="primary" rounded="lg" class="pa-4 text-white" style="border-bottom: 3px solid #C6A15B;">
                        <div class="d-flex justify-space-between text-caption mb-1" style="color: rgba(255,255,255,0.8);">
                            <span>Updated Duration</span>
                            <strong>{{ previewExtendDays }} day(s) (+{{ Math.max(0, previewExtendDays - Number(booking?.total_days || 0)) }} extra)</strong>
                        </div>
                        <div class="d-flex justify-space-between text-caption mb-1" style="color: rgba(255,255,255,0.8);">
                            <span>Updated Total Amount</span>
                            <strong style="color: #C6A15B;">PHP {{ formatMoney(previewExtendTotal) }}</strong>
                        </div>
                        <div class="d-flex justify-space-between text-caption" style="color: #A7F3D0;">
                            <span>Updated Balance Due</span>
                            <strong>PHP {{ formatMoney(Math.max(0, previewExtendTotal - totalPaid)) }}</strong>
                        </div>
                    </v-card>
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="extendSubmitting" @click="extendDialog = false">
                        Close
                    </v-btn>
                    <v-btn
                        color="primary"
                        variant="flat"
                        :loading="extendSubmitting"
                        prepend-icon="mdi-check"
                        @click="submitExtend"
                    >
                        Confirm Extension
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Customer Cancel Booking Dialog -->
        <v-dialog v-model="cancelDialog" max-width="480" persistent>
            <v-card class="luxury-card" style="border-top: 4px solid #B83B3B !important;">
                <v-card-title class="pa-5 d-flex align-center justify-space-between">
                    <div>
                        <div class="text-caption font-weight-bold text-uppercase" style="color: #B83B3B; letter-spacing: 0.12em;">
                            Reservation Cancellation
                        </div>
                        <div class="font-display text-h5 font-weight-bold" style="color: #101D32;">
                            Cancel Booking?
                        </div>
                    </div>
                    <v-btn icon="mdi-close" variant="text" size="small" :disabled="cancelSubmitting" @click="cancelDialog = false" />
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-card-text class="pa-5">
                    <v-alert v-if="cancelError" type="error" variant="tonal" density="compact" class="mb-4">
                        {{ cancelError }}
                    </v-alert>

                    <p class="text-body-2 mb-3" style="color: #101D32;">
                        Are you sure you want to cancel booking <strong>{{ booking?.reference_code }}</strong> for
                        <strong>{{ booking?.vehicle?.brand }} {{ booking?.vehicle?.model }}</strong>?
                    </p>

                    <v-card
                        v-if="totalPaid > 0 && booking?.refund_policy_preview"
                        variant="outlined"
                        rounded="lg"
                        class="pa-4 mb-4"
                        style="border-color: #C6A15B; background-color: #FAF9F6;"
                    >
                        <div class="text-caption font-weight-bold text-uppercase mb-2" style="color: #C6A15B; letter-spacing: 0.08em;">
                            Cancellation &amp; Refund Policy Estimate
                        </div>
                        <div class="d-flex justify-space-between text-body-2 mb-1">
                            <span style="color: #777777;">Deposit / Amount Paid</span>
                            <strong>PHP {{ formatMoney(booking.refund_policy_preview.amount_paid) }}</strong>
                        </div>
                        <div class="d-flex justify-space-between text-body-2 mb-1">
                            <span style="color: #777777;">Applicable Policy</span>
                            <strong class="text-right">{{ booking.refund_policy_preview.refund_percentage }}%</strong>
                        </div>
                        <div class="d-flex justify-space-between text-body-2 mb-2">
                            <span style="color: #777777;">Estimated Refundable Amount</span>
                            <strong :style="{ color: booking.refund_policy_preview.is_refundable ? '#2E7D5B' : '#B83B3B' }">
                                PHP {{ formatMoney(booking.refund_policy_preview.refundable_amount) }}
                            </strong>
                        </div>
                        <div class="text-caption" style="color: #555555;">
                            {{ booking.refund_policy_preview.policy_tier }}.
                            <template v-if="booking.refund_policy_preview.is_refundable">
                                A refund request will be submitted for Administrator review and approval.
                            </template>
                        </div>
                    </v-card>

                    <v-textarea
                        v-model="cancelReason"
                        label="Reason for Cancellation (Optional)"
                        placeholder="e.g. Change of travel plans or wrong dates..."
                        rows="3"
                        auto-grow
                        density="comfortable"
                        hide-details
                    />
                </v-card-text>

                <v-divider style="border-color: #EFECE6;" />
                <v-card-actions class="pa-4">
                    <v-spacer />
                    <v-btn variant="text" color="primary" :disabled="cancelSubmitting" @click="cancelDialog = false">
                        Keep Booking
                    </v-btn>
                    <v-btn
                        color="error"
                        variant="flat"
                        :loading="cancelSubmitting"
                        prepend-icon="mdi-cancel"
                        @click="submitCancel"
                    >
                        Yes, Cancel Booking
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-container>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import BookingStatusChip from '@/components/BookingStatusChip.vue';

const formRef = ref(null);
const searching = ref(false);
const errorMessage = ref('');
const actionNotice = ref('');
const booking = ref(null);

const extendDialog = ref(false);
const extendFormRef = ref(null);
const extendSubmitting = ref(false);
const extendError = ref('');
const extendForm = reactive({
    new_return_date: '',
});

const cancelDialog = ref(false);
const cancelSubmitting = ref(false);
const cancelError = ref('');
const cancelReason = ref('');

const canExtend = computed(() => {
    if (!booking.value) return false;
    const validStatus = ['pending', 'confirmed'].includes(booking.value.status);
    const notReturned = booking.value.rental?.status !== 'returned';
    return validStatus && notReturned;
});

const canCancel = computed(() => {
    if (!booking.value) return false;
    const validStatus = ['pending', 'confirmed'].includes(booking.value.status);
    const noActiveRental = !booking.value.rental || booking.value.rental.status === 'returned';
    return validStatus && noActiveRental;
});

function toDateTimeLocal(dateInput) {
    if (!dateInput) return '';
    const d = new Date(dateInput);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const minExtendInput = computed(() => toDateTimeLocal(booking.value?.return_date));

const previewExtendDays = computed(() => {
    if (!booking.value?.pickup_date || !extendForm.new_return_date) {
        return Number(booking.value?.total_days || 1);
    }
    const start = new Date(booking.value.pickup_date);
    const end = new Date(extendForm.new_return_date);
    const diffMs = end - start;
    if (Number.isNaN(diffMs) || diffMs <= 0) return Number(booking.value.total_days || 1);
    return Math.max(1, Math.ceil(diffMs / (1000 * 60 * 60 * 24)));
});

const previewExtendTotal = computed(() =>
    previewExtendDays.value * Number(booking.value?.daily_rate || 0)
);

const extendDateRules = [
    (v) => !!v || 'New return date and time is required.',
    (v) => !booking.value?.return_date || new Date(v) > new Date(booking.value.return_date) || 'New return date must be later than current return date.',
];

const totalPaid = computed(() =>
    (booking.value?.payments || [])
        .filter((p) => p.type !== 'refund')
        .reduce((sum, p) => sum + Number(p.amount || 0), 0)
);

const refundPayment = computed(() =>
    (booking.value?.payments || []).find((p) => p.type === 'refund') || null
);

const latestRefundRequest = computed(() => booking.value?.latest_refund_request || null);

const remainingBalance = computed(() =>
    Math.max(0, Number(booking.value?.total_amount || 0) - totalPaid.value)
);

const form = reactive({
    reference_code: '',
    email: '',
});

const emailRules = [
    (v) => !!v?.trim() || 'Email is required.',
    (v) => /.+@.+\..+/.test(v) || 'Please enter a valid email address.',
];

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

async function trackBooking() {
    errorMessage.value = '';
    actionNotice.value = '';
    booking.value = null;

    const { valid } = await formRef.value.validate();
    if (!valid) return;

    searching.value = true;
    try {
        const { data } = await api.post('/bookings/track', {
            reference_code: form.reference_code.trim().toUpperCase(),
            email: form.email.trim(),
        });
        booking.value = data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message || 'No matching booking found for that reference code and email.';
    } finally {
        searching.value = false;
    }
}

function openExtendDialog() {
    extendError.value = '';
    const nextDay = new Date(booking.value.return_date);
    nextDay.setDate(nextDay.getDate() + 1);
    extendForm.new_return_date = toDateTimeLocal(nextDay);
    extendDialog.value = true;
}

async function submitExtend() {
    extendError.value = '';
    const { valid } = await extendFormRef.value.validate();
    if (!valid) return;

    extendSubmitting.value = true;
    try {
        const { data } = await api.post('/bookings/extend', {
            reference_code: booking.value.reference_code,
            email: form.email.trim(),
            new_return_date: extendForm.new_return_date.replace('T', ' '),
        });
        booking.value = data;
        extendDialog.value = false;
        actionNotice.value = `Booking extended until ${formatDateTime(data.return_date)}. Updated total is PHP ${formatMoney(data.total_amount)}.`;
    } catch (error) {
        const errors = error.response?.data?.errors;
        extendError.value = errors
            ? Object.values(errors).flat().join(' ')
            : (error.response?.data?.message || 'Unable to extend booking dates.');
    } finally {
        extendSubmitting.value = false;
    }
}

function openCancelDialog() {
    cancelError.value = '';
    cancelReason.value = '';
    cancelDialog.value = true;
}

async function submitCancel() {
    cancelError.value = '';
    cancelSubmitting.value = true;
    try {
        const { data } = await api.post('/bookings/cancel', {
            reference_code: booking.value.reference_code,
            email: form.email.trim(),
            cancellation_reason: cancelReason.value.trim() || null,
        });
        booking.value = data;
        cancelDialog.value = false;
        const req = data.latest_refund_request;
        if (req?.status === 'pending') {
            actionNotice.value = `Your booking has been cancelled. A refund request for PHP ${formatMoney(req.refundable_amount)} (${req.refund_percentage}%) has been submitted for Admin approval.`;
        } else if (req?.status === 'non_refundable') {
            actionNotice.value = 'Your booking has been cancelled. Per the cancellation policy (< 24 hours before pickup), the deposit is non-refundable.';
        } else {
            actionNotice.value = 'Your booking has been cancelled and a confirmation email has been sent.';
        }
    } catch (error) {
        cancelError.value = error.response?.data?.message || 'Unable to cancel this booking.';
    } finally {
        cancelSubmitting.value = false;
    }
}
</script>
