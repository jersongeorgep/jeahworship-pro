<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();

const products = ref([]);
const categories = ref([]);
const loading = ref(false);
const total = ref(0);
const first = ref(0);
const rows = ref(15);

const filters = reactive({
    search: '',
    status: null,
    category_id: null,
});

const statusOptions = [
    { label: 'Pending', value: 'pending' },
    { label: 'Approved', value: 'approved' },
    { label: 'Rejected', value: 'rejected' },
    { label: 'Suspended', value: 'suspended' },
];

const canManage = auth.has('marketplace.products.manage');

const rejectDialog = ref(false);
const rejecting = ref(null);
const rejectReason = ref('');
const saving = ref(false);

const productDialog = ref(false);
const editingProduct = ref(null);
const productForm = reactive({
    name: '',
    description: '',
    marketplace_category_id: null,
    price: 0,
    stock: 0,
    sku: '',
    brand: '',
    image: '',
});

const categoryDialog = ref(false);
const editingCategory = ref(null);
const categoryForm = reactive({ name: '', parent_id: null, position: 0, is_active: true });

function severity(status) {
    return {
        pending: 'warn',
        approved: 'success',
        rejected: 'danger',
        suspended: 'secondary',
    }[status] || 'info';
}

async function load() {
    loading.value = true;
    try {
        const response = await client.get('/marketplace/products', {
            params: {
                search: filters.search || undefined,
                status: filters.status || undefined,
                category_id: filters.category_id || undefined,
                per_page: rows.value,
                page: Math.floor(first.value / rows.value) + 1,
            },
        });

        products.value = response.data.data;
        total.value = response.data.total ?? response.data.data.length;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadCategories() {
    try {
        const response = await client.get('/marketplace/categories');
        categories.value = response.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Categories failed', detail: errorMessage(error), life: 3500 });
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
        await client.post(`/marketplace/products/${row.id}/approve`);
        toast.add({ severity: 'success', summary: 'Listing approved', life: 2500 });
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
        await client.post(`/marketplace/products/${rejecting.value.id}/reject`, { reason: rejectReason.value });
        toast.add({ severity: 'success', summary: 'Listing rejected', life: 2500 });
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
        await client.post(`/marketplace/products/${row.id}/suspend`, { reason: 'Suspended by an administrator.' });
        toast.add({ severity: 'success', summary: 'Listing suspended', life: 2500 });
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 3500 });
    }
}

function isOfficial(row) {
    return Boolean(row.seller?.is_official);
}

function openProduct(row = null) {
    editingProduct.value = row;
    productForm.name = row?.name || '';
    productForm.description = row?.description || '';
    productForm.marketplace_category_id = row?.marketplace_category?.id ?? null;
    productForm.price = row?.price ?? 0;
    productForm.stock = row?.stock ?? 0;
    productForm.sku = row?.sku || '';
    productForm.brand = row?.brand || '';
    productForm.image = row?.image || '';
    productDialog.value = true;
}

async function saveProduct() {
    if (!productForm.name.trim()) {
        toast.add({ severity: 'warn', summary: 'A name is required', life: 2500 });
        return;
    }

    saving.value = true;
    try {
        const payload = {
            name: productForm.name,
            description: productForm.description || null,
            marketplace_category_id: productForm.marketplace_category_id || null,
            price: Number(productForm.price) || 0,
            stock: Number(productForm.stock) || 0,
            sku: productForm.sku || null,
            brand: productForm.brand || null,
            image: productForm.image || null,
        };

        if (editingProduct.value) {
            await client.put(`/marketplace/products/${editingProduct.value.id}`, payload);
        } else {
            await client.post('/marketplace/products', payload);
        }

        toast.add({ severity: 'success', summary: 'Listing saved', life: 2500 });
        productDialog.value = false;
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

async function removeProduct(row) {
    try {
        await client.delete(`/marketplace/products/${row.id}`);
        toast.add({ severity: 'success', summary: 'Listing removed', life: 2500 });
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3500 });
    }
}

function openCategory(row = null) {
    editingCategory.value = row;
    categoryForm.name = row?.name || '';
    categoryForm.parent_id = row?.parent_id ?? null;
    categoryForm.position = row?.position ?? 0;
    categoryForm.is_active = row ? Boolean(row.is_active) : true;
    categoryDialog.value = true;
}

async function saveCategory() {
    saving.value = true;
    try {
        const payload = {
            name: categoryForm.name,
            parent_id: categoryForm.parent_id || null,
            position: Number(categoryForm.position) || 0,
            is_active: categoryForm.is_active,
        };

        if (editingCategory.value) {
            await client.put(`/marketplace/categories/${editingCategory.value.id}`, payload);
        } else {
            await client.post('/marketplace/categories', payload);
        }

        toast.add({ severity: 'success', summary: 'Category saved', life: 2500 });
        categoryDialog.value = false;
        await Promise.all([loadCategories(), load()]);
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

async function removeCategory(row) {
    try {
        await client.delete(`/marketplace/categories/${row.id}`);
        toast.add({ severity: 'success', summary: 'Category removed', life: 2500 });
        await Promise.all([loadCategories(), load()]);
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3500 });
    }
}

const categoryOptions = computed(() => categories.value.map((category) => ({ label: category.name, value: category.id })));

onMounted(() => {
    load();
    loadCategories();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Marketplace listings</h1>
                <div class="page-desc">Review, approve and suspend the listings the sellers published.</div>
            </div>
            <div class="page-actions">
                <Button v-if="canManage" label="Add own product" icon="pi pi-plus" size="small" @click="openProduct()" />
                <Button v-if="canManage" label="Add category" icon="pi pi-plus" size="small" outlined @click="openCategory()" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search listings" style="width: 100%" @keyup.enter="applyFilters" />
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
                <Dropdown
                    v-model="filters.category_id"
                    :options="categoryOptions"
                    option-label="label"
                    option-value="value"
                    placeholder="All categories"
                    show-clear
                    @change="applyFilters"
                />
                <Button label="Filter" icon="pi pi-filter" size="small" @click="applyFilters" />
            </div>

            <DataTable
                :value="products"
                :loading="loading"
                data-key="id"
                striped-rows
                paginator
                :rows="rows"
                :total-records="total"
                :first="first"
                :rows-per-page-options="[15, 30, 60]"
                @page="onPage"
            >
                <Column field="name" header="Listing">
                    <template #body="{ data }">
                        <div class="row-main">
                            <div class="row-title">{{ data.name }}</div>
                            <div class="row-sub">{{ data.sku || '—' }} · {{ data.brand || 'No brand' }}</div>
                        </div>
                    </template>
                </Column>
                <Column field="price" header="Price">
                    <template #body="{ data }">{{ Number(data.price).toFixed(2) }}</template>
                </Column>
                <Column field="stock" header="Stock" />
                <Column header="Seller">
                    <template #body="{ data }">
                        <div class="row" style="gap: 6px; align-items: center">
                            <span>{{ data.seller?.name || '—' }}</span>
                            <Tag v-if="isOfficial(data)" value="Official" severity="success" />
                        </div>
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="severity(data.status)" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 220px">
                    <template #body="{ data }">
                        <div v-if="canManage" class="row" style="gap: 4px; flex-wrap: nowrap">
                            <template v-if="isOfficial(data)">
                                <Button
                                    icon="pi pi-pencil"
                                    text
                                    rounded
                                    size="small"
                                    severity="secondary"
                                    v-tooltip.top="'Edit listing'"
                                    @click="openProduct(data)"
                                />
                                <Button
                                    icon="pi pi-trash"
                                    text
                                    rounded
                                    size="small"
                                    severity="danger"
                                    v-tooltip.top="'Delete listing'"
                                    @click="removeProduct(data)"
                                />
                            </template>
                            <template v-else>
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
                            </template>
                        </div>
                    </template>
                </Column>
                <template #empty>No listings yet.</template>
            </DataTable>
        </div>

        <div class="card">
            <div class="card-title">Categories</div>
            <div class="list-rows">
                <div v-for="category in categories" :key="category.id" class="list-row">
                    <div class="stat-icon tint-cyan" style="width: 36px; height: 36px; font-size: 15px">
                        <i class="pi pi-tag" />
                    </div>
                    <div class="row-main">
                        <div class="row-title">{{ category.name }}</div>
                        <div class="row-sub">Position {{ category.position }}</div>
                    </div>
                    <Tag :value="category.is_active ? 'Active' : 'Hidden'" :severity="category.is_active ? 'success' : 'warn'" />
                    <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                        <Button icon="pi pi-pencil" text rounded size="small" severity="secondary" @click="openCategory(category)" />
                        <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="removeCategory(category)" />
                    </div>
                </div>
                <div v-if="!categories.length" class="empty-state"><i class="pi pi-tags" /> No categories</div>
            </div>
        </div>

        <Dialog v-model:visible="productDialog" :header="editingProduct ? 'Edit official listing' : 'Add Jeah Worship product'" modal :style="{ width: '560px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Name</label>
                    <InputText v-model="productForm.name" placeholder="Jeah Worship Hymnal" />
                </div>
                <div class="auth-field">
                    <label>Description</label>
                    <Textarea v-model="productForm.description" rows="3" auto-resize />
                </div>
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Price</label>
                        <InputText v-model="productForm.price" type="number" min="0" step="0.01" />
                    </div>
                    <div class="auth-field">
                        <label>Stock</label>
                        <InputText v-model="productForm.stock" type="number" min="0" />
                    </div>
                    <div class="auth-field">
                        <label>SKU</label>
                        <InputText v-model="productForm.sku" />
                    </div>
                    <div class="auth-field">
                        <label>Brand</label>
                        <InputText v-model="productForm.brand" />
                    </div>
                </div>
                <div class="auth-field">
                    <label>Category</label>
                    <Dropdown
                        v-model="productForm.marketplace_category_id"
                        :options="categoryOptions"
                        option-label="label"
                        option-value="value"
                        placeholder="Uncategorised"
                        show-clear
                    />
                </div>
                <div class="auth-field">
                    <label>Image URL</label>
                    <InputText v-model="productForm.image" placeholder="https://…" />
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="productDialog = false" />
                <Button label="Save listing" icon="pi pi-check" :loading="saving" @click="saveProduct" />
            </template>
        </Dialog>

        <Dialog v-model:visible="rejectDialog" header="Reject listing" modal :style="{ width: '460px' }">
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

        <Dialog v-model:visible="categoryDialog" :header="editingCategory ? 'Edit category' : 'Add category'" modal :style="{ width: '460px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Name</label>
                    <InputText v-model="categoryForm.name" />
                </div>
                <div class="auth-field">
                    <label>Parent category</label>
                    <Dropdown
                        v-model="categoryForm.parent_id"
                        :options="categoryOptions"
                        option-label="label"
                        option-value="value"
                        placeholder="Top level"
                        show-clear
                    />
                </div>
                <div class="auth-field">
                    <label>Position</label>
                    <InputText v-model="categoryForm.position" type="number" />
                </div>
                <div class="row">
                    <ToggleSwitch v-model="categoryForm.is_active" input-id="category_active" />
                    <label for="category_active">Active</label>
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="categoryDialog = false" />
                <Button label="Save" icon="pi pi-check" :loading="saving" @click="saveCategory" />
            </template>
        </Dialog>
    </div>
</template>
