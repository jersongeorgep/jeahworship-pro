<script setup>
import { useRouter } from 'vue-router';

const router = useRouter();
</script>

<template>
    <div class="card empty-state" style="padding: 70px 20px">
        <i class="pi pi-compass" style="font-size: 42px; color: var(--primary)" />
        <h2 style="margin: 12px 0 6px">Page not found</h2>
        <p class="muted">The page you were looking for does not exist.</p>
        <Button label="Go to dashboard" icon="pi pi-home" style="margin-top: 18px" @click="router.push('/admin/dashboard')" />
    </div>
</template>
