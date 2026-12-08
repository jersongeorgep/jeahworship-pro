<script setup>
import { computed, onMounted, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';
import StatCard from '../../components/StatCard.vue';

const toast = useToast();

const donations = ref([]);
const summary = ref({
    total_amount: 0,
    month_amount: 0,
    total_count: 0,
    completed_count: 0,
    unique_donors: 0,
    purposes: [],
});
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 });

const loading = ref(true);
const exporting = ref(false);
const search = ref('');
const purpose = ref('');
const status = ref('');
const paymentMethod = ref('');
const page = ref(1);

const receiptDialog = ref(false);
const activeDonation = ref(null);
const updatingStatus = ref(false);

const statusOptions = [
    { label: 'All statuses', value: '' },
    { label: 'Completed', value: 'completed' },
    { label: 'Pending', value: 'pending' },
    { label: 'Refunded', value: 'refunded' },
    { label: 'Failed', value: 'failed' },
];

const methodOptions = [
    { label: 'All methods', value: '' },
    { label: 'UPI', value: 'upi' },
    { label: 'Card', value: 'card' },
    { label: 'Net Banking', value: 'netbanking' },
];

const purposeOptions = computed(() => [
    { label: 'All purposes', value: '' },
    ...(summary.value.purposes || []).map((p) => ({ label: p, value: p })),
]);

function formatMoney(amount, currency = 'INR') {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: currency || 'INR',
        maximumFractionDigits: 2,
    }).format(Number(amount || 0));
}

function formatDate(raw) {
    if (!raw) return '—';
    return new Date(raw).toLocaleString();
}

function statusSeverity(val) {
    return (
        {
            completed: 'success',
            pending: 'warn',
            refunded: 'secondary',
            failed: 'danger',
        }[val] || 'info'
    );
}

function methodLabel(val) {
    return (
        {
            upi: 'UPI',
            card: 'Card',
            netbanking: 'Net Banking',
        }[val] || (val ? val.toUpperCase() : '—')
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/donations', {
            params: {
                search: search.value.trim() || undefined,
                purpose: purpose.value || undefined,
                status: status.value || undefined,
                payment_method: paymentMethod.value || undefined,
                page: page.value,
                per_page: meta.value.per_page,
            },
        });
        donations.value = data.data || [];
        meta.value = data.meta || meta.value;
        summary.value = data.summary || summary.value;
    } catch (err) {
        toast.add({
            severity: 'error',
            summary: 'Could not load donations',
            detail: errorMessage(err),
            life: 4000,
        });
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    page.value = 1;
    load();
}

function resetFilters() {
    search.value = '';
    purpose.value = '';
    status.value = '';
    paymentMethod.value = '';
    page.value = 1;
    load();
}

function onPage(event) {
    page.value = event.page + 1;
    meta.value.per_page = event.rows;
    load();
}

function openReceipt(row) {
    activeDonation.value = { ...row };
    receiptDialog.value = true;
}

async function changeStatus(newStatus) {
    if (!activeDonation.value || updatingStatus.value) return;
    updatingStatus.value = true;
    try {
        const { data } = await client.patch(`/donations/${activeDonation.value.id}/status`, {
            status: newStatus,
        });
        activeDonation.value = data.data;
        toast.add({ severity: 'success', summary: 'Status updated', life: 2200 });
        await load();
    } catch (err) {
        toast.add({
            severity: 'error',
            summary: 'Update failed',
            detail: errorMessage(err),
            life: 3500,
        });
    } finally {
        updatingStatus.value = false;
    }
}

async function exportCsv() {
    exporting.value = true;
    try {
        const response = await client.get('/donations/export', {
            params: {
                search: search.value.trim() || undefined,
                purpose: purpose.value || undefined,
                status: status.value || undefined,
                payment_method: paymentMethod.value || undefined,
            },
            responseType: 'blob',
        });
        const url = URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = `donations-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    } catch (err) {
        toast.add({
            severity: 'error',
            summary: 'Export failed',
            detail: errorMessage(err),
            life: 3500,
        });
    } finally {
        exporting.value = false;
    }
}

function printReceipt() {
    if (!activeDonation.value) return;
    const d = activeDonation.value;
    const win = window.open('', '_blank', 'width=540,height=720');
    if (!win) return;
    win.document.write(`
        <html>
        <head>
            <title>Receipt ${d.receipt_number}</title>
            <style>
                body { font-family: Inter, Arial, sans-serif; padding: 28px; color: #0f172a; }
                .box { border: 1px solid #cbd5e1; border-radius: 16px; padding: 24px; max-width: 460px; margin: 0 auto; }
                .center { text-align: center; }
                .badge { display: inline-block; background: #d1fae5; color: #047857; padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: 0.8px; }
                .amt { font-size: 32px; font-weight: 800; color: #0b5fa8; margin: 12px 0 4px; }
                hr { border: 0; border-top: 1px dashed #cbd5e1; margin: 18px 0; }
                .row { display: flex; justify-content: space-between; margin: 8px 0; font-size: 14px; }
                .lbl { color: #64748b; }
                .val { font-weight: 600; text-align: right; }
                .foot { text-align: center; font-size: 12px; color: #64748b; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class="box">
                <div class="center">
                    <img src="${window.location.origin}/images/logo-color.png" style="height: 44px; margin-bottom: 10px" />
                    <div><span class="badge">OFFICIAL DONATION RECEIPT</span></div>
                    <div style="margin-top: 8px; font-weight: 700">${d.receipt_number}</div>
                    <div class="amt">${formatMoney(d.amount, d.currency)}</div>
                    <div style="font-size: 12px; color: #059669; font-weight: 700">${(d.status || '').toUpperCase()}</div>
                </div>
                <hr />
                <div class="row"><span class="lbl">Donor</span><span class="val">${d.donor_name || '—'}</span></div>
                <div class="row"><span class="lbl">Email</span><span class="val">${d.donor_email || '—'}</span></div>
                <div class="row"><span class="lbl">Phone</span><span class="val">${d.donor_phone || '—'}</span></div>
                <div class="row"><span class="lbl">Purpose</span><span class="val">${d.purpose || '—'}</span></div>
                <div class="row"><span class="lbl">Payment Method</span><span class="val">${methodLabel(d.payment_method)}</span></div>
                <div class="row"><span class="lbl">Transaction Ref</span><span class="val">${d.payment_reference || '—'}</span></div>
                <div class="row"><span class="lbl">Date</span><span class="val">${formatDate(d.donated_at)}</span></div>
                ${d.notes ? `<hr /><div style="font-size: 13px"><b>Note:</b> ${d.notes}</div>` : ''}
                <div class="foot">Thank you for partnering with JeahWorship</div>
            </div>
            <script>window.onload = function () { window.print(); };<\/script>
        </body>
        </html>
    `);
    win.document.close();
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Donations & Receipts</h1>
                <div class="page-desc">
                    Track member offerings, view official receipts, and export accounting reports.
                </div>
            </div>
            <div class="page-actions">
                <Button
                    label="Export CSV"
                    icon="pi pi-download"
                    severity="secondary"
                    outlined
                    :loading="exporting"
                    @click="exportCsv"
                />
                <Button
                    label="Refresh"
                    icon="pi pi-refresh"
                    :loading="loading"
                    @click="load"
                />
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-4">
            <StatCard
                label="Total collected"
                :value="formatMoney(summary.total_amount)"
                icon="pi pi-heart"
                tint="tint-green"
                :hint="`${summary.completed_count ?? 0} completed donations`"
                :loading="loading && !donations.length"
            />
            <StatCard
                label="Last 30 days"
                :value="formatMoney(summary.month_amount)"
                icon="pi pi-calendar"
                tint="tint-blue"
                hint="Recent monthly giving"
                :loading="loading && !donations.length"
            />
            <StatCard
                label="Total receipts"
                :value="summary.total_count ?? 0"
                icon="pi pi-receipt"
                tint="tint-violet"
                hint="Official receipts issued"
                :loading="loading && !donations.length"
            />
            <StatCard
                label="Unique donors"
                :value="summary.unique_donors ?? 0"
                icon="pi pi-users"
                tint="tint-amber"
                hint="Contributing members"
                :loading="loading && !donations.length"
            />
        </div>

        <!-- Table Card -->
        <div class="card">
            <div class="table-toolbar">
                <InputText
                    v-model="search"
                    class="grow"
                    placeholder="Search receipt #, donor name, email, phone, or txn ref…"
                    @keydown.enter="applyFilters"
                />
                <Dropdown
                    v-model="purpose"
                    :options="purposeOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Purpose"
                    @change="applyFilters"
                />
                <Dropdown
                    v-model="paymentMethod"
                    :options="methodOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Method"
                    @change="applyFilters"
                />
                <Dropdown
                    v-model="status"
                    :options="statusOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="Status"
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" label="Search" @click="applyFilters" />
                <Button
                    v-if="search || purpose || status || paymentMethod"
                    icon="pi pi-times"
                    text
                    severity="secondary"
                    @click="resetFilters"
                />
            </div>

            <DataTable
                :value="donations"
                :loading="loading"
                responsive-layout="scroll"
                row-hover
            >
                <template #empty>
                    <div class="empty-state">
                        <i class="pi pi-heart" />
                        No donations recorded yet.
                    </div>
                </template>

                <Column field="receipt_number" header="Receipt #">
                    <template #body="{ data }">
                        <span style="font-family: monospace; font-weight: 700; color: var(--primary)">
                            {{ data.receipt_number }}
                        </span>
                    </template>
                </Column>

                <Column header="Donor">
                    <template #body="{ data }">
                        <div style="font-weight: 600">{{ data.donor_name }}</div>
                        <div class="small muted">
                            {{ data.donor_email || data.donor_phone || '—' }}
                        </div>
                    </template>
                </Column>

                <Column field="purpose" header="Purpose">
                    <template #body="{ data }">
                        <Tag :value="data.purpose" severity="info" />
                    </template>
                </Column>

                <Column field="amount" header="Amount">
                    <template #body="{ data }">
                        <strong style="color: var(--success); font-size: 15px">
                            {{ formatMoney(data.amount, data.currency) }}
                        </strong>
                    </template>
                </Column>

                <Column header="Payment">
                    <template #body="{ data }">
                        <div class="row" style="gap: 6px; align-items: center">
                            <span style="font-weight: 600">{{ methodLabel(data.payment_method) }}</span>
                            <Tag
                                :value="data.gateway === 'upi' ? 'Direct UPI' : data.gateway === 'razorpay' ? 'Razorpay' : 'Test'"
                                :severity="data.gateway === 'upi' ? 'success' : data.gateway === 'razorpay' ? 'info' : 'secondary'"
                                style="font-size: 10px"
                            />
                        </div>
                        <div class="small muted">{{ data.gateway_payment_id || data.payment_reference || '—' }}</div>
                    </template>
                </Column>

                <Column field="status" header="Status">
                    <template #body="{ data }">
                        <Tag
                            :value="data.status"
                            :severity="statusSeverity(data.status)"
                            class="capitalize"
                        />
                    </template>
                </Column>

                <Column field="donated_at" header="Date">
                    <template #body="{ data }">
                        <span class="small muted">{{ formatDate(data.donated_at) }}</span>
                    </template>
                </Column>

                <Column header="Receipt" style="width: 110px">
                    <template #body="{ data }">
                        <Button
                            icon="pi pi-eye"
                            label="View"
                            size="small"
                            text
                            @click="openReceipt(data)"
                        />
                    </template>
                </Column>
            </DataTable>

            <Paginator
                v-if="meta.total > meta.per_page"
                :rows="meta.per_page"
                :total-records="meta.total"
                :first="(meta.current_page - 1) * meta.per_page"
                :rows-per-page-options="[15, 30, 50]"
                style="margin-top: 12px"
                @page="onPage"
            />
        </div>

        <!-- Official Receipt View Dialog -->
        <Dialog
            v-model:visible="receiptDialog"
            modal
            header="Official Donation Receipt"
            :style="{ width: 'min(520px, 94vw)' }"
        >
            <div v-if="activeDonation" class="stack" style="gap: 14px">
                <div
                    style="
                        text-align: center;
                        padding: 18px;
                        border-radius: 14px;
                        background: var(--surface-2);
                        border: 1px solid var(--border);
                    "
                >
                    <img
                        src="/images/logo-color.png"
                        alt="JeahWorship"
                        style="height: 40px; margin-bottom: 8px; object-fit: contain"
                    />
                    <div class="small muted" style="font-family: monospace; font-weight: 700">
                        {{ activeDonation.receipt_number }}
                    </div>
                    <div
                        style="
                            font-family: var(--font-display);
                            font-size: 32px;
                            font-weight: 800;
                            color: var(--primary);
                            margin: 6px 0;
                        "
                    >
                        {{ formatMoney(activeDonation.amount, activeDonation.currency) }}
                    </div>
                    <Tag
                        :value="activeDonation.status"
                        :severity="statusSeverity(activeDonation.status)"
                        class="capitalize"
                    />
                </div>

                <div class="spread">
                    <span class="small muted">Donor Name</span>
                    <b>{{ activeDonation.donor_name }}</b>
                </div>
                <div class="spread">
                    <span class="small muted">Gateway</span>
                    <Tag
                        :value="activeDonation.gateway === 'upi' ? 'Direct UPI' : activeDonation.gateway === 'razorpay' ? 'Razorpay' : 'Test Mode'"
                        :severity="activeDonation.gateway === 'upi' ? 'success' : activeDonation.gateway === 'razorpay' ? 'info' : 'secondary'"
                    />
                </div>
                <div v-if="activeDonation.donor_email" class="spread">
                    <span class="small muted">Email</span>
                    <b>{{ activeDonation.donor_email }}</b>
                </div>
                <div v-if="activeDonation.donor_phone" class="spread">
                    <span class="small muted">Phone</span>
                    <b>{{ activeDonation.donor_phone }}</b>
                </div>
                <div class="spread">
                    <span class="small muted">Purpose</span>
                    <Tag :value="activeDonation.purpose" severity="info" />
                </div>
                <div class="spread">
                    <span class="small muted">Payment Method</span>
                    <b>{{ methodLabel(activeDonation.payment_method) }}</b>
                </div>
                <div class="spread">
                    <span class="small muted">Transaction Reference</span>
                    <span style="font-family: monospace">{{ activeDonation.payment_reference || '—' }}</span>
                </div>
                <div class="spread">
                    <span class="small muted">Date & Time</span>
                    <b>{{ formatDate(activeDonation.donated_at) }}</b>
                </div>

                <div v-if="activeDonation.notes" class="auth-field">
                    <label>Prayer / Dedication Note</label>
                    <div
                        style="
                            padding: 12px;
                            border-radius: 10px;
                            background: var(--surface-2);
                            border: 1px solid var(--border);
                            white-space: pre-wrap;
                        "
                    >
                        {{ activeDonation.notes }}
                    </div>
                </div>

                <Divider />

                <div class="spread">
                    <span class="small muted">Update status</span>
                    <Dropdown
                        :model-value="activeDonation.status"
                        :options="statusOptions.filter((o) => o.value)"
                        option-label="label"
                        option-value="value"
                        :disabled="updatingStatus"
                        @update:model-value="changeStatus"
                    />
                </div>

                <div class="row" style="justify-content: flex-end; margin-top: 6px">
                    <Button label="Close" text severity="secondary" @click="receiptDialog = false" />
                    <Button label="Print receipt" icon="pi pi-print" @click="printReceipt" />
                </div>
            </div>
        </Dialog>
    </div>
</template>
