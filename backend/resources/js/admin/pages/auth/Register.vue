<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import { useAuthStore } from '../../stores/auth';
import { errorMessage } from '../../api/client';

const auth = useAuthStore();
const router = useRouter();
const toast = useToast();

const form = reactive({
    name: '',
    email: '',
    mobile: '',
    password: '',
    password_confirmation: '',
});

const errors = reactive({});
const submitting = ref(false);

async function submit() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    submitting.value = true;

    try {
        await auth.register({ ...form });
        toast.add({ severity: 'success', summary: 'Account created', detail: 'Welcome aboard!', life: 3000 });
        router.push('/admin/dashboard');
    } catch (error) {
        if (error.response?.status === 422 && error.response.data.errors) {
            Object.assign(errors, error.response.data.errors);
        }
        toast.add({ severity: 'error', summary: 'Registration failed', detail: errorMessage(error), life: 4000 });
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div>
        <h1>Create account</h1>
        <p class="auth-lead">Register to access the worship administration console.</p>

        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label>Full name</label>
                <InputText v-model="form.name" :invalid="!!errors.name" placeholder="Jane Doe" required />
                <small v-if="errors.name" class="small" style="color: var(--danger)">{{ errors.name[0] }}</small>
            </div>

            <div class="auth-field">
                <label>Email address</label>
                <InputText v-model="form.email" type="email" :invalid="!!errors.email" placeholder="you@example.com" required />
                <small v-if="errors.email" class="small" style="color: var(--danger)">{{ errors.email[0] }}</small>
            </div>

            <div class="auth-field">
                <label>Mobile (optional)</label>
                <InputText v-model="form.mobile" placeholder="+91…" />
            </div>

            <div class="auth-field">
                <label>Password</label>
                <Password v-model="form.password" :feedback="true" toggle-mask placeholder="At least 8 characters" :invalid="!!errors.password" required />
                <small v-if="errors.password" class="small" style="color: var(--danger)">{{ errors.password[0] }}</small>
            </div>

            <div class="auth-field">
                <label>Confirm password</label>
                <Password v-model="form.password_confirmation" :feedback="false" toggle-mask required />
            </div>

            <Button type="submit" label="Create account" icon="pi pi-user-plus" :loading="submitting" style="width: 100%; justify-content: center" />

            <p class="auth-switch">
                Already registered?
                <router-link :to="{ name: 'login' }">Sign in</router-link>
            </p>
        </form>
    </div>
</template>
