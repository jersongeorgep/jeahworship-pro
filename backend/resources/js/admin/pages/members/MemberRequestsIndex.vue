<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();

const rows = ref([]);
const total = ref(0);
const loading = ref(false);

const filters = reactive({
    type: null,
    status: null,
    search: '',
    page: 1,
    per_page: 15,
});

const dialog = ref(false);
const selected = ref(null);
const saving = ref(false);
const form = reactive({
    status: 'completed',
    response: '',
});
const errors = reactive({});

const typeOptions = [
    { label: 'Access (S.11)', value: 'access' },
    { label: 'Correction (S.12)', value: 'correction' },
    { label: 'Erasure (S.12)', value: 'erasure' },
    { label: 'Grievance (S.13)', value: 'grievance' },
    { label: 'Consent withdrawal (S.6)', value: 'consent_withdrawal' },
];

const statusOptions = [
    { label: 'Pending', value: 'pending' },
    { label: 'In progress', value: 'in_progress' },
    { label: 'Completed', value: 'completed' },
    { label: 'Rejected', value: 'rejected' },
];

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/data-requests', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    filters.page = 1;
    load();
}

function changePage(page) {
    filters.page = page;
    load();
}

async function open(row) {
    try {
        const { data } = await client.get(`/data-requests/${row.id}`);
        selected.value = data;
        form.status = data.status === 'pending' ? 'in_progress' : data.status;
        form.response = data.response || '';
        Object.keys(errors).forEach((key) => delete errors[key]);
        dialog.value = true;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    }
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;

    try {
        await client.put(`/data-requests/${selected.value.id}`, {
            status: form.status,
            response: form.response,
        });
        toast.add({ severity: 'success', summary: 'Request updated', life: 2500 });
        dialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

function typeLabel(type) {
    return typeOptions.find((option) => option.value === type)?.label || type;
}

function statusSeverity(status) {
    if (status === 'completed') return 'success';
    if (status === 'rejected') return 'danger';
    if (status === 'in_progress') return 'info';
    return 'warn';
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString();
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Data requests</h1>
                <div class="page-desc">
                    Access, correction, erasure and grievance requests raised by members under the
                    DPDP Act 2023.
                </div>
            </div>
            <div class="page-actions">
                <Button icon="pi pi-refresh" severity="secondary" outlined @click="load" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText
                        v-model="filters.search"
                        placeholder="Search member name, email or mobile…"
                        style="width: 100%"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <Dropdown
                    v-model="filters.type"
                    :options="typeOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Any request type"
                    show-clear
                    @change="applyFilters"
                />
                <Dropdown
                    v-model="filters.status"
                    :options="statusOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Any status"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" @click="applyFilters" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="Member">
                    <template #body="{ data }">
                        <div style="font-weight: 600">{{ data.member?.name || 'Erased member' }}</div>
                        <div class="small muted">{{ data.member?.email || '—' }}</div>
                    </template>
                </Column>

                <Column header="Request type">
                    <template #body="{ data }"><Tag :value="typeLabel(data.type)" severity="info" /></template>
                </Column>

                <Column header="Details">
                    <template #body="{ data }">
                        <span class="small">{{ data.details || '—' }}</span>
                    </template>
                </Column>

                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="statusSeverity(data.status)" />
                    </template>
                </Column>

                <Column header="Raised">
                    <template #body="{ data }">{{ formatDate(data.requested_at) }}</template>
                </Column>

                <Column header="Handled by">
                    <template #body="{ data }">
                        <span v-if="data.handled_by">{{ data.handled_by }}</span>
                        <span v-else class="small muted">Unassigned</span>
                    </template>
                </Column>

                <Column header="" style="width: 90px; text-align: right">
                    <template #body="{ data }">
                        <Button
                            v-if="auth.has('members.requests.view')"
                            icon="pi pi-eye"
                            text
                            rounded
                            severity="secondary"
                            v-tooltip.top="'Open'"
                            @click="open(data)"
                        />
                    </template>
                </Column>

                <template #empty>
                    <div class="empty-state"><i class="pi pi-inbox" /> No data requests</div>
                </template>
            </DataTable>

            <div class="spread" style="margin-top: 14px">
                <span class="small muted">{{ total }} request(s)</span>
                <Paginator
                    :first="(filters.page - 1) * filters.per_page"
                    :rows="filters.per_page"
                    :total-records="total"
                    template="PrevPageLink CurrentPageReport NextPageLink"
                    @page="(event) => changePage(event.page + 1)"
                />
            </div>
        </div>

        <Dialog
            v-model:visible="dialog"
            :header="selected ? typeLabel(selected.type) : 'Data request'"
            modal
            :style="{ width: '640px' }"
        >
            <div v-if="selected" class="stack" style="gap: 14px">
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Member</label>
                        <InputText :model-value="selected.member?.name || 'Erased member'" disabled />
                    </div>
                    <div class="auth-field">
                        <label>Contact</label>
                        <InputText :model-value="selected.member?.email || '—'" disabled />
                    </div>
                    <div class="auth-field">
                        <label>Raised on</label>
                        <InputText :model-value="formatDate(selected.requested_at)" disabled />
                    </div>
                    <div class="auth-field">
                        <label>Current status</label>
                        <InputText :model-value="selected.status" disabled />
                    </div>
                </div>

                <div class="auth-field">
                    <label>Member's request</label>
                    <Textarea :model-value="selected.details || '—'" rows="3" readonly auto-resize />
                </div>

                <div v-if="selected.export" class="auth-field">
                    <label>Data snapshot (S.11 access)</label>
                    <pre class="small" style="background: var(--surface-alt, #f4f7fb); padding: 10px; border-radius: 8px; max-height: 180px; overflow: auto;">{{ JSON.stringify(selected.export, null, 2) }}</pre>
                </div>

                <Divider />

                <div class="auth-field">
                    <label>Resolution</label>
                    <Dropdown
                        v-model="form.status"
                        :options="statusOptions"
                        option-label="label"
                        option-value="value"
                        style="width: 100%"
                    />
                </div>

                <div class="auth-field">
                    <label>Response to the member</label>
                    <Textarea v-model="form.response" rows="4" auto-resize :invalid="!!errors.response" />
                    <small v-if="errors.response" style="color: var(--danger)">{{ errors.response[0] }}</small>
                </div>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="dialog = false" />
                <Button
                    v-if="auth.has('members.requests.resolve')"
                    label="Save resolution"
                    icon="pi pi-check"
                    :loading="saving"
                    @click="save"
                />
            </template>
        </Dialog>
    </div>
</template>
