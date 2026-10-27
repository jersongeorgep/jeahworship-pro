<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import { useAuthStore } from '../../stores/auth';
import { errorMessage } from '../../api/client';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();
const toast = useToast();

const form = reactive({ email: '', password: '', remember: true });
const errors = reactive({});
const submitting = ref(false);
const showPassword = ref(false);

async function submit() {
    Object.keys(errors).forEach((key) => delete errors[key]);
    submitting.value = true;

    try {
        await auth.login({ ...form });
        toast.add({ severity: 'success', summary: 'Welcome back', detail: 'Signed in successfully.', life: 2500 });
        const redirect = route.query.redirect || '/admin/dashboard';
        router.push(redirect);
    } catch (error) {
        if (error.response?.status === 422 && error.response.data.errors) {
            Object.assign(errors, error.response.data.errors);
        }
        toast.add({
            severity: 'error',
            summary: 'Sign in failed',
            detail: errorMessage(error),
            life: 4000,
        });
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div>
        <h1>Sign in</h1>
        <p class="auth-lead">Welcome to the JeahWorship administration area.</p>

        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label for="email">Email address</label>
                <InputText
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="admin@jeahtech.in"
                    autocomplete="username"
                    :invalid="!!errors.email"
                    required
                />
                <small v-if="errors.email" class="small" style="color: var(--danger)">{{ errors.email[0] }}</small>
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <Password
                    v-model="form.password"
                    input-id="password"
                    :feedback="false"
                    toggle-mask
                    placeholder="••••••••"
                    autocomplete="current-password"
                    :invalid="!!errors.password"
                    required
                />
                <small v-if="errors.password" class="small" style="color: var(--danger)">{{ errors.password[0] }}</small>
            </div>

            <div class="auth-meta">
                <label class="row small" style="gap: 7px; cursor: pointer">
                    <Checkbox v-model="form.remember" binary />
                    <span class="muted">Keep me signed in</span>
                </label>
                <span class="muted small">Forgot password?</span>
            </div>

            <Button type="submit" label="Sign in" icon="pi pi-sign-in" :loading="submitting" style="width: 100%; justify-content: center" />

            <p class="auth-switch">
                New to the console?
                <router-link :to="{ name: 'register' }">Create an account</router-link>
            </p>
        </form>
    </div>
</template>
