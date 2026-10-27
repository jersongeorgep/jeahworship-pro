<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '—' },
    icon: { type: String, default: 'pi pi-chart-bar' },
    tint: { type: String, default: 'tint-blue' },
    hint: { type: String, default: '' },
});
</script>

<template>
    <div class="card stat-card">
        <div class="stat-icon" :class="tint">
            <i :class="icon" />
        </div>
        <div>
            <div class="stat-value">{{ value }}</div>
            <div class="stat-label">{{ label }}</div>
            <div v-if="hint" class="stat-hint">{{ hint }}</div>
        </div>
    </div>
</template>
