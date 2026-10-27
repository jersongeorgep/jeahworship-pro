<script setup>
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();
</script>

<template>
    <div class="card empty-state" style="padding: 70px 20px">
        <i class="pi pi-lock" style="font-size: 42px; color: var(--warning)" />
        <h2 style="margin: 12px 0 6px">Access restricted</h2>
        <p class="muted">Your role does not grant access to this area.</p>
        <p v-if="route.query.need" class="small muted">
            Required permission: <Tag :value="route.query.need" severity="warn" />
        </p>
        <Button label="Back to dashboard" icon="pi pi-home" style="margin-top: 18px" @click="router.push('/admin/dashboard')" />
    </div>
</template>
