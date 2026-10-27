<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';

const route = useRoute();
const router = useRouter();
const toast = useToast();

const notification = ref({});
const loading = ref(false);
const sending = ref(false);
const previewUrl = ref(null);
const previewLoading = ref(false);
const error = ref('');

const typeLabels = {
    death: 'Death',
    birthday: 'Birthday',
    promotion: 'Promotion',
    transfer: 'Transfer',
    convention: 'Convention',
    general: 'General',
};

const severity = {
    death: 'danger',
    birthday: 'success',
    promotion: 'info',
    transfer: 'warning',
    convention: 'secondary',
    general: 'contrast',
};

const statusSeverity = { sent: 'success', failed: 'danger', draft: 'warning', scheduled: 'info' };

const message = computed(() => notification.value.email_body || notification.value.message || '');

const channels = computed(() => {
    const list = [];
    if (notification.value.send_email) list.push('Email');
    if (notification.value.send_push) list.push('Push');
    if (notification.value.send_sms) list.push('SMS');
    return list;
});

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get(`/notifications/${route.params.id}`);
        notification.value = data;
        await loadPreview();
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(err), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadPreview() {
    previewLoading.value = true;
    error.value = '';
    try {
        const { data } = await client.get(`/notifications/${route.params.id}/preview`, {
            responseType: 'blob',
        });
        if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = URL.createObjectURL(data);
    } catch (err) {
        error.value = 'Could not render the flyer preview.';
    } finally {
        previewLoading.value = false;
    }
}

async function sendNow() {
    sending.value = true;
    try {
        await client.post(`/notifications/${route.params.id}/send`);
        toast.add({ severity: 'success', summary: 'Notification sent', life: 3000 });
        await load();
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Send failed', detail: errorMessage(err), life: 4000 });
    } finally {
        sending.value = false;
    }
}

function formatDate(date) {
    return date ? new Date(date).toLocaleString() : '—';
}

onMounted(load);

onBeforeUnmount(() => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>{{ notification.title || 'Notification' }}</h1>
                <div class="page-desc">Preview the flyer and delivery details before sending.</div>
            </div>
            <div class="page-actions">
                <Button label="Back" icon="pi pi-arrow-left" text severity="secondary" @click="router.push({ name: 'notifications' })" />
                <Button
                    v-if="notification.status === 'draft'"
                    label="Send now"
                    icon="pi pi-send"
                    severity="success"
                    :loading="sending"
                    @click="sendNow"
                />
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1.15fr">
            <div class="card">
                <div class="card-title">Delivery details</div>
                <div class="card-sub">Audience, channels and schedule</div>

                <div class="stack" style="gap: 14px">
                    <div class="row" style="gap: 10px">
                        <Tag :value="typeLabels[notification.type] || notification.type" :severity="severity[notification.type] || 'info'" />
                        <Tag :value="notification.status" :severity="statusSeverity[notification.status] || 'info'" />
                        <Tag :value="notification.template_type === 'death_template' ? 'Death template' : 'Other template'" severity="secondary" />
                    </div>

                    <div class="spread">
                        <span class="small muted">Target audience</span>
                        <b style="text-transform: capitalize">{{ notification.target_audience }}</b>
                    </div>
                    <div class="spread">
                        <span class="small muted">Channels</span>
                        <span class="row" style="gap: 6px">
                            <Tag v-for="channel in channels" :key="channel" :value="channel" severity="info" />
                            <span v-if="!channels.length" class="small muted">None</span>
                        </span>
                    </div>
                    <div class="spread">
                        <span class="small muted">Created</span>
                        <b>{{ formatDate(notification.created_at) }}</b>
                    </div>
                    <div v-if="notification.scheduled_at" class="spread">
                        <span class="small muted">Scheduled</span>
                        <b>{{ formatDate(notification.scheduled_at) }}</b>
                    </div>
                    <div v-if="notification.sent_at" class="spread">
                        <span class="small muted">Sent</span>
                        <b>{{ formatDate(notification.sent_at) }}</b>
                    </div>

                    <Divider />

                    <div v-if="message" class="auth-field">
                        <label>Message</label>
                        <p class="whitespace-pre-wrap" style="margin: 0">{{ message }}</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="spread">
                    <div>
                        <div class="card-title mb-0">Flyer preview</div>
                        <div class="small muted">This is what recipients will see in the email.</div>
                    </div>
                    <Button icon="pi pi-refresh" text rounded severity="secondary" v-tooltip.top="'Refresh preview'" :loading="previewLoading" @click="loadPreview" />
                </div>

                <Divider />

                <div v-if="previewLoading && !previewUrl" class="empty-state">
                    <i class="pi pi-spin pi-spinner" />
                    Rendering preview…
                </div>
                <div v-else-if="error" class="empty-state">
                    <i class="pi pi-exclamation-triangle" />
                    {{ error }}
                </div>
                <iframe
                    v-else-if="previewUrl"
                    :src="previewUrl"
                    title="Notification flyer preview"
                    style="width: 100%; height: 720px; border: 0; border-radius: 12px; background: #dcdde0"
                />
            </div>
        </div>
    </div>
</template>
