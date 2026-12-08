<script setup>
import { onMounted, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../api/client';

const toast = useToast();
const status = ref(null);
const loading = ref(true);

const paymentLoading = ref(true);
const paymentSaving = ref(false);
const paymentTesting = ref(false);
const paymentInfo = ref(null);
const paymentForm = ref({
    driver: 'upi',
    currency: 'INR',
    capture_method: 'automatic',
    upi_id: '',
    upi_payee_name: 'Jeah Worship',
    upi_merchant_code: '',
    razorpay_key_id: '',
    razorpay_key_secret: '',
    razorpay_webhook_secret: '',
});

const driverCards = [
    {
        value: 'upi',
        title: 'Direct UPI Apps',
        sub: 'Opens GPay, PhonePe, Paytm, BHIM directly · Zero fee',
        icon: 'pi pi-mobile',
        badge: 'Recommended',
    },
    {
        value: 'razorpay',
        title: 'Razorpay Gateway',
        sub: 'Auto-verified UPI, Cards & NetBanking via Razorpay',
        icon: 'pi pi-credit-card',
        badge: null,
    },
    {
        value: 'fake',
        title: 'Test / Fake Mode',
        sub: 'Instant local testing without real payments',
        icon: 'pi pi-wrench',
        badge: null,
    },
];

const captureOptions = [
    { label: 'Automatic capture (Recommended)', value: 'automatic' },
    { label: 'Manual capture', value: 'manual' },
];

async function loadAiStatus() {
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

async function loadPaymentSettings() {
    paymentLoading.value = true;
    try {
        const { data } = await client.get('/payment-settings');
        paymentInfo.value = data;
        paymentForm.value = {
            driver: data.driver || 'upi',
            currency: data.currency || 'INR',
            capture_method: data.capture_method || 'automatic',
            upi_id: data.upi_id || '',
            upi_payee_name: (!data.upi_payee_name || data.upi_payee_name === 'Laravel') ? 'Jeah Worship' : data.upi_payee_name,
            upi_merchant_code: data.upi_merchant_code || '',
            razorpay_key_id: data.razorpay_key_id || '',
            razorpay_key_secret: '',
            razorpay_webhook_secret: '',
        };
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Payment settings failed', detail: errorMessage(error), life: 4000 });
    } finally {
        paymentLoading.value = false;
    }
}

async function savePaymentSettings() {
    paymentSaving.value = true;
    try {
        const payload = {
            driver: paymentForm.value.driver,
            currency: paymentForm.value.currency || 'INR',
            capture_method: paymentForm.value.capture_method,
            upi_id: paymentForm.value.upi_id.trim(),
            upi_payee_name: paymentForm.value.upi_payee_name.trim(),
            upi_merchant_code: paymentForm.value.upi_merchant_code.trim(),
            razorpay_key_id: paymentForm.value.razorpay_key_id,
        };
        if (paymentForm.value.razorpay_key_secret.trim()) {
            payload.razorpay_key_secret = paymentForm.value.razorpay_key_secret.trim();
        }
        if (paymentForm.value.razorpay_webhook_secret.trim()) {
            payload.razorpay_webhook_secret = paymentForm.value.razorpay_webhook_secret.trim();
        }
        const { data } = await client.put('/payment-settings', payload);
        paymentInfo.value = data.data;
        paymentForm.value.razorpay_key_secret = '';
        paymentForm.value.razorpay_webhook_secret = '';
        toast.add({ severity: 'success', summary: 'Saved', detail: data.message || 'Payment settings updated.', life: 3500 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4500 });
    } finally {
        paymentSaving.value = false;
    }
}

async function testGatewayConnection() {
    paymentTesting.value = true;
    try {
        const { data } = await client.post('/payment-settings/test', {
            driver: paymentForm.value.driver,
            upi_id: paymentForm.value.upi_id.trim(),
            upi_payee_name: paymentForm.value.upi_payee_name.trim(),
        });
        toast.add({ severity: 'success', summary: 'Gateway ready', detail: data.message, life: 4500 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Check failed', detail: errorMessage(error), life: 5000 });
    } finally {
        paymentTesting.value = false;
    }
}

async function copyWebhookUrl() {
    if (!paymentInfo.value?.webhook_url) return;
    try {
        await navigator.clipboard.writeText(paymentInfo.value.webhook_url);
        toast.add({ severity: 'info', summary: 'Copied', detail: 'Webhook URL copied to clipboard.', life: 2500 });
    } catch {
        toast.add({ severity: 'warn', summary: 'Copy manually', detail: paymentInfo.value.webhook_url, life: 4000 });
    }
}

function driverBadgeLabel() {
    if (paymentInfo.value?.driver === 'upi') return 'Direct UPI Apps';
    if (paymentInfo.value?.driver === 'razorpay') {
        return paymentInfo.value?.is_live ? 'Razorpay · LIVE' : 'Razorpay · TEST';
    }
    return 'Fake / Local Test';
}

function isCurrentConfigured() {
    if (paymentInfo.value?.driver === 'upi') return Boolean(paymentInfo.value?.upi_configured);
    if (paymentInfo.value?.driver === 'razorpay') return Boolean(paymentInfo.value?.razorpay_configured);
    return true;
}

onMounted(() => {
    loadPaymentSettings();
    loadAiStatus();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Settings</h1>
                <div class="page-desc">Direct UPI payments, Razorpay gateway, AI providers, and system status.</div>
            </div>
        </div>

        <!-- Payment Gateway -->
        <div class="card">
            <div class="spread" style="margin-bottom: 18px; flex-wrap: wrap; gap: 12px">
                <div>
                    <div class="card-title">Payment Gateway</div>
                    <div class="card-sub">
                        Donations use UPI only. Marketplace uses UPI + Cash on Delivery.
                    </div>
                </div>
                <div class="row" style="gap: 8px">
                    <Tag
                        :value="driverBadgeLabel()"
                        :severity="isCurrentConfigured() ? 'success' : 'warn'"
                    />
                    <Tag
                        v-if="!isCurrentConfigured()"
                        :value="paymentInfo?.driver === 'upi' ? 'UPI ID missing' : 'Keys missing'"
                        severity="danger"
                    />
                </div>
            </div>

            <!-- Payment Mode Cards -->
            <div class="pay-label" style="margin-bottom: 10px">Active payment mode</div>
            <div class="mode-grid">
                <button
                    v-for="mode in driverCards"
                    :key="mode.value"
                    type="button"
                    class="mode-card"
                    :class="{ active: paymentForm.driver === mode.value }"
                    @click="paymentForm.driver = mode.value"
                >
                    <div class="mode-card-top">
                        <span class="mode-icon">
                            <i :class="mode.icon" />
                        </span>
                        <Tag v-if="mode.badge" :value="mode.badge" severity="success" style="font-size: 10px" />
                    </div>
                    <div class="mode-title">{{ mode.title }}</div>
                    <div class="mode-sub">{{ mode.sub }}</div>
                </button>
            </div>

            <!-- Direct UPI Settings -->
            <template v-if="paymentForm.driver === 'upi'">
                <Divider />
                <div class="pay-grid">
                    <div class="pay-field">
                        <label class="pay-label">Your UPI ID (VPA) *</label>
                        <InputText
                            v-model="paymentForm.upi_id"
                            placeholder="e.g. yourchurch@sbi or name@okaxis"
                            style="width: 100%"
                        />
                        <small class="muted">
                            Tapping Pay opens GPay, PhonePe, Paytm, or BHIM directly with this UPI ID and exact amount pre-filled.
                        </small>
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Payee / Ministry Name *</label>
                        <InputText
                            v-model="paymentForm.upi_payee_name"
                            placeholder="Jeah Worship"
                            style="width: 100%"
                        />
                        <small class="muted">Displayed as the recipient name inside the user's UPI app.</small>
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Currency</label>
                        <InputText v-model="paymentForm.currency" maxlength="3" placeholder="INR" style="width: 100%" />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Merchant Category Code (Optional)</label>
                        <InputText
                            v-model="paymentForm.upi_merchant_code"
                            placeholder="e.g. 8398 — leave blank for standard UPI"
                            style="width: 100%"
                        />
                        <small class="muted">Only needed if your bank assigned a UPI merchant code.</small>
                    </div>
                </div>
            </template>

            <!-- Razorpay Settings -->
            <template v-else-if="paymentForm.driver === 'razorpay'">
                <Divider />
                <div class="pay-grid">
                    <div class="pay-field">
                        <label class="pay-label">Razorpay Key ID</label>
                        <InputText
                            v-model="paymentForm.razorpay_key_id"
                            placeholder="rzp_test_xxxxxxxxxxxxxx or rzp_live_xxxxxxxxxxxxxx"
                            style="width: 100%"
                        />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">
                            Razorpay Key Secret
                            <span v-if="paymentInfo?.razorpay_key_secret_set" class="small muted">
                                (saved: {{ paymentInfo.razorpay_key_secret_hint }})
                            </span>
                        </label>
                        <InputText
                            v-model="paymentForm.razorpay_key_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="paymentInfo?.razorpay_key_secret_set ? 'Leave blank to keep existing secret' : 'Enter Razorpay Key Secret'"
                            style="width: 100%"
                        />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">
                            Razorpay Webhook Secret
                            <span v-if="paymentInfo?.razorpay_webhook_secret_set" class="small muted">
                                (saved: {{ paymentInfo.razorpay_webhook_secret_hint }})
                            </span>
                        </label>
                        <InputText
                            v-model="paymentForm.razorpay_webhook_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="paymentInfo?.razorpay_webhook_secret_set ? 'Leave blank to keep existing webhook secret' : 'Enter Razorpay Webhook Secret'"
                            style="width: 100%"
                        />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Capture mode</label>
                        <Dropdown
                            v-model="paymentForm.capture_method"
                            :options="captureOptions"
                            optionLabel="label"
                            optionValue="value"
                            style="width: 100%"
                        />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Currency</label>
                        <InputText v-model="paymentForm.currency" maxlength="3" placeholder="INR" style="width: 100%" />
                    </div>

                    <div class="pay-field">
                        <label class="pay-label">Webhook endpoint URL</label>
                        <div class="row" style="gap: 8px">
                            <InputText :modelValue="paymentInfo?.webhook_url || ''" readonly style="flex: 1" />
                            <Button icon="pi pi-copy" severity="secondary" outlined @click="copyWebhookUrl" title="Copy webhook URL" />
                        </div>
                    </div>
                </div>
            </template>

            <!-- Fake Mode -->
            <template v-else>
                <Divider />
                <div class="pay-grid">
                    <div class="pay-field">
                        <label class="pay-label">Currency</label>
                        <InputText v-model="paymentForm.currency" maxlength="3" placeholder="INR" style="width: 100%" />
                    </div>
                </div>
            </template>

            <div class="row" style="gap: 10px; margin-top: 20px; justify-content: flex-end">
                <Button
                    :label="paymentForm.driver === 'upi' ? 'Verify UPI Config' : 'Test Connection'"
                    icon="pi pi-bolt"
                    severity="secondary"
                    outlined
                    :loading="paymentTesting"
                    @click="testGatewayConnection"
                />
                <Button
                    label="Save Payment Settings"
                    icon="pi pi-save"
                    :loading="paymentSaving"
                    @click="savePaymentSettings"
                />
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
            In <b>Direct UPI Apps</b> mode, users tap Pay to open GPay / PhonePe / Paytm / BHIM directly with your UPI ID &amp; amount pre-filled, then enter their 12-digit UTR for an instant receipt. You can review or update any donation status anytime on the <b>Donations</b> page.
        </Message>
    </div>
</template>

<style scoped>
.mode-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

@media (max-width: 820px) {
    .mode-grid,
    .pay-grid {
        grid-template-columns: 1fr !important;
    }
}

.mode-card {
    text-align: left;
    padding: 16px;
    border-radius: 14px;
    border: 1.5px solid var(--border, #e2e8f0);
    background: var(--surface-2, #f8fafc);
    cursor: pointer;
    transition: border-color 0.16s ease, background 0.16s ease, box-shadow 0.16s ease;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.mode-card:hover {
    border-color: var(--primary, #0b5fa8);
}

.mode-card.active {
    border-color: var(--primary, #0b5fa8);
    background: color-mix(in srgb, var(--primary, #0b5fa8) 8%, var(--surface, #ffffff));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary, #0b5fa8) 14%, transparent);
}

.mode-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 4px;
}

.mode-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--primary, #0b5fa8) 14%, transparent);
    color: var(--primary, #0b5fa8);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.mode-title {
    font-weight: 700;
    font-size: 14.5px;
    color: var(--text, #0f172a);
}

.mode-sub {
    font-size: 12px;
    color: var(--text-muted, #64748b);
    line-height: 1.4;
}

.pay-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.pay-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.pay-label {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--text, #0f172a);
}
</style>
