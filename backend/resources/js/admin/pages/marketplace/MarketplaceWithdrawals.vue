<script setup>
import { reactive, ref, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const withdrawals = ref([]);
const accounts = ref([]);
const loading = ref(false);
const accountsLoading = ref(false);
const total = ref(0);
const first = ref(0);
const rows = ref(15);

const filters = reactive({ search: '', status: null });
const statusOptions = ['pending', 'approved', 'processing', 'completed', 'rejected', 'cancelled']
    .map((value) => ({ label: value, value }));

const canManage = auth.has('marketplace.withdrawals.manage');

const rejectDialog = ref(false);
const rejecting = ref(null);
const rejectReason = ref('');
const saving = ref(false);

function severity(status) {
    return {
        pending: 'warn',
        approved: 'info',
        processing: 'info',
        completed: 'success',
        rejected: 'danger',
        cancelled: 'secondary',
    }[status] || 'info';
}

function money(value) {
    return Number(value || 0).toFixed(2);
}

async function load() {
    loading.value = true;
    try {
        const response = await client.get('/marketplace/withdrawals', {
            params: {
                search: filters.search || undefined,
                status: filters.status || undefined,
                per_page: rows.value,
                page: Math.floor(first.value / rows.value) + 1,
            },
        });

        withdrawals.value = response.data.data;
        total.value = response.data.total ?? response.data.data.length;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadAccounts() {
    accountsLoading.value = true;
    try {
        const response = await client.get('/marketplace/payout-accounts', { params: { per_page: 50 } });
        accounts.value = response.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Accounts failed', detail: errorMessage(error), life: 3500 });
    } finally {
        accountsLoading.value = false;
    }
}

function applyFilters() {
    first.value = 0;
    load();
}

function onPage(event) {
    first.value = event.first;
    rows.value = event.rows;
    load();
}

function approve(row) {
    confirm.require({
        message: `Approve withdrawal ${row.reference} for ${money(row.amount)}?`,
        header: 'Approve withdrawal',
        icon: 'pi pi-check-circle',
        accept: async () => {
            try {
                await client.post(`/marketplace/withdrawals/${row.id}/approve`);
                toast.add({ severity: 'success', summary: 'Withdrawal approved', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function complete(row) {
    confirm.require({
        message: `Mark ${row.reference} as paid out?`,
        header: 'Complete withdrawal',
        icon: 'pi pi-send',
        accept: async () => {
            try {
                await client.post(`/marketplace/withdrawals/${row.id}/complete`);
                toast.add({ severity: 'success', summary: 'Withdrawal completed', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function openReject(row) {
    rejecting.value = row;
    rejectReason.value = '';
    rejectDialog.value = true;
}

async function sendReject() {
    if (!rejectReason.value.trim()) {
        toast.add({ severity: 'warn', summary: 'A reason is required', life: 2500 });
        return;
    }

    saving.value = true;
    try {
        await client.post(`/marketplace/withdrawals/${rejecting.value.id}/reject`, { reason: rejectReason.value });
        toast.add({ severity: 'success', summary: 'Withdrawal rejected', life: 2500 });
        rejectDialog.value = false;
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

async function verifyAccount(account) {
    try {
        await client.post(`/marketplace/payout-accounts/${account.id}/verify`);
        toast.add({ severity: 'success', summary: 'Payout account verified', life: 2500 });
        await loadAccounts();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    }
}

onMounted(() => {
    load();
    loadAccounts();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Withdrawals</h1>
                <div class="page-desc">Review the sellers’ payout requests and manage their bank/UPI accounts.</div>
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search reference" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown v-model="filters.status" :options="statusOptions" option-label="label" option-value="value" placeholder="All statuses" show-clear @change="applyFilters" />
                <Button icon="pi pi-search" @click="applyFilters" />
            </div>

            <DataTable
                :value="withdrawals"
                :loading="loading"
                data-key="id"
                paginator
                :rows="rows"
                :total-records="total"
                :first="first"
                :rows-per-page-options="[15, 30, 60]"
                @page="onPage"
            >
                <Column header="Reference">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.reference }}</div>
                            <div class="row-sub">{{ data.requested_at }}</div>
                        </div>
                    </template>
                </Column>
                <Column header="Seller">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.seller?.name || '—' }}</div>
                            <div class="row-sub">{{ data.seller?.email || '—' }}</div>
                        </div>
                    </template>
                </Column>
                <Column header="Amount">
                    <template #body="{ data }">{{ money(data.amount) }} {{ data.currency }}</template>
                </Column>
                <Column header="Destination">
                    <template #body="{ data }">
                        <div v-if="data.payout_account" class="row-main">
                            <div class="row-title">{{ data.payout_account.type }}</div>
                            <div class="row-sub">
                                {{ data.payout_account.upi_id || `${data.payout_account.account_holder_name} ····${data.payout_account.account_number_last4}` }}
                            </div>
                        </div>
                        <span v-else class="muted">—</span>
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="severity(data.status)" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 150px">
                    <template #body="{ data }">
                        <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                            <Button
                                v-if="data.status === 'pending'"
                                icon="pi pi-check"
                                text
                                rounded
                                size="small"
                                severity="success"
                                v-tooltip.top="'Approve'"
                                @click="approve(data)"
                            />
                            <Button
                                v-if="data.status === 'approved' || data.status === 'processing'"
                                icon="pi pi-send"
                                text
                                rounded
                                size="small"
                                severity="success"
                                v-tooltip.top="'Mark completed'"
                                @click="complete(data)"
                            />
                            <Button
                                v-if="data.status === 'pending' || data.status === 'approved'"
                                icon="pi pi-times"
                                text
                                rounded
                                size="small"
                                severity="danger"
                                v-tooltip.top="'Reject'"
                                @click="openReject(data)"
                            />
                        </div>
                    </template>
                </Column>
                <template #empty>No withdrawals yet.</template>
            </DataTable>
        </div>

        <div class="card">
            <div class="card-title">Payout accounts</div>
            <DataTable :value="accounts" :loading="accountsLoading" data-key="id">
                <Column header="Seller">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.seller?.name || '—' }}</div>
                            <div class="row-sub">{{ data.seller?.email || '—' }}</div>
                        </div>
                    </template>
                </Column>
                <Column header="Type">
                    <template #body="{ data }"><Tag :value="data.type" severity="info" /></template>
                </Column>
                <Column header="Account">
                    <template #body="{ data }">
                        {{ data.upi_id || `${data.bank_name || ''} ····${data.account_number_last4 || ''}` }}
                    </template>
                </Column>
                <Column header="Primary">
                    <template #body="{ data }">
                        <i :class="data.is_primary ? 'pi pi-check-circle' : 'pi pi-minus'" />
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="data.is_verified ? 'success' : 'warn'" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 100px">
                    <template #body="{ data }">
                        <Button
                            v-if="canManage && !data.is_verified"
                            label="Verify"
                            icon="pi pi-check"
                            text
                            size="small"
                            @click="verifyAccount(data)"
                        />
                    </template>
                </Column>
                <template #empty>No payout accounts yet.</template>
            </DataTable>
        </div>

        <Dialog v-model:visible="rejectDialog" header="Reject withdrawal" modal :style="{ width: '460px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Reason</label>
                    <Textarea v-model="rejectReason" rows="4" auto-resize />
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="rejectDialog = false" />
                <Button label="Reject" icon="pi pi-times" severity="danger" :loading="saving" @click="sendReject" />
            </template>
        </Dialog>
    </div>
</template>
