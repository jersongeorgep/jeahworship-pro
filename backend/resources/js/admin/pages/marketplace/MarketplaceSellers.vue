<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();

const sellers = ref([]);
const loading = ref(false);
const total = ref(0);
const first = ref(0);
const rows = ref(15);

const filters = reactive({ search: '', status: null });

const statusOptions = [
    { label: 'Pending', value: 'pending' },
    { label: 'Approved', value: 'approved' },
    { label: 'Suspended', value: 'suspended' },
    { label: 'Rejected', value: 'rejected' },
];

const canManage = auth.has('marketplace.sellers.manage');

const rejectDialog = ref(false);
const rejecting = ref(null);
const rejectReason = ref('');
const saving = ref(false);

function severity(status) {
    return {
        pending: 'warn',
        approved: 'success',
        suspended: 'secondary',
        rejected: 'danger',
    }[status] || 'info';
}

async function load() {
    loading.value = true;
    try {
        const response = await client.get('/marketplace/sellers', {
            params: {
                search: filters.search || undefined,
                status: filters.status || undefined,
                per_page: rows.value,
                page: Math.floor(first.value / rows.value) + 1,
            },
        });

        sellers.value = response.data.data;
        total.value = response.data.total ?? response.data.data.length;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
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

async function approve(row) {
    try {
        await client.post(`/marketplace/sellers/${row.id}/approve`);
        toast.add({ severity: 'success', summary: 'Seller approved', life: 2500 });
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    }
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
        await client.post(`/marketplace/sellers/${rejecting.value.id}/reject`, { reason: rejectReason.value });
        toast.add({ severity: 'success', summary: 'Seller rejected', life: 2500 });
        rejectDialog.value = false;
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

async function suspend(row) {
    try {
        await client.post(`/marketplace/sellers/${row.id}/suspend`, { reason: 'Suspended by an administrator.' });
        toast.add({ severity: 'success', summary: 'Seller suspended', life: 2500 });
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    }
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Marketplace sellers</h1>
                <div class="page-desc">Approve the sellers who want to publish listings on the marketplace.</div>
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search sellers" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown
                    v-model="filters.status"
                    :options="statusOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="All statuses"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" @click="applyFilters" />
            </div>

            <DataTable
                :value="sellers"
                :loading="loading"
                data-key="id"
                paginator
                :rows="rows"
                :total-records="total"
                :first="first"
                :rows-per-page-options="[15, 30, 60]"
                @page="onPage"
            >
                <Column header="Seller">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.display_name || data.member?.name }}</div>
                            <div class="row-sub">{{ data.business_name || 'Independent seller' }}</div>
                        </div>
                    </template>
                </Column>
                <Column header="Member">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.member?.name || '—' }}</div>
                            <div class="row-sub">{{ data.member?.email || '—' }}</div>
                        </div>
                    </template>
                </Column>
                <Column field="phone" header="Phone" />
                <Column field="gst_number" header="GST" />
                <Column header="Listings">
                    <template #body="{ data }">{{ data.total_listings }}</template>
                </Column>
                <Column header="Sold">
                    <template #body="{ data }">{{ data.total_sold }}</template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="severity(data.status)" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 220px">
                    <template #body="{ data }">
                        <div v-if="canManage" class="row" style="gap: 4px; flex-wrap: nowrap">
                            <Button
                                v-if="data.status !== 'approved'"
                                icon="pi pi-check"
                                text
                                rounded
                                size="small"
                                severity="success"
                                v-tooltip.top="'Approve'"
                                @click="approve(data)"
                            />
                            <Button
                                v-if="data.status !== 'rejected'"
                                icon="pi pi-times"
                                text
                                rounded
                                size="small"
                                severity="danger"
                                v-tooltip.top="'Reject'"
                                @click="openReject(data)"
                            />
                            <Button
                                v-if="data.status === 'approved'"
                                icon="pi pi-pause"
                                text
                                rounded
                                size="small"
                                severity="secondary"
                                v-tooltip.top="'Suspend'"
                                @click="suspend(data)"
                            />
                        </div>
                    </template>
                </Column>
                <template #empty>No sellers yet.</template>
            </DataTable>
        </div>

        <Dialog v-model:visible="rejectDialog" header="Reject seller" modal :style="{ width: '460px' }">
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
