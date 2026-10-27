<script setup>
import { onMounted, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../api/client';

const toast = useToast();
const status = ref(null);
const loading = ref(true);

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/ai/status');
        status.value = data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Settings</h1>
                <div class="page-desc">System configuration and integration status.</div>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="card-title">AI provider</div>
                <div class="card-sub">Used for OCR and song translation</div>
                <div class="stack" style="gap: 12px">
                    <div class="spread">
                        <span class="muted">Active driver</span>
                        <Tag :value="status?.driver || '—'" severity="info" />
                    </div>
                    <div class="spread">
                        <span class="muted">Status</span>
                        <Tag :value="status?.configured ? 'Configured' : 'Missing API key'" :severity="status?.configured ? 'success' : 'danger'" />
                    </div>
                    <Divider />
                    <div v-for="driver in status?.drivers || []" :key="driver.name" class="spread">
                        <span class="row" style="gap: 8px">
                            <span class="status-dot" :class="driver.configured ? 'ok' : 'bad'" />
                            {{ driver.name }}
                        </span>
                        <span class="small muted">{{ driver.class }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">OCR limits</div>
                <div class="card-sub">Upload constraints</div>
                <div class="stack" style="gap: 12px">
                    <div class="spread">
                        <span class="muted">Max file size</span>
                        <span>{{ status ? Math.round(status.ocr.max_size_kb / 1024) : '—' }} MB</span>
                    </div>
                    <div>
                        <div class="small muted" style="margin-bottom: 8px">Allowed types</div>
                        <div class="row" style="gap: 6px">
                            <Tag v-for="type in status?.ocr?.allowed_types || []" :key="type" :value="type" severity="secondary" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Message severity="info" :closable="false">
            Configure these values in <b>backend/.env</b>: <code>AI_DRIVER</code> (<code>openai</code> or
            <code>huggingface</code>), <code>OPENAI_API_KEY</code>, <code>HF_TOKEN</code>,
            <code>HF_CHAT_MODEL</code>, <code>OPENAI_CHAT_MODEL</code>, <code>AI_OCR_MAX_SIZE_KB</code>.
            A new provider only needs a class implementing <code>AiClientInterface</code> plus a
            <code>config/ai.php</code> entry.
        </Message>
    </div>
</template>
