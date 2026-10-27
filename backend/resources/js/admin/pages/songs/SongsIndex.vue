<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import client, { errorMessage } from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const toast = useToast();
const confirm = useConfirm();

const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const books = ref([]);
const languages = ref([]);

const filters = reactive({
    search: '',
    book_id: null,
    language_id: null,
    status: null,
    has_translations: null,
    page: 1,
    per_page: 15,
});

function clean(source) {
    return Object.fromEntries(
        Object.entries(source).filter(([, value]) => value !== null && value !== '' && value !== undefined)
    );
}

async function load() {
    loading.value = true;
    try {
        const { data } = await client.get('/songs', { params: clean(filters) });
        rows.value = data.data;
        total.value = data.total;
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Load failed', detail: errorMessage(error), life: 4000 });
    } finally {
        loading.value = false;
    }
}

async function loadOptions() {
    try {
        const [bookRes, languageRes] = await Promise.all([
            client.get('/songbooks/options'),
            client.get('/languages'),
        ]);
        books.value = bookRes.data.data;
        languages.value = languageRes.data.data;
    } catch {
        /* options are non-critical */
    }
}

function applyFilters() {
    filters.page = 1;
    load();
}

function changePage(page) {
    filters.page = page;
    load();
}

function remove(song) {
    confirm.require({
        message: `Delete "${song.chapter_title}"?`,
        header: 'Confirm deletion',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await client.delete(`/songs/${song.id}`);
                toast.add({ severity: 'success', summary: 'Song deleted', life: 2500 });
                await load();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Delete failed', detail: errorMessage(error), life: 3000 });
            }
        },
    });
}

const languageOptions = computed(() =>
    languages.value.map((language) => ({ label: language.name, value: language.id }))
);

onMounted(() => {
    load();
    loadOptions();
});
</script>

<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Songs</h1>
                <div class="page-desc">Manage worship songs, lyrics and AI generated translations.</div>
            </div>
            <div class="page-actions">
                <Button v-if="auth.has('songs.create')" label="Add song" icon="pi pi-plus" @click="router.push({ name: 'song-create' })" />
            </div>
        </div>

        <div class="card">
            <div class="table-toolbar">
                <div class="grow">
                    <InputText v-model="filters.search" placeholder="Search title or lyrics…" style="width: 100%" @keyup.enter="applyFilters" />
                </div>
                <Dropdown v-model="filters.book_id" :options="books" option-label="name" option-value="id" placeholder="All songbooks" filter show-clear @change="applyFilters" />
                <Dropdown v-model="filters.language_id" :options="languageOptions" option-label="label" option-value="value" placeholder="All languages" show-clear @change="applyFilters" />
                <Dropdown
                    v-model="filters.has_translations"
                    :options="[{ label: 'Translated', value: true }, { label: 'Missing translations', value: false }]"
                    option-label="label"
                    option-value="value"
                    placeholder="Any translation state"
                    show-clear
                    @change="applyFilters"
                />
                <Button icon="pi pi-search" @click="applyFilters" />
                <Button icon="pi pi-refresh" severity="secondary" outlined @click="load" />
            </div>

            <DataTable :value="rows" :loading="loading" data-key="id" responsive-layout="scroll">
                <Column header="#" style="width: 70px">
                    <template #body="{ data }">
                        <Tag :value="`#${data.chapter_number}`" severity="secondary" />
                    </template>
                </Column>
                <Column header="Song">
                    <template #body="{ data }">
                        <div style="font-weight: 600; display: flex; align-items: center; gap: 7px">
                            <i
                                v-if="data.has_audio"
                                class="pi pi-volume-up"
                                style="color: var(--primary)"
                                v-tooltip.top="'Audio attached'"
                            />
                            {{ data.chapter_title }}
                        </div>
                        <div class="small muted">{{ data.book?.books_name }} · {{ data.book?.language?.cate_name }}</div>
                    </template>
                </Column>
                <Column header="Category">
                    <template #body="{ data }">
                        <Tag v-if="data.book?.category?.name" :value="data.book.category.name" severity="info" />
                        <span v-else class="small muted">—</span>
                    </template>
                </Column>
                <Column header="Translations">
                    <template #body="{ data }">
                        <Tag :value="data.translations_count" :severity="data.translations_count ? 'success' : 'warn'" />
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status ? 'Active' : 'Draft'" :severity="data.status ? 'success' : 'warn'" />
                    </template>
                </Column>
                <Column header="" style="width: 160px; text-align: right">
                    <template #body="{ data }">
                        <div class="row" style="gap: 4px; justify-content: flex-end; flex-wrap: nowrap">
                            <Button
                                v-if="auth.has('ai.translate')"
                                icon="pi pi-language"
                                text
                                rounded
                                severity="help"
                                v-tooltip.top="'AI translations'"
                                @click="router.push({ name: 'song-edit', params: { id: data.id } })"
                            />
                            <Button
                                v-if="auth.has('songs.update')"
                                icon="pi pi-pencil"
                                text
                                rounded
                                severity="secondary"
                                v-tooltip.top="'Edit'"
                                @click="router.push({ name: 'song-edit', params: { id: data.id } })"
                            />
                            <Button
                                v-if="auth.has('songs.delete')"
                                icon="pi pi-trash"
                                text
                                rounded
                                severity="danger"
                                v-tooltip.top="'Delete'"
                                @click="remove(data)"
                            />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <div class="empty-state"><i class="pi pi-music" /> No songs found</div>
                </template>
            </DataTable>

            <div class="spread" style="margin-top: 14px">
                <span class="small muted">{{ total }} song(s)</span>
                <Paginator
                    :first="(filters.page - 1) * filters.per_page"
                    :rows="filters.per_page"
                    :total-records="total"
                    template="PrevPageLink CurrentPageReport NextPageLink"
                    @page="(event) => changePage(event.page + 1)"
                />
            </div>
        </div>
    </div>
</template>
