<script setup>
import { reactive, ref, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();

const reports = ref([]);
const reviews = ref([]);
const reportsLoading = ref(false);
const reviewsLoading = ref(false);
const tab = ref('reports');

const reportFilters = reactive({ status: null });
const reviewFilters = reactive({ status: null });

const reportStatusOptions = ['open', 'reviewing', 'resolved', 'dismissed']
    .map((value) => ({ label: value, value }));
const reviewStatusOptions = ['pending', 'approved', 'rejected']
    .map((value) => ({ label: value, value }));

const canManage = auth.has('marketplace.reports.manage');

const resolveDialog = ref(false);
const resolving = ref(null);
const resolveForm = reactive({ status: 'resolved', resolution: '' });
const saving = ref(false);

function reportSeverity(status) {
    return {
        open: 'danger',
        reviewing: 'warn',
        resolved: 'success',
        dismissed: 'secondary',
    }[status] || 'info';
}

function reviewSeverity(status) {
    return {
        pending: 'warn',
        approved: 'success',
        rejected: 'danger',
    }[status] || 'info';
}

async function loadReports() {
    reportsLoading.value = true;
    try {
        const response = await client.get('/marketplace/reports', {
            params: { status: reportFilters.status || undefined, per_page: 50 },
        });
        reports.value = response.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        reportsLoading.value = false;
    }
}

async function loadReviews() {
    reviewsLoading.value = true;
    try {
        const response = await client.get('/marketplace/reviews', {
            params: { status: reviewFilters.status || undefined, per_page: 50 },
        });
        reviews.value = response.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        reviewsLoading.value = false;
    }
}

function openResolve(row) {
    resolving.value = row;
    resolveForm.status = row.status === 'open' ? 'reviewing' : 'resolved';
    resolveForm.resolution = row.resolution || '';
    resolveDialog.value = true;
}

async function submitResolve() {
    saving.value = true;
    try {
        await client.post(`/marketplace/reports/${resolving.value.id}/resolve`, { ...resolveForm });
        toast.add({ severity: 'success', summary: 'Report updated', life: 2500 });
        resolveDialog.value = false;
        await loadReports();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

async function moderate(review, status) {
    try {
        await client.post(`/marketplace/reviews/${review.id}/moderate`, { status });
        toast.add({ severity: 'success', summary: `Review ${status}`, life: 2500 });
        await loadReviews();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    }
}

onMounted(() => {
    loadReports();
    loadReviews();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Moderation</h1>
                <div class="page-desc">Resolve the reports raised by buyers and moderate product reviews.</div>
            </div>
        </div>

        <div class="card">
            <Tabs v-model:value="tab">
                <TabList>
                    <Tab value="reports">Product reports</Tab>
                    <Tab value="reviews">Reviews</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="reports">
                        <div class="table-toolbar">
                            <Dropdown v-model="reportFilters.status" :options="reportStatusOptions" option-label="label" option-value="value" placeholder="All statuses" show-clear @change="loadReports" />
                            <Button icon="pi pi-refresh" @click="loadReports" />
                        </div>

                        <DataTable :value="reports" :loading="reportsLoading" data-key="id">
                            <Column header="Product">
                                <template #body="{ data }">
                                    <div class="row-main">
                                        <div class="row-title">{{ data.product_name || '—' }}</div>
                                        <div class="row-sub">#{{ data.product_id }}</div>
                                    </div>
                                </template>
                            </Column>
                            <Column header="Reported by">
                                <template #body="{ data }">{{ data.reporter_name || '—' }}</template>
                            </Column>
                            <Column header="Reason">
                                <template #body="{ data }">
                                    <div class="row-main">
                                        <div class="row-title">{{ data.reason }}</div>
                                        <div class="row-sub">{{ data.details || '—' }}</div>
                                    </div>
                                </template>
                            </Column>
                            <Column header="Status">
                                <template #body="{ data }">
                                    <Tag :value="data.status" :severity="reportSeverity(data.status)" />
                                </template>
                            </Column>
                            <Column header="Resolution">
                                <template #body="{ data }">{{ data.resolution || '—' }}</template>
                            </Column>
                            <Column header="Actions" style="width: 100px">
                                <template #body="{ data }">
                                    <Button v-if="canManage" label="Review" icon="pi pi-flag" text size="small" @click="openResolve(data)" />
                                </template>
                            </Column>
                            <template #empty>No reports.</template>
                        </DataTable>
                    </TabPanel>

                    <TabPanel value="reviews">
                        <div class="table-toolbar">
                            <Dropdown v-model="reviewFilters.status" :options="reviewStatusOptions" option-label="label" option-value="value" placeholder="All statuses" show-clear @change="loadReviews" />
                            <Button icon="pi pi-refresh" @click="loadReviews" />
                        </div>

                        <DataTable :value="reviews" :loading="reviewsLoading" data-key="id">
                            <Column header="Product">
                                <template #body="{ data }">
                                    <div class="row-main">
                                        <div class="row-title">{{ data.product_name || '—' }}</div>
                                        <div class="row-sub">{{ data.user_name || 'Anonymous' }}</div>
                                    </div>
                                </template>
                            </Column>
                            <Column header="Rating">
                                <template #body="{ data }">
                                    <span v-for="n in 5" :key="n">
                                        <i :class="n <= data.rating ? 'pi pi-star-fill' : 'pi pi-star'" style="font-size: 12px" />
                                    </span>
                                </template>
                            </Column>
                            <Column header="Review">
                                <template #body="{ data }">
                                    <div class="row-main">
                                        <div class="row-title">{{ data.title || '—' }}</div>
                                        <div class="row-sub">{{ data.body || '—' }}</div>
                                    </div>
                                </template>
                            </Column>
                            <Column header="Status">
                                <template #body="{ data }">
                                    <Tag :value="data.status" :severity="reviewSeverity(data.status)" />
                                </template>
                            </Column>
                            <Column header="Actions" style="width: 120px">
                                <template #body="{ data }">
                                    <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                                        <Button icon="pi pi-check" text rounded size="small" severity="success" v-tooltip.top="'Approve'" @click="moderate(data, 'approved')" />
                                        <Button icon="pi pi-times" text rounded size="small" severity="danger" v-tooltip.top="'Reject'" @click="moderate(data, 'rejected')" />
                                    </div>
                                </template>
                            </Column>
                            <template #empty>No reviews.</template>
                        </DataTable>
                    </TabPanel>
                </TabPanels>
            </Tabs>
        </div>

        <Dialog v-model:visible="resolveDialog" header="Update report" modal :style="{ width: '480px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Status</label>
                    <Dropdown v-model="resolveForm.status" :options="reportStatusOptions" option-label="label" option-value="value" />
                </div>
                <div class="auth-field">
                    <label>Resolution</label>
                    <Textarea v-model="resolveForm.resolution" rows="4" auto-resize />
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="resolveDialog = false" />
                <Button label="Save" icon="pi pi-check" :loading="saving" @click="submitResolve" />
            </template>
        </Dialog>
    </div>
</template>
