<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';

const toast = useToast();
const confirm = useConfirm();

const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const uploading = ref(false);
const aiConfigured = ref(false);
const ocrDriver = ref(null);
const allowedTypes = ref([]);
const maxSizeKb = ref(20480);
const fileInput = ref(null);
const dragOver = ref(false);

const filters = reactive({ search: '', status: null, page: 1, per_page: 15 });

const viewDialog = ref(false);
const activeDoc = ref(null);

const applyDialog = ref(false);
const books = ref([]);
const applyForm = reactive({ target_type: 'song', target_id: null, field: 'chapter', song_id: null });
const songs = ref([]);
const songsLoading = ref(false);

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/ai/ocr', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadStatus() {
    try {
        const { data } = await client.get('/ai/status');
        aiConfigured.value = data.ocr?.configured ?? data.configured;
        ocrDriver.value = data.ocr?.driver ?? null;
        allowedTypes.value = data.ocr.allowed_types;
        maxSizeKb.value = data.ocr.max_size_kb;
    } catch {
        /* non critical */
    }
}

async function loadBooks() {
    try {
        const { data } = await client.get('/songbooks/options');
        books.value = data.data;
    } catch {
        books.value = [];
    }
}

async function pickFile() {
    fileInput.value?.click();
}

async function onFileChange(event) {
    const file = event.target.files?.[0];
    if (file) await upload(file);
    event.target.value = '';
}

async function onDrop(event) {
    dragOver.value = false;
    const file = event.dataTransfer?.files?.[0];
    if (file) await upload(file);
}

async function upload(file) {
    uploading.value = true;
    const formData = new FormData();
    formData.append('file', file);

    try {
        const { data } = await client.post('/ai/ocr', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.add({ severity: 'success', summary: 'OCR complete', detail: `${file.name} processed.`, life: 3500 });
        await load();
        if (data.status === 'completed') {
            activeDoc.value = data;
            viewDialog.value = true;
        }
    } catch (error) {
        toast.add({ severity: 'error', summary: 'OCR failed', detail: errorMessage(error), life: 5000 });
        await load();
    } finally {
        uploading.value = false;
    }
}

function view(row) {
    activeDoc.value = row;
    viewDialog.value = true;
}

async function openApply(row) {
    activeDoc.value = row;
    applyForm.target_type = 'song';
    applyForm.target_id = null;
    applyForm.field = 'chapter';
    applyForm.song_id = null;
    applyDialog.value = true;
    await loadBooks();
}

async function loadSongs() {
    if (!applyForm.song_id) {
        songs.value = [];
        return;
    }
    songsLoading.value = true;
    try {
        const { data } = await client.get('/songs', { params: { book_id: applyForm.song_id, per_page: 100 } });
        songs.value = data.data.map((song) => ({ label: `#${song.chapter_number} · ${song.chapter_title}`, value: song.id }));
    } catch {
        songs.value = [];
    } finally {
        songsLoading.value = false;
    }
}

async function apply() {
    try {
        await client.post(`/ai/ocr/${activeDoc.value.id}/apply`, {
            target_type: applyForm.target_type,
            target_id: applyForm.target_id,
            field: applyForm.field,
        });
        toast.add({ severity: 'success', summary: 'Applied', detail: 'Extracted text written to the song.', life: 3000 });
        applyDialog.value = false;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Apply failed', detail: errorMessage(error), life: 4000 });
    }
}

function remove(row) {
    confirm.require({
        message: `Delete ${row.original_name}?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/ai/ocr/${row.id}`);
                toast.add({ severity: 'success', summary: 'Document deleted', life: 2000 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function statusSeverity(status) {
    return { completed: 'success', failed: 'danger', processing: 'warn', pending: 'secondary' }[status] || 'secondary';
}

function applyFilters() {
    filters.page = 1;
    load();
}

onMounted(() => {
    load();
    loadStatus();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>OCR documents</h1>
                <div class="page-desc">Upload PDFs or images — AI extracts the text so you can attach it to songs.</div>
            </div>
            <div class="page-actions">
                <Button label="Upload file" icon="pi pi-upload" :loading="uploading" @click="pickFile" />
                <input ref="fileInput" type="file" hidden :accept="allowedTypes.map((type) => `.${type}`).join(',')" @change="onFileChange" />
            </div>
        </div>

        <Message v-if="!aiConfigured" severity="warn" :closable="false">
            OCR is not configured. Add <b>OCR_SPACE_API_KEY</b> (free at ocr.space) or <b>OPENAI_API_KEY</b> to your backend <b>.env</b>.
        </Message>

        <div
            class="ocr-dropzone"
            :class="{ dragover: dragOver }"
            @click="pickFile"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop.prevent="onDrop"
        >
            <i class="pi pi-cloud-upload" />
            <div style="font-weight: 600">Drop a PDF or image here, or click to browse</div>
            <div class="small">
                Supported: {{ allowedTypes.join(', ') }} · up to {{ Math.round(maxSizeKb / 1024) }} MB
            </div>
            <ProgressBar v-if="uploading" mode="indeterminate" style="max-width: 280px; margin: 14px auto 0" />
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search file name…" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown
                    v-model="filters.status"
                    :options="['pending', 'processing', 'completed', 'failed'].map((value) => ({ label: value, value }))"
                    option-label="label"
                    option-value="value"
                    placeholder="Any status"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-refresh" severity="secondary" outlined @click="load" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="Document">
                    <template #body="{ data }">
                        <div class="row" style="gap: 10px; flex-wrap: nowrap">
                            <div class="stat-icon tint-violet" style="width: 36px; height: 36px; font-size: 15px">
                                <i :class="data.mime_type?.includes('pdf') ? 'pi pi-file-pdf' : 'pi pi-image'" />
                            </div>
                            <div>
                                <div style="font-weight: 600">{{ data.original_name }}</div>
                                <div class="small muted">{{ (data.size / 1024).toFixed(1) }} KB · {{ data.user?.name }}</div>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="statusSeverity(data.status)" />
                    </template>
                </Column>
                <Column header="Text">
                    <template #body="{ data }">
                        <span v-if="data.extracted_text" class="small muted">{{ data.extracted_text.slice(0, 60) }}…</span>
                        <span v-else class="small muted">—</span>
                    </template>
                </Column>
                <Column header="Uploaded">
                    <template #body="{ data }">{{ new Date(data.created_at).toLocaleString() }}</template>
                </Column>
                <Column header="" style="width: 170px; text-align: right">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; justify-content: flex-end; flex-wrap: nowrap">
                            <Button icon="pi pi-eye" text rounded severity="secondary" v-tooltip.top="'View text'" @click="view(data)" />
                            <Button
                                icon="pi pi-arrow-down"
                                text
                                rounded
                                severity="help"
                                :disabled="data.status !== 'completed'"
                                v-tooltip.top="'Apply to song'"
                                @click="openApply(data)"
                            />
                            <Button icon="pi pi-trash" text rounded severity="danger" v-tooltip.top="'Delete'" @click="remove(data)" />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="empty-state"><i class="pi pi-file" /> No documents uploaded yet</div>
                </template>
            </DataTable>

            <div class="spread" style="margin-top: 14px">
                <span class="small muted">{{ total }} document(s)</span>
                <Paginator
                    :first="(filters.page - 1) * filters.per_page"
                    :rows="filters.per_page"
                    :total-records="total"
                    template="PrevPageLink CurrentPageReport NextPageLink"
                    @page="(event) => { filters.page = event.page + 1; load(); }"
                />
            </div>
        </div>

        <Dialog v-model:visible="viewDialog" :header="activeDoc?.original_name" modal :style="{ width: '680px' }">
            <div class="row small muted" style="margin-bottom: 10px">
                <Tag :value="activeDoc?.mime_type" severity="secondary" />
                <Tag :value="activeDoc?.status" :severity="statusSeverity(activeDoc?.status)" />
            </div>
            <div class="translation-body">{{ activeDoc?.extracted_text || 'No text extracted.' }}</div>
            <template #footer>
                <Button
                    v-if="activeDoc?.status === 'completed'"
                    label="Apply to song"
                    icon="pi pi-arrow-down"
                    @click="viewDialog = false; openApply(activeDoc)"
                />
                <Button label="Close" text severity="secondary" @click="viewDialog = false" />
            </template>
        </Dialog>

        <Dialog v-model:visible="applyDialog" header="Apply extracted text" modal :style="{ width: '520px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Songbook</label>
                    <Dropdown
                        v-model="applyForm.song_id"
                        :options="books"
                        option-label="name"
                        option-value="id"
                        placeholder="Select a songbook"
                        filter
                        @change="loadSongs"
                    />
                </div>
                <div class="auth-field">
                    <label>Song</label>
                    <Dropdown
                        v-model="applyForm.target_id"
                        :options="songs"
                        option-label="label"
                        option-value="value"
                        placeholder="Select a song"
                        filter
                        :loading="songsLoading"
                    />
                </div>
                <div class="auth-field">
                    <label>Append text to field</label>
                    <Dropdown
                        v-model="applyForm.field"
                        :options="[{ label: 'Lyrics (chapter)', value: 'chapter' }, { label: 'Title (chapter_title)', value: 'chapter_title' }]"
                        option-label="label"
                        option-value="value"
                    />
                </div>
                <Message severity="info" :closable="false">
                    The extracted text will be appended to the selected song.
                </Message>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="applyDialog = false" />
                <Button label="Apply" icon="pi pi-check" :disabled="!applyForm.target_id" @click="apply" />
            </template>
        </Dialog>
    </div>
</template>
