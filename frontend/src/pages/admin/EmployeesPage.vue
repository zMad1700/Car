<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-7">
            <div>
                <div class="text-caption font-weight-bold text-uppercase mb-1" style="color: #C6A15B; letter-spacing: 0.14em;">
                    Access Control
                </div>
                <h1 class="font-display text-h4 font-weight-bold" style="color: #101D32;">
                    Employee Accounts
                </h1>
                <p class="text-body-2 mt-1" style="color: #777777;">
                    Create and manage operational employee accounts with limited access to daily rental operations.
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
                    Add Employee
                </v-btn>
                <v-btn
                    variant="outlined"
                    color="primary"
                    prepend-icon="mdi-refresh"
                    :loading="loading"
                    @click="fetchEmployees"
                >
                    Refresh
                </v-btn>
            </div>
        </div>

        <v-card class="luxury-card overflow-hidden">
            <v-card-title class="pa-4">
                <v-text-field
                    v-model="search"
                    prepend-inner-icon="mdi-magnify"
                    label="Search employee name or email"
                    density="compact"
                    hide-details
                    clearable
                    style="max-width: 360px;"
                />
            </v-card-title>

            <v-data-table
                :headers="headers"
                :items="filteredEmployees"
                :loading="loading"
                item-value="id"
                hover
            >
                <template #item.role="{ item }">
                    <v-chip size="small" color="secondary" variant="tonal" class="text-capitalize font-weight-bold">
                        {{ item.role }}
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
                            title="Edit Employee"
                            @click="openEditDialog(item)"
                        />
                        <v-btn
                            icon="mdi-delete-outline"
                            size="small"
                            variant="text"
                            color="error"
                            title="Delete Employee"
                            @click="openDeleteDialog(item)"
                        />
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <!-- Create / Edit Employee Dialog -->
        <v-dialog v-model="formDialog" max-width="500" persistent>
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    {{ editingId ? 'Edit Employee' : 'Add Employee Account' }}
                </v-card-title>
                <v-divider style="border-color: #EFECE6;" />

                <v-form ref="formRef" @submit.prevent="saveEmployee">
                    <v-card-text class="pa-5">
                        <v-alert v-if="formError" type="error" variant="tonal" density="compact" class="mb-4">
                            {{ formError }}
                        </v-alert>

                        <v-text-field
                            v-model="form.name"
                            label="Full Name *"
                            density="comfortable"
                            :rules="[(v) => !!v?.trim() || 'Name is required.']"
                            class="mb-3"
                        />

                        <v-text-field
                            v-model="form.email"
                            label="Email Address *"
                            type="email"
                            density="comfortable"
                            :rules="emailRules"
                            class="mb-3"
                        />

                        <v-text-field
                            v-model="form.password"
                            :label="editingId ? 'New Password (leave blank to keep current)' : 'Password *'"
                            type="password"
                            density="comfortable"
                            :rules="passwordRules"
                            hint="At least 8 characters with letters and numbers."
                            persistent-hint
                        />
                    </v-card-text>

                    <v-divider style="border-color: #EFECE6;" />
                    <v-card-actions class="pa-4">
                        <v-spacer />
                        <v-btn variant="text" color="primary" :disabled="saving" @click="formDialog = false">
                            Cancel
                        </v-btn>
                        <v-btn type="submit" color="primary" variant="flat" class="px-5" :loading="saving">
                            {{ editingId ? 'Save Changes' : 'Create Employee' }}
                        </v-btn>
                    </v-card-actions>
                </v-form>
            </v-card>
        </v-dialog>

        <!-- Delete Confirmation Dialog -->
        <v-dialog v-model="deleteDialog" max-width="440">
            <v-card class="luxury-card">
                <v-card-title class="pa-5 font-display text-h5 font-weight-bold" style="color: #101D32;">
                    Delete Employee
                </v-card-title>
                <v-card-text class="px-5 pb-4">
                    Are you sure you want to delete <strong>{{ deletingEmployee?.name }}</strong> ({{ deletingEmployee?.email }})?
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

const employees = ref([]);
const loading = ref(false);
const search = ref('');

const formDialog = ref(false);
const formRef = ref(null);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');

const deleteDialog = ref(false);
const deletingEmployee = ref(null);
const deleting = ref(false);

const form = reactive({
    name: '',
    email: '',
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
    { title: 'Created', key: 'created_at' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'end' },
];

const emailRules = [
    (v) => !!v?.trim() || 'Email is required.',
    (v) => /.+@.+\..+/.test(v) || 'Enter a valid email address.',
];

const passwordRules = computed(() => [
    (v) => (editingId.value && !v) || !!v || 'Password is required.',
    (v) => !v || v.length >= 8 || 'Must be at least 8 characters.',
    (v) => !v || (/[A-Za-z]/.test(v) && /\d/.test(v)) || 'Must include both letters and numbers.',
]);

const filteredEmployees = computed(() => {
    if (!search.value?.trim()) return employees.value;
    const q = search.value.trim().toLowerCase();
    return employees.value.filter(
        (e) => e.name.toLowerCase().includes(q) || e.email.toLowerCase().includes(q)
    );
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

async function fetchEmployees() {
    loading.value = true;
    try {
        const { data } = await api.get('/admin/employees');
        employees.value = data;
    } catch (error) {
        notify(error.response?.data?.message || 'Failed to load employees.', 'error');
    } finally {
        loading.value = false;
    }
}

function openCreateDialog() {
    editingId.value = null;
    formError.value = '';
    form.name = '';
    form.email = '';
    form.password = '';
    formDialog.value = true;
}

function openEditDialog(employee) {
    editingId.value = employee.id;
    formError.value = '';
    form.name = employee.name;
    form.email = employee.email;
    form.password = '';
    formDialog.value = true;
}

async function saveEmployee() {
    formError.value = '';
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    saving.value = true;
    try {
        const payload = {
            name: form.name.trim(),
            email: form.email.trim(),
        };
        if (form.password) {
            payload.password = form.password;
        }

        if (editingId.value) {
            await api.put(`/admin/employees/${editingId.value}`, payload);
            notify('Employee account updated.');
        } else {
            await api.post('/admin/employees', payload);
            notify('Employee account created.');
        }

        formDialog.value = false;
        await fetchEmployees();
    } catch (error) {
        const errors = error.response?.data?.errors;
        if (errors) {
            formError.value = Object.values(errors).flat().join(' ');
        } else {
            formError.value = error.response?.data?.message || 'Unable to save employee.';
        }
    } finally {
        saving.value = false;
    }
}

function openDeleteDialog(employee) {
    deletingEmployee.value = employee;
    deleteDialog.value = true;
}

async function confirmDelete() {
    if (!deletingEmployee.value) return;
    deleting.value = true;
    try {
        await api.delete(`/admin/employees/${deletingEmployee.value.id}`);
        deleteDialog.value = false;
        notify('Employee account deleted.');
        await fetchEmployees();
    } catch (error) {
        notify(error.response?.data?.message || 'Unable to delete employee.', 'error');
    } finally {
        deleting.value = false;
    }
}

onMounted(fetchEmployees);
</script>
