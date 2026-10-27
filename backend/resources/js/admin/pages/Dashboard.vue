<script setup>
import { computed, onMounted, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import client, { errorMessage } from '../api/client';
import { useAuthStore } from '../stores/auth';
import ThreeBackground from '../components/ThreeBackground.vue';
import StatCard from '../components/StatCard.vue';
import ChartCard from '../components/ChartCard.vue';

const auth = useAuthStore();
const toast = useToast();

const loading = ref(true);
const stats = ref(null);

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

const severityFor = (status) => ({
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

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/dashboard');
        stats.value = data;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Could not load dashboard', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="stack">
        <section class="hero">
            <ThreeBackground :particles="620" :globe="true" />
            <div class="hero-body">
                <h1>{{ greeting }}, {{ auth.user?.name?.split(' ')[0] }} 👋</h1>
                <p>
                    Here is the pulse of the Service of Songs platform — songs, translations, members and
                    AI-powered content tools.
                </p>
            </div>
            <div class="hero-chip">
                <span class="status-dot" :class="stats?.ai?.configured ? 'ok' : 'warn'" />
                AI {{ stats?.ai?.driver || 'openai' }}
                {{ stats?.ai?.configured ? 'ready' : 'not configured' }}
            </div>
        </section>

        <div class="grid grid-4">
            <StatCard label="Total members" :value="totals.users ?? '—'" icon="pi pi-users" tint="tint-blue"
                :hint="`${highlights.new_users_30d ?? 0} new in 30 days`" />
            <StatCard label="Songs" :value="totals.songs ?? '—'" icon="pi pi-music" tint="tint-pink"
                :hint="`${totals.books ?? 0} songbooks`" />
            <StatCard label="Translations" :value="totals.translations ?? '—'" icon="pi pi-language" tint="tint-green"
                :hint="`${highlights.translations_30d ?? 0} generated this month`" />
            <StatCard label="OCR documents" :value="totals.ocr_documents ?? '—'" icon="pi pi-file-edit" tint="tint-violet"
                :hint="`${highlights.ocr_completed ?? 0} extracted`" />
        </div>

        <div v-if="notifications || reports" class="grid grid-4">
            <StatCard v-if="reports" label="Open product reports" :value="reportTotals.unresolved ?? 0"
                icon="pi pi-flag" tint="tint-amber"
                :hint="`${reportTotals.reviewing ?? 0} under review · ${reportTotals.resolved ?? 0} resolved`" />
            <StatCard v-if="reports" label="Reports resolved" :value="reportTotals.resolved ?? 0"
                icon="pi pi-check-circle" tint="tint-green" :hint="`${reportTotals.total ?? 0} reports in total`" />
            <StatCard v-if="notifications" label="Notifications sent" :value="notificationTotals.sent ?? 0"
                icon="pi pi-send" tint="tint-cyan"
                :hint="`${notificationTotals.sent_30d ?? 0} in the last 30 days`" />
            <StatCard v-if="notifications" label="Notification drafts" :value="(notificationTotals.draft ?? 0) + (notificationTotals.scheduled ?? 0)"
                icon="pi pi-bell" tint="tint-violet"
                :hint="`${notificationTotals.scheduled ?? 0} scheduled · ${notificationTotals.draft ?? 0} draft`" />
        </div>

        <div class="grid grid-2">
            <ChartCard
                title="Member registrations"
                subtitle="New accounts per month"
                type="area"
                :series="registrationSeries"
                :labels="registrationLabels"
                :height="300"
            />

            <ChartCard
                title="Songs per songbook"
                subtitle="Top songbooks by content volume"
                type="bar"
                :series="bookSeries"
                :labels="bookLabels"
                :height="300"
                horizontal
            />
        </div>

        <div class="grid grid-3">
            <ChartCard
                title="Translations by language"
                subtitle="AI generated variations"
                :series="languageSeries"
                :labels="languageLabels"
                donut
                :height="290"
            />

            <ChartCard
                title="Members by role"
                subtitle="Distribution across access levels"
                :series="roleSeries"
                :labels="roleLabels"
                donut
                :height="290"
            />

            <ChartCard
                title="Songs by language"
                subtitle="Distribution across language groups"
                type="bar"
                :series="[{ name: 'Songs', data: categorySeries }]"
                :labels="categoryLabels"
                :height="290"
            />
        </div>

        <div v-if="reports || notifications" class="grid grid-2">
            <ChartCard
                v-if="reports"
                title="Product reports"
                subtitle="Moderation status of buyer reports"
                :series="reportStatusSeries"
                :labels="reportStatusLabels"
                donut
                :height="280"
            />

            <ChartCard
                v-if="notifications"
                title="Notifications by type"
                subtitle="Campaigns grouped by category"
                :series="notificationTypeSeries"
                :labels="notificationTypeLabels"
                donut
                :height="280"
            />
        </div>

        <div v-if="reports || notifications" class="grid grid-2">
            <div v-if="notifications" class="card">
                <div class="spread">
                    <div>
                        <div class="card-title">Recent notifications</div>
                        <div class="card-sub">Latest campaigns and announcements</div>
                    </div>
                    <router-link class="small" :to="{ name: 'notifications' }">View all</router-link>
                </div>
                <div class="list-rows">
                    <div v-for="notification in notifications.recent || []" :key="notification.id" class="list-row">
                        <div class="stat-icon tint-cyan" style="width: 34px; height: 34px; font-size: 14px">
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
                    <div v-if="!loading && !(notifications.recent || []).length" class="empty-state">
                        <i class="pi pi-bell" /> No notifications yet
                    </div>
                </div>
            </div>

            <div v-if="reports" class="card">
                <div class="spread">
                    <div>
                        <div class="card-title">Recent product reports</div>
                        <div class="card-sub">Flagged marketplace listings</div>
                    </div>
                    <router-link class="small" :to="{ name: 'marketplace-moderation' }">View all</router-link>
                </div>
                <div class="list-rows">
                    <div v-for="report in reports.recent || []" :key="report.id" class="list-row">
                        <div class="stat-icon tint-amber" style="width: 34px; height: 34px; font-size: 14px">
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
                    <div v-if="!loading && !(reports.recent || []).length" class="empty-state">
                        <i class="pi pi-flag" /> No reports yet
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-3">
            <div class="card">
                <div class="card-title">Recent members</div>
                <div class="card-sub">Latest sign ups</div>
                <div class="list-rows">
                    <div v-for="user in stats?.recent_users || []" :key="user.id" class="list-row">
                        <Avatar :label="user.name?.[0]?.toUpperCase()" shape="circle" style="background: var(--primary-soft); color: var(--primary)" />
                        <div class="row-main">
                            <div class="row-title">{{ user.name }}</div>
                            <div class="row-sub">{{ user.email }}</div>
                        </div>
                        <span class="small muted">{{ user.created_at }}</span>
                    </div>
                    <div v-if="!loading && !(stats?.recent_users || []).length" class="empty-state">
                        <i class="pi pi-users" /> No members yet
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">Recently added songs</div>
                <div class="card-sub">Newest worship content</div>
                <div class="list-rows">
                    <div v-for="song in stats?.recent_songs || []" :key="song.id" class="list-row">
                        <div class="stat-icon tint-pink" style="width: 34px; height: 34px; font-size: 14px">
                            <i class="pi pi-music" />
                        </div>
                        <div class="row-main">
                            <div class="row-title">{{ song.title }}</div>
                            <div class="row-sub">{{ song.book }} · #{{ song.number }}</div>
                        </div>
                        <Tag :value="song.status ? 'Active' : 'Draft'" :severity="song.status ? 'success' : 'warn'" />
                    </div>
                    <div v-if="!loading && !(stats?.recent_songs || []).length" class="empty-state">
                        <i class="pi pi-music" /> No songs yet
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">Content health</div>
                <div class="card-sub">Operational snapshot</div>
                <div class="stack" style="gap: 14px; margin-top: 8px">
                    <div class="spread">
                        <span class="muted">Songs awaiting review</span>
                        <Tag :value="highlights.songs_pending ?? 0" :severity="highlights.songs_pending ? 'warn' : 'success'" />
                    </div>
                    <div class="spread">
                        <span class="muted">OCR extracted</span>
                        <Tag :value="highlights.ocr_completed ?? 0" severity="info" />
                    </div>
                    <div class="spread">
                        <span class="muted">Translations (30d)</span>
                        <Tag :value="highlights.translations_30d ?? 0" severity="success" />
                    </div>
                    <div class="spread">
                        <span class="muted">New members (30d)</span>
                        <Tag :value="highlights.new_users_30d ?? 0" severity="secondary" />
                    </div>
                    <Divider />
                    <div class="row small muted">
                        <i class="pi pi-info-circle" />
                        Signed in as {{ auth.roles.join(', ') || 'member' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
