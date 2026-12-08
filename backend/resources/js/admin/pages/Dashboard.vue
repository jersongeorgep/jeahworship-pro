<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../api/client';
import { useAuthStore } from '../stores/auth';
import ThreeBackground from '../components/ThreeBackground.vue';
import StatCard from '../components/StatCard.vue';
import ChartCard from '../components/ChartCard.vue';

const auth = useAuthStore();
const router = useRouter();
const toast = useToast();

const loading = ref(true);
const refreshing = ref(false);
const stats = ref(null);
const lastUpdated = ref('');
const activeTab = ref('all');

const totals = computed(() => stats.value?.totals || {});
const highlights = computed(() => stats.value?.highlights || {});

const registrationSeries = computed(() => [
    {
        name: 'New users',
        data: (stats.value?.registrations || []).map((row) => row.total),
    },
]);
const registrationLabels = computed(() => (stats.value?.registrations || []).map((row) => row.label));

const bookSeries = computed(() => [
    {
        name: 'Songs',
        data: (stats.value?.songs_by_book || []).map((row) => row.total),
    },
]);
const bookLabels = computed(() => (stats.value?.songs_by_book || []).map((row) => row.label));

const languageSeries = computed(() => (stats.value?.translations_by_language || []).map((row) => row.total));
const languageLabels = computed(() => (stats.value?.translations_by_language || []).map((row) => row.label));

const roleSeries = computed(() => (stats.value?.roles || []).map((row) => row.total));
const roleLabels = computed(() => (stats.value?.roles || []).map((row) => row.label));

const categorySeries = computed(() => (stats.value?.songs_by_category || []).map((row) => row.total));
const categoryLabels = computed(() => (stats.value?.songs_by_category || []).map((row) => row.label));

const notifications = computed(() => stats.value?.notifications || null);
const notificationTotals = computed(() => notifications.value?.totals || {});
const notificationTypeSeries = computed(() => (notifications.value?.by_type || []).map((row) => row.total));
const notificationTypeLabels = computed(() => (notifications.value?.by_type || []).map((row) => row.label));

const reports = computed(() => stats.value?.reports || null);
const reportTotals = computed(() => reports.value?.totals || {});
const reportStatusSeries = computed(() => (reports.value?.by_status || []).map((row) => row.total));
const reportStatusLabels = computed(() => (reports.value?.by_status || []).map((row) => row.label));

const tabs = computed(() => {
    const base = [
        { id: 'all', label: 'All overview', icon: 'pi pi-th-large' },
        { id: 'content', label: 'Songs & AI', icon: 'pi pi-music' },
        { id: 'community', label: 'Members & Roles', icon: 'pi pi-users' },
    ];
    if (notifications.value || reports.value) {
        base.push({ id: 'operations', label: 'Moderation & Comms', icon: 'pi pi-bell' });
    }
    return base;
});

const showContent = computed(() => activeTab.value === 'all' || activeTab.value === 'content');
const showCommunity = computed(() => activeTab.value === 'all' || activeTab.value === 'community');
const showOperations = computed(() => activeTab.value === 'all' || activeTab.value === 'operations');

const ocrCompletionPct = computed(() => {
    const total = Number(totals.value.ocr_documents || 0);
    const done = Number(highlights.value.ocr_completed || 0);
    if (!total) return 0;
    return Math.min(100, Math.round((done / total) * 100));
});

const reportResolvedPct = computed(() => {
    const total = Number(reportTotals.value.total || 0);
    const resolved = Number(reportTotals.value.resolved || 0);
    if (!total) return 100;
    return Math.min(100, Math.round((resolved / total) * 100));
});

const severityFor = (status) =>
    ({
        open: 'danger',
        reviewing: 'warn',
        resolved: 'success',
        dismissed: 'secondary',
        sent: 'success',
        scheduled: 'info',
        draft: 'secondary',
        failed: 'danger',
    }[status] || 'secondary');

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 17) return 'Good afternoon';
    return 'Good evening';
});

const todayLabel = computed(() =>
    new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'short', day: 'numeric' }).format(new Date())
);

async function load(isManual = false) {
    if (isManual) {
        refreshing.value = true;
    } else {
        loading.value = true;
    }

    try {
        const { data } = await client.get('/dashboard');
        stats.value = data;
        lastUpdated.value = new Intl.DateTimeFormat('en-US', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date());
        if (isManual) {
            toast.add({
                severity: 'success',
                summary: 'Dashboard refreshed',
                detail: 'Latest platform metrics loaded.',
                life: 2200,
            });
        }
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Could not load dashboard',
            detail: errorMessage(error),
            life: 4000,
        });
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
}

onMounted(() => load(false));
</script>

<template>
    <div class="stack">
        <!-- Hero Command Header -->
        <section class="hero">
            <ThreeBackground :particles="520" :globe="true" />
            <div class="hero-body">
                <div class="hero-eyebrow">
                    <i class="pi pi-calendar" />
                    <span>{{ todayLabel }} · Service of Songs Console</span>
                </div>
                <h1>{{ greeting }}, {{ auth.user?.name?.split(' ')[0] || 'Admin' }}</h1>
                <p>
                    Monitor live member growth, manage multilingual worship songs, track marketplace
                    moderation, and launch AI tools from one workspace.
                </p>
            </div>

            <div class="hero-right">
                <div class="hero-chip">
                    <span class="status-dot" :class="stats?.ai?.configured ? 'ok' : 'warn'" />
                    AI {{ stats?.ai?.driver || 'openai' }}
                    {{ stats?.ai?.configured ? 'connected' : 'not configured' }}
                </div>

                <div class="hero-actions">
                    <button
                        v-if="auth.canAccess('songs.create')"
                        type="button"
                        class="hero-btn primary"
                        @click="router.push({ name: 'song-create' })"
                    >
                        <i class="pi pi-plus" />
                        <span>Add song</span>
                    </button>
                    <button
                        v-if="auth.canAccess('notifications.create')"
                        type="button"
                        class="hero-btn"
                        @click="router.push({ name: 'notifications-create' })"
                    >
                        <i class="pi pi-send" />
                        <span>Broadcast</span>
                    </button>
                    <button
                        v-if="auth.canAccess('ai.ocr')"
                        type="button"
                        class="hero-btn"
                        @click="router.push({ name: 'ocr-documents' })"
                    >
                        <i class="pi pi-file" />
                        <span>OCR scan</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Interactive Focus Filter & Live Refresh Bar -->
        <div class="dash-toolbar">
            <div class="dash-tabs" role="tablist" aria-label="Dashboard focus sections">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === tab.id"
                    class="dash-tab"
                    :class="{ active: activeTab === tab.id }"
                    @click="activeTab = tab.id"
                >
                    <i :class="tab.icon" />
                    <span>{{ tab.label }}</span>
                </button>
            </div>

            <div class="dash-sync-meta">
                <span v-if="lastUpdated">Updated {{ lastUpdated }}</span>
                <button
                    type="button"
                    class="dash-refresh-btn"
                    :disabled="loading || refreshing"
                    @click="load(true)"
                >
                    <i class="pi pi-refresh" :class="{ 'pi-spin': loading || refreshing }" />
                    <span>{{ refreshing ? 'Syncing…' : 'Refresh' }}</span>
                </button>
            </div>
        </div>

        <!-- Primary KPI Row -->
        <div class="grid grid-4">
            <StatCard
                label="Total members"
                :value="totals.users ?? 0"
                icon="pi pi-users"
                tint="tint-blue"
                :badge="highlights.new_users_30d ? `+${highlights.new_users_30d} / 30d` : ''"
                :hint="`${highlights.new_users_30d ?? 0} joined in the last 30 days`"
                :to="auth.canAccess('members.view') ? { name: 'members' } : null"
                :loading="loading"
            />
            <StatCard
                label="Worship songs"
                :value="totals.songs ?? 0"
                icon="pi pi-music"
                tint="tint-pink"
                :hint="`${totals.books ?? 0} active songbooks`"
                :to="auth.canAccess('songs.view') ? { name: 'songs' } : null"
                :loading="loading"
            />
            <StatCard
                label="AI translations"
                :value="totals.translations ?? 0"
                icon="pi pi-language"
                tint="tint-green"
                :badge="highlights.translations_30d ? `+${highlights.translations_30d} / 30d` : ''"
                :hint="`${highlights.translations_30d ?? 0} generated this month`"
                :to="auth.canAccess('categories.view') ? { name: 'categories' } : null"
                :loading="loading"
            />
            <StatCard
                label="OCR documents"
                :value="totals.ocr_documents ?? 0"
                icon="pi pi-file-edit"
                tint="tint-violet"
                :hint="`${highlights.ocr_completed ?? 0} extracted (${ocrCompletionPct}%)`"
                :to="auth.canAccess('ai.ocr') ? { name: 'ocr-documents' } : null"
                :loading="loading"
            />
        </div>

        <!-- Marketplace & Communications KPI Row -->
        <div v-if="showOperations && (notifications || reports)" class="grid grid-4">
            <StatCard
                v-if="reports"
                label="Open product reports"
                :value="reportTotals.unresolved ?? 0"
                icon="pi pi-flag"
                tint="tint-amber"
                :hint="`${reportTotals.reviewing ?? 0} under review · ${reportTotals.resolved ?? 0} resolved`"
                :to="auth.canAccess('marketplace.reports.view') ? { name: 'marketplace-moderation' } : null"
                :loading="loading"
            />
            <StatCard
                v-if="reports"
                label="Reports resolved"
                :value="reportTotals.resolved ?? 0"
                icon="pi pi-check-circle"
                tint="tint-green"
                :badge="`${reportResolvedPct}%`"
                :hint="`${reportTotals.total ?? 0} total reports processed`"
                :to="auth.canAccess('marketplace.reports.view') ? { name: 'marketplace-moderation' } : null"
                :loading="loading"
            />
            <StatCard
                v-if="notifications"
                label="Notifications sent"
                :value="notificationTotals.sent ?? 0"
                icon="pi pi-send"
                tint="tint-cyan"
                :hint="`${notificationTotals.sent_30d ?? 0} delivered in 30 days`"
                :to="auth.canAccess('notifications.view') ? { name: 'notifications' } : null"
                :loading="loading"
            />
            <StatCard
                v-if="notifications"
                label="Scheduled & drafts"
                :value="(notificationTotals.draft ?? 0) + (notificationTotals.scheduled ?? 0)"
                icon="pi pi-bell"
                tint="tint-violet"
                :hint="`${notificationTotals.scheduled ?? 0} scheduled · ${notificationTotals.draft ?? 0} drafts`"
                :to="auth.canAccess('notifications.view') ? { name: 'notifications' } : null"
                :loading="loading"
            />
        </div>

        <!-- Growth & Songbooks Charts -->
        <div v-if="showCommunity || showContent" class="grid grid-2">
            <ChartCard
                v-if="showCommunity"
                title="Member registrations"
                subtitle="New accounts created per month"
                type="area"
                :series="registrationSeries"
                :labels="registrationLabels"
                :height="300"
                :loading="loading"
                allow-switch
            />

            <ChartCard
                v-if="showContent"
                title="Songs per songbook"
                subtitle="Top songbooks by content volume"
                type="bar"
                :series="bookSeries"
                :labels="bookLabels"
                :height="300"
                :loading="loading"
                horizontal
            />
        </div>

        <!-- Distribution Breakdown Charts -->
        <div v-if="showContent || showCommunity" class="grid grid-3">
            <ChartCard
                v-if="showContent"
                title="Translations by language"
                subtitle="AI-generated lyric variations"
                :series="languageSeries"
                :labels="languageLabels"
                :height="290"
                :loading="loading"
                donut
            />

            <ChartCard
                v-if="showCommunity"
                title="Members by role"
                subtitle="Distribution across access levels"
                :series="roleSeries"
                :labels="roleLabels"
                :height="290"
                :loading="loading"
                donut
            />

            <ChartCard
                v-if="showContent"
                title="Songs by language"
                subtitle="Distribution across language groups"
                type="bar"
                :series="[{ name: 'Songs', data: categorySeries }]"
                :labels="categoryLabels"
                :height="290"
                :loading="loading"
                allow-switch
            />
        </div>

        <!-- Moderation & Notification Analytics -->
        <div v-if="showOperations && (reports || notifications)" class="grid grid-2">
            <ChartCard
                v-if="reports"
                title="Product reports"
                subtitle="Moderation status of buyer reports"
                :series="reportStatusSeries"
                :labels="reportStatusLabels"
                :height="280"
                :loading="loading"
                donut
            />

            <ChartCard
                v-if="notifications"
                title="Notifications by type"
                subtitle="Campaigns grouped by category"
                :series="notificationTypeSeries"
                :labels="notificationTypeLabels"
                :height="280"
                :loading="loading"
                donut
            />
        </div>

        <!-- Recent Campaigns & Moderation Feed -->
        <div v-if="showOperations && (reports || notifications)" class="grid grid-2">
            <div v-if="notifications" class="card">
                <div class="spread" style="margin-bottom: 10px">
                    <div>
                        <div class="card-title">Recent notifications</div>
                        <div class="card-sub mb-0">Latest campaigns and announcements</div>
                    </div>
                    <router-link class="small" :to="{ name: 'notifications' }">
                        View all <i class="pi pi-arrow-right" style="font-size: 11px" />
                    </router-link>
                </div>

                <div v-if="loading" class="stack" style="gap: 10px">
                    <Skeleton v-for="n in 4" :key="n" height="48px" borderRadius="10px" />
                </div>
                <div v-else class="list-rows">
                    <div
                        v-for="notification in notifications.recent || []"
                        :key="notification.id"
                        class="list-row clickable"
                        @click="router.push({ name: 'notifications-view', params: { id: notification.id } })"
                    >
                        <div class="stat-icon tint-cyan" style="width: 36px; height: 36px; font-size: 14px">
                            <i class="pi pi-bell" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ notification.title }}</div>
                            <div class="row-sub">
                                {{ notification.creator || 'System' }} · {{ notification.audience }}
                            </div>
                        </div>
                        <div class="row-end">
                            <Tag :value="notification.status" :severity="severityFor(notification.status)" class="capitalize" />
                            <span class="small muted">{{ notification.sent_at || notification.created_at }}</span>
                        </div>
                    </div>
                    <div v-if="!(notifications.recent || []).length" class="empty-state">
                        <i class="pi pi-bell" /> No notifications yet
                    </div>
                </div>
            </div>

            <div v-if="reports" class="card">
                <div class="spread" style="margin-bottom: 10px">
                    <div>
                        <div class="card-title">Recent product reports</div>
                        <div class="card-sub mb-0">Flagged marketplace listings</div>
                    </div>
                    <router-link class="small" :to="{ name: 'marketplace-moderation' }">
                        View all <i class="pi pi-arrow-right" style="font-size: 11px" />
                    </router-link>
                </div>

                <div v-if="loading" class="stack" style="gap: 10px">
                    <Skeleton v-for="n in 4" :key="n" height="48px" borderRadius="10px" />
                </div>
                <div v-else class="list-rows">
                    <div
                        v-for="report in reports.recent || []"
                        :key="report.id"
                        class="list-row clickable"
                        @click="router.push({ name: 'marketplace-moderation' })"
                    >
                        <div class="stat-icon tint-amber" style="width: 36px; height: 36px; font-size: 14px">
                            <i class="pi pi-flag" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ report.product_name || 'Deleted listing' }}</div>
                            <div class="row-sub">{{ report.reason }} · reported by {{ report.reporter || 'member' }}</div>
                        </div>
                        <div class="row-end">
                            <Tag :value="report.status" :severity="severityFor(report.status)" class="capitalize" />
                            <span class="small muted">{{ report.created_at }}</span>
                        </div>
                    </div>
                    <div v-if="!(reports.recent || []).length" class="empty-state">
                        <i class="pi pi-flag" /> No reports yet
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Activity & Operational Health Grid -->
        <div class="grid grid-3">
            <div v-if="showCommunity" class="card">
                <div class="spread" style="margin-bottom: 10px">
                    <div>
                        <div class="card-title">Recent members</div>
                        <div class="card-sub mb-0">Latest sign ups</div>
                    </div>
                    <router-link v-if="auth.canAccess('members.view')" class="small" :to="{ name: 'members' }">
                        Directory <i class="pi pi-arrow-right" style="font-size: 11px" />
                    </router-link>
                </div>

                <div v-if="loading" class="stack" style="gap: 10px">
                    <Skeleton v-for="n in 4" :key="n" height="46px" borderRadius="10px" />
                </div>
                <div v-else class="list-rows">
                    <div
                        v-for="user in stats?.recent_users || []"
                        :key="user.id"
                        class="list-row"
                        :class="{ clickable: auth.canAccess('members.view') }"
                        @click="auth.canAccess('members.view') && router.push({ name: 'member-detail', params: { id: user.id } })"
                    >
                        <Avatar
                            :label="user.name?.[0]?.toUpperCase()"
                            shape="circle"
                            style="background: var(--primary-soft); color: var(--primary); font-weight: 700"
                        />
                        <div class="row-main">
                            <div class="row-title">{{ user.name }}</div>
                            <div class="row-sub">{{ user.email }}</div>
                        </div>
                        <span class="small muted">{{ user.created_at }}</span>
                    </div>
                    <div v-if="!(stats?.recent_users || []).length" class="empty-state">
                        <i class="pi pi-users" /> No members yet
                    </div>
                </div>
            </div>

            <div v-if="showContent" class="card">
                <div class="spread" style="margin-bottom: 10px">
                    <div>
                        <div class="card-title">Recently added songs</div>
                        <div class="card-sub mb-0">Newest worship content</div>
                    </div>
                    <router-link v-if="auth.canAccess('songs.view')" class="small" :to="{ name: 'songs' }">
                        All songs <i class="pi pi-arrow-right" style="font-size: 11px" />
                    </router-link>
                </div>

                <div v-if="loading" class="stack" style="gap: 10px">
                    <Skeleton v-for="n in 4" :key="n" height="46px" borderRadius="10px" />
                </div>
                <div v-else class="list-rows">
                    <div
                        v-for="song in stats?.recent_songs || []"
                        :key="song.id"
                        class="list-row"
                        :class="{ clickable: auth.canAccess('songs.update') }"
                        @click="auth.canAccess('songs.update') && router.push({ name: 'song-edit', params: { id: song.id } })"
                    >
                        <div class="stat-icon tint-pink" style="width: 36px; height: 36px; font-size: 14px">
                            <i class="pi pi-music" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ song.title }}</div>
                            <div class="row-sub">{{ song.book }} · #{{ song.number }}</div>
                        </div>
                        <Tag :value="song.status ? 'Active' : 'Draft'" :severity="song.status ? 'success' : 'warn'" />
                    </div>
                    <div v-if="!(stats?.recent_songs || []).length" class="empty-state">
                        <i class="pi pi-music" /> No songs yet
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">Operational health</div>
                <div class="card-sub">Live content & moderation status</div>

                <div class="stack" style="gap: 10px; margin-top: 8px">
                    <div
                        class="health-row"
                        :class="{ clickable: auth.canAccess('songs.view') }"
                        @click="auth.canAccess('songs.view') && router.push({ name: 'songs' })"
                    >
                        <div class="spread">
                            <span class="small" style="font-weight: 600">Songs awaiting review</span>
                            <Tag :value="highlights.songs_pending ?? 0" :severity="highlights.songs_pending ? 'warn' : 'success'" />
                        </div>
                    </div>

                    <div
                        class="health-row"
                        :class="{ clickable: auth.canAccess('ai.ocr') }"
                        @click="auth.canAccess('ai.ocr') && router.push({ name: 'ocr-documents' })"
                    >
                        <div class="spread">
                            <span class="small" style="font-weight: 600">OCR extraction rate</span>
                            <span class="small muted">{{ ocrCompletionPct }}%</span>
                        </div>
                        <div class="health-bar-track">
                            <div class="health-bar-fill" :style="{ width: `${ocrCompletionPct}%` }" />
                        </div>
                    </div>

                    <div v-if="reports" class="health-row clickable" @click="router.push({ name: 'marketplace-moderation' })">
                        <div class="spread">
                            <span class="small" style="font-weight: 600">Report resolution rate</span>
                            <span class="small muted">{{ reportResolvedPct }}%</span>
                        </div>
                        <div class="health-bar-track">
                            <div class="health-bar-fill" :style="{ width: `${reportResolvedPct}%` }" />
                        </div>
                    </div>

                    <div class="health-row">
                        <div class="spread">
                            <span class="small" style="font-weight: 600">Translations (30d)</span>
                            <Tag :value="highlights.translations_30d ?? 0" severity="success" />
                        </div>
                    </div>

                    <div class="row small muted" style="padding-top: 4px">
                        <i class="pi pi-shield" style="color: var(--primary)" />
                        <span>Signed in as <strong>{{ auth.roles.join(', ') || 'member' }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
