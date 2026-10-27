<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

const rows = ref([]);
const loading = ref(false);
const permissionGroups = ref([]);
const flatPermissions = ref([]);
const dialog = ref(false);
const editing = ref(null);
const saving = ref(false);
const errors = reactive({});

const form = reactive({ name: '', permissions: [] });

const canManage = computed(() => auth.has('roles.manage'));
const isProtected = (role) => ['admin', 'super-admin'].includes(role.name);

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/roles', { params: { per_page: 100 } });
        rows.value = data.data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadPermissions() {
    try {
        const { data } = await client.get('/permissions');
        permissionGroups.value = data.groups;
        flatPermissions.value = data.flat;
    } catch {
        permissionGroups.value = [];
    }
}

function openCreate() {
    editing.value = null;
    form.name = '';
    form.permissions = [];
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

function openEdit(role) {
    editing.value = role;
    form.name = role.name;
    form.permissions = [...(role.permissions || [])];
    Object.keys(errors).forEach((key) => delete errors[key]);
    dialog.value = true;
}

function toggleGroup(group, checked) {
    const names = group.permissions.map((permission) => permission.name);
    if (checked) {
        form.permissions = Array.from(new Set([...form.permissions, ...names]));
    } else {
        form.permissions = form.permissions.filter((name) => !names.includes(name));
    }
}

function groupChecked(group) {
    return group.permissions.every((permission) => form.permissions.includes(permission.name));
}

function groupIndeterminate(group) {
    const checked = group.permissions.filter((permission) => form.permissions.includes(permission.name)).length;
    return checked > 0 && checked < group.permissions.length;
}

async function save() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    saving.value = true;

    try {
        if (editing.value) {
            await client.put(`/roles/${editing.value.id}`, { ...form });
            toast.add({ severity: 'success', summary: 'Role updated', life: 2500 });
        } else {
            await client.post('/roles', { ...form });
            toast.add({ severity: 'success', summary: 'Role created', life: 2500 });
        }
        dialog.value = false;
        await load();
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Save failed', detail: errorMessage(error), life: 4000 });
    } finally {
        saving.value = false;
    }
}

function remove(role) {
    confirm.require({
        message: `Delete the "${role.name}" role?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/roles/${role.id}`);
                toast.add({ severity: 'success', summary: 'Role deleted', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3500 });
            }
        },
    });
}

onMounted(() => {
    load();
    loadPermissions();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Roles &amp; permissions</h1>
                <div class="page-desc">Define access levels and grant granular permissions per role.</div>
            </div>
            <div class="page-actions">
                <Button v-if="canManage" label="New role" icon="pi pi-plus" @click="openCreate" />
            </div>
        </div>

        <div class="grid grid-3">
            <div v-for="role in rows" :key="role.id" class="card">
                <div class="spread" style="align-items: flex-start">
                    <div>
                        <div class="card-title mb-0" style="text-transform: capitalize">{{ role.name }}</div>
                        <div class="small muted">{{ role.users_count }} member(s)</div>
                    </div>
                    <div class="row" style="gap: 4px; flex-wrap: nowrap">
                        <Button v-if="canManage" icon="pi pi-pencil" text rounded severity="secondary" v-tooltip.top="'Edit'" @click="openEdit(role)" />
                        <Button
                            v-if="canManage && !isProtected(role)"
                            icon="pi pi-trash"
                            text
                            rounded
                            severity="danger"
                            v-tooltip.top="'Delete'"
                            @click="remove(role)"
                        />
                        <i v-else-if="isProtected(role)" class="pi pi-lock muted" v-tooltip.top="'Protected role'" />
                    </div>
                </div>
                <Divider />
                <div class="row" style="gap: 5px; max-height: 120px; overflow-y: auto">
                    <Tag
                        v-for="permission in role.permissions"
                        :key="permission"
                        :value="permission"
                        severity="secondary"
                    />
                    <span v-if="!role.permissions?.length" class="small muted">No permissions assigned</span>
                </div>
            </div>

            <div v-if="!loading && !rows.length" class="empty-state" style="grid-column: 1 / -1">
                <i class="pi pi-shield" /> No roles yet
            </div>
        </div>

        <Dialog v-model:visible="dialog" :header="editing ? `Edit role: ${editing.name}` : 'New role'" modal :style="{ width: '640px' }">
            <div class="stack" style="gap: 16px">
                <div class="auth-field">
                    <label>Role name</label>
                    <InputText v-model="form.name" :invalid="!!errors.name" placeholder="e.g. moderator" />
                    <small v-if="errors.name" style="color: var(--danger)">{{ errors.name[0] }}</small>
                </div>

                <div>
                    <label class="small muted" style="font-weight: 600">Permissions</label>
                    <div class="stack" style="gap: 12px; margin-top: 10px">
                        <div v-for="group in permissionGroups" :key="group.module" class="card" style="padding: 14px 16px">
                            <div class="spread" style="margin-bottom: 8px">
                                <span style="font-weight: 600; text-transform: capitalize">{{ group.module }}</span>
                                <Checkbox
                                    :model-value="groupChecked(group)"
                                    binary
                                    :indeterminate="groupIndeterminate(group)"
                                    @update:model-value="(checked) => toggleGroup(group, checked)"
                                />
                            </div>
                            <div class="row" style="gap: 14px">
                                <label v-for="permission in group.permissions" :key="permission.id" class="row small" style="gap: 7px; cursor: pointer">
                                    <Checkbox v-model="form.permissions" :value="permission.name" />
                                    <span>{{ permission.name }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <Button label="Cancel" text severity="secondary" @click="dialog = false" />
                <Button :label="editing ? 'Save changes' : 'Create role'" icon="pi pi-check" :loading="saving" @click="save" />
            </template>
        </Dialog>
    </div>
</template>
