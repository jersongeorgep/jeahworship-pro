<script setup>
import { RouterView } from 'vue-router';
</script>

<template>
    <RouterView />
    <Toast position="top-right" />
    <ConfirmDialog />
</template>
