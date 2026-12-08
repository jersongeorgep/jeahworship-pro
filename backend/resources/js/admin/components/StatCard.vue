<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '—' },
    icon: { type: String, default: 'pi pi-chart-bar' },
    tint: { type: String, default: 'tint-blue' },
    hint: { type: String, default: '' },
    badge: { type: String, default: '' },
    to: { type: [String, Object], default: null },
    loading: { type: Boolean, default: false },
});

const router = useRouter();

const formattedValue = computed(() => {
    if (typeof props.value === 'number') {
        return props.value.toLocaleString();
    }
    return props.value ?? '—';
});

function handleClick() {
    if (props.to) {
        router.push(props.to);
    }
}
</script>

<template>
    <div
        class="card stat-card"
        :class="[tint, { 'is-clickable': !!to }]"
        :role="to ? 'button' : undefined"
        :tabindex="to ? 0 : undefined"
        @click="handleClick"
        @keydown.enter="handleClick"
    >
        <template v-if="loading">
            <div class="stat-skeleton">
                <Skeleton shape="circle" size="46px" />
                <div style="flex: 1; display: flex; flex-direction: column; gap: 8px">
                    <Skeleton width="55%" height="26px" />
                    <Skeleton width="75%" height="14px" />
                    <Skeleton width="45%" height="12px" />
                </div>
            </div>
        </template>

        <template v-else>
            <div class="stat-top">
                <div class="stat-icon" :class="tint">
                    <i :class="icon" />
                </div>
                <span v-if="badge" class="stat-badge" :class="tint">{{ badge }}</span>
                <i v-else-if="to" class="pi pi-arrow-up-right stat-arrow" />
            </div>
            <div class="stat-body">
                <div class="stat-value">{{ formattedValue }}</div>
                <div class="stat-label">{{ label }}</div>
                <div v-if="hint" class="stat-hint">{{ hint }}</div>
            </div>
        </template>
    </div>
</template>
