<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useThemeStore } from '../stores/theme';

const emit = defineEmits(['toggle-sidebar']);

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const theme = useThemeStore();

const menu = ref();
const menuItems = ref([]);

const title = computed(() => route.meta.title || 'Admin');
const initials = computed(() =>
    (auth.user?.name || '?')
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
);
const primaryRole = computed(() => auth.roles[0] || 'member');

function openMenu(event) {
    menuItems.value = [
        { label: 'My profile', icon: 'pi pi-user', command: () => router.push({ name: 'profile' }) },
        ...(auth.has('settings.manage')
            ? [{ label: 'Settings', icon: 'pi pi-cog', command: () => router.push({ name: 'settings' }) }]
            : []),
        { separator: true },
        {
            label: 'Sign out',
            icon: 'pi pi-sign-out',
            command: async () => {
                await auth.logout();
                router.push({ name: 'login' });
            },
        },
    ];
    menu.value.toggle(event);
}
</script>

<template>
    <header class="admin-topbar">
        <button class="icon-btn" type="button" aria-label="Toggle navigation" @click="emit('toggle-sidebar')">
            <i class="pi pi-bars" />
        </button>

        <div>
            <div class="topbar-title">{{ title }}</div>
            <div class="topbar-subtitle">{{ auth.user?.email }}</div>
        </div>

        <div class="topbar-spacer" />

        <span
            v-if="auth.roles.length"
            class="user-role small"
            style="text-transform: capitalize"
        >
            {{ auth.roles.join(', ') }}
        </span>

        <button
            class="icon-btn"
            type="button"
            :aria-label="theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
            @click="theme.toggle()"
        >
            <i :class="theme.dark ? 'pi pi-sun' : 'pi pi-moon'" />
        </button>

        <div class="topbar-user" role="button" tabindex="0" @click="openMenu" @keydown.enter="openMenu">
            <Avatar :label="initials" size="normal" shape="circle" style="background: var(--primary); color: #fff" />
            <div class="hide-sm">
                <div class="user-name">{{ auth.user?.name }}</div>
                <div class="user-role">{{ primaryRole }}</div>
            </div>
            <i class="pi pi-chevron-down small muted" />
        </div>

        <Menu ref="menu" :model="menuItems" :popup="true" />
    </header>
</template>

<style scoped>
.hide-sm {
    line-height: 1.15;
}
@media (max-width: 720px) {
    .hide-sm,
    .topbar-subtitle {
        display: none;
    }
}
</style>
