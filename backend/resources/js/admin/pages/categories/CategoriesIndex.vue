<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const categories = ref([]);
const languages = ref([]);
const loading = ref(false);

const categoryDialog = ref(false);
const languageDialog = ref(false);
const editing = ref(null);
const saving = ref(false);
const errors = reactive({});

const categoryForm = reactive({ name: '', icon: '' });
const languageForm = reactive({ cate_name: '', status: true });

const canManage = auth.has('categories.manage');

async function load() {
    loading.value = true;
    try {
        const [categoryRes, languageRes] = await Promise.all([
            client.get('/categories'),
            client.get('/languages'),
        ]);
        categories.value = categoryRes.data.data;
        languages.value = languageRes.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

function openCategory(row = null) {
    editing.value = row;
    categoryForm.name = row?.name || '';
    categoryForm.icon = row?.icon || '';
    Object.keys(errors).forEach((key) => delete errors[key]);
    categoryDialog.value = true;
}

async function saveCategory() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;
    try {
        if (editing.value) {
            await client.put(`/categories/${editing.value.id}`, { ...categoryForm });
        } else {
            await client.post('/categories', { ...categoryForm });
        }
        toast.add({ severity: 'success', summary: 'Category saved', life: 2500 });
        categoryDialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

function removeCategory(row) {
    confirm.require({
        message: `Delete category "${row.name}"?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/categories/${row.id}`);
                toast.add({ severity: 'success', summary: 'Category deleted', life: 2000 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function openLanguage(row = null) {
    editing.value = row;
    languageForm.cate_name = row?.name || '';
    languageForm.status = row ? Boolean(row.status) : true;
    Object.keys(errors).forEach((key) => delete errors[key]);
    languageDialog.value = true;
}

async function saveLanguage() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;
    try {
        const payload = { cate_name: languageForm.cate_name, status: languageForm.status ? 1 : 0 };
        if (editing.value) {
            await client.put(`/languages/${editing.value.id}`, payload);
        } else {
            await client.post('/languages', payload);
        }
        toast.add({ severity: 'success', summary: 'Language saved', life: 2500 });
        languageDialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

function removeLanguage(row) {
    confirm.require({
        message: `Delete language "${row.name}"?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/languages/${row.id}`);
                toast.add({ severity: 'success', summary: 'Language deleted', life: 2000 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Categories &amp; languages</h1>
                <div class="page-desc">Organise songbooks by worship category and language group.</div>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="spread" style="margin-bottom: 14px">
                    <div>
                        <div class="card-title mb-0">Categories</div>
                        <div class="small muted">Thematic grouping</div>
                    </div>
                    <Button v-if="canManage" label="Add" icon="pi pi-plus" size="small" @click="openCategory()" />
                </div>
                <div class="list-rows">
                    <div v-for="row in categories" :key="row.id" class="list-row">
                        <div class="stat-icon tint-violet" style="width: 36px; height: 36px; font-size: 15px">
                            <i :class="row.icon || 'pi pi-tag'" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ row.name }}</div>
                            <div class="row-sub">{{ row.books_count }} songbook(s)</div>
                        </div>
                        <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                            <Button icon="pi pi-pencil" text rounded size="small" severity="secondary" @click="openCategory(row)" />
                            <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="removeCategory(row)" />
                        </div>
                    </div>
                    <div v-if="!categories.length" class="empty-state"><i class="pi pi-tags" /> No categories</div>
                </div>
            </div>

            <div class="card">
                <div class="spread" style="margin-bottom: 14px">
                    <div>
                        <div class="card-title mb-0">Languages</div>
                        <div class="small muted">Songbook language groups</div>
                    </div>
                    <Button v-if="canManage" label="Add" icon="pi pi-plus" size="small" @click="openLanguage()" />
                </div>
                <div class="list-rows">
                    <div v-for="row in languages" :key="row.id" class="list-row">
                        <div class="stat-icon tint-cyan" style="width: 36px; height: 36px; font-size: 15px">
                            <i class="pi pi-language" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ row.name }}</div>
                        </div>
                        <Tag :value="row.status ? 'Active' : 'Hidden'" :severity="row.status ? 'success' : 'warn'" />
                        <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                            <Button icon="pi pi-pencil" text rounded size="small" severity="secondary" @click="openLanguage(row)" />
                            <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="removeLanguage(row)" />
                        </div>
                    </div>
                    <div v-if="!languages.length" class="empty-state"><i class="pi pi-language" /> No languages</div>
                </div>
            </div>
        </div>

        <Dialog v-model:visible="categoryDialog" :header="editing ? 'Edit category' : 'Add category'" modal :style="{ width: '440px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Name</label>
                    <InputText v-model="categoryForm.name" :invalid="!!errors.name" />
                    <small v-if="errors.name" style="color: var(--danger)">{{ errors.name[0] }}</small>
                </div>
                <div class="auth-field">
                    <label>Icon class (optional)</label>
                    <InputText v-model="categoryForm.icon" placeholder="pi pi-star" />
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="categoryDialog = false" />
                <Button label="Save" icon="pi pi-check" :loading="saving" @click="saveCategory" />
            </template>
        </Dialog>

        <Dialog v-model:visible="languageDialog" :header="editing ? 'Edit language' : 'Add language'" modal :style="{ width: '440px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Language name</label>
                    <InputText v-model="languageForm.cate_name" :invalid="!!errors.cate_name" placeholder="e.g. മലയാളം" />
                    <small v-if="errors.cate_name" style="color: var(--danger)">{{ errors.cate_name[0] }}</small>
                </div>
                <div class="row">
                    <ToggleSwitch v-model="languageForm.status" input-id="lang_status" />
                    <label for="lang_status">Active</label>
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="languageDialog = false" />
                <Button label="Save" icon="pi pi-check" :loading="saving" @click="saveLanguage" />
            </template>
        </Dialog>
    </div>
</template>
