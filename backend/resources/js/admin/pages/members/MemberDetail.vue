<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const loading = ref(false);
const member = ref(null);
const consents = ref([]);
const auditLogs = ref([]);
const dataRequests = ref([]);
const devices = ref([]);
const pendingVerifications = ref([]);

const reasonDialog = ref(false);
const reasonAction = ref(null);
const reason = ref('');
const reasonSaving = ref(false);

const editDialog = ref(false);
const saving = ref(false);
const errors = reactive({});
const form = reactive({
    name: '',
    email: '',
    mobile: '',
    country_code: '+91',
    marketing_opt_in: false,
});

const memberId = computed(() => Number(route.params.id));

const consentPurposes = [
    { value: 'account_creation', label: 'Account creation' },
    { value: 'terms_of_service', label: 'Terms of service' },
    { value: 'privacy_policy', label: 'Privacy notice' },
    { value: 'marketing', label: 'Marketing' },
    { value: 'notifications', label: 'Notifications' },
];

const mandatoryPurposes = computed(() => config.value?.mandatory_purposes || ['account_creation', 'terms_of_service', 'privacy_policy']);

const config = ref(null);

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get(`/members/${memberId.value}`);
        member.value = data.member;
        consents.value = data.consents || [];
        auditLogs.value = data.audit_logs || [];
        dataRequests.value = data.data_requests || [];
        devices.value = data.devices || [];
        pendingVerifications.value = data.pending_verifications || [];
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadConfig() {
    try {
        const { data } = await client.get('/members/config');
        config.value = data;
    } catch {
        config.value = null;
    }
}

function statusSeverity() {
    if (!member.value) return 'secondary';
    if (member.value.member_status === 'active') return 'success';
    if (member.value.member_status === 'pending') return 'warn';
    if (member.value.member_status === 'deleted') return 'secondary';
    return 'danger';
}

function statusLabel() {
    if (!member.value) return '';
    if (member.value.member_status === 'pending') return 'Pending verification';
    if (member.value.member_status === 'active') return 'Active';
    if (member.value.member_status === 'deleted') return 'Erased';
    return 'Inactive';
}

function consentFor(purpose) {
    return consents.value.find((consent) => consent.purpose === purpose && consent.active)
        || consents.value.find((consent) => consent.purpose === purpose);
}

function isWithdrawn(consent) {
    return consent && !consent.active;
}

function openEdit() {
    Object.assign(form, {
        name: member.value.name || '',
        email: member.value.email || '',
        mobile: member.value.mobile || '',
        country_code: member.value.country_code || '+91',
        marketing_opt_in: !!member.value.marketing_opt_in,
    });
    Object.keys(errors).forEach((key) => delete errors[key]);
    editDialog.value = true;
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;

    try {
        await client.put(`/members/${memberId.value}`, {
            name: form.name,
            email: form.email,
            mobile: form.mobile,
            country_code: form.country_code,
            marketing_opt_in: form.marketing_opt_in,
        });
        toast.add({ severity: 'success', summary: 'Member updated', life: 2500 });
        editDialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

function verify(channel) {
    confirm.require({
        message: `Mark the member's ${channel} as verified without an OTP?`,
        header: 'Verify contact point',
        icon: 'pi pi-shield',
        accept: async () => {
            try {
                await client.post(`/members/${memberId.value}/verify`, { channel });
                toast.add({ severity: 'success', summary: `${channel} verified`, life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Verification failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function revokeVerification(channel) {
    confirm.require({
        message: `Revoke the member's ${channel} verification? The account returns to pending and is signed out.`,
        header: 'Revoke verification',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.post(`/members/${memberId.value}/revoke-verification`, { channel });
                toast.add({ severity: 'success', summary: `${channel} verification revoked`, life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Update failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function resendOtp(channel) {
    confirm.require({
        message: `Send a new verification code to the member's ${channel}?`,
        header: 'Resend code',
        icon: 'pi pi-send',
        accept: async () => {
            try {
                await client.post(`/members/${memberId.value}/resend-otp`, { channel });
                toast.add({ severity: 'success', summary: 'Verification code sent', life: 2500 });
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Send failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function askReason(action) {
    reasonAction.value = action;
    reason.value = '';
    reasonDialog.value = true;
}

async function confirmReason() {
    if (!reason.value.trim()) {
        toast.add({ severity: 'warn', summary: 'Reason required', detail: 'Please record a reason for this action.', life: 3000 });
        return;
    }

    reasonSaving.value = true;

    try {
        if (reasonAction.value === 'deactivate') {
            await client.post(`/members/${memberId.value}/deactivate`, { reason: reason.value.trim() });
            toast.add({ severity: 'success', summary: 'Member deactivated', life: 2500 });
        } else if (reasonAction.value === 'activate') {
            await client.post(`/members/${memberId.value}/activate`, { reason: reason.value.trim() });
            toast.add({ severity: 'success', summary: 'Member activated', life: 2500 });
        } else if (reasonAction.value === 'erase') {
            await client.delete(`/members/${memberId.value}`, { data: { reason: reason.value.trim() } });
            toast.add({ severity: 'success', summary: 'Personal data erased', life: 3000 });
            router.push({ name: 'members' });
            return;
        }

        reasonDialog.value = false;
        await load();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Action failed', detail: errorMessage(error), life: 4000 });
    } finally {
        reasonSaving.value = false;
    }
}

function withdrawConsent(consent) {
    confirm.require({
        message: `Withdraw consent for "${consent.purpose}"? The member will stop receiving that communication.`,
        header: 'Withdraw consent',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.post(`/members/${memberId.value}/consents/${consent.purpose}/withdraw`);
                toast.add({ severity: 'success', summary: 'Consent withdrawn', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Withdrawal failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString();
}

onMounted(() => {
    load();
    loadConfig();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <Button
                    icon="pi pi-arrow-left"
                    text
                    severity="secondary"
                    style="margin-bottom: 6px"
                    @click="router.push({ name: 'members' })"
                />
                <h1>{{ member?.name || 'Member' }}</h1>
                <div class="page-desc">
                    Registered {{ member ? formatDate(member.created_at) : '—' }} via
                    {{ member?.registration_source === 'app' ? 'the mobile app' : member?.registration_source }}.
                </div>
            </div>
            <div class="page-actions">
                <Button
                    v-if="auth.has('members.update')"
                    label="Edit"
                    icon="pi pi-pencil"
                    severity="secondary"
                    outlined
                    @click="openEdit"
                />
                <Button
                    v-if="auth.has('members.activate') && member && member.member_status !== 'active' && member.member_status !== 'deleted'"
                    label="Activate"
                    icon="pi pi-check"
                    @click="askReason('activate')"
                />
                <Button
                    v-if="auth.has('members.deactivate') && member?.member_status === 'active'"
                    label="Deactivate"
                    icon="pi pi-ban"
                    severity="secondary"
                    outlined
                    @click="askReason('deactivate')"
                />
                <Button
                    v-if="auth.has('members.delete') && member?.member_status !== 'deleted'"
                    label="Erase data"
                    icon="pi pi-trash"
                    severity="danger"
                    outlined
                    @click="askReason('erase')"
                />
            </div>
        </div>

        <div v-if="loading" class="card">
            <ProgressSpinner style="width: 42px; height: 42px" />
        </div>

        <template v-else-if="member">
            <!-- Summary -->
            <div class="grid grid-4">
                <div class="card stat-card">
                    <div class="stat-icon tint-blue"><i class="pi pi-id-card" /></div>
                    <div>
                        <div class="stat-value" style="font-size: 18px">{{ statusLabel() }}</div>
                        <div class="stat-label">Account status</div>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon tint-green"><i class="pi pi-envelope" /></div>
                    <div>
                        <div class="stat-value" style="font-size: 18px">
                            {{ member.is_email_verified ? 'Verified' : 'Pending' }}
                        </div>
                        <div class="stat-label">Email verification</div>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon tint-violet"><i class="pi pi-mobile" /></div>
                    <div>
                        <div class="stat-value" style="font-size: 18px">
                            {{ member.is_mobile_verified ? 'Verified' : 'Pending' }}
                        </div>
                        <div class="stat-label">WhatsApp verification</div>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon tint-cyan"><i class="pi pi-clock" /></div>
                    <div>
                        <div class="stat-value" style="font-size: 18px">
                            {{ member.last_login_at ? formatDate(member.last_login_at) : 'Never' }}
                        </div>
                        <div class="stat-label">Last login</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <Tabs value="profile">
                    <TabList>
                        <Tab value="profile">Profile</Tab>
                        <Tab value="verification">Verification</Tab>
                        <Tab value="consents">Consent</Tab>
                        <Tab value="audit">Audit trail</Tab>
                        <Tab value="requests">Data requests</Tab>
                        <Tab value="devices">Devices</Tab>
                    </TabList>
                    <TabPanels>
                        <!-- Profile -->
                        <TabPanel value="profile">
                            <div class="stack" style="gap: 14px">
                                <div class="spread">
                                    <div class="small muted">Contact details</div>
                                    <Tag :value="statusLabel()" :severity="statusSeverity()" />
                                </div>

                                <div class="grid grid-2">
                                    <div class="auth-field">
                                        <label>Full name</label>
                                        <InputText :model-value="member.name" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Email address</label>
                                        <InputText :model-value="member.email" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Mobile number</label>
                                        <InputText
                                            :model-value="member.country_code ? `${member.country_code} ${member.mobile || ''}` : member.mobile"
                                            disabled
                                        />
                                    </div>
                                    <div class="auth-field">
                                        <label>Registration source</label>
                                        <InputText :model-value="member.registration_source" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Terms version accepted</label>
                                        <InputText :model-value="member.terms_version || '—'" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Privacy notice version accepted</label>
                                        <InputText :model-value="member.privacy_policy_version || '—'" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Registered on</label>
                                        <InputText :model-value="formatDate(member.created_at)" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Last login IP</label>
                                        <InputText :model-value="member.last_login_ip || '—'" disabled />
                                    </div>
                                </div>

                                <Divider />

                                <div class="small muted">Ministry / church profile</div>
                                <div v-if="member.profile" class="grid grid-2">
                                    <div class="auth-field">
                                        <label>Church name</label>
                                        <InputText :model-value="member.profile.church_name || '—'" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Minister</label>
                                        <InputText :model-value="member.profile.minister || '—'" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Place</label>
                                        <InputText :model-value="member.profile.place || '—'" disabled />
                                    </div>
                                    <div class="auth-field">
                                        <label>Centre</label>
                                        <InputText :model-value="member.profile.center || '—'" disabled />
                                    </div>
                                </div>
                                <Message v-else severity="secondary" :closable="false">
                                    This member has not completed their ministry profile yet.
                                </Message>
                            </div>
                        </TabPanel>

                        <!-- Verification -->
                        <TabPanel value="verification">
                            <div class="stack" style="gap: 14px">
                                <Message severity="info" :closable="false">
                                    Manual verification should only be used when the member cannot receive the code.
                                    Every override is recorded in the audit trail with your name against it.
                                </Message>

                                <div class="card" style="margin: 0">
                                    <div class="spread" style="align-items: flex-start">
                                        <div>
                                            <div class="card-title mb-0">Email address</div>
                                            <div class="card-sub">{{ member.email }}</div>
                                        </div>
                                        <div class="row" style="gap: 6px">
                                            <Tag
                                                :value="member.is_email_verified ? 'Verified' : 'Not verified'"
                                                :severity="member.is_email_verified ? 'success' : 'danger'"
                                            />
                                        </div>
                                    </div>
                                    <div class="small muted" style="margin-top: 6px">
                                        {{ member.email_verified_at ? `Verified on ${formatDate(member.email_verified_at)}` : 'Awaiting OTP verification' }}
                                    </div>
                                    <div class="row" style="gap: 6px; margin-top: 12px">
                                        <Button
                                            v-if="auth.has('members.verify') && !member.is_email_verified"
                                            label="Mark verified"
                                            icon="pi pi-shield"
                                            size="small"
                                            @click="verify('email')"
                                        />
                                        <Button
                                            v-if="auth.has('members.verify') && !member.is_email_verified"
                                            label="Resend code"
                                            icon="pi pi-send"
                                            size="small"
                                            severity="secondary"
                                            outlined
                                            @click="resendOtp('email')"
                                        />
                                        <Button
                                            v-if="auth.has('members.verify') && member.is_email_verified"
                                            label="Revoke verification"
                                            icon="pi pi-times"
                                            size="small"
                                            severity="secondary"
                                            outlined
                                            @click="revokeVerification('email')"
                                        />
                                    </div>
                                </div>

                                <div class="card" style="margin: 0">
                                    <div class="spread" style="align-items: flex-start">
                                        <div>
                                            <div class="card-title mb-0">WhatsApp mobile number</div>
                                            <div class="card-sub">
                                                {{ member.country_code ? `${member.country_code} ` : '' }}{{ member.mobile || '—' }}
                                            </div>
                                        </div>
                                        <div class="row" style="gap: 6px">
                                            <Tag
                                                :value="member.is_mobile_verified ? 'Verified' : 'Not verified'"
                                                :severity="member.is_mobile_verified ? 'success' : 'danger'"
                                            />
                                        </div>
                                    </div>
                                    <div class="small muted" style="margin-top: 6px">
                                        {{ member.mobile_verified_at ? `Verified on ${formatDate(member.mobile_verified_at)}` : 'Awaiting OTP verification' }}
                                    </div>
                                    <div class="row" style="gap: 6px; margin-top: 12px">
                                        <Button
                                            v-if="auth.has('members.verify') && !member.is_mobile_verified"
                                            label="Mark verified"
                                            icon="pi pi-shield"
                                            size="small"
                                            @click="verify('mobile')"
                                        />
                                        <Button
                                            v-if="auth.has('members.verify') && !member.is_mobile_verified"
                                            label="Resend code"
                                            icon="pi pi-send"
                                            size="small"
                                            severity="secondary"
                                            outlined
                                            @click="resendOtp('mobile')"
                                        />
                                        <Button
                                            v-if="auth.has('members.verify') && member.is_mobile_verified"
                                            label="Revoke verification"
                                            icon="pi pi-times"
                                            size="small"
                                            severity="secondary"
                                            outlined
                                            @click="revokeVerification('mobile')"
                                        />
                                    </div>
                                </div>

                                <Message v-if="pendingVerifications.length" severity="warn" :closable="false">
                                    Still to verify: {{ pendingVerifications.join(', ') }}. The member cannot use the app
                                    until both contact points are confirmed.
                                </Message>
                            </div>
                        </TabPanel>

                        <!-- Consent -->
                        <TabPanel value="consents">
                            <div class="stack" style="gap: 14px">
                                <Message severity="info" :closable="false">
                                    Consent records are immutable evidence of what the member accepted and when
                                    (DPDP Act 2023, S.6). Mandatory consents cannot be withdrawn because the account
                                    cannot operate without them.
                                </Message>

                                <DataTable :value="consents" data-key="id" responsive-layout="scroll">
                                    <Column header="Purpose">
                                        <template #body="{ data }">
                                            {{ consentPurposes.find((p) => p.value === data.purpose)?.label || data.purpose }}
                                        </template>
                                    </Column>
                                    <Column header="Policy version">
                                        <template #body="{ data }">{{ data.policy_version || '—' }}</template>
                                    </Column>
                                    <Column header="State">
                                        <template #body="{ data }">
                                            <Tag
                                                :value="data.active ? 'Granted' : 'Withdrawn'"
                                                :severity="data.active ? 'success' : 'secondary'"
                                            />
                                        </template>
                                    </Column>
                                    <Column header="Captured">
                                        <template #body="{ data }">
                                            <div>{{ data.granted_at ? formatDate(data.granted_at) : '—' }}</div>
                                            <div class="small muted">{{ data.method }}</div>
                                        </template>
                                    </Column>
                                    <Column header="Withdrawn">
                                        <template #body="{ data }">{{ data.withdrawn_at ? formatDate(data.withdrawn_at) : '—' }}</template>
                                    </Column>
                                    <Column header="" style="width: 90px; text-align: right">
                                        <template #body="{ data }">
                                            <Button
                                                v-if="auth.has('members.consents.manage') && data.active && !mandatoryPurposes.includes(data.purpose)"
                                                icon="pi pi-times"
                                                text
                                                rounded
                                                severity="danger"
                                                v-tooltip.top="'Withdraw consent'"
                                                @click="withdrawConsent(data)"
                                            />
                                        </template>
                                    </Column>
                                    <template #empty>
                                        <div class="empty-state"><i class="pi pi-file" /> No consent records</div>
                                    </template>
                                </DataTable>
                            </div>
                        </TabPanel>

                        <!-- Audit -->
                        <TabPanel value="audit">
                            <DataTable :value="auditLogs" data-key="id" responsive-layout="scroll">
                                <Column header="When">
                                    <template #body="{ data }">{{ formatDate(data.created_at) }}</template>
                                </Column>
                                <Column header="Action">
                                    <template #body="{ data }"><Tag :value="data.action" severity="info" /></template>
                                </Column>
                                <Column header="Description">
                                    <template #body="{ data }">{{ data.description || '—' }}</template>
                                </Column>
                                <Column header="By">
                                    <template #body="{ data }">
                                        <span v-if="data.actor">{{ data.actor }}</span>
                                        <span v-else class="small muted">Member / system</span>
                                    </template>
                                </Column>
                                <Column header="IP">
                                    <template #body="{ data }"><span class="small muted">{{ data.ip_address || '—' }}</span></template>
                                </Column>
                                <template #empty>
                                    <div class="empty-state"><i class="pi pi-history" /> No audit entries</div>
                                </template>
                            </DataTable>
                        </TabPanel>

                        <!-- Data requests -->
                        <TabPanel value="requests">
                            <div class="stack" style="gap: 14px">
                                <div class="spread">
                                    <div class="small muted">
                                        Access, correction, erasure and grievance requests raised by this member.
                                    </div>
                                    <Button
                                        icon="pi pi-inbox"
                                        label="Open requests queue"
                                        size="small"
                                        severity="secondary"
                                        outlined
                                        @click="router.push({ name: 'member-requests' })"
                                    />
                                </div>

                                <DataTable :value="dataRequests" data-key="id" responsive-layout="scroll">
                                    <Column header="Type">
                                        <template #body="{ data }"><Tag :value="data.type" severity="info" /></template>
                                    </Column>
                                    <Column header="Status">
                                        <template #body="{ data }">
                                            <Tag
                                                :value="data.status"
                                                :severity="data.status === 'completed' ? 'success' : data.status === 'rejected' ? 'danger' : 'warn'"
                                            />
                                        </template>
                                    </Column>
                                    <Column header="Details">
                                        <template #body="{ data }">{{ data.details || '—' }}</template>
                                    </Column>
                                    <Column header="Raised">
                                        <template #body="{ data }">{{ formatDate(data.requested_at) }}</template>
                                    </Column>
                                    <Column header="Resolved">
                                        <template #body="{ data }">{{ data.resolved_at ? formatDate(data.resolved_at) : '—' }}</template>
                                    </Column>
                                    <template #empty>
                                        <div class="empty-state"><i class="pi pi-inbox" /> No data requests</div>
                                    </template>
                                </DataTable>
                            </div>
                        </TabPanel>

                        <!-- Devices -->
                        <TabPanel value="devices">
                            <DataTable :value="devices" data-key="id" responsive-layout="scroll">
                                <Column header="Device">
                                    <template #body="{ data }">
                                        <div style="font-weight: 600">{{ data.device_name || '—' }}</div>
                                        <div class="small muted">{{ data.platform || '—' }}</div>
                                    </template>
                                </Column>
                                <Column header="Status">
                                    <template #body="{ data }">
                                        <Tag :value="data.is_active ? 'Active' : 'Revoked'" :severity="data.is_active ? 'success' : 'secondary'" />
                                    </template>
                                </Column>
                                <Column header="Last seen">
                                    <template #body="{ data }">{{ data.last_seen_at ? formatDate(data.last_seen_at) : '—' }}</template>
                                </Column>
                                <Column header="Registered">
                                    <template #body="{ data }">{{ formatDate(data.created_at) }}</template>
                                </Column>
                                <template #empty>
                                    <div class="empty-state"><i class="pi pi-mobile" /> No registered devices</div>
                                </template>
                            </DataTable>
                        </TabPanel>
                    </TabPanels>
                </Tabs>
            </div>

            <!-- Edit -->
            <Dialog v-model:visible="editDialog" header="Edit member" modal :style="{ width: '520px' }">
                <div class="stack" style="gap: 14px">
                    <div class="auth-field">
                        <label>Full name</label>
                        <InputText v-model="form.name" :invalid="!!errors.name" />
                        <small v-if="errors.name" style="color: var(--danger)">{{ errors.name[0] }}</small>
                    </div>
                    <div class="auth-field">
                        <label>Email</label>
                        <InputText v-model="form.email" type="email" :invalid="!!errors.email" />
                        <small v-if="errors.email" style="color: var(--danger)">{{ errors.email[0] }}</small>
                    </div>
                    <div class="auth-field">
                        <label>Mobile</label>
                        <InputText v-model="form.mobile" :invalid="!!errors.mobile" />
                        <small v-if="errors.mobile" style="color: var(--danger)">{{ errors.mobile[0] }}</small>
                    </div>
                    <div class="auth-field">
                        <label>Country code</label>
                        <InputText v-model="form.country_code" />
                    </div>
                    <div class="row">
                        <ToggleSwitch v-model="form.marketing_opt_in" input-id="member_marketing" />
                        <label for="member_marketing">Opted in to marketing</label>
                    </div>
                </div>

                <template #footer>
                    <Button label="Cancel" text severity="secondary" @click="editDialog = false" />
                    <Button label="Save changes" icon="pi pi-check" :loading="saving" @click="save" />
                </template>
            </Dialog>

            <!-- Reason -->
            <Dialog
                v-model:visible="reasonDialog"
                :header="reasonAction === 'erase' ? 'Erase personal data' : reasonAction === 'activate' ? 'Activate member' : 'Deactivate member'"
                modal
                :style="{ width: '520px' }"
            >
                <div class="stack" style="gap: 14px">
                    <Message v-if="reasonAction === 'erase'" severity="warn" :closable="false">
                        This removes the member's identifying details and closes the account. Audit and
                        legal-hold records are retained. This cannot be undone.
                    </Message>
                    <Message v-else-if="reasonAction === 'deactivate'" severity="warn" :closable="false">
                        Deactivating signs the member out of every device and blocks app access until the
                        account is activated again.
                    </Message>
                    <div class="auth-field">
                        <label>Reason (recorded in the audit trail)</label>
                        <Textarea v-model="reason" rows="3" auto-resize />
                    </div>
                </div>

                <template #footer>
                    <Button label="Cancel" text severity="secondary" @click="reasonDialog = false" />
                    <Button
                        :label="reasonAction === 'erase' ? 'Erase data' : 'Confirm'"
                        :severity="reasonAction === 'erase' ? 'danger' : 'primary'"
                        icon="pi pi-check"
                        :loading="reasonSaving"
                        @click="confirmReason"
                    />
                </template>
            </Dialog>
        </template>
    </div>
</template>
