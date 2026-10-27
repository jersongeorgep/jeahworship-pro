<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const orders = ref([]);
const loading = ref(false);
const total = ref(0);
const first = ref(0);
const rows = ref(15);
const releasingDue = ref(false);

const filters = reactive({
    search: '',
    status: null,
    payment_status: null,
    settlement_status: null,
});

const statusOptions = [
    'pending', 'accepted', 'processing', 'shipped', 'delivered',
    'cancelled', 'rejected', 'returned', 'refunded',
].map((value) => ({ label: value, value }));

const paymentOptions = ['pending', 'paid', 'failed', 'refunded', 'partially_refunded']
    .map((value) => ({ label: value, value }));

const settlementOptions = ['pending', 'eligible', 'released', 'held', 'cancelled']
    .map((value) => ({ label: value, value }));

const canManage = auth.has('marketplace.orders.manage');

const detailDialog = ref(false);
const selected = ref(null);

function severity(status) {
    return {
        pending: 'warn',
        accepted: 'info',
        processing: 'info',
        shipped: 'info',
        delivered: 'success',
        cancelled: 'secondary',
        rejected: 'danger',
        returned: 'warn',
        refunded: 'danger',
    }[status] || 'info';
}

function settlementSeverity(status) {
    return {
        pending: 'warn',
        eligible: 'info',
        released: 'success',
        held: 'secondary',
        cancelled: 'danger',
    }[status] || 'info';
}

function money(value) {
    return Number(value || 0).toFixed(2);
}

const summary = computed(() => selected.value?.items || []);

async function load() {
    loading.value = true;
    try {
        const response = await client.get('/marketplace/orders', {
            params: {
                search: filters.search || undefined,
                status: filters.status || undefined,
                payment_status: filters.payment_status || undefined,
                settlement_status: filters.settlement_status || undefined,
                per_page: rows.value,
                page: Math.floor(first.value / rows.value) + 1,
            },
        });

        orders.value = response.data.data;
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

async function openDetail(row) {
    selected.value = row;
    detailDialog.value = true;

    try {
        const response = await client.get(`/marketplace/orders/${row.id}`);
        selected.value = response.data.data ?? response.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 3500 });
    }
}

function release(row) {
    confirm.require({
        message: `Release the settlement for ${row.order_number}?`,
        header: 'Release settlement',
        icon: 'pi pi-wallet',
        accept: async () => {
            try {
                await client.post(`/marketplace/orders/${row.id}/release-settlement`);
                toast.add({ severity: 'success', summary: 'Settlement released', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Release failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

async function releaseDue() {
    releasingDue.value = true;
    try {
        const response = await client.post('/marketplace/settlement/release-due');
        toast.add({
            severity: 'success',
            summary: `${response.data.released ?? 0} settlement(s) released`,
            life: 3000,
        });
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Release failed', detail: errorMessage(error), life: 3500 });
    } finally {
        releasingDue.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Marketplace orders</h1>
                <div class="page-desc">Every seller order, its payment state and the release of its earnings.</div>
            </div>
            <div v-if="canManage" class="page-actions">
                <Button label="Release due settlements" icon="pi pi-wallet" size="small" :loading="releasingDue" @click="releaseDue" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Order number or payment reference" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown v-model="filters.status" :options="statusOptions" option-label="label" option-value="value" placeholder="Status" show-clear @change="applyFilters" />
                <Dropdown v-model="filters.payment_status" :options="paymentOptions" option-label="label" option-value="value" placeholder="Payment" show-clear @change="applyFilters" />
                <Dropdown v-model="filters.settlement_status" :options="settlementOptions" option-label="label" option-value="value" placeholder="Settlement" show-clear @change="applyFilters" />
                <Button icon="pi pi-search" @click="applyFilters" />
            </div>

            <DataTable
                :value="orders"
                :loading="loading"
                data-key="id"
                paginator
                :rows="rows"
                :total-records="total"
                :first="first"
                :rows-per-page-options="[15, 30, 60]"
                @page="onPage"
            >
                <Column header="Order">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.order_number }}</div>
                            <div class="row-sub">{{ data.items?.length || 0 }} item(s)</div>
                        </div>
                    </template>
                </Column>
                <Column header="Buyer">
                    <template #body="{ data }">{{ data.buyer?.name || '—' }}</template>
                </Column>
                <Column header="Seller">
                    <template #body="{ data }">{{ data.seller?.name || '—' }}</template>
                </Column>
                <Column header="Total">
                    <template #body="{ data }">{{ money(data.total_amount) }}</template>
                </Column>
                <Column header="Payout">
                    <template #body="{ data }">{{ money(data.seller_payout_amount) }}</template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="severity(data.status)" />
                    </template>
                </Column>
                <Column header="Payment">
                    <template #body="{ data }">
                        <Tag :value="data.payment_status" :severity="data.payment_status === 'paid' ? 'success' : 'warn'" />
                    </template>
                </Column>
                <Column header="Settlement">
                    <template #body="{ data }">
                        <Tag :value="data.settlement_status" :severity="settlementSeverity(data.settlement_status)" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 120px">
                    <template #body="{ data }">
                        <div class="row" style="gap: 2px; flex-wrap: nowrap">
                            <Button icon="pi pi-eye" text rounded size="small" severity="secondary" v-tooltip.top="'View'" @click="openDetail(data)" />
                            <Button
                                v-if="canManage"
                                icon="pi pi-wallet"
                                text
                                rounded
                                size="small"
                                severity="success"
                                v-tooltip.top="'Release settlement'"
                                @click="release(data)"
                            />
                        </div>
                    </template>
                </Column>
                <template #empty>No orders yet.</template>
            </DataTable>
        </div>

        <Dialog v-model:visible="detailDialog" header="Order detail" modal :style="{ width: '640px' }">
            <div v-if="selected" class="stack" style="gap: 16px">
                <div class="spread">
                    <div>
                        <div class="card-title mb-0">{{ selected.order_number }}</div>
                        <div class="small muted">{{ selected.created_at }}</div>
                    </div>
                    <Tag :value="selected.status" :severity="severity(selected.status)" />
                </div>

                <div class="grid grid-2">
                    <div class="row-main">
                        <div class="row-sub">Buyer</div>
                        <div class="row-title">{{ selected.buyer?.name || '—' }}</div>
                    </div>
                    <div class="row-main">
                        <div class="row-sub">Seller</div>
                        <div class="row-title">{{ selected.seller?.name || '—' }}</div>
                    </div>
                </div>

                <div class="list-rows">
                    <div v-for="item in summary" :key="item.id" class="list-row">
                        <div class="row-main">
                            <div class="row-title">{{ item.product_name }}</div>
                            <div class="row-sub">{{ item.variation_name || 'Standard' }} · × {{ item.quantity }}</div>
                        </div>
                        <div class="row-title">{{ money(item.line_total) }}</div>
                    </div>
                </div>

                <div class="stack" style="gap: 6px">
                    <div class="spread"><span class="muted">Subtotal</span><span>{{ money(selected.subtotal) }}</span></div>
                    <div class="spread"><span class="muted">Discount</span><span>-{{ money(selected.discount_amount) }}</span></div>
                    <div class="spread"><span class="muted">Shipping</span><span>{{ money(selected.shipping_amount) }}</span></div>
                    <div class="spread"><span class="muted">Buyer fee</span><span>{{ money(selected.buyer_fee_amount) }}</span></div>
                    <div class="spread"><span class="muted">Seller fee</span><span>{{ money(selected.seller_fee_amount) }}</span></div>
                    <div class="spread"><span class="muted">Tax</span><span>{{ money(selected.tax_amount) }}</span></div>
                    <Divider />
                    <div class="spread"><strong>Total paid</strong><strong>{{ money(selected.total_amount) }}</strong></div>
                    <div class="spread"><strong>Seller payout</strong><strong>{{ money(selected.seller_payout_amount) }}</strong></div>
                </div>

                <div v-if="selected.settlement_due_at" class="small muted">
                    Settlement due {{ selected.settlement_due_at }}
                </div>
            </div>
        </Dialog>
    </div>
</template>
