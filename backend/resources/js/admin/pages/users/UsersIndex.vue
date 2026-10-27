<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const roles = ref([]);
const dialog = ref(false);
const editing = ref(null);
const saving = ref(false);
const errors = reactive({});

const filters = reactive({
    search: '',
    role: null,
    is_active: null,
    page: 1,
    per_page: 15,
    sort: 'id',
    direction: 'desc',
});

const form = reactive({
    name: '',
    email: '',
    mobile: '',
    password: '',
    password_confirmation: '',
    roles: [],
    is_active: true,
});

const totalPages = computed(() => Math.max(1, Math.ceil(total.value / filters.per_page)));

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/users', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadRoles() {
    try {
        const { data } = await client.get('/roles', { params: { per_page: 100 } });
        roles.value = data.data.map((role) => ({ name: role.name, label: role.name }));
    } catch {
        roles.value = [];
    }
}

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

function openCreate() {
    editing.value = null;
    Object.assign(form, {
        name: '',
        email: '',
        mobile: '',
        password: '',
        password_confirmation: '',
        roles: ['user'],
        is_active: true,
    });
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

function openEdit(row) {
    editing.value = row;
    Object.assign(form, {
        name: row.name,
        email: row.email,
        mobile: row.mobile || '',
        password: '',
        password_confirmation: '',
        roles: (row.roles || []).map((role) => role.name),
        is_active: row.is_active,
    });
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;

    try {
        if (editing.value) {
            await client.put(`/users/${editing.value.id}`, clean({ ...form, password: form.password || undefined }));
            toast.add({ severity: 'success', summary: 'User updated', life: 2500 });
        } else {
            await client.post('/users', clean(form));
            toast.add({ severity: 'success', summary: 'User created', life: 2500 });
        }
        dialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

async function toggleActive(row) {
    try {
        await client.put(`/users/${row.id}`, { is_active: !row.is_active });
        row.is_active = !row.is_active;
        toast.add({ severity: 'success', summary: 'Status updated', life: 2000 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Update failed', detail: errorMessage(error), life: 3000 });
    }
}

function remove(row) {
    confirm.require({
        message: `Delete ${row.name}? This cannot be undone.`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/users/${row.id}`);
                toast.add({ severity: 'success', summary: 'User deleted', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function applyFilters() {
    filters.page = 1;
    load();
}

function changePage(page) {
    filters.page = page;
    load();
}

onMounted(() => {
    load();
    loadRoles();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Users</h1>
                <div class="page-desc">Manage members, assign roles and control account access.</div>
            </div>
            <div class="page-actions">
                <Button v-if="auth.has('users.create')" label="Add user" icon="pi pi-plus" @click="openCreate" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search name, email or mobile…" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown v-model="filters.role" :options="roles" option-label="label" option-value="name" placeholder="All roles" show-clear @change="applyFilters" />
                <Dropdown
                    v-model="filters.is_active"
                    :options="[{ label: 'Active', value: true }, { label: 'Inactive', value: false }]"
                    option-label="label"
                    option-value="value"
                    placeholder="Any status"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" @click="applyFilters" />
                <Button icon="pi pi-refresh" severity="secondary" outlined @click="load" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="Member">
                    <template #body="{ data }">
                        <div class="row" style="gap: 10px; flex-wrap: nowrap">
                            <Avatar :label="data.name?.[0]?.toUpperCase()" shape="circle" style="background: var(--primary-soft); color: var(--primary)" />
                            <div>
                                <div style="font-weight: 600">{{ data.name }}</div>
                                <div class="small muted">{{ data.email }}</div>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Mobile" field="mobile">
                    <template #body="{ data }">{{ data.mobile || '—' }}</template>
                </Column>
                <Column header="Roles">
                    <template #body="{ data }">
                        <div class="row" style="gap: 5px">
                            <Tag v-for="role in data.roles" :key="role.name" :value="role.name" severity="info" />
                            <span v-if="!data.roles?.length" class="small muted">No role</span>
                        </div>
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.is_active ? 'Active' : 'Inactive'" :severity="data.is_active ? 'success' : 'danger'" />
                    </template>
                </Column>
                <Column header="Joined" field="created_at">
                    <template #body="{ data }">{{ new Date(data.created_at).toLocaleDateString() }}</template>
                </Column>
                <Column header="" style="width: 150px; text-align: right">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; justify-content: flex-end; flex-wrap: nowrap">
                            <Button v-if="auth.has('users.update')" icon="pi pi-pencil" text rounded severity="secondary" v-tooltip.top="'Edit'" @click="openEdit(data)" />
                            <Button v-if="auth.has('users.update')" :icon="data.is_active ? 'pi pi-ban' : 'pi pi-check'" text rounded severity="secondary" v-tooltip.top="data.is_active ? 'Deactivate' : 'Activate'" @click="toggleActive(data)" />
                            <Button v-if="auth.has('users.delete')" icon="pi pi-trash" text rounded severity="danger" v-tooltip.top="'Delete'" @click="remove(data)" />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="empty-state"><i class="pi pi-users" /> No users found</div>
                </template>
            </DataTable>

            <div class="spread" style="margin-top: 14px">
                <span class="small muted">{{ total }} member(s)</span>
                <Paginator :first="(filters.page - 1) * filters.per_page" :rows="filters.per_page" :total-records="total" template="PrevPageLink CurrentPageReport NextPageLink" @page="(event) => changePage(event.page + 1)" />
            </div>
        </div>

        <Dialog v-model:visible="dialog" :header="editing ? 'Edit user' : 'Add user'" modal :style="{ width: '520px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Full name</label>
                    <InputText v-model="form.name" :invalid="!!errors.name" />
                    <small v-if="errors.name" style="color: var(--danger)">{{ errors.name[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Email</label>
                    <InputText v-model="form.email" type="email" :invalid="!!errors.email" />
                    <small v-if="errors.email" style="color: var(--danger)">{{ errors.email[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Mobile</label>
                    <InputText v-model="form.mobile" />
                </div>
                <div class="auth-field">
                    <label>{{ editing ? 'New password (leave blank to keep)' : 'Password' }}</label>
                    <Password v-model="form.password" :feedback="false" toggle-mask :invalid="!!errors.password" />
                    <small v-if="errors.password" style="color: var(--danger)">{{ errors.password[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Confirm password</label>
                    <Password v-model="form.password_confirmation" :feedback="false" toggle-mask />
                </div>
                <div class="auth-field">
                    <label>Roles</label>
                    <MultiSelect v-model="form.roles" :options="roles" option-label="label" option-value="name" placeholder="Select roles" filter display="chip" />
                </div>
                <div class="row">
                    <ToggleSwitch v-model="form.is_active" input-id="is_active" />
                    <label for="is_active">Account active</label>
                </div>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="dialog = false" />
                <Button :label="editing ? 'Save changes' : 'Create user'" icon="pi pi-check" :loading="saving" @click="save" />
            </template>
        </Dialog>
    </div>
</template>
