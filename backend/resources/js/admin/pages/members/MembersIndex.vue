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
const stats = ref(null);
const statsLoading = ref(false);

const dialog = ref(false);
const editing = ref(null);
const saving = ref(false);
const errors = reactive({});
const reasonDialog = ref(false);
const reasonAction = ref(null);
const reason = ref('');
const reasonSaving = ref(false);

const filters = reactive({
    search: '',
    status: null,
    verification: null,
    marketing_opt_in: null,
    from: null,
    to: null,
    page: 1,
    per_page: 15,
    sort: 'id',
    direction: 'desc',
});

const form = reactive({
    name: '',
    email: '',
    mobile: '',
    country_code: '+91',
    marketing_opt_in: false,
});

const statusOptions = [
    { label: 'Pending verification', value: 'pending' },
    { label: 'Active', value: 'active' },
    { label: 'Inactive', value: 'inactive' },
    { label: 'Deleted', value: 'deleted' },
];

const verificationOptions = [
    { label: 'Email verified', value: 'email_verified' },
    { label: 'Email not verified', value: 'email_unverified' },
    { label: 'Mobile verified', value: 'mobile_verified' },
    { label: 'Mobile not verified', value: 'mobile_unverified' },
    { label: 'Both verified', value: 'fully_verified' },
];

const totalPages = computed(() => Math.max(1, Math.ceil(total.value / filters.per_page)));

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/members', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadStats() {
    statsLoading.value = true;
    try {
        const { data } = await client.get('/members/stats');
        stats.value = data;
    } catch {
        stats.value = null;
    } finally {
        statsLoading.value = false;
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

function resetFilters() {
    Object.assign(filters, {
        search: '',
        status: null,
        verification: null,
        marketing_opt_in: null,
        from: null,
        to: null,
        page: 1,
    });
    load();
}

function openEdit(row) {
    editing.value = row;
    Object.assign(form, {
        name: row.name || '',
        email: row.email || '',
        mobile: row.mobile || '',
        country_code: row.country_code || '+91',
        marketing_opt_in: !!row.marketing_opt_in,
    });
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;

    try {
        await client.put(`/members/${editing.value.id}`, clean(form));
        toast.add({ severity: 'success', summary: 'Member updated', life: 2500 });
        dialog.value = false;
        await Promise.all([load(), loadStats()]);
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

function askReason(action, row) {
    reasonAction.value = { action, row };
    reason.value = '';
    reasonDialog.value = true;
}

async function confirmReason() {
    if (!reason.value.trim()) {
        toast.add({ severity: 'warn', summary: 'Reason required', detail: 'Please record a reason for this action.', life: 3000 });
        return;
    }

    const { action, row } = reasonAction.value;
    reasonSaving.value = true;

    try {
        if (action === 'deactivate') {
            await client.post(`/members/${row.id}/deactivate`, { reason: reason.value.trim() });
            toast.add({ severity: 'success', summary: 'Member deactivated', life: 2500 });
        } else if (action === 'activate') {
            await client.post(`/members/${row.id}/activate`, { reason: reason.value.trim() });
            toast.add({ severity: 'success', summary: 'Member activated', life: 2500 });
        } else if (action === 'erase') {
            await client.delete(`/members/${row.id}`, { data: { reason: reason.value.trim() } });
            toast.add({ severity: 'success', summary: 'Personal data erased', life: 3000 });
        }

        reasonDialog.value = false;
        await Promise.all([load(), loadStats()]);
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 4000 });
    } finally {
        reasonSaving.value = false;
    }
}

function verify(row, channel) {
    confirm.require({
        message: `Mark the member's ${channel} as verified without an OTP?`,
        header: 'Verify contact point',
        icon: 'pi pi-shield',
        accept: async () => {
            try {
                await client.post(`/members/${row.id}/verify`, { channel });
                toast.add({ severity: 'success', summary: `${channel} verified`, life: 2500 });
                await Promise.all([load(), loadStats()]);
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Verification failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function resendOtp(row, channel) {
    confirm.require({
        message: `Send a new verification code to the member's ${channel}?`,
        header: 'Resend code',
        icon: 'pi pi-send',
        accept: async () => {
            try {
                await client.post(`/members/${row.id}/resend-otp`, { channel });
                toast.add({ severity: 'success', summary: 'Verification code sent', life: 2500 });
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Send failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function exportCsv() {
    client
        .get('/members/export', { params: clean(filters), responseType: 'blob' })
        .then(({ data }) => {
            const url = URL.createObjectURL(new Blob([data], { type: 'text/csv' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = `members-${new Date().toISOString().slice(0, 10)}.csv`;
            link.click();
            URL.revokeObjectURL(url);
            toast.add({ severity: 'success', summary: 'Export ready', life: 2500 });
        })
        .catch((error) => {
            toast.add({ severity: 'error', summary: 'Export failed', detail: errorMessage(error), life: 3500 });
        });
}

function statusSeverity(member) {
    if (member.member_status === 'active') return 'success';
    if (member.member_status === 'pending') return 'warn';
    if (member.member_status === 'deleted') return 'secondary';
    return 'danger';
}

function statusLabel(member) {
    if (member.member_status === 'pending') return 'Pending verification';
    if (member.member_status === 'active') return 'Active';
    if (member.member_status === 'deleted') return 'Erased';
    return 'Inactive';
}

onMounted(() => {
    load();
    loadStats();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Members</h1>
                <div class="page-desc">
                    Manage registrations from the mobile and tablet apps — verification, activation, consent and data rights.
                </div>
            </div>
            <div class="page-actions">
                <Button
                    v-if="auth.has('members.export')"
                    label="Export CSV"
                    icon="pi pi-download"
                    severity="secondary"
                    outlined
                    @click="exportCsv"
                />
                <Button icon="pi pi-refresh" severity="secondary" outlined @click="load" />
            </div>
        </div>

        <!-- Monitoring counters -->
        <div v-if="stats" class="grid grid-4">
            <div class="card stat-card">
                <div class="stat-icon tint-blue"><i class="pi pi-users" /></div>
                <div>
                    <div class="stat-value">{{ stats.totals.total }}</div>
                    <div class="stat-label">Total members</div>
                    <div class="stat-hint">{{ stats.totals.new_last_30_days }} joined in 30 days</div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-amber"><i class="pi pi-clock" /></div>
                <div>
                    <div class="stat-value">{{ stats.totals.pending }}</div>
                    <div class="stat-label">Awaiting verification</div>
                    <div class="stat-hint">{{ stats.totals.fully_verified }} fully verified</div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-green"><i class="pi pi-check-circle" /></div>
                <div>
                    <div class="stat-value">{{ stats.totals.active }}</div>
                    <div class="stat-label">Active members</div>
                    <div class="stat-hint">{{ stats.totals.active_last_30_days }} active in 30 days</div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-pink"><i class="pi pi-inbox" /></div>
                <div>
                    <div class="stat-value">{{ stats.open_requests }}</div>
                    <div class="stat-label">Open data requests</div>
                    <div class="stat-hint">{{ stats.totals.inactive }} deactivated accounts</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText
                        v-model="filters.search"
                        placeholder="Search name, email or mobile…"
                        style="width: 100%"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <Dropdown
                    v-model="filters.status"
                    :options="statusOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Any status"
                    show-clear
                    @change="applyFilters"
                />
                <Dropdown
                    v-model="filters.verification"
                    :options="verificationOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Any verification"
                    show-clear
                    @change="applyFilters"
                />
                <Dropdown
                    v-model="filters.marketing_opt_in"
                    :options="[{ label: 'Marketing opt-in', value: true }, { label: 'Marketing opt-out', value: false }]"
                    option-label="label"
                    option-value="value"
                    placeholder="Any marketing"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" @click="applyFilters" />
                <Button icon="pi pi-filter-slash" severity="secondary" outlined @click="resetFilters" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="Member">
                    <template #body="{ data }">
                        <div class="row" style="gap: 10px; flex-wrap: nowrap">
                            <Avatar
                                :label="data.name?.[0]?.toUpperCase()"
                                shape="circle"
                                style="background: var(--primary-soft); color: var(--primary)"
                            />
                            <div>
                                <div style="font-weight: 600">{{ data.name }}</div>
                                <div class="small muted">{{ data.email }}</div>
                            </div>
                        </div>
                    </template>
                </Column>

                <Column header="Mobile">
                    <template #body="{ data }">
                        <div>{{ data.country_code ? data.country_code + ' ' : '' }}{{ data.mobile || '—' }}</div>
                    </template>
                </Column>

                <Column header="Verification">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; flex-wrap: nowrap">
                            <Tag
                                :value="data.is_email_verified ? 'Email' : 'Email ✗'"
                                :severity="data.is_email_verified ? 'success' : 'danger'"
                            />
                            <Tag
                                :value="data.is_mobile_verified ? 'WhatsApp' : 'WhatsApp ✗'"
                                :severity="data.is_mobile_verified ? 'success' : 'danger'"
                            />
                        </div>
                    </template>
                </Column>

                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="statusLabel(data)" :severity="statusSeverity(data)" />
                    </template>
                </Column>

                <Column header="Consent">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; flex-wrap: nowrap">
                            <Tag
                                :value="data.marketing_opt_in ? 'Marketing' : 'No marketing'"
                                :severity="data.marketing_opt_in ? 'info' : 'secondary'"
                            />
                        </div>
                    </template>
                </Column>

                <Column header="Joined" field="created_at">
                    <template #body="{ data }">{{ new Date(data.created_at).toLocaleDateString() }}</template>
                </Column>

                <Column header="Last login">
                    <template #body="{ data }">
                        <span v-if="data.last_login_at">{{ new Date(data.last_login_at).toLocaleDateString() }}</span>
                        <span v-else class="small muted">Never</span>
                    </template>
                </Column>

                <Column header="" style="width: 210px; text-align: right">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; justify-content: flex-end; flex-wrap: nowrap">
                            <Button
                                v-if="auth.has('members.view')"
                                icon="pi pi-eye"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Open'"
                                @click="$router.push({ name: 'member-detail', params: { id: data.id } })"
                            />

                            <Button
                                v-if="auth.has('members.verify') && !data.is_email_verified"
                                icon="pi pi-envelope"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Mark email verified'"
                                @click="verify(data, 'email')"
                            />
                            <Button
                                v-if="auth.has('members.verify') && !data.is_mobile_verified"
                                icon="pi pi-mobile"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Mark mobile verified'"
                                @click="verify(data, 'mobile')"
                            />
                            <Button
                                v-if="auth.has('members.verify') && data.member_status === 'pending'"
                                icon="pi pi-send"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Resend code'"
                                @click="resendOtp(data, 'email')"
                            />

                            <Button
                                v-if="auth.has('members.update')"
                                icon="pi pi-pencil"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Edit'"
                                @click="openEdit(data)"
                            />

                            <Button
                                v-if="auth.has('members.activate') && data.member_status !== 'active' && data.member_status !== 'deleted'"
                                icon="pi pi-check"
                                text
                                rounded
                                severity="success"
                                v-tooltip.top="'Activate'"
                                @click="askReason('activate', data)"
                            />
                            <Button
                                v-if="auth.has('members.deactivate') && data.member_status === 'active'"
                                icon="pi pi-ban"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Deactivate'"
                                @click="askReason('deactivate', data)"
                            />
                            <Button
                                v-if="auth.has('members.delete') && data.member_status !== 'deleted'"
                                icon="pi pi-trash"
                                text
                                rounded
                                severity="danger"
                                v-tooltip.top="'Erase personal data'"
                                @click="askReason('erase', data)"
                            />
                        </div>
                    </template>
                </Column>

                <template #empty>
                    <div class="empty-state"><i class="pi pi-users" /> No members found</div>
                </template>
            </DataTable>

            <div class="spread" style="margin-top: 14px">
                <span class="small muted">{{ total }} member(s)</span>
                <Paginator
                    :first="(filters.page - 1) * filters.per_page"
                    :rows="filters.per_page"
                    :total-records="total"
                    template="PrevPageLink CurrentPageReport NextPageLink"
                    @page="(event) => changePage(event.page + 1)"
                />
            </div>
        </div>

        <!-- Edit member -->
        <Dialog v-model:visible="dialog" header="Edit member" modal :style="{ width: '520px' }">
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
                    <InputText v-model="form.mobile" :invalid="!!errors.mobile" />
                    <small v-if="errors.mobile" style="color: var(--danger)">{{ errors.mobile[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Country code</label>
                    <InputText v-model="form.country_code" />
                </div>
                <div class="row">
                    <ToggleSwitch v-model="form.marketing_opt_in" input-id="marketing_opt_in" />
                    <label for="marketing_opt_in">Opted in to marketing</label>
                </div>
                <Message severity="info" :closable="false">
                    Changing the email or mobile number clears the verification for that contact point.
                </Message>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="dialog = false" />
                <Button label="Save changes" icon="pi pi-check" :loading="saving" @click="save" />
            </template>
        </Dialog>

        <!-- Reason capture for activate / deactivate / erase -->
        <Dialog
            v-model:visible="reasonDialog"
            :header="reasonAction?.action === 'erase' ? 'Erase personal data' : reasonAction?.action === 'activate' ? 'Activate member' : 'Deactivate member'"
            modal
            :style="{ width: '520px' }"
        >
            <div class="stack" style="gap: 14px">
                <Message v-if="reasonAction?.action === 'erase'" severity="warn" :closable="false">
                    This removes the member's identifying details and closes the account. Audit and
                    legal-hold records are retained. This cannot be undone.
                </Message>
                <Message v-else-if="reasonAction?.action === 'deactivate'" severity="warn" :closable="false">
                    Deactivating signs the member out of every device and blocks app access until
                    the account is activated again.
                </Message>
                <div class="auth-field">
                    <label>Reason (recorded in the audit trail)</label>
                    <Textarea v-model="reason" rows="3" auto-resize />
                </div>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="reasonDialog = false" />
                <Button
                    :label="reasonAction?.action === 'erase' ? 'Erase data' : 'Confirm'"
                    :severity="reasonAction?.action === 'erase' ? 'danger' : 'primary'"
                    icon="pi pi-check"
                    :loading="reasonSaving"
                    @click="confirmReason"
                />
            </template>
        </Dialog>
    </div>
</template>
