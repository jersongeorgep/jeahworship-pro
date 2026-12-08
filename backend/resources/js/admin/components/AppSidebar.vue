<script setup>
import { computed, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const props = defineProps({
    open: { type: Boolean, default: false },
    collapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'toggle-collapse']);

const route = useRoute();
const auth = useAuthStore();
const filterText = ref('');

const sections = [
    {
        label: 'Overview',
        items: [
            { name: 'dashboard', label: 'Dashboard', icon: 'pi pi-chart-bar', permission: 'dashboard.view' },
            { name: 'donations', label: 'Donations', icon: 'pi pi-heart', permission: 'dashboard.view' },
        ],
    },
    {
        label: 'Content',
        items: [
            { name: 'songs', label: 'Songs', icon: 'pi pi-volume-up', permission: 'songs.view' },
            { name: 'songbooks', label: 'Songbooks', icon: 'pi pi-book', permission: 'books.view' },
            { name: 'categories', label: 'Categories & languages', icon: 'pi pi-tags', permission: 'categories.view' },
            { name: 'notifications', label: 'Notifications', icon: 'pi pi-bell', permission: 'notifications.view' },
        ],
    },
    {
        label: 'Marketplace',
        items: [
            { name: 'marketplace-products', label: 'Listings', icon: 'pi pi-shopping-bag', permission: 'marketplace.products.view' },
            { name: 'marketplace-sellers', label: 'Sellers', icon: 'pi pi-shop', permission: 'marketplace.sellers.view' },
            { name: 'marketplace-orders', label: 'Orders', icon: 'pi pi-receipt', permission: 'marketplace.orders.view' },
            { name: 'marketplace-withdrawals', label: 'Withdrawals', icon: 'pi pi-wallet', permission: 'marketplace.withdrawals.view' },
            { name: 'marketplace-moderation', label: 'Moderation', icon: 'pi pi-flag', permission: 'marketplace.reports.view' },
            { name: 'marketplace-fees', label: 'Fees & settings', icon: 'pi pi-percentage', permission: 'marketplace.settings.view' },
        ],
    },
    {
        label: 'People',
        items: [
            { name: 'members', label: 'Members', icon: 'pi pi-id-card', permission: 'members.view' },
            { name: 'member-requests', label: 'Data requests', icon: 'pi pi-inbox', permission: 'members.requests.view' },
            { name: 'users', label: 'Users', icon: 'pi pi-users', permission: 'users.view' },
            { name: 'roles', label: 'Roles & permissions', icon: 'pi pi-shield', permission: 'roles.view' },
        ],
    },
    {
        label: 'AI tools',
        items: [
            { name: 'ocr-documents', label: 'OCR documents', icon: 'pi pi-file', permission: 'ai.ocr' },
        ],
    },
    {
        label: 'System',
        items: [
            { name: 'profile', label: 'My profile', icon: 'pi pi-user' },
            { name: 'settings', label: 'Settings', icon: 'pi pi-cog', permission: 'settings.manage' },
        ],
    },
];

const visibleSections = computed(() => {
    const q = filterText.value.trim().toLowerCase();
    return sections
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => {
                if (!auth.canAccess(item.permission)) return false;
                if (!q) return true;
                return (
                    item.label.toLowerCase().includes(q) ||
                    section.label.toLowerCase().includes(q)
                );
            }),
        }))
        .filter((section) => section.items.length > 0);
});

function isActive(item) {
    return route.matched.some((matched) => matched.name === item.name);
}
</script>

<template>
    <aside class="admin-sidebar" :class="{ open: props.open, collapsed: props.collapsed }">
        <div class="sidebar-brand">
            <router-link :to="{ name: 'dashboard' }" class="sidebar-brand-link" @click="emit('close')">
                <img src="/images/logo-white.png?v=2" alt="JeahWorship" class="brand-logo" />
                <div v-if="!props.collapsed" class="brand-sub">Admin Console</div>
            </router-link>

            <button
                type="button"
                class="sidebar-collapse-btn"
                :title="props.collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                :aria-label="props.collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                @click="emit('toggle-collapse')"
            >
                <i :class="props.collapsed ? 'pi pi-angle-right' : 'pi pi-angle-left'" />
            </button>
        </div>

        <div v-if="!props.collapsed" class="sidebar-search">
            <i class="pi pi-search" />
            <input
                v-model="filterText"
                type="text"
                placeholder="Filter menu…"
                aria-label="Filter sidebar navigation"
            />
            <button
                v-if="filterText"
                type="button"
                class="sidebar-search-clear"
                aria-label="Clear filter"
                @click="filterText = ''"
            >
                <i class="pi pi-times" />
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Primary navigation">
            <template v-for="section in visibleSections" :key="section.label">
                <div v-if="!props.collapsed" class="nav-section">{{ section.label }}</div>
                <div v-else class="nav-divider" />
                <router-link
                    v-for="item in section.items"
                    :key="item.name"
                    v-tooltip.right="props.collapsed ? item.label : null"
                    :to="{ name: item.name }"
                    class="nav-link"
                    :class="{ 'router-link-active': isActive(item) }"
                    @click="emit('close')"
                >
                    <i :class="item.icon" />
                    <span v-if="!props.collapsed">{{ item.label }}</span>
                </router-link>
            </template>

            <div v-if="!visibleSections.length && !props.collapsed" class="sidebar-no-match">
                No menu items match “{{ filterText }}”
            </div>
        </nav>

        <div class="sidebar-footer">
            <span class="status-dot ok" />
            <span v-if="!props.collapsed">Service of Songs · Admin v2</span>
        </div>
    </aside>
</template>
