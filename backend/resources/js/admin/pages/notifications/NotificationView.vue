<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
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

const notification = ref({});
const comments = ref([]);
const loading = ref(false);
const commentsLoading = ref(false);
const deletingCommentId = ref(null);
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

const message = computed(() => {
    const raw = notification.value.email_body || notification.value.message || '';
    if (!raw) return '';
    const sentDate = notification.value.sent_at ? new Date(notification.value.sent_at) : new Date();
    const formattedDate = sentDate.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
    return raw
        .replaceAll('{title}', notification.value.title || '')
        .replaceAll('{message}', notification.value.message || '')
        .replaceAll('{date}', formattedDate)
        .replaceAll('{type}', typeLabels[notification.value.type] || notification.value.type || '');
});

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
        comments.value = Array.isArray(data.comments) ? data.comments : [];
        await loadPreview();
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(err), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function refreshComments() {
    commentsLoading.value = true;
    try {
        const { data } = await client.get(`/notifications/${route.params.id}/comments`);
        comments.value = Array.isArray(data?.data) ? data.data : [];
    } catch (err) {
        toast.add({ severity: 'error', summary: 'Could not refresh comments', detail: errorMessage(err), life: 3000 });
    } finally {
        commentsLoading.value = false;
    }
}

function confirmDeleteComment(entry) {
    confirm.require({
        message: `Delete comment by ${entry.user?.name || 'Member'}?`,
        header: 'Remove comment',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: async () => {
            deletingCommentId.value = entry.id;
            try {
                await client.delete(`/notifications/${route.params.id}/comments/${entry.id}`);
                comments.value = comments.value.filter((item) => item.id !== entry.id);
                toast.add({ severity: 'success', summary: 'Comment removed', life: 2500 });
            } catch (err) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(err), life: 3500 });
            } finally {
                deletingCommentId.value = null;
            }
        },
    });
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
    } catch {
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

function initialsFor(name) {
    return (name || 'M')
        .split(' ')
        .map((p) => p[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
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
                <div class="page-desc">Preview the flyer, delivery details, and member comments.</div>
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

        <div class="grid" style="grid-template-columns: 1fr 1.15fr; align-items: start">
            <div class="stack">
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
                            <p style="margin: 0; white-space: pre-wrap">{{ message }}</p>
                        </div>
                    </div>
                </div>

                <!-- Member Comments Card -->
                <div class="card">
                    <div class="spread" style="margin-bottom: 12px">
                        <div>
                            <div class="row" style="gap: 8px">
                                <div class="card-title mb-0">Member comments</div>
                                <Tag :value="String(comments.length)" severity="info" rounded />
                            </div>
                            <div class="card-sub mb-0">Condolences, wishes and notes posted from the mobile app</div>
                        </div>
                        <Button
                            icon="pi pi-refresh"
                            text
                            rounded
                            severity="secondary"
                            v-tooltip.top="'Refresh comments'"
                            :loading="commentsLoading"
                            @click="refreshComments"
                        />
                    </div>

                    <div v-if="loading && !comments.length" class="stack" style="gap: 10px">
                        <Skeleton height="54px" borderRadius="12px" />
                        <Skeleton height="54px" borderRadius="12px" />
                    </div>

                    <div v-else-if="!comments.length" class="empty-state" style="padding: 28px 16px">
                        <i class="pi pi-comments" />
                        No comments posted yet.
                    </div>

                    <div v-else class="list-rows">
                        <div v-for="entry in comments" :key="entry.id" class="list-row" style="align-items: flex-start">
                            <Avatar
                                :label="initialsFor(entry.user?.name)"
                                shape="circle"
                                style="background: var(--primary-soft); color: var(--primary); font-weight: 700; flex-shrink: 0"
                            />
                            <div class="row-main">
                                <div class="spread" style="gap: 8px">
                                    <span class="row-title">{{ entry.user?.name || 'Member' }}</span>
                                    <span class="small muted">{{ formatDate(entry.created_at) }}</span>
                                </div>
                                <div v-if="entry.user?.email" class="row-sub" style="margin-bottom: 4px">
                                    {{ entry.user.email }}
                                </div>
                                <p style="margin: 4px 0 0; white-space: pre-wrap; line-height: 1.5">
                                    {{ entry.comment }}
                                </p>
                            </div>
                            <Button
                                v-if="auth.canAccess('notifications.update')"
                                icon="pi pi-trash"
                                text
                                rounded
                                severity="danger"
                                size="small"
                                v-tooltip.top="'Remove comment'"
                                :loading="deletingCommentId === entry.id"
                                @click="confirmDeleteComment(entry)"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="spread">
                    <div>
                        <div class="card-title mb-0">Flyer preview</div>
                        <div class="small muted">This is what recipients will see in the email and mobile popup.</div>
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
