<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../../api/client';

const route = useRoute();
const router = useRouter();
const toast = useToast();

const isEdit = computed(() => Boolean(route.params.id));
const notificationId = computed(() => route.params.id);

const saving = ref(false);
const loading = ref(false);
const errors = reactive({});

const templates = ref([]);
const centers = ref([]);
const locals = ref([]);
const roles = ref([]);
const users = ref([]);
const usersLoaded = ref(false);

const imageFile = ref(null);
const imagePreview = ref(null);
const existingImage = ref(null);
const fileInput = ref(null);

const form = reactive({
    title: '',
    type: 'general',
    template_type: 'other_template',
    template_id: null,
    message: '',
    subject: '',
    email_body: '',
    push_body: '',
    sms_body: '',
    target_audience: 'all',
    send_email: false,
    send_push: true,
    send_sms: false,
    status: 'draft',
    scheduled_at: '',
});

const selectedUsers = ref([]);
const selectedCenters = ref([]);
const selectedLocals = ref([]);
const selectedRoles = ref([]);

const notificationTypes = [
    { label: 'Death', value: 'death' },
    { label: 'Birthday', value: 'birthday' },
    { label: 'Promotion', value: 'promotion' },
    { label: 'Transfer', value: 'transfer' },
    { label: 'Convention', value: 'convention' },
    { label: 'General', value: 'general' },
];

const audienceTypes = [
    { label: 'All users', value: 'all' },
    { label: 'Specific users', value: 'specific' },
    { label: 'By center', value: 'center' },
    { label: 'By local faithhome', value: 'local' },
    { label: 'By role', value: 'role' },
];

const statusTypes = [
    { label: 'Draft', value: 'draft' },
    { label: 'Send now', value: 'sent' },
    { label: 'Scheduled', value: 'scheduled' },
];

const placeholderHint = 'Placeholders: {name} {title} {message} {date} {type}';

const showScheduled = computed(() => form.status === 'scheduled');
const showUserPicker = computed(() => form.target_audience === 'specific');

const userOptions = computed(() =>
    users.value.map((user) => ({ id: user.id, label: `${user.name}${user.email ? ' · ' + user.email : ''}` }))
);

function clearErrors() {
    Object.keys(errors).forEach((key) => delete errors[key]);
}

function applyErrors(error) {
    if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
}

async function loadTemplates(type = form.type) {
    try {
        const { data } = await client.get('/notification-templates', { params: { type } });
        templates.value = data.data || data || [];
    } catch {
        templates.value = [];
    }
}

async function loadAudienceOptions() {
    const requests = [
        client.get('/audience/centers').catch(() => null),
        client.get('/audience/local-faithhomes').catch(() => null),
        client.get('/roles', { params: { per_page: 100 } }).catch(() => null),
    ];
    const [centersRes, localsRes, rolesRes] = await Promise.all(requests);
    centers.value = centersRes ? centersRes.data.data || centersRes.data || [] : [];
    locals.value = localsRes ? localsRes.data.data || localsRes.data || [] : [];
    roles.value = rolesRes ? (rolesRes.data.data || rolesRes.data || []).map((role) => ({ name: role.name, label: role.name })) : [];
}

async function loadUsers() {
    if (usersLoaded.value) return;
    try {
        const { data } = await client.get('/users', { params: { per_page: 100 } });
        users.value = data.data || data || [];
        usersLoaded.value = true;
    } catch {
        users.value = [];
    }
}

async function loadNotification() {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const { data } = await client.get(`/notifications/${notificationId.value}`);
        Object.assign(form, {
            title: data.title || '',
            type: data.type,
            template_type: data.template_type,
            template_id: data.template_id || null,
            message: data.message || '',
            subject: data.subject || '',
            email_body: data.email_body || '',
            push_body: data.push_body || '',
            sms_body: data.sms_body || '',
            target_audience: data.target_audience,
            send_email: Boolean(data.send_email),
            send_push: Boolean(data.send_push),
            send_sms: Boolean(data.send_sms),
            status: data.status === 'failed' ? 'draft' : data.status,
            scheduled_at: data.scheduled_at ? String(data.scheduled_at).replace(' ', 'T').slice(0, 16) : '',
        });
        selectedUsers.value = data.recipients || [];
        const filters = data.target_filters || {};
        selectedCenters.value = filters.center_ids || [];
        selectedLocals.value = filters.local_ids || [];
        selectedRoles.value = filters.roles || [];
        if (data.image_path) {
            existingImage.value = `/storage/${data.image_path}`;
        }
        await loadTemplates(data.type);
        if (form.target_audience === 'specific') await loadUsers();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

function applyTemplate() {
    const template = templates.value.find((row) => row.id === form.template_id);
    if (!template) return;
    form.template_type = template.template_for;
    form.subject = template.subject || form.subject;
    form.email_body = template.email_body || form.email_body;
    form.push_body = template.push_body || form.push_body;
    form.sms_body = template.sms_body || form.sms_body;
    toast.add({ severity: 'info', summary: 'Template applied', detail: 'Channel bodies were filled from the template.', life: 2500 });
}

function pickImage() {
    fileInput.value?.click();
}

function onImageChosen(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    imageFile.value = file;
    if (imagePreview.value) URL.revokeObjectURL(imagePreview.value);
    imagePreview.value = URL.createObjectURL(file);
}

function removeImage() {
    imageFile.value = null;
    existingImage.value = null;
    if (imagePreview.value) URL.revokeObjectURL(imagePreview.value);
    imagePreview.value = null;
}

function buildTargetFilters() {
    if (form.target_audience === 'center') return { center_ids: selectedCenters.value };
    if (form.target_audience === 'local') return { local_ids: selectedLocals.value };
    if (form.target_audience === 'role') return { roles: selectedRoles.value };
    return null;
}

async function save() {
    clearErrors();
    saving.value = true;
    try {
        const formData = new FormData();
        formData.append('title', form.title || '');
        formData.append('type', form.type);
        formData.append('template_type', form.type === 'death' ? 'death_template' : 'other_template');
        formData.append('message', form.message || '');
        formData.append('target_audience', form.target_audience);
        formData.append('send_email', form.send_email ? 1 : 0);
        formData.append('send_push', form.send_push ? 1 : 0);
        formData.append('send_sms', form.send_sms ? 1 : 0);
        formData.append('status', form.status);

        if (form.template_id) formData.append('template_id', form.template_id);
        if (form.subject) formData.append('subject', form.subject);
        if (form.email_body) formData.append('email_body', form.email_body);
        if (form.push_body) formData.append('push_body', form.push_body);
        if (form.sms_body) formData.append('sms_body', form.sms_body);
        if (form.status === 'scheduled' && form.scheduled_at) {
            formData.append('scheduled_at', form.scheduled_at);
        }

        if (form.target_audience === 'specific') {
            formData.append('recipients', JSON.stringify(selectedUsers.value));
        }
        const filters = buildTargetFilters();
        if (filters) formData.append('target_filters', JSON.stringify(filters));

        if (imageFile.value) formData.append('image', imageFile.value);

        if (isEdit.value) {
            await client.post(`/notifications/${notificationId.value}?_method=PUT`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.add({ severity: 'success', summary: 'Notification updated', life: 2500 });
            removeImage();
            await loadNotification();
        } else {
            await client.post('/notifications', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.add({ severity: 'success', summary: 'Notification created', life: 2500 });
            router.push({ name: 'notifications' });
        }
    } catch (error) {
        applyErrors(error);
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

watch(() => form.type, (value, previous) => {
    if (value === previous) return;
    form.template_type = value === 'death' ? 'death_template' : 'other_template';
    form.template_id = null;
    loadTemplates(value);
});

watch(() => form.target_audience, (value) => {
    if (value === 'specific') loadUsers();
});

onMounted(async () => {
    await Promise.all([loadAudienceOptions(), loadTemplates(), loadNotification()]);
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>{{ isEdit ? 'Edit notification' : 'Create notification' }}</h1>
                <div class="page-desc">Compose and target announcements — death, birthday, promotion, transfer, convention.</div>
            </div>
            <div class="page-actions">
                <Button label="Back to list" icon="pi pi-arrow-left" text severity="secondary" @click="router.push({ name: 'notifications' })" />
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1.1fr 1fr">
            <div class="card">
                <div class="card-title">Notification details</div>
                <div class="card-sub">Type, template and message content</div>

                <div class="stack" style="gap: 14px">
                    <div class="auth-field">
                        <label>Title</label>
                        <InputText v-model="form.title" :invalid="!!errors.title" placeholder="Announcement title" />
                        <small v-if="errors.title" style="color: var(--danger)">{{ errors.title[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <label>Notification type</label>
                        <Dropdown v-model="form.type" :options="notificationTypes" option-label="label" option-value="value" :invalid="!!errors.type" />
                        <small v-if="errors.type" style="color: var(--danger)">{{ errors.type[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <label>Template <span class="small muted">(optional — fills the channel bodies)</span></label>
                        <Dropdown
                            v-model="form.template_id"
                            :options="templates"
                            option-label="name"
                            option-value="id"
                            placeholder="No template"
                            show-clear
                            filter
                            :invalid="!!errors.template_id"
                            @change="applyTemplate"
                        />
                        <small v-if="errors.template_id" style="color: var(--danger)">{{ errors.template_id[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <label>Message</label>
                        <Textarea v-model="form.message" rows="8" auto-resize :invalid="!!errors.message" placeholder="Write the announcement message…" />
                        <small class="small muted">{{ placeholderHint }}</small>
                        <small v-if="errors.message" style="color: var(--danger)">{{ errors.message[0] }}</small>
                    </div>

                    <div class="auth-field">
                        <label>Image <span class="small muted">(optional)</span></label>
                        <input ref="fileInput" type="file" accept="image/*" style="display: none" @change="onImageChosen" />

                        <div v-if="imagePreview || existingImage" class="audio-player">
                            <img :src="imagePreview || existingImage" alt="Notification image preview" style="width: 100%; max-height: 240px; object-fit: contain; border-radius: 10px" />
                        </div>
                        <div v-else class="audio-empty">
                            <i class="pi pi-image" />
                            <span>No image attached yet.</span>
                        </div>

                        <div class="row" style="gap: 8px; margin-top: 10px">
                            <Button :label="imagePreview || existingImage ? 'Replace image' : 'Upload image'" icon="pi pi-upload" size="small" @click="pickImage" />
                            <Button v-if="imagePreview || existingImage" label="Remove" icon="pi pi-trash" size="small" severity="danger" text @click="removeImage" />
                        </div>
                        <small class="small muted" style="display: block; margin-top: 8px">JPEG, PNG or GIF up to 2 MB.</small>
                        <small v-if="errors.image" style="color: var(--danger)">{{ errors.image[0] }}</small>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">Delivery</div>
                <div class="card-sub">Channels, audience and schedule</div>

                <div class="stack" style="gap: 14px">
                    <div class="auth-field">
                        <label>Channels</label>
                        <div class="row" style="gap: 18px">
                            <div class="row">
                                <ToggleSwitch v-model="form.send_email" input-id="ch-email" />
                                <label for="ch-email">Email</label>
                            </div>
                            <div class="row">
                                <ToggleSwitch v-model="form.send_push" input-id="ch-push" />
                                <label for="ch-push">Push</label>
                            </div>
                            <div class="row">
                                <ToggleSwitch v-model="form.send_sms" input-id="ch-sms" />
                                <label for="ch-sms">SMS</label>
                            </div>
                        </div>
                    </div>

                    <div v-if="form.send_email" class="auth-field">
                        <label>Email subject</label>
                        <InputText v-model="form.subject" :invalid="!!errors.subject" placeholder="Email subject line" />
                        <small v-if="errors.subject" style="color: var(--danger)">{{ errors.subject[0] }}</small>
                    </div>

                    <div v-if="form.send_email" class="auth-field">
                        <label>Email body <span class="small muted">(falls back to message)</span></label>
                        <Textarea v-model="form.email_body" rows="5" auto-resize :placeholder="form.message || 'Email body…'" />
                        <small class="small muted">{{ placeholderHint }}</small>
                        <small v-if="errors.email_body" style="color: var(--danger)">{{ errors.email_body[0] }}</small>
                    </div>

                    <div v-if="form.send_push" class="auth-field">
                        <label>Push body <span class="small muted">(falls back to message)</span></label>
                        <Textarea v-model="form.push_body" rows="3" auto-resize :placeholder="form.message || 'Push notification text…'" />
                        <small v-if="errors.push_body" style="color: var(--danger)">{{ errors.push_body[0] }}</small>
                    </div>

                    <div v-if="form.send_sms" class="auth-field">
                        <label>SMS body <span class="small muted">(falls back to message)</span></label>
                        <Textarea v-model="form.sms_body" rows="3" auto-resize :placeholder="form.message || 'SMS text…'" />
                        <small v-if="errors.sms_body" style="color: var(--danger)">{{ errors.sms_body[0] }}</small>
                    </div>

                    <Divider />

                    <div class="auth-field">
                        <label>Target audience</label>
                        <Dropdown v-model="form.target_audience" :options="audienceTypes" option-label="label" option-value="value" :invalid="!!errors.target_audience" />
                        <small v-if="errors.target_audience" style="color: var(--danger)">{{ errors.target_audience[0] }}</small>
                    </div>

                    <div v-if="showUserPicker" class="auth-field">
                        <label>Recipients</label>
                        <MultiSelect
                            v-model="selectedUsers"
                            :options="userOptions"
                            option-label="label"
                            option-value="id"
                            placeholder="Select users"
                            filter
                            :max-selected-labels="5"
                            class="w-full"
                            :invalid="!!errors.recipients"
                        />
                        <small class="small muted">Loads the 100 most recent users — filter to narrow down.</small>
                        <small v-if="errors.recipients" style="color: var(--danger)">{{ errors.recipients[0] }}</small>
                    </div>

                    <div v-if="form.target_audience === 'center'" class="auth-field">
                        <label>Centers</label>
                        <MultiSelect v-model="selectedCenters" :options="centers" option-label="centerName" option-value="id" placeholder="Select centers" filter class="w-full" :invalid="!!errors.target_filters" />
                        <small v-if="errors.target_filters" style="color: var(--danger)">{{ errors.target_filters[0] }}</small>
                    </div>

                    <div v-if="form.target_audience === 'local'" class="auth-field">
                        <label>Local faithhomes</label>
                        <MultiSelect v-model="selectedLocals" :options="locals" option-label="localName" option-value="id" placeholder="Select local faithhomes" filter class="w-full" :invalid="!!errors.target_filters" />
                        <small v-if="errors.target_filters" style="color: var(--danger)">{{ errors.target_filters[0] }}</small>
                    </div>

                    <div v-if="form.target_audience === 'role'" class="auth-field">
                        <label>Roles</label>
                        <MultiSelect v-model="selectedRoles" :options="roles" option-label="label" option-value="name" placeholder="Select roles" filter class="w-full" :invalid="!!errors.target_filters" />
                        <small v-if="errors.target_filters" style="color: var(--danger)">{{ errors.target_filters[0] }}</small>
                    </div>

                    <Divider />

                    <div class="grid grid-2" style="gap: 14px">
                        <div class="auth-field">
                            <label>Status</label>
                            <Dropdown v-model="form.status" :options="statusTypes" option-label="label" option-value="value" :invalid="!!errors.status" />
                            <small v-if="errors.status" style="color: var(--danger)">{{ errors.status[0] }}</small>
                        </div>
                        <div v-if="showScheduled" class="auth-field">
                            <label>Schedule at</label>
                            <InputText v-model="form.scheduled_at" type="datetime-local" :invalid="!!errors.scheduled_at" class="w-full" />
                            <small v-if="errors.scheduled_at" style="color: var(--danger)">{{ errors.scheduled_at[0] }}</small>
                        </div>
                    </div>

                    <Message v-if="form.status === 'sent'" severity="info" :closable="false">
                        Saving with <b>Send now</b> delivers the notification immediately and cannot be undone.
                    </Message>
                </div>
            </div>
        </div>

        <div class="row" style="justify-content: flex-end; gap: 10px">
            <Button label="Cancel" text severity="secondary" @click="router.push({ name: 'notifications' })" />
            <Button :label="isEdit ? 'Save changes' : 'Create notification'" icon="pi pi-check" :loading="saving || loading" @click="save" />
        </div>
    </div>
</template>
