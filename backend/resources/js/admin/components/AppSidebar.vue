<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const sections = [
    {
        label: 'Overview',
        items: [
            { name: 'dashboard', label: 'Dashboard', icon: 'pi pi-chart-bar', permission: 'dashboard.view' },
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
            { name: 'roles', label: 'Roles & permissions', icon: 'pi pi-id-card', permission: 'roles.view' },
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

const visibleSections = computed(() =>
    sections
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => auth.canAccess(item.permission)),
        }))
        .filter((section) => section.items.length > 0)
);

function isActive(item) {
    return route.matched.some((matched) => matched.name === item.name);
}

defineEmits(['close']);
</script>

<template>
    <aside class="admin-sidebar" :class="{ open: $attrs.open }">
        <div class="sidebar-brand">
            <img src="/images/logo-white.png" alt="JeahWorship" class="brand-logo" />
            <div class="brand-text">JeahWorship</div>
        </div>

        <nav class="sidebar-nav">
            <template v-for="section in visibleSections" :key="section.label">
                <div class="nav-section">{{ section.label }}</div>
                <router-link
                    v-for="item in section.items"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="nav-link"
                    :class="{ 'router-link-active': isActive(item) }"
                    @click="$emit('close')"
                >
                    <i :class="item.icon" />
                    <span>{{ item.label }}</span>
                </router-link>
            </template>
        </nav>

        <div class="sidebar-footer">
            <span class="status-dot ok" />
            Service of Songs · v2 admin
        </div>
    </aside>
</template>
