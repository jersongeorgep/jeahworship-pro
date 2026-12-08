<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useThemeStore } from '../stores/theme';

const props = defineProps({
    open: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const router = useRouter();
const auth = useAuthStore();
const theme = useThemeStore();

const query = ref('');
const activeIndex = ref(0);
const inputRef = ref(null);

const allItems = computed(() => {
    const navItems = [
        { id: 'dashboard', label: 'Dashboard', group: 'Navigate', icon: 'pi pi-chart-bar', to: { name: 'dashboard' }, permission: 'dashboard.view', keywords: 'home overview stats analytics' },
        { id: 'donations', label: 'Donations & receipts', group: 'Navigate', icon: 'pi pi-heart', to: { name: 'donations' }, permission: 'dashboard.view', keywords: 'giving offerings tithe receipts finance' },
        { id: 'songs', label: 'Songs library', group: 'Content', icon: 'pi pi-volume-up', to: { name: 'songs' }, permission: 'songs.view', keywords: 'hymns lyrics music' },
        { id: 'song-create', label: 'Add new song', group: 'Quick actions', icon: 'pi pi-plus-circle', to: { name: 'song-create' }, permission: 'songs.create', keywords: 'create hymn lyric' },
        { id: 'songbooks', label: 'Songbooks', group: 'Content', icon: 'pi pi-book', to: { name: 'songbooks' }, permission: 'books.view', keywords: 'books volumes' },
        { id: 'categories', label: 'Categories & languages', group: 'Content', icon: 'pi pi-tags', to: { name: 'categories' }, permission: 'categories.view', keywords: 'malayalam english hindi tamil' },
        { id: 'notifications', label: 'Notifications', group: 'Content', icon: 'pi pi-bell', to: { name: 'notifications' }, permission: 'notifications.view', keywords: 'push announcements campaigns' },
        { id: 'notifications-create', label: 'Create notification campaign', group: 'Quick actions', icon: 'pi pi-send', to: { name: 'notifications-create' }, permission: 'notifications.create', keywords: 'send broadcast push' },
        { id: 'marketplace-products', label: 'Marketplace listings', group: 'Marketplace', icon: 'pi pi-shopping-bag', to: { name: 'marketplace-products' }, permission: 'marketplace.products.view', keywords: 'products shop store' },
        { id: 'marketplace-sellers', label: 'Marketplace sellers', group: 'Marketplace', icon: 'pi pi-shop', to: { name: 'marketplace-sellers' }, permission: 'marketplace.sellers.view', keywords: 'vendors stores' },
        { id: 'marketplace-orders', label: 'Marketplace orders', group: 'Marketplace', icon: 'pi pi-receipt', to: { name: 'marketplace-orders' }, permission: 'marketplace.orders.view', keywords: 'purchases shipments' },
        { id: 'marketplace-withdrawals', label: 'Seller withdrawals', group: 'Marketplace', icon: 'pi pi-wallet', to: { name: 'marketplace-withdrawals' }, permission: 'marketplace.withdrawals.view', keywords: 'payouts finance' },
        { id: 'marketplace-moderation', label: 'Moderation & reports', group: 'Marketplace', icon: 'pi pi-flag', to: { name: 'marketplace-moderation' }, permission: 'marketplace.reports.view', keywords: 'flagged abuse review' },
        { id: 'marketplace-fees', label: 'Marketplace fees & settings', group: 'Marketplace', icon: 'pi pi-percentage', to: { name: 'marketplace-fees' }, permission: 'marketplace.settings.view', keywords: 'commission tax' },
        { id: 'members', label: 'Members directory', group: 'People', icon: 'pi pi-id-card', to: { name: 'members' }, permission: 'members.view', keywords: 'congregation church' },
        { id: 'member-requests', label: 'Member data requests', group: 'People', icon: 'pi pi-inbox', to: { name: 'member-requests' }, permission: 'members.requests.view', keywords: 'gdpr privacy export' },
        { id: 'users', label: 'Admin & app users', group: 'People', icon: 'pi pi-users', to: { name: 'users' }, permission: 'users.view', keywords: 'accounts' },
        { id: 'roles', label: 'Roles & permissions', group: 'People', icon: 'pi pi-shield', to: { name: 'roles' }, permission: 'roles.view', keywords: 'access rbac' },
        { id: 'ocr-documents', label: 'OCR documents', group: 'AI tools', icon: 'pi pi-file', to: { name: 'ocr-documents' }, permission: 'ai.ocr', keywords: 'scan extract pdf image' },
        { id: 'profile', label: 'My profile', group: 'System', icon: 'pi pi-user', to: { name: 'profile' }, keywords: 'account password' },
        { id: 'settings', label: 'System settings', group: 'System', icon: 'pi pi-cog', to: { name: 'settings' }, permission: 'settings.manage', keywords: 'config preferences' },
        {
            id: 'toggle-theme',
            label: theme.dark ? 'Switch to light mode' : 'Switch to dark mode',
            group: 'Preferences',
            icon: theme.dark ? 'pi pi-sun' : 'pi pi-moon',
            action: () => theme.toggle(),
            keywords: 'theme appearance night day',
        },
    ];

    return navItems.filter((item) => !item.permission || auth.canAccess(item.permission));
});

const filtered = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return allItems.value;
    return allItems.value.filter(
        (item) =>
            item.label.toLowerCase().includes(q) ||
            item.group.toLowerCase().includes(q) ||
            (item.keywords && item.keywords.includes(q))
    );
});

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            query.value = '';
            activeIndex.value = 0;
            await nextTick();
            inputRef.value?.focus();
        }
    }
);

watch(filtered, () => {
    activeIndex.value = 0;
});

function select(item) {
    if (!item) return;
    if (item.action) {
        item.action();
    } else if (item.to) {
        router.push(item.to);
    }
    emit('close');
}

function onKeydown(event) {
    if (!props.open) return;

    if (event.key === 'Escape') {
        event.preventDefault();
        emit('close');
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (filtered.value.length) {
            activeIndex.value = (activeIndex.value + 1) % filtered.value.length;
        }
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (filtered.value.length) {
            activeIndex.value = (activeIndex.value - 1 + filtered.value.length) % filtered.value.length;
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        select(filtered.value[activeIndex.value]);
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition name="cmd-fade">
            <div v-if="open" class="cmd-backdrop" @click="emit('close')">
                <div class="cmd-dialog" role="dialog" aria-modal="true" aria-label="Quick command palette" @click.stop>
                    <div class="cmd-search-bar">
                        <i class="pi pi-search cmd-search-icon" />
                        <input
                            ref="inputRef"
                            v-model="query"
                            type="text"
                            class="cmd-input"
                            placeholder="Jump to a page, create content, or switch theme…"
                        />
                        <kbd class="cmd-kbd">ESC</kbd>
                    </div>

                    <div class="cmd-results">
                        <div v-if="!filtered.length" class="cmd-empty">
                            <i class="pi pi-search" />
                            <span>No matching pages or commands for “{{ query }}”</span>
                        </div>

                        <button
                            v-for="(item, idx) in filtered"
                            :key="item.id"
                            type="button"
                            class="cmd-item"
                            :class="{ active: idx === activeIndex }"
                            @mouseenter="activeIndex = idx"
                            @click="select(item)"
                        >
                            <span class="cmd-item-icon">
                                <i :class="item.icon" />
                            </span>
                            <span class="cmd-item-copy">
                                <span class="cmd-item-label">{{ item.label }}</span>
                                <span class="cmd-item-group">{{ item.group }}</span>
                            </span>
                            <i class="pi pi-arrow-right cmd-item-arrow" />
                        </button>
                    </div>

                    <div class="cmd-footer">
                        <span><kbd>↑</kbd> <kbd>↓</kbd> navigate</span>
                        <span><kbd>↵</kbd> open</span>
                        <span><kbd>ESC</kbd> close</span>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
