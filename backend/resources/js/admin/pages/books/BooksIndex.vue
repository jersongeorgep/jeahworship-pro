<script setup>
import { onMounted, reactive, ref } from 'vue';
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
const languages = ref([]);
const dialog = ref(false);
const editing = ref(null);
const saving = ref(false);
const errors = reactive({});

const filters = reactive({ search: '', language_id: null, page: 1, per_page: 15 });

const form = reactive({ books_name: '', cate_id: null, description: '', cover_img: '', status: true });

const canManage = auth.has('books.manage');

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/songbooks', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadLanguages() {
    try {
        const { data } = await client.get('/languages');
        languages.value = data.data.map((language) => ({ label: language.name, value: language.id }));
    } catch {
        languages.value = [];
    }
}

function openCreate() {
    editing.value = null;
    Object.assign(form, { books_name: '', cate_id: null, description: '', cover_img: '', status: true });
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

function openEdit(row) {
    editing.value = row;
    Object.assign(form, {
        books_name: row.books_name,
        cate_id: row.cate_id,
        description: row.description || '',
        cover_img: row.cover_img || '',
        status: Boolean(row.status),
    });
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;
    try {
        const payload = clean({ ...form, status: form.status ? 1 : 0 });
        if (editing.value) {
            await client.put(`/songbooks/${editing.value.id}`, payload);
            toast.add({ severity: 'success', summary: 'Songbook updated', life: 2500 });
        } else {
            await client.post('/songbooks', payload);
            toast.add({ severity: 'success', summary: 'Songbook created', life: 2500 });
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

function remove(row) {
    confirm.require({
        message: `Delete songbook "${row.books_name}"?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/songbooks/${row.id}`);
                toast.add({ severity: 'success', summary: 'Songbook deleted', life: 2500 });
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

onMounted(() => {
    load();
    loadLanguages();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Songbooks</h1>
                <div class="page-desc">Collections of songs grouped by language.</div>
            </div>
            <div class="page-actions">
                <Button v-if="canManage" label="Add songbook" icon="pi pi-plus" @click="openCreate" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search songbooks…" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown v-model="filters.language_id" :options="languages" option-label="label" option-value="value" placeholder="All languages" show-clear @change="applyFilters" />
                <Button icon="pi pi-search" @click="applyFilters" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="Songbook">
                    <template #body="{ data }">
                        <div style="font-weight: 600">{{ data.books_name }}</div>
                        <div class="small muted">{{ data.description || 'No description' }}</div>
                    </template>
                </Column>
                <Column header="Language">
                    <template #body="{ data }">
                        <Tag :value="data.language?.cate_name || '—'" severity="info" />
                    </template>
                </Column>
                <Column header="Category">
                    <template #body="{ data }">
                        <Tag v-if="data.category?.name" :value="data.category.name" severity="secondary" />
                        <span v-else class="small muted">—</span>
                    </template>
                </Column>
                <Column header="Songs">
                    <template #body="{ data }">
                        <Tag :value="data.chapters_count" severity="success" />
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status ? 'Active' : 'Hidden'" :severity="data.status ? 'success' : 'warn'" />
                    </template>
                </Column>
                <Column v-if="canManage" header="" style="width: 110px; text-align: right">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; justify-content: flex-end; flex-wrap: nowrap">
                            <Button icon="pi pi-pencil" text rounded severity="secondary" @click="openEdit(data)" />
                            <Button icon="pi pi-trash" text rounded severity="danger" @click="remove(data)" />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="empty-state"><i class="pi pi-book" /> No songbooks found</div>
                </template>
            </DataTable>
        </div>

        <Dialog v-model:visible="dialog" :header="editing ? 'Edit songbook' : 'Add songbook'" modal :style="{ width: '520px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Name</label>
                    <InputText v-model="form.books_name" :invalid="!!errors.books_name" />
                    <small v-if="errors.books_name" style="color: var(--danger)">{{ errors.books_name[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Language</label>
                    <Dropdown v-model="form.cate_id" :options="languages" option-label="label" option-value="value" placeholder="Select language" :invalid="!!errors.cate_id" />
                    <small v-if="errors.cate_id" style="color: var(--danger)">{{ errors.cate_id[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Cover image filename</label>
                    <InputText v-model="form.cover_img" placeholder="Books.png" />
                </div>
                <div class="auth-field">
                    <label>Description</label>
                    <Textarea v-model="form.description" rows="3" auto-resize />
                </div>
                <div class="row">
                    <ToggleSwitch v-model="form.status" input-id="book_status" />
                    <label for="book_status">Active</label>
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="dialog = false" />
                <Button :label="editing ? 'Save changes' : 'Create'" icon="pi pi-check" :loading="saving" @click="save" />
            </template>
        </Dialog>
    </div>
</template>
