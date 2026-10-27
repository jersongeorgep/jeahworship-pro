<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../api/client';
import { useAuthStore } from '../stores/auth';
import { useThemeStore } from '../stores/theme';
import { setToken } from '../api/client';

const auth = useAuthStore();
const theme = useThemeStore();
const toast = useToast();

const profileForm = reactive({ name: '', email: '', mobile: '' });
const passwordForm = reactive({ current_password: '', password: '', password_confirmation: '' });
const savingProfile = ref(false);
const savingPassword = ref(false);
const errors = reactive({});

async function saveProfile() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    savingProfile.value = true;
    try {
        const { data } = await client.put('/auth/profile', { ...profileForm });
        auth.user = data;
        toast.add({ severity: 'success', summary: 'Profile updated', life: 2500 });
    } catch (error) {
        if (error.response?.status === 422) Object.assign(errors, error.response.data.errors || {});
        toast.add({ severity: 'error', summary: 'Update failed', detail: errorMessage(error), life: 4000 });
    } finally {
        savingProfile.value = false;
    }
}

async function savePassword() {
    savingPassword.value = true;
    try {
        const { data } = await client.put('/auth/password', { ...passwordForm });
        if (data.access_token) {
            setToken(data.access_token);
            auth.token = data.access_token;
        }
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';
        toast.add({ severity: 'success', summary: 'Password changed', life: 2500 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Change failed', detail: errorMessage(error), life: 4000 });
    } finally {
        savingPassword.value = false;
    }
}

onMounted(() => {
    profileForm.name = auth.user?.name || '';
    profileForm.email = auth.user?.email || '';
    profileForm.mobile = auth.user?.mobile || '';
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>My profile</h1>
                <div class="page-desc">Manage your personal details, security and appearance.</div>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="card-title">Account details</div>
                <div class="card-sub">Your public information</div>
                <div class="stack" style="gap: 14px">
                    <div class="auth-field">
                        <label>Name</label>
                        <InputText v-model="profileForm.name" :invalid="!!errors.name" />
                        <small v-if="errors.name" style="color: var(--danger)">{{ errors.name[0] }}</small>
                    </div>
                    <div class="auth-field">
                        <label>Email</label>
                        <InputText v-model="profileForm.email" type="email" :invalid="!!errors.email" />
                        <small v-if="errors.email" style="color: var(--danger)">{{ errors.email[0] }}</small>
                    </div>
                    <div class="auth-field">
                        <label>Mobile</label>
                        <InputText v-model="profileForm.mobile" />
                    </div>
                    <div class="row">
                        <Button label="Save profile" icon="pi pi-check" :loading="savingProfile" @click="saveProfile" />
                    </div>
                    <Divider />
                    <div>
                        <div class="small muted" style="font-weight: 600; margin-bottom: 6px">Roles</div>
                        <div class="row" style="gap: 6px">
                            <Tag v-for="role in auth.roles" :key="role" :value="role" severity="info" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="stack">
                <div class="card">
                    <div class="card-title">Change password</div>
                    <div class="card-sub">Use at least 8 characters</div>
                    <div class="stack" style="gap: 14px">
                        <div class="auth-field">
                            <label>Current password</label>
                            <Password v-model="passwordForm.current_password" :feedback="false" toggle-mask />
                        </div>
                        <div class="auth-field">
                            <label>New password</label>
                            <Password v-model="passwordForm.password" :feedback="true" toggle-mask />
                        </div>
                        <div class="auth-field">
                            <label>Confirm new password</label>
                            <Password v-model="passwordForm.password_confirmation" :feedback="false" toggle-mask />
                        </div>
                        <div class="row">
                            <Button label="Update password" icon="pi pi-lock" :loading="savingPassword" @click="savePassword" />
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-title">Appearance</div>
                    <div class="card-sub">Choose your preferred theme</div>
                    <div class="row" style="justify-content: space-between">
                        <span>Dark mode</span>
                        <ToggleSwitch :model-value="theme.dark" @update:model-value="theme.toggle()" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
