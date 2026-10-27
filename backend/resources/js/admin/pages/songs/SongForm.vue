<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const route = useRoute();
const router = useRouter();
const toast = useToast();
const confirm = useConfirm();
const auth = useAuthStore();

const isEdit = computed(() => Boolean(route.params.id));
const songId = computed(() => route.params.id);

const saving = ref(false);
const loading = ref(false);
const books = ref([]);
const errors = reactive({});

const form = reactive({
    book_id: null,
    chapter_number: null,
    chapter_title: '',
    chapter: '',
    status: true,
    orders: 0,
});

const translations = ref([]);
const aiLanguages = ref([]);
const aiConfigured = ref(false);
const generateDialog = ref(false);
const selectedLanguages = ref([]);
const generateMode = ref('both');
const generating = ref(false);

const convertDialog = ref(false);
const convertTargets = ref([]);
const convertBookId = ref(null);
const converting = ref(false);
const convertResults = ref([]);

const audioUrl = ref(null);
const audioHasFile = ref(false);
const audioUploading = ref(false);
const audioUrlDialog = ref(false);
const audioUrlInput = ref('');
const audioFileInput = ref(null);
const pendingAudioFile = ref(null);
const pendingAudioUrl = ref(null);
const pendingAudioPreview = ref(null);

const previewDialog = ref(false);
const previewRow = ref(null);
const previewBody = ref('');

const ocrDialog = ref(false);
const ocrUploading = ref(false);
const ocrPreviewUrl = ref(null);
const ocrText = ref('');
const ocrFileName = ref('');
const ocrCameraInput = ref(null);
const ocrFileInput = ref(null);

const modeOptions = [
    { label: 'Translate', value: 'translation' },
    { label: 'Romanize', value: 'romanization' },
    { label: 'Both', value: 'both' },
];

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function loadBooks() {
    const { data } = await client.get('/songbooks/options');
    books.value = data.data;
}

async function loadAiLanguages() {
    try {
        const { data } = await client.get('/ai/languages');
        aiLanguages.value = data.data;
        aiConfigured.value = data.configured;
    } catch {
        aiLanguages.value = [];
    }
}

async function loadSong() {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const { data } = await client.get(`/songs/${songId.value}`);
        Object.assign(form, {
            book_id: data.book_id,
            chapter_number: data.chapter_number,
            chapter_title: data.chapter_title,
            chapter: htmlToText(data.chapter),
            status: Boolean(data.status),
            orders: data.orders,
        });
        translations.value = data.translations || [];
        audioUrl.value = data.audio_url || null;
        audioHasFile.value = Boolean(data.audio_url);
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function suggestNumber() {
    if (!form.book_id) return;
    try {
        const { data } = await client.get('/songs/next-number', { params: { book_id: form.book_id } });
        form.chapter_number = data.chapter_number;
    } catch {
        /* optional */
    }
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;
    try {
        const payload = clean({ ...form, status: form.status ? 1 : 0 });
        if (isEdit.value) {
            await client.put(`/songs/${songId.value}`, payload);
            toast.add({ severity: 'success', summary: 'Song updated', life: 2500 });
            await loadSong();
        } else {
            const { data } = await client.post('/songs', payload);
            toast.add({ severity: 'success', summary: 'Song created', life: 2500 });

            let attached = true;
            if (pendingAudioFile.value) {
                attached = await attachPendingAudio(data.id, { file: pendingAudioFile.value });
            } else if (pendingAudioUrl.value) {
                attached = await attachPendingAudio(data.id, { url: pendingAudioUrl.value });
            }
            if (attached) {
                clearPendingAudio();
                router.push({ name: 'song-edit', params: { id: data.id } });
            }
        }
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

function openGenerate() {
    selectedLanguages.value = translations.value.map((translation) => translation.language_code);
    generateDialog.value = true;
}

function openConvert() {
    convertTargets.value = [];
    convertBookId.value = form.book_id ?? null;
    convertResults.value = [];
    convertDialog.value = true;
}

async function convertScripts() {
    if (!convertTargets.value.length) {
        toast.add({ severity: 'warn', summary: 'Pick at least one target script', life: 2500 });
        return;
    }
    if (!convertBookId.value) {
        toast.add({ severity: 'warn', summary: 'Choose a destination songbook', life: 2500 });
        return;
    }

    converting.value = true;
    convertResults.value = [];
    try {
        const { data } = await client.post(`/ai/songs/${songId.value}/convert-scripts`, {
            targets: convertTargets.value,
            book_id: convertBookId.value,
        });
        convertResults.value = data.created || [];
        toast.add({ severity: 'success', summary: 'Script versions created', detail: data.message, life: 4000 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Conversion failed', detail: errorMessage(error), life: 6000 });
    } finally {
        converting.value = false;
    }
}

function openCreatedSong(row) {
    convertDialog.value = false;
    router.push({ name: 'song-edit', params: { id: row.id } });
}

async function generate() {
    if (!selectedLanguages.value.length) {
        toast.add({ severity: 'warn', summary: 'Pick at least one language', life: 2500 });
        return;
    }
    generating.value = true;
    try {
        const { data } = await client.post(`/ai/songs/${songId.value}/generate`, {
            languages: selectedLanguages.value,
            mode: generateMode.value,
        });
        translations.value = data.translations;
        generateDialog.value = false;
        toast.add({ severity: 'success', summary: 'AI generation complete', detail: data.message, life: 3500 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Generation failed', detail: errorMessage(error), life: 5000 });
    } finally {
        generating.value = false;
    }
}

async function regenerate() {
    confirming();
    async function run() {
        generating.value = true;
        try {
            const { data } = await client.post(`/ai/songs/${songId.value}/regenerate`);
            translations.value = data.translations;
            toast.add({ severity: 'success', summary: 'Regenerated', detail: data.message, life: 3000 });
        } catch (error) {
            toast.add({ severity: 'error', summary: 'Regeneration failed', detail: errorMessage(error), life: 5000 });
        } finally {
            generating.value = false;
        }
    }

    if (translations.value.length) {
        confirm.require({
            message: 'Regenerate all existing translations with the AI model?',
            header: 'Regenerate translations',
            icon: 'pi pi-refresh',
            accept: run,
        });
    }
}

function preview(row) {
    previewRow.value = row;
    previewBody.value = row.body;
    previewDialog.value = true;
}

async function savePreview() {
    try {
        const { data } = await client.put(`/ai/songs/${songId.value}/translations/${previewRow.value.id}`, {
            title: previewRow.value.title,
            body: previewBody.value,
        });
        translations.value = data.translations;
        previewDialog.value = false;
        toast.add({ severity: 'success', summary: 'Translation saved', life: 2000 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3000 });
    }
}

function removeTranslation(row) {
    confirm.require({
        message: `Delete the ${row.language_name} ${row.type}?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                const { data } = await client.delete(`/ai/songs/${songId.value}/translations/${row.id}`);
                translations.value = data.translations;
                toast.add({ severity: 'success', summary: 'Translation deleted', life: 2000 });
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function htmlToText(html) {
    if (!html) return '';
    const normalized = String(html)
        .replace(/<\s*br\s*\/?\s*>/gi, '\n')
        .replace(/<\/\s*(p|div|li|h[1-6]|tr)\s*>/gi, '\n')
        .replace(/<\s*li[^>]*>/gi, '• ')
        .replace(/<\/\s*(td|th)\s*>/gi, '\t');

    const div = document.createElement('div');
    div.innerHTML = normalized;

    return (div.textContent || '')
        .replace(/\n{3,}/g, '\n\n')
        .replace(/[ \t]+\n/g, '\n')
        .trim();
}

function plainText(html) {
    return htmlToText(html);
}

function pickAudioFile() {
    audioFileInput.value?.click();
}

async function onAudioFileChosen(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    if (!isEdit.value) {
        pendingAudioFile.value = file;
        pendingAudioUrl.value = null;
        if (pendingAudioPreview.value) URL.revokeObjectURL(pendingAudioPreview.value);
        pendingAudioPreview.value = URL.createObjectURL(file);
        return;
    }

    await uploadAudio(file);
}

async function attachPendingAudio(id, { file, url }) {
    try {
        if (file) {
            const formData = new FormData();
            formData.append('file', file);
            await client.post(`/songs/${id}/audio`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
        } else if (url) {
            await client.post(`/songs/${id}/audio-url`, { audio_url: url });
        }
        return true;
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({
            severity: 'warn',
            summary: 'Song saved, audio not attached',
            detail: errorMessage(error, 'Attach the audio from the edit screen.'),
            life: 6000,
        });
        return false;
    }
}

async function uploadAudio(file) {
    const formData = new FormData();
    formData.append('file', file);

    audioUploading.value = true;
    try {
        const { data } = await client.post(`/songs/${songId.value}/audio`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        audioUrl.value = data.song.audio_url;
        audioHasFile.value = true;
        toast.add({ severity: 'success', summary: 'Audio attached', life: 2500 });
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Upload failed', detail: errorMessage(error), life: 5000 });
    } finally {
        audioUploading.value = false;
    }
}

function openAudioUrlDialog() {
    audioUrlInput.value = '';
    audioUrlDialog.value = true;
}

async function saveAudioUrl() {
    if (!audioUrlInput.value) return;

    if (!isEdit.value) {
        pendingAudioUrl.value = audioUrlInput.value;
        pendingAudioFile.value = null;
        if (pendingAudioPreview.value) URL.revokeObjectURL(pendingAudioPreview.value);
        pendingAudioPreview.value = null;
        audioUrlDialog.value = false;
        toast.add({ severity: 'success', summary: 'Audio URL set', detail: 'It will be attached when you save the song.', life: 3000 });
        return;
    }

    try {
        const { data } = await client.post(`/songs/${songId.value}/audio-url`, { audio_url: audioUrlInput.value });
        audioUrl.value = data.song.audio_url;
        audioHasFile.value = true;
        audioUrlDialog.value = false;
        toast.add({ severity: 'success', summary: 'Audio URL attached', life: 2500 });
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Could not attach URL', detail: errorMessage(error), life: 5000 });
    }
}

function clearPendingAudio() {
    if (pendingAudioPreview.value) URL.revokeObjectURL(pendingAudioPreview.value);
    pendingAudioPreview.value = null;
    pendingAudioFile.value = null;
    pendingAudioUrl.value = null;
}

function removeAudio() {
    confirm.require({
        message: 'Remove the audio attached to this song?',
        header: 'Remove audio',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            if (!isEdit.value) {
                clearPendingAudio();
                toast.add({ severity: 'success', summary: 'Audio removed', life: 2000 });
                return;
            }
            try {
                await client.delete(`/songs/${songId.value}/audio`);
                audioUrl.value = null;
                audioHasFile.value = false;
                toast.add({ severity: 'success', summary: 'Audio removed', life: 2000 });
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Remove failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function openOcrDialog() {
    ocrText.value = '';
    ocrFileName.value = '';
    clearOcrPreview();
    ocrDialog.value = true;
}

function pickOcrCamera() {
    ocrCameraInput.value?.click();
}

function pickOcrFile() {
    ocrFileInput.value?.click();
}

async function onOcrFileChosen(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) await runOcr(file);
}

async function runOcr(file) {
    clearOcrPreview();
    ocrPreviewUrl.value = URL.createObjectURL(file);
    ocrFileName.value = file.name;
    ocrText.value = '';
    ocrUploading.value = true;

    try {
        const formData = new FormData();
        formData.append('file', file);
        const { data } = await client.post('/ai/ocr', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        if (data.status === 'completed' && data.extracted_text) {
            ocrText.value = data.extracted_text;
            toast.add({ severity: 'success', summary: 'Text extracted', detail: 'Review it below, then insert into the lyrics.', life: 3000 });
        } else {
            toast.add({ severity: 'error', summary: 'No text found', detail: data.error || 'Could not extract text from this image.', life: 8000 });
        }
    } catch (error) {
        const detail = error.response?.data?.error || errorMessage(error);
        toast.add({ severity: 'error', summary: 'OCR failed', detail, life: 8000 });
    } finally {
        ocrUploading.value = false;
    }
}

function insertOcr(replace = false) {
    const text = ocrText.value.trim();
    if (!text) return;

    if (replace || !form.chapter.trim()) {
        form.chapter = text;
    } else {
        form.chapter = form.chapter.trim() + '\n\n' + text;
    }

    ocrDialog.value = false;
    toast.add({ severity: 'success', summary: 'Lyrics updated', life: 2000 });
}

function clearOcrPreview() {
    if (ocrPreviewUrl.value) URL.revokeObjectURL(ocrPreviewUrl.value);
    ocrPreviewUrl.value = null;
}

watch(() => form.book_id, (value, previous) => {
    if (!isEdit.value && value && value !== previous) suggestNumber();
});

onMounted(async () => {
    await loadBooks();
    await loadAiLanguages();
    await loadSong();
});

onBeforeUnmount(() => {
    if (pendingAudioPreview.value) URL.revokeObjectURL(pendingAudioPreview.value);
    clearOcrPreview();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>{{ isEdit ? 'Edit song' : 'Add song' }}</h1>
                <div class="page-desc">{{ isEdit ? 'Update lyrics and manage AI translations.' : 'Create a new worship song.' }}</div>
            </div>
            <div class="page-actions">
                <Button label="Back to list" icon="pi pi-arrow-left" text severity="secondary" @click="router.push({ name: 'songs' })" />
            </div>
        </div>

        <div class="grid" :style="{ gridTemplateColumns: isEdit ? '1.15fr 1fr' : '1fr' }">
            <div class="card">
                <div class="card-title">Song details</div>
                <div class="card-sub">Title, songbook and lyrics</div>

                <div class="stack" style="gap: 14px">
                    <div class="grid grid-2" style="gap: 14px">
                        <div class="auth-field">
                            <label>Songbook</label>
                            <Dropdown v-model="form.book_id" :options="books" option-label="name" option-value="id" placeholder="Select songbook" filter :invalid="!!errors.book_id" />
                            <small v-if="errors.book_id" style="color: var(--danger)">{{ errors.book_id[0] }}</small>
                        </div>
                        <div class="auth-field">
                            <label>Song number</label>
                            <InputText v-model.number="form.chapter_number" type="number" min="1" placeholder="Auto" />
                        </div>
                    </div>

                    <div class="auth-field">
                        <label>Title</label>
                        <InputText v-model="form.chapter_title" :invalid="!!errors.chapter_title" placeholder="Song title" />
                        <small v-if="errors.chapter_title" style="color: var(--danger)">{{ errors.chapter_title[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <div class="spread">
                            <label>Lyrics <span class="small muted">(optional — leave empty for audio-only songs)</span></label>
                            <Button
                                v-if="auth.has('ai.ocr')"
                                label="Scan image"
                                icon="pi pi-camera"
                                size="small"
                                text
                                severity="help"
                                v-tooltip.top="'Take a photo or upload an image and extract the lyrics with AI'"
                                @click="openOcrDialog"
                            />
                        </div>
                        <Textarea v-model="form.chapter" rows="16" auto-resize :invalid="!!errors.chapter" placeholder="Verse 1…&#10;Line 1&#10;Line 2" />
                        <small v-if="errors.chapter" style="color: var(--danger)">{{ errors.chapter[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <label>Audio <span class="small muted">(optional)</span></label>

                        <input
                            ref="audioFileInput"
                            type="file"
                            accept="audio/*"
                            style="display: none"
                            @change="onAudioFileChosen"
                        />

                        <div v-if="isEdit && audioUrl" class="audio-player">
                            <audio :src="audioUrl" controls preload="metadata" style="width: 100%" />
                        </div>
                        <div v-else-if="!isEdit && pendingAudioPreview" class="audio-player">
                            <audio :src="pendingAudioPreview" controls preload="metadata" style="width: 100%" />
                        </div>
                        <div v-else-if="!isEdit && pendingAudioUrl" class="audio-empty">
                            <i class="pi pi-link" />
                            <span>{{ pendingAudioUrl }}</span>
                        </div>
                        <div v-else class="audio-empty">
                            <i class="pi pi-volume-up" />
                            <span>No audio attached yet.</span>
                        </div>

                        <div class="row" style="gap: 8px; margin-top: 10px; flex-wrap: wrap">
                            <Button
                                :label="audioUrl || pendingAudioPreview ? 'Replace audio' : 'Upload audio'"
                                icon="pi pi-upload"
                                size="small"
                                :loading="audioUploading"
                                @click="pickAudioFile"
                            />
                            <Button
                                label="Use URL"
                                icon="pi pi-link"
                                size="small"
                                severity="secondary"
                                outlined
                                @click="openAudioUrlDialog"
                            />
                            <Button
                                v-if="audioUrl || pendingAudioFile || pendingAudioUrl"
                                label="Remove"
                                icon="pi pi-trash"
                                size="small"
                                severity="danger"
                                text
                                @click="removeAudio"
                            />
                        </div>

                        <div v-if="!isEdit" class="audio-hint">
                            <i class="pi pi-info-circle" />
                            The audio will be attached automatically when you save the song.
                        </div>

                        <small class="small muted" style="display: block; margin-top: 8px">
                            MP3, M4A, WAV, OGG, Opus, FLAC or WebM. Served through /storage.
                        </small>
                        <small v-if="errors.file" style="color: var(--danger)">{{ errors.file[0] }}</small>
                        <small v-if="errors.audio_url" style="color: var(--danger)">{{ errors.audio_url[0] }}</small>
                    </div>

                    <div class="row" style="justify-content: space-between">
                        <div class="row">
                            <ToggleSwitch v-model="form.status" input-id="status" />
                            <label for="status">Active</label>
                        </div>
                        <div class="row">
                            <label class="small muted">Sort order</label>
                            <InputText v-model.number="form.orders" type="number" style="width: 100px" />
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="isEdit" class="card">
                <div class="spread">
                    <div>
                        <div class="card-title mb-0">AI translations</div>
                        <div class="small muted">
                            <span class="status-dot" :class="aiConfigured ? 'ok' : 'warn'" />
                            {{ aiConfigured ? 'AI ready' : 'AI not configured — add OPENAI_API_KEY' }}
                        </div>
                    </div>
                    <div class="row">
                        <Button
                            v-if="auth.has('ai.translate')"
                            label="Generate"
                            icon="pi pi-sparkles"
                            size="small"
                            @click="openGenerate"
                        />
                        <Button
                            v-if="auth.has('ai.translate')"
                            label="Convert script"
                            icon="pi pi-language"
                            severity="help"
                            size="small"
                            v-tooltip.top="'Create this song in other Indian scripts as new songs'"
                            @click="openConvert"
                        />
                        <Button
                            v-if="auth.has('ai.translate') && translations.length"
                            icon="pi pi-refresh"
                            severity="secondary"
                            outlined
                            size="small"
                            :loading="generating"
                            v-tooltip.top="'Regenerate all'"
                            @click="regenerate"
                        />
                    </div>
                </div>

                <Divider />

                <div class="stack" style="gap: 10px; max-height: 620px; overflow-y: auto">
                    <div v-for="row in translations" :key="row.id" class="card" style="padding: 13px 15px">
                        <div class="spread">
                            <div class="row" style="gap: 8px">
                                <Tag :value="row.language_name" severity="info" />
                                <Tag :value="row.type" :severity="row.type === 'romanization' ? 'warn' : 'success'" />
                            </div>
                            <div class="row" style="gap: 3px">
                                <Button icon="pi pi-eye" text rounded size="small" severity="secondary" v-tooltip.top="'Preview / edit'" @click="preview(row)" />
                                <Button v-if="auth.has('songs.delete')" icon="pi pi-trash" text rounded size="small" severity="danger" v-tooltip.top="'Delete'" @click="removeTranslation(row)" />
                            </div>
                        </div>
                        <div v-if="row.title" style="font-weight: 600; margin-top: 6px">{{ row.title }}</div>
                        <div class="small muted" style="margin-top: 4px; max-height: 62px; overflow: hidden">
                            {{ plainText(row.body).slice(0, 180) }}{{ plainText(row.body).length > 180 ? '…' : '' }}
                        </div>
                    </div>

                    <div v-if="!translations.length" class="empty-state">
                        <i class="pi pi-language" />
                        No translations yet. Click <b>Generate</b> to create Indian-language versions and romanizations.
                    </div>
                </div>
            </div>
        </div>

        <div class="row" style="justify-content: flex-end">
            <Button label="Save song" icon="pi pi-check" :loading="saving" @click="save" />
        </div>

        <input ref="ocrCameraInput" type="file" accept="image/*" capture="environment" style="display: none" @change="onOcrFileChosen" />
        <input ref="ocrFileInput" type="file" accept="image/*" style="display: none" @change="onOcrFileChosen" />

        <Dialog v-model:visible="ocrDialog" header="Extract lyrics from image" modal :style="{ width: '640px' }">
            <div class="stack" style="gap: 14px">
                <div class="row" style="gap: 8px">
                    <Button label="Take photo" icon="pi pi-camera" :loading="ocrUploading" @click="pickOcrCamera" />
                    <Button label="Choose image" icon="pi pi-image" severity="secondary" outlined :loading="ocrUploading" @click="pickOcrFile" />
                </div>

                <div v-if="ocrPreviewUrl" class="stack" style="gap: 12px">
                    <img :src="ocrPreviewUrl" alt="Song image preview" style="width: 100%; max-height: 260px; object-fit: contain; border-radius: 10px; background: var(--surface-section, #f3f4f6)" />
                    <div class="small muted">{{ ocrFileName }}</div>
                    <ProgressBar v-if="ocrUploading" mode="indeterminate" style="width: 100%" />
                </div>

                <div v-else-if="!ocrUploading" class="empty-state">
                    <i class="pi pi-image" />
                    Take a photo of the song book page or choose an image — AI will extract the text.
                </div>

                <div v-if="ocrText" class="auth-field">
                    <label>Extracted text — edit if needed, then insert</label>
                    <Textarea v-model="ocrText" rows="12" auto-resize />
                </div>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" :disabled="ocrUploading" @click="ocrDialog = false" />
                <Button
                    v-if="form.chapter.trim()"
                    label="Replace lyrics"
                    icon="pi pi-replay"
                    severity="danger"
                    outlined
                    :disabled="!ocrText.trim() || ocrUploading"
                    @click="insertOcr(true)"
                />
                <Button
                    label="Insert into lyrics"
                    icon="pi pi-arrow-down"
                    :disabled="!ocrText.trim() || ocrUploading"
                    @click="insertOcr(false)"
                />
            </template>
        </Dialog>

        <Dialog v-model:visible="audioUrlDialog" header="Attach audio URL" modal :style="{ width: '520px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Audio URL</label>
                    <InputText v-model="audioUrlInput" placeholder="https://cdn.example.com/song.mp3" />
                    <small class="small muted">Paste a direct link to an audio file (MP3, M4A, WAV…).</small>
                    <small v-if="errors.audio_url" style="color: var(--danger)">{{ errors.audio_url[0] }}</small>
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="audioUrlDialog = false" />
                <Button label="Attach" icon="pi pi-check" @click="saveAudioUrl" />
            </template>
        </Dialog>

        <Dialog v-model:visible="generateDialog" header="Generate with AI" modal :style="{ width: '560px' }">
            <div class="stack" style="gap: 16px">
                <div class="auth-field">
                    <label>Output type</label>
                    <SelectButton v-model="generateMode" :options="modeOptions" option-label="label" option-value="value" :allow-empty="false" />
                </div>

                <div>
                    <label class="small muted" style="font-weight: 600">Languages</label>
                    <div class="row" style="gap: 10px; margin-top: 10px">
                        <label
                            v-for="language in aiLanguages"
                            :key="language.code"
                            class="card"
                            style="padding: 9px 13px; cursor: pointer; border-radius: 999px"
                            :style="selectedLanguages.includes(language.code) ? 'border-color: var(--primary); background: var(--primary-soft)' : ''"
                        >
                            <Checkbox v-model="selectedLanguages" :value="language.code" />
                            <span style="font-weight: 600">{{ language.native_name }}</span>
                            <span class="small muted">{{ language.name }}</span>
                        </label>
                    </div>
                </div>

                <Message v-if="!aiConfigured" severity="warn" :closable="false">
                    The AI provider is not configured. Add <b>OPENAI_API_KEY</b> to your .env to enable generation.
                </Message>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="generateDialog = false" />
                <Button label="Generate" icon="pi pi-sparkles" :loading="generating" @click="generate" />
            </template>
        </Dialog>

        <Dialog v-model:visible="convertDialog" header="Convert to another script" modal :style="{ width: '620px' }">
            <div class="stack" style="gap: 16px">
                <Message severity="info" :closable="false">
                    This changes only the <b>script</b> (not the meaning). Each selected script is saved as a
                    <b>new song</b> in the songbook you choose below.
                </Message>

                <div class="auth-field">
                    <label>Destination songbook</label>
                    <Dropdown
                        v-model="convertBookId"
                        :options="books"
                        option-label="name"
                        option-value="id"
                        placeholder="Select a songbook"
                        filter
                    />
                </div>

                <div>
                    <label class="small muted" style="font-weight: 600">Target scripts</label>
                    <div class="row" style="gap: 10px; margin-top: 10px; flex-wrap: wrap">
                        <label
                            v-for="language in aiLanguages"
                            :key="language.code"
                            class="card"
                            style="padding: 9px 13px; cursor: pointer; border-radius: 999px"
                            :style="convertTargets.includes(language.code) ? 'border-color: var(--primary); background: var(--primary-soft)' : ''"
                        >
                            <Checkbox v-model="convertTargets" :value="language.code" />
                            <span style="font-weight: 600">{{ language.native_name }}</span>
                            <span class="small muted">{{ language.name }}</span>
                        </label>
                    </div>
                </div>

                <div v-if="convertResults.length" class="stack" style="gap: 8px">
                    <label class="small muted" style="font-weight: 600">Created songs</label>
                    <div
                        v-for="row in convertResults"
                        :key="row.id"
                        class="card"
                        style="padding: 10px 13px; cursor: pointer"
                        @click="openCreatedSong(row)"
                    >
                        <span class="spread">
                            <span>
                                <Tag :value="row.language.native_name" severity="info" />
                                <b style="margin-left: 8px">{{ row.title }}</b>
                            </span>
                            <span class="small muted">#{{ row.chapter_number }} →</span>
                        </span>
                    </div>
                </div>

                <Message v-if="!aiConfigured" severity="warn" :closable="false">
                    The AI provider is not configured. Add <b>OPENAI_API_KEY</b> to your .env to enable script conversion.
                </Message>
            </div>

            <template #footer>
                <Button label="Close" text severity="secondary" @click="convertDialog = false" />
                <Button label="Convert & save" icon="pi pi-language" :loading="converting" :disabled="!aiConfigured" @click="convertScripts" />
            </template>
        </Dialog>

        <Dialog v-model:visible="previewDialog" :header="previewRow ? `${previewRow.language_name} · ${previewRow.type}` : ''" modal :style="{ width: '680px' }">
            <div class="stack" style="gap: 14px">
                <div class="auth-field">
                    <label>Title</label>
                    <InputText v-model="previewRow.title" />
                </div>
                <div class="auth-field">
                    <label>Body (HTML / plain text)</label>
                    <Textarea v-model="previewBody" rows="14" auto-resize />
                </div>
                <div class="translation-body" v-html="previewBody" />
            </div>
            <template #footer>
                <Button label="Close" text severity="secondary" @click="previewDialog = false" />
                <Button label="Save" icon="pi pi-check" @click="savePreview" />
            </template>
        </Dialog>
    </div>
</template>
