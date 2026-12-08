<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterView } from 'vue-router';
import AppSidebar from '../components/AppSidebar.vue';
import AppTopbar from '../components/AppTopbar.vue';
import CommandPalette from '../components/CommandPalette.vue';

const COLLAPSE_KEY = 'admin_sidebar_collapsed';
const sidebarOpen = ref(false);
const sidebarCollapsed = ref(localStorage.getItem(COLLAPSE_KEY) === '1');
const commandOpen = ref(false);

function toggleCollapse() {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    localStorage.setItem(COLLAPSE_KEY, sidebarCollapsed.value ? '1' : '0');
}

function handleGlobalShortcut(event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        commandOpen.value = !commandOpen.value;
    }
}

onMounted(() => window.addEventListener('keydown', handleGlobalShortcut));
onBeforeUnmount(() => window.removeEventListener('keydown', handleGlobalShortcut));
</script>

<template>
    <div class="admin-shell" :class="{ 'is-collapsed': sidebarCollapsed }">
        <div v-if="sidebarOpen" class="sidebar-backdrop" @click="sidebarOpen = false" />
        <AppSidebar
            :open="sidebarOpen"
            :collapsed="sidebarCollapsed"
            @close="sidebarOpen = false"
            @toggle-collapse="toggleCollapse"
        />
        <div class="admin-main">
            <AppTopbar
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
                @open-command="commandOpen = true"
            />
            <main class="admin-content">
                <RouterView v-slot="{ Component }">
                    <Transition name="page-fade" mode="out-in">
                        <component :is="Component" />
                    </Transition>
                </RouterView>
            </main>
        </div>

        <CommandPalette :open="commandOpen" @close="commandOpen = false" />
    </div>
</template>
