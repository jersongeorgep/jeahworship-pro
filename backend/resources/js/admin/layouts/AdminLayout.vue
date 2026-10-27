<script setup>
import { ref } from 'vue';
import { RouterView } from 'vue-router';
import AppSidebar from '../components/AppSidebar.vue';
import AppTopbar from '../components/AppTopbar.vue';

const sidebarOpen = ref(false);
</script>

<template>
    <div class="admin-shell">
        <div v-if="sidebarOpen" class="sidebar-backdrop" @click="sidebarOpen = false" />
        <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />
        <div class="admin-main">
            <AppTopbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />
            <main class="admin-content">
                <RouterView />
            </main>
        </div>
    </div>
</template>
