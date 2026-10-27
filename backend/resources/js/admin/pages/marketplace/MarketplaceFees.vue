<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const rules = ref([]);
const settings = ref([]);
const categories = ref([]);
const loading = ref(false);
const saving = ref(false);

const canManage = auth.has('marketplace.settings.manage');

const ruleDialog = ref(false);
const editingRule = ref(null);
const ruleForm = reactive({
    side: 'seller',
    type: 'percentage',
    value: 5,
    marketplace_category_id: null,
    min_fee: null,
    max_fee: null,
    tax_percent: 18,
    priority: 0,
    is_active: true,
    description: '',
});

const sideOptions = [
    { label: 'Buyer', value: 'buyer' },
    { label: 'Seller', value: 'seller' },
];
const typeOptions = [
    { label: 'Percentage', value: 'percentage' },
    { label: 'Fixed', value: 'fixed' },
];

const categoryOptions = computed(() => categories.value.map((category) => ({ label: category.name, value: category.id })));

function money(value) {
    if (value === null || value === undefined) return '—';
    return Number(value).toFixed(2);
}

async function loadRules() {
    loading.value = true;
    try {
        const response = await client.get('/marketplace/fee-rules');
        rules.value = response.data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadSettings() {
    try {
        const response = await client.get('/marketplace/settings');
        settings.value = response.data.data.map((setting) => ({
            ...setting,
            value: normalize(setting),
        }));
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    }
}

function normalize(setting) {
    if (setting.value === null || setting.value === undefined) return '';
    if (setting.type === 'bool') return setting.value === '1' || setting.value === 'true' || setting.value === true;
    if (setting.type === 'int' || setting.type === 'float') return Number(setting.value);
    return setting.value;
}

async function loadCategories() {
    try {
        const response = await client.get('/marketplace/categories');
        categories.value = response.data.data;
    } catch {
        categories.value = [];
    }
}

function openRule(row = null) {
    editingRule.value = row;
    ruleForm.side = row?.side || 'seller';
    ruleForm.type = row?.type || 'percentage';
    ruleForm.value = row?.value ?? 5;
    ruleForm.marketplace_category_id = row?.marketplace_category_id ?? null;
    ruleForm.min_fee = row?.min_fee ?? null;
    ruleForm.max_fee = row?.max_fee ?? null;
    ruleForm.tax_percent = row?.tax_percent ?? 18;
    ruleForm.priority = row?.priority ?? 0;
    ruleForm.is_active = row ? Boolean(row.is_active) : true;
    ruleForm.description = row?.description || '';
    ruleDialog.value = true;
}

async function saveRule() {
    saving.value = true;
    try {
        const payload = {
            side: ruleForm.side,
            type: ruleForm.type,
            value: Number(ruleForm.value),
            marketplace_category_id: ruleForm.marketplace_category_id || null,
            min_fee: ruleForm.min_fee === '' || ruleForm.min_fee === null ? null : Number(ruleForm.min_fee),
            max_fee: ruleForm.max_fee === '' || ruleForm.max_fee === null ? null : Number(ruleForm.max_fee),
            tax_percent: Number(ruleForm.tax_percent) || 0,
            priority: Number(ruleForm.priority) || 0,
            is_active: ruleForm.is_active,
            description: ruleForm.description || null,
        };

        if (editingRule.value) {
            await client.put(`/marketplace/fee-rules/${editingRule.value.id}`, payload);
        } else {
            await client.post('/marketplace/fee-rules', payload);
        }

        toast.add({ severity: 'success', summary: 'Fee rule saved', life: 2500 });
        ruleDialog.value = false;
        await loadRules();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

function removeRule(row) {
    confirm.require({
        message: 'Delete this fee rule?',
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/marketplace/fee-rules/${row.id}`);
                toast.add({ severity: 'success', summary: 'Fee rule removed', life: 2000 });
                await loadRules();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

function toggleRule(row) {
    editingRule.value = row;
    ruleForm.side = row.side;
    ruleForm.type = row.type;
    ruleForm.value = row.value;
    ruleForm.marketplace_category_id = row.marketplace_category_id;
    ruleForm.min_fee = row.min_fee;
    ruleForm.max_fee = row.max_fee;
    ruleForm.tax_percent = row.tax_percent;
    ruleForm.priority = row.priority;
    ruleForm.is_active = !row.is_active;
    ruleForm.description = row.description || '';
    saveRule();
}

async function saveSettings() {
    saving.value = true;
    try {
        const payload = settings.value.map((setting) => ({
            key: setting.key,
            value: setting.value,
            type: setting.type,
            label: setting.label,
            group: setting.group,
            description: setting.description,
        }));

        await client.put('/marketplace/settings', { settings: payload });
        toast.add({ severity: 'success', summary: 'Settings saved', life: 2500 });
        await loadSettings();
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 3500 });
    } finally {
        saving.value = false;
    }
}

onMounted(() => {
    loadRules();
    loadSettings();
    loadCategories();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Fees &amp; settings</h1>
                <div class="page-desc">Configure the platform fee rules and the runtime marketplace settings.</div>
            </div>
        </div>

        <div class="card">
            <div class="spread" style="margin-bottom: 14px">
                <div>
                    <div class="card-title mb-0">Fee rules</div>
                    <div class="small muted">When enabled, the most specific active rule overrides the config defaults.</div>
                </div>
                <Button v-if="canManage" label="Add rule" icon="pi pi-plus" size="small" @click="openRule()" />
            </div>

            <DataTable :value="rules" :loading="loading" data-key="id">
                <Column header="Side">
                    <template #body="{ data }"><Tag :value="data.side" severity="info" /></template>
                </Column>
                <Column header="Type">
                    <template #body="{ data }">{{ data.type }}</template>
                </Column>
                <Column header="Value">
                    <template #body="{ data }">{{ data.value }}{{ data.type === 'percentage' ? '%' : '' }}</template>
                </Column>
                <Column header="Scope">
                    <template #body="{ data }">
                        <span v-if="data.marketplace_category_id">Category #{{ data.marketplace_category_id }}</span>
                        <span v-else-if="data.seller_id">Seller #{{ data.seller_id }}</span>
                        <span v-else class="muted">Global</span>
                    </template>
                </Column>
                <Column header="Min / max">
                    <template #body="{ data }">{{ money(data.min_fee) }} / {{ money(data.max_fee) }}</template>
                </Column>
                <Column header="Tax">
                    <template #body="{ data }">{{ data.tax_percent }}%</template>
                </Column>
                <Column header="Priority">
                    <template #body="{ data }">{{ data.priority }}</template>
                </Column>
                <Column header="Active">
                    <template #body="{ data }">
                        <Tag :value="data.is_active ? 'Active' : 'Off'" :severity="data.is_active ? 'success' : 'secondary'" />
                    </template>
                </Column>
                <Column header="Actions" style="width: 120px">
                    <template #body="{ data }">
                        <div v-if="canManage" class="row" style="gap: 2px; flex-wrap: nowrap">
                            <Button icon="pi pi-pencil" text rounded size="small" severity="secondary" @click="openRule(data)" />
                            <Button icon="pi pi-power-off" text rounded size="small" severity="secondary" @click="toggleRule(data)" />
                            <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="removeRule(data)" />
                        </div>
                    </template>
                </Column>
                <template #empty>No fee rules. Config defaults apply.</template>
            </DataTable>
        </div>

        <div class="card">
            <div class="spread" style="margin-bottom: 14px">
                <div>
                    <div class="card-title mb-0">Runtime settings</div>
                    <div class="small muted">Values persisted in <code>marketplace_settings</code>.</div>
                </div>
                <Button v-if="canManage" label="Save settings" icon="pi pi-check" size="small" :loading="saving" @click="saveSettings" />
            </div>

            <div v-if="!settings.length" class="empty-state"><i class="pi pi-cog" /> No runtime settings</div>

            <div v-else class="stack" style="gap: 14px">
                <div v-for="setting in settings" :key="setting.key" class="grid grid-2" style="align-items: center; gap: 12px">
                    <div class="row-main">
                        <div class="row-title">{{ setting.label || setting.key }}</div>
                        <div class="row-sub">{{ setting.description || setting.key }}</div>
                    </div>
                    <div>
                        <ToggleSwitch v-if="setting.type === 'bool'" v-model="setting.value" />
                        <InputText
                            v-else-if="setting.type === 'int' || setting.type === 'float'"
                            v-model.number="setting.value"
                            type="number"
                            style="width: 100%"
                        />
                        <Textarea v-else-if="setting.type === 'json'" v-model="setting.value" rows="2" style="width: 100%" />
                        <InputText v-else v-model="setting.value" style="width: 100%" />
                    </div>
                </div>
            </div>
        </div>

        <Dialog v-model:visible="ruleDialog" :header="editingRule ? 'Edit fee rule' : 'Add fee rule'" modal :style="{ width: '520px' }">
            <div class="stack" style="gap: 14px">
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Side</label>
                        <Dropdown v-model="ruleForm.side" :options="sideOptions" option-label="label" option-value="value" />
                    </div>
                    <div class="auth-field">
                        <label>Type</label>
                        <Dropdown v-model="ruleForm.type" :options="typeOptions" option-label="label" option-value="value" />
                    </div>
                </div>
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Value</label>
                        <InputText v-model.number="ruleForm.value" type="number" />
                    </div>
                    <div class="auth-field">
                        <label>Tax %</label>
                        <InputText v-model.number="ruleForm.tax_percent" type="number" />
                    </div>
                </div>
                <div class="auth-field">
                    <label>Category (optional)</label>
                    <Dropdown
                        v-model="ruleForm.marketplace_category_id"
                        :options="categoryOptions"
                        option-label="label"
                        option-value="value"
                        placeholder="All categories"
                        show-clear
                    />
                </div>
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Minimum fee</label>
                        <InputText v-model.number="ruleForm.min_fee" type="number" />
                    </div>
                    <div class="auth-field">
                        <label>Maximum fee</label>
                        <InputText v-model.number="ruleForm.max_fee" type="number" />
                    </div>
                </div>
                <div class="grid grid-2">
                    <div class="auth-field">
                        <label>Priority</label>
                        <InputText v-model.number="ruleForm.priority" type="number" />
                    </div>
                    <div class="row" style="align-items: center">
                        <ToggleSwitch v-model="ruleForm.is_active" input-id="rule_active" />
                        <label for="rule_active">Active</label>
                    </div>
                </div>
                <div class="auth-field">
                    <label>Description</label>
                    <InputText v-model="ruleForm.description" />
                </div>
            </div>
            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="ruleDialog = false" />
                <Button label="Save" icon="pi pi-check" :loading="saving" @click="saveRule" />
            </template>
        </Dialog>
    </div>
</template>
