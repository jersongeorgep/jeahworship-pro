<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useThemeStore } from '../stores/theme';

const emit = defineEmits(['toggle-sidebar', 'open-command']);

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const theme = useThemeStore();

const userMenu = ref();
const quickMenu = ref();
const userMenuItems = ref([]);
const quickMenuItems = ref([]);

const title = computed(() => route.meta.title || 'Admin');
const sectionLabel = computed(() => {
    const path = route.path;
    if (path.includes('/marketplace/')) return 'Marketplace';
    if (path.includes('/songs') || path.includes('/songbooks') || path.includes('/categories')) return 'Content';
    if (path.includes('/notifications')) return 'Communications';
    if (path.includes('/members') || path.includes('/users') || path.includes('/roles')) return 'People';
    if (path.includes('/ai/')) return 'AI Tools';
    if (path.includes('/settings') || path.includes('/profile')) return 'System';
    return 'Overview';
});

const initials = computed(() =>
    (auth.user?.name || '?')
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
);
const primaryRole = computed(() => auth.roles[0] || 'member');

const hasQuickActions = computed(
    () =>
        auth.canAccess('songs.create') ||
        auth.canAccess('notifications.create') ||
        auth.canAccess('ai.ocr')
);

function openQuickMenu(event) {
    const items = [];
    if (auth.canAccess('songs.create')) {
        items.push({
            label: 'Add new song',
            icon: 'pi pi-music',
            command: () => router.push({ name: 'song-create' }),
        });
    }
    if (auth.canAccess('notifications.create')) {
        items.push({
            label: 'Create notification',
            icon: 'pi pi-send',
            command: () => router.push({ name: 'notifications-create' }),
        });
    }
    if (auth.canAccess('ai.ocr')) {
        items.push({
            label: 'Scan OCR document',
            icon: 'pi pi-file',
            command: () => router.push({ name: 'ocr-documents' }),
        });
    }
    if (auth.canAccess('marketplace.products.view')) {
        items.push({
            label: 'Review marketplace listings',
            icon: 'pi pi-shopping-bag',
            command: () => router.push({ name: 'marketplace-products' }),
        });
    }
    quickMenuItems.value = items;
    quickMenu.value.toggle(event);
}

function openUserMenu(event) {
    userMenuItems.value = [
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
    userMenu.value.toggle(event);
}
</script>

<template>
    <header class="admin-topbar">
        <button
            class="icon-btn topbar-menu-btn"
            type="button"
            aria-label="Toggle navigation"
            @click="emit('toggle-sidebar')"
        >
            <i class="pi pi-bars" />
        </button>

        <div class="topbar-crumb-block">
            <div class="topbar-breadcrumb">
                <router-link :to="{ name: 'dashboard' }">Admin</router-link>
                <i class="pi pi-angle-right" />
                <span>{{ sectionLabel }}</span>
            </div>
            <div class="topbar-title">{{ title }}</div>
        </div>

        <div class="topbar-spacer" />

        <button
            type="button"
            class="topbar-cmd-trigger"
            aria-label="Open quick search"
            @click="emit('open-command')"
        >
            <i class="pi pi-search" />
            <span class="hide-md">Quick jump…</span>
            <kbd class="hide-md">Ctrl K</kbd>
        </button>

        <button
            v-if="hasQuickActions"
            v-tooltip.bottom="'Quick create'"
            type="button"
            class="topbar-create-btn"
            aria-label="Quick create"
            @click="openQuickMenu"
        >
            <i class="pi pi-plus" />
            <span class="hide-md">Create</span>
        </button>
        <Menu ref="quickMenu" :model="quickMenuItems" :popup="true" />

        <button
            v-tooltip.bottom="theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
            class="icon-btn"
            type="button"
            :aria-label="theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
            @click="theme.toggle()"
        >
            <i :class="theme.dark ? 'pi pi-sun' : 'pi pi-moon'" />
        </button>

        <div
            class="topbar-user"
            role="button"
            tabindex="0"
            @click="openUserMenu"
            @keydown.enter="openUserMenu"
        >
            <Avatar
                :label="initials"
                size="normal"
                shape="circle"
                class="topbar-avatar"
            />
            <div class="hide-sm">
                <div class="user-name">{{ auth.user?.name }}</div>
                <div class="user-role">{{ primaryRole }}</div>
            </div>
            <i class="pi pi-chevron-down small muted hide-sm" />
        </div>

        <Menu ref="userMenu" :model="userMenuItems" :popup="true" />
    </header>
</template>

<style scoped>
.hide-sm {
    line-height: 1.15;
}
@media (max-width: 960px) {
    .hide-md {
        display: none;
    }
}
@media (max-width: 720px) {
    .hide-sm,
    .topbar-breadcrumb {
        display: none;
    }
}
</style>
