<template>
    <div class="stack">
        <div class="page-header">
            <div>
                <h1>Notifications</h1>
                <div class="page-desc">Manage and send notifications to users</div>
            </div>
            <div class="page-actions">
                <Button label="Create Notification" icon="pi pi-plus" @click="$router.push('/admin/notifications/create')" />
            </div>
        </div>

        <div class="card">
            <DataTable :value="notifications" :loading="loading" paginator :rows="15">
                <Column field="title" header="Title"></Column>
                <Column field="type" header="Type">
                    <template #body="{ data }">
                        <Tag :value="data.type" :severity="getSeverity(data.type)" />
                    </template>
                </Column>
                <Column field="template_type" header="Template">
                    <template #body="{ data }">
                        <Tag :value="data.template_type === 'death_template' ? 'Death Template' : 'Other Template'" />
                    </template>
                </Column>
                <Column field="status" header="Status">
                    <template #body="{ data }">
                        <Tag :value="data.status" :severity="data.status === 'sent' ? 'success' : data.status === 'failed' ? 'danger' : 'warning'" />
                    </template>
                </Column>
                <Column field="send_email" header="Email">
                    <template #body="{ data }">
                        <i :class="data.send_email ? 'pi pi-check text-green-500' : 'pi pi-times text-red-500'"></i>
                    </template>
                </Column>
                <Column field="send_push" header="Push">
                    <template #body="{ data }">
                        <i :class="data.send_push ? 'pi pi-check text-green-500' : 'pi pi-times text-red-500'"></i>
                    </template>
                </Column>
                <Column field="created_at" header="Created">
                    <template #body="{ data }">
                        {{ formatDate(data.created_at) }}
                    </template>
                </Column>
                <Column header="Actions" style="width: 200px">
                    <template #body="{ data }">
                        <Button icon="pi pi-eye" text rounded @click="$router.push(`/admin/notifications/${data.id}/view`)" />
                        <Button icon="pi pi-pencil" text rounded @click="$router.push(`/admin/notifications/${data.id}/edit`)" v-if="data.status === 'draft'" />
                        <Button icon="pi pi-send" text rounded severity="success" @click="sendNow(data.id)" v-if="data.status === 'draft'" />
                        <Button icon="pi pi-trash" text rounded severity="danger" @click="deleteNotification(data.id)" />
                    </template>
                </Column>
            </DataTable>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'
import Tag from 'primevue/tag'
import client from '../../api/client'

const router = useRouter()
const toast = useToast()
const notifications = ref([])
const loading = ref(false)

const load = async () => {
    loading.value = true
    try {
        const { data } = await client.get('/notifications')
        notifications.value = data.data || data
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Failed to load notifications', life: 3000 })
    } finally {
        loading.value = false
    }
}

const getSeverity = (type) => {
    const map = {
        death: 'danger',
        birthday: 'success',
        promotion: 'info',
        transfer: 'warning',
        convention: 'secondary',
        general: 'contrast'
    }
    return map[type] || 'info'
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString()
}

const sendNow = async (id) => {
    try {
        await client.post(`/notifications/${id}/send`)
        toast.add({ severity: 'success', summary: 'Success', detail: 'Notification sent successfully', life: 3000 })
        load()
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Failed to send notification', life: 3000 })
    }
}

const deleteNotification = async (id) => {
    if (!confirm('Are you sure you want to delete this notification?')) return
    try {
        await client.delete(`/notifications/${id}`)
        toast.add({ severity: 'success', summary: 'Success', detail: 'Notification deleted', life: 3000 })
        load()
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Failed to delete notification', life: 3000 })
    }
}

onMounted(load)
</script>
