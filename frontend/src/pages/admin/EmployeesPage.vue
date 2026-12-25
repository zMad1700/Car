<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Access Control
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Staff Accounts
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Create and manage Administrator and Employee accounts. Newly created accounts must change their default password on first login.
                </p>
            </div>

            <div class="d-flex align-center ga-2">
                <v-btn
                    color="secondary"
                    variant="flat"
                    prepend-icon="mdi-account-plus-outline"
                    class="font-weight-bold text-primary px-5"
                    @click="openCreateDialog"
                >
                    Add Account
                </v-btn>
                <v-btn
                    variant="outlined"
                    color="primary"
                    prepend-icon="mdi-refresh"
                    :loading="loading"
                    @click="fetchAccounts"
                >
                    Refresh
                </v-btn>
            </div>
        </div>

        <v-card class="luxury-card overflow-hidden">
            <v-card-title class="pa-4">
                <v-row dense align="center">
                    <v-col cols="12" sm="6" md="5">
                        <v-text-field
                            v-model="search"
                            prepend-inner-icon="mdi-magnify"
                            label="Search name or email"
                            density="compact"
                            hide-details
                            clearable
                        />
                    </v-col>
                    <v-col cols="12" sm="6" md="3">
                        <v-select
                            v-model="roleFilter"
                            :items="roleFilterOptions"
                            label="Filter by Role"
                            density="compact"
                            hide-details
                            clearable
                        />
                    </v-col>
                </v-row>
            </v-card-title>

            <v-data-table
                :headers="headers"
                :items="filteredAccounts"
                :loading="loading"
                item-value="id"
                hover
            >
                <template #item.name="{ item }">
                    <div class="d-flex align-center ga-2 py-2">
                        <span class="font-weight-medium" style="color: #101D32;">{{ item.name }}</span>
                        <v-chip
                            v-if="item.id === authStore.user?.id"
                            size="x-small"
                            color="primary"
                            variant="outlined"
                            class="font-weight-bold"
                        >
                            You
                        </v-chip>
                    </div>
                </template>

                <template #item.role="{ item }">
                    <v-chip
                        size="small"
                        :color="item.role === 'admin' ? 'primary' : 'secondary'"
                        variant="tonal"
                        :prepend-icon="item.role === 'admin' ? 'mdi-shield-crown-outline' : 'mdi-badge-account-outline'"
                        class="text-capitalize font-weight-bold"
                    >
                        {{ item.role }}
                    </v-chip>
                </template>

                <template #item.security="{ item }">
                    <v-chip
                        v-if="item.must_change_password"
                        size="small"
                        color="warning"
                        variant="tonal"
                        prepend-icon="mdi-key-alert-outline"
                        class="font-weight-medium"
                    >
                        Password Change Required
                    </v-chip>
                    <v-chip
                        v-else
                        size="small"
                        color="success"
                        variant="tonal"
                        prepend-icon="mdi-check-circle-outline"
                        class="font-weight-medium"
                    >
                        Active
                    </v-chip>
                </template>

                <template #item.created_at="{ item }">
                    {{ formatDate(item.created_at) }}
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <v-btn
                            icon="mdi-pencil-outline"
                            size="small"
                            variant="text"
                            color="primary"
                            title="Edit Account"
                            @click="openEditDialog(item)"
                        />
                        <v-btn
                            icon="mdi-delete-outline"
                            size="small"
                            variant="text"
                            color="error"
                            title="Delete Account"
                            :disabled="item.id === authStore.user?.id"
                            @click="openDeleteDialog(item)"
                        />
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <!-- Create / Edit Account Dialog -->
        <v-dialog v-model="formDialog" max-width="540" persistent>
            <v-card class="luxury-card" style="border-top: 4px solid #C6A15B !important;">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    {{ editingId ? 'Edit Staff Account' : 'Create Staff Account' }}
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="formRef" @submit.prevent="saveAccount">
                    <v-card-text class="pa-5">
                        <v-alert v-if="formError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ formError }}
                        </v-alert>

                        <v-select
                            v-model="form.role"
                            :items="roleOptions"
                            item-title="title"
                            item-value="value"
                            label="Account Role *"
                            prepend-inner-icon="mdi-shield-account-outline"
                            density="comfortable"
                            :disabled="editingId === authStore.user?.id"
                            :rules="[(v) => !!v || 'Role is required.']"
                            class="mb-3"
                        />

                        <v-text-field
                            v-model="form.name"
                            label="Full Name *"
                            prepend-inner-icon="mdi-account-outline"
                            density="comfortable"
                            :rules="[(v) => !!v?.trim() || 'Name is required.']"
                            class="mb-3"
                        />

                        <v-text-field
                            v-model="form.email"
                            label="Email Address *"
                            type="email"
                            prepend-inner-icon="mdi-email-outline"
                            density="comfortable"
                            :rules="emailRules"
                            class="mb-3"
                        />

                        <v-text-field
                            v-model="form.password"
                            :label="editingId ? 'Reset Default Password (leave blank to keep current)' : 'Default Password *'"
                            :type="showPassword ? 'text' : 'password'"
                            prepend-inner-icon="mdi-key-outline"
                            :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                            density="comfortable"
                            :rules="passwordRules"
                            hint="At least 8 characters with both letters and numbers."
                            persistent-hint
                            class="mb-4"
                            @click:append-inner="showPassword = !showPassword"
                        />

                        <v-alert type="info" variant="tonal" density="compact" icon="mdi-key-change">
                            <template v-if="!editingId">
                                This new <strong>{{ form.role === 'admin' ? 'Administrator' : 'Employee' }}</strong> will be required to change their default password on their first login before accessing any system features.
                            </template>
                            <template v-else-if="form.password && editingId !== authStore.user?.id">
                                Setting a new password will sign this user out and require them to change it on their next login.
                            </template>
                            <template v-else>
                                Role permissions apply immediately based on the selected role.
                            </template>
                        </v-alert>
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="saving" @click="formDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn type="submit" color="secondary" variant="flat" class="font-weight-bold text-primary px-5" :loading="saving">
                            {{ editingId ? 'Save Changes' : 'Create Account' }}
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Delete Confirmation Dialog -->
        <v-dialog v-model="deleteDialog" max-width="440">
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Delete Account
                </v-card-title>
                <v-card-text class="px-5 pb-4">
                    Are you sure you want to delete the
                    <strong class="text-capitalize">{{ deletingAccount?.role }}</strong> account for
                    <strong>{{ deletingAccount?.name }}</strong> ({{ deletingAccount?.email }})?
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
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();

const accounts = ref([]);
const loading = ref(false);
const search = ref('');
const roleFilter = ref(null);

const formDialog = ref(false);
const formRef = ref(null);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');
const showPassword = ref(false);

const deleteDialog = ref(false);
const deletingAccount = ref(null);
const deleting = ref(false);

const roleOptions = [
    { title: 'Administrator (Full system access & account management)', value: 'admin' },
    { title: 'Employee (Daily operations: bookings, rentals, payments, maintenance)', value: 'employee' },
];

const roleFilterOptions = [
    { title: 'Administrator', value: 'admin' },
    { title: 'Employee', value: 'employee' },
];

const form = reactive({
    name: '',
    email: '',
    role: 'employee',
    password: '',
});

const snackbar = reactive({
    show: false,
    text: '',
    color: 'success',
});

const headers = [
    { title: 'Name', key: 'name' },
    { title: 'Email', key: 'email' },
    { title: 'Role', key: 'role' },
    { title: 'Password Status', key: 'security', sortable: false },
    { title: 'Created', key: 'created_at' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const emailRules = [
    (v) => !!v?.trim() || 'Email is required.',
    (v) => /.+@.+\..+/.test(v) || 'Enter a valid email address.',
];

const passwordRules = computed(() => [
    (v) => (editingId.value && !v) || !!v || 'Default password is required.',
    (v) => !v || v.length >= 8 || 'Must be at least 8 characters.',
    (v) => !v || (/[A-Za-z]/.test(v) && /\d/.test(v)) || 'Must include both letters and numbers.',
]);

const filteredAccounts = computed(() => {
    return accounts.value.filter((item) => {
        if (roleFilter.value && item.role !== roleFilter.value) return false;
        if (search.value?.trim()) {
            const q = search.value.trim().toLowerCase();
            return item.name.toLowerCase().includes(q) || item.email.toLowerCase().includes(q);
        }
        return true;
    });
});

function formatDate(val) {
    if (!val) return '—';
    return new Date(val).toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

function notify(text, color = 'success') {
    snackbar.text = text;
    snackbar.color = color;
    snackbar.show = true;
}

async function fetchAccounts() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/employees');
        accounts.value = data;
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to load staff accounts.', 'error');
    } finally {
        loading.value = false;
    }
}

function openCreateDialog() {
    editingId.value = null;
    formError.value = '';
    showPassword.value = false;
    form.name = '';
    form.email = '';
    form.role = 'employee';
    form.password = '';
    formDialog.value = true;
}

function openEditDialog(account) {
    editingId.value = account.id;
    formError.value = '';
    showPassword.value = false;
    form.name = account.name;
    form.email = account.email;
    form.role = account.role;
    form.password = '';
    formDialog.value = true;
}

async function saveAccount() {
    formError.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    saving.value = true;
    try {
        const payload = {
            name: form.name.trim(),
            email: form.email.trim(),
            role: form.role,
        };
        if (form.password) {
            payload.password = form.password;
        }

        if (editingId.value) {
            await api.put(`/admin/employees/${editingId.value}`, payload);
            notify('Staff account updated.');
        } else {
            await api.post('/admin/employees', payload);
            notify(
                `${form.role === 'admin' ? 'Administrator' : 'Employee'} account created — default password change required on first login.`
            );
        }

        formDialog.value = false;
        await fetchAccounts();
    } catch (error) {
        const errors = error.response?.data?.errors;
        if (errors) {
            formError.value = Object.values(errors).flat().join(' ');
        } else {
            formError.value = error.response?.data?.message || 'Unable to save account.';
        }
    } finally {
        saving.value = false;
    }
}

function openDeleteDialog(account) {
    deletingAccount.value = account;
    deleteDialog.value = true;
}

async function confirmDelete() {
    if (!deletingAccount.value) return;
    deleting.value = true;
    try {
        await api.delete(`/admin/employees/${deletingAccount.value.id}`);
        deleteDialog.value = false;
        notify('Account deleted.');
        await fetchAccounts();
    } catch (error) {
        notify(error.response?.data?.message || 'Unable to delete account.', 'error');
    } finally {
        deleting.value = false;
    }
}

onMounted(fetchAccounts);
</script>
