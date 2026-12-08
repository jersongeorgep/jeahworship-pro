import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
    {
        path: '/admin',
        component: () => import('../layouts/AuthLayout.vue'),
        meta: { guest: true },
        children: [
            { path: '', redirect: '/admin/login' },
            { path: 'login', name: 'login', component: () => import('../pages/auth/Login.vue'), meta: { title: 'Sign in' } },
            { path: 'register', name: 'register', component: () => import('../pages/auth/Register.vue'), meta: { title: 'Create account' } },
        ],
    },
    {
        path: '/admin',
        component: () => import('../layouts/AdminLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            { path: '', redirect: '/admin/dashboard' },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('../pages/Dashboard.vue'),
                meta: { title: 'Dashboard', permission: 'dashboard.view', icon: 'pi pi-chart-bar' },
            },
            {
                path: 'songs',
                name: 'songs',
                component: () => import('../pages/songs/SongsIndex.vue'),
                meta: { title: 'Songs', permission: 'songs.view', icon: 'pi pi-music' },
            },
            {
                path: 'songs/create',
                name: 'song-create',
                component: () => import('../pages/songs/SongForm.vue'),
                meta: { title: 'Add song', permission: 'songs.create' },
            },
            {
                path: 'songs/:id/edit',
                name: 'song-edit',
                component: () => import('../pages/songs/SongForm.vue'),
                meta: { title: 'Edit song', permission: 'songs.update' },
            },
            {
                path: 'songbooks',
                name: 'songbooks',
                component: () => import('../pages/books/BooksIndex.vue'),
                meta: { title: 'Songbooks', permission: 'books.view', icon: 'pi pi-book' },
            },
            {
                path: 'categories',
                name: 'categories',
                component: () => import('../pages/categories/CategoriesIndex.vue'),
                meta: { title: 'Categories & languages', permission: 'categories.view', icon: 'pi pi-tags' },
            },
            {
                path: 'users',
                name: 'users',
                component: () => import('../pages/users/UsersIndex.vue'),
                meta: { title: 'Users', permission: 'users.view', icon: 'pi pi-users' },
            },
            {
                path: 'members',
                name: 'members',
                component: () => import('../pages/members/MembersIndex.vue'),
                meta: { title: 'Members', permission: 'members.view', icon: 'pi pi-id-card' },
            },
            {
                path: 'members/:id',
                name: 'member-detail',
                component: () => import('../pages/members/MemberDetail.vue'),
                meta: { title: 'Member', permission: 'members.view' },
            },
            {
                path: 'member-requests',
                name: 'member-requests',
                component: () => import('../pages/members/MemberRequestsIndex.vue'),
                meta: { title: 'Data requests', permission: 'members.requests.view', icon: 'pi pi-inbox' },
            },
            {
                path: 'roles',
                name: 'roles',
                component: () => import('../pages/roles/RolesIndex.vue'),
                meta: { title: 'Roles & permissions', permission: 'roles.view', icon: 'pi pi-shield' },
            },
            {
                path: 'ai/ocr',
                name: 'ocr-documents',
                component: () => import('../pages/ai/OcrDocuments.vue'),
                meta: { title: 'OCR documents', permission: 'ai.ocr', icon: 'pi pi-file' },
            },
            {
                path: 'profile',
                name: 'profile',
                component: () => import('../pages/Profile.vue'),
                meta: { title: 'My profile', icon: 'pi pi-user' },
            },
            {
                path: 'settings',
                name: 'settings',
                component: () => import('../pages/Settings.vue'),
                meta: { title: 'Settings', permission: 'settings.manage', icon: 'pi pi-cog' },
            },
            {
                path: 'notifications',
                name: 'notifications',
                component: () => import('../pages/notifications/NotificationsIndex.vue'),
                meta: { title: 'Notifications', permission: 'notifications.view', icon: 'pi pi-bell' },
            },
            {
                path: 'notifications/create',
                name: 'notifications-create',
                component: () => import('../pages/notifications/NotificationForm.vue'),
                meta: { title: 'Create Notification', permission: 'notifications.create' },
            },
            {
                path: 'notifications/:id/edit',
                name: 'notifications-edit',
                component: () => import('../pages/notifications/NotificationForm.vue'),
                meta: { title: 'Edit Notification', permission: 'notifications.update' },
            },
            {
                path: 'notifications/:id/view',
                name: 'notifications-view',
                component: () => import('../pages/notifications/NotificationView.vue'),
                meta: { title: 'View Notification', permission: 'notifications.view' },
            },
            {
                path: 'donations',
                name: 'donations',
                component: () => import('../pages/donations/DonationsIndex.vue'),
                meta: { title: 'Donations', permission: 'dashboard.view', icon: 'pi pi-heart' },
            },
            {
                path: 'marketplace/products',
                name: 'marketplace-products',
                component: () => import('../pages/marketplace/MarketplaceProducts.vue'),
                meta: { title: 'Marketplace listings', permission: 'marketplace.products.view', icon: 'pi pi-shopping-bag' },
            },
            {
                path: 'marketplace/sellers',
                name: 'marketplace-sellers',
                component: () => import('../pages/marketplace/MarketplaceSellers.vue'),
                meta: { title: 'Marketplace sellers', permission: 'marketplace.sellers.view', icon: 'pi pi-shop' },
            },
            {
                path: 'marketplace/orders',
                name: 'marketplace-orders',
                component: () => import('../pages/marketplace/MarketplaceOrders.vue'),
                meta: { title: 'Marketplace orders', permission: 'marketplace.orders.view', icon: 'pi pi-receipt' },
            },
            {
                path: 'marketplace/withdrawals',
                name: 'marketplace-withdrawals',
                component: () => import('../pages/marketplace/MarketplaceWithdrawals.vue'),
                meta: { title: 'Withdrawals', permission: 'marketplace.withdrawals.view', icon: 'pi pi-wallet' },
            },
            {
                path: 'marketplace/moderation',
                name: 'marketplace-moderation',
                component: () => import('../pages/marketplace/MarketplaceModeration.vue'),
                meta: { title: 'Moderation', permission: 'marketplace.reports.view', icon: 'pi pi-flag' },
            },
            {
                path: 'marketplace/fees',
                name: 'marketplace-fees',
                component: () => import('../pages/marketplace/MarketplaceFees.vue'),
                meta: { title: 'Fees & settings', permission: 'marketplace.settings.view', icon: 'pi pi-percentage' },
            },
            {
                path: 'forbidden',
                name: 'forbidden',
                component: () => import('../pages/Forbidden.vue'),
                meta: { title: 'No access' },
            },
            { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('../pages/NotFound.vue'), meta: { title: 'Not found' } },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/admin/dashboard' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (auth.isAuthenticated && !auth.user) {
        await auth.hydrate();
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && auth.isAuthenticated && auth.user) {
        return { name: 'dashboard' };
    }

    // Only enforce permissions once the user profile is actually loaded, so a
    // hard refresh never bounces to /forbidden during hydration.
    if (to.meta.permission && auth.user && !auth.canAccess(to.meta.permission)) {
        return { name: 'forbidden', query: { need: to.meta.permission } };
    }

    return true;
});

router.afterEach((to) => {
    const title = to.meta.title;
    document.title = title ? `${title} · JeahWorship Admin` : 'JeahWorship Admin';
});

export default router;
