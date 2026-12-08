<script setup>
import { computed, ref } from 'vue';
import { useThemeStore } from '../stores/theme';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    type: { type: String, default: 'area' },
    series: { type: Array, required: true },
    labels: { type: Array, default: () => [] },
    height: { type: Number, default: 300 },
    horizontal: { type: Boolean, default: false },
    donut: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    allowSwitch: { type: Boolean, default: false },
});

const theme = useThemeStore();
const localType = ref(null);

const activeType = computed(() => {
    if (props.donut) return 'donut';
    return localType.value || props.type;
});

const hasData = computed(() => {
    if (!props.series || !props.series.length) return false;
    if (props.donut) {
        return props.series.some((val) => Number(val) > 0);
    }
    return props.series.some((s) => Array.isArray(s?.data) && s.data.length > 0 && s.data.some((n) => Number(n) > 0));
});

const CHART_COLORS = ['#1d8cf8', '#ec4899', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#f97316', '#6366f1'];

const options = computed(() => {
    const dark = theme.dark;
    const foreColor = dark ? '#94a3b8' : '#64748b';
    const gridColor = dark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.07)';

    const base = {
        chart: {
            type: activeType.value,
            height: props.height,
            toolbar: { show: false },
            background: 'transparent',
            fontFamily: "'Inter', sans-serif",
            animations: { enabled: true, easing: 'easeinout', speed: 520 },
            zoom: { enabled: false },
        },
        theme: { mode: dark ? 'dark' : 'light' },
        colors: CHART_COLORS,
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4, padding: { left: 8, right: 8 } },
        tooltip: {
            theme: dark ? 'dark' : 'light',
            style: { fontSize: '12.5px' },
        },
        legend: {
            labels: { colors: foreColor },
            fontSize: '12.5px',
            markers: { size: 6, shape: 'circle' },
        },
        xaxis: {
            labels: { style: { colors: foreColor, fontSize: '11.5px', fontWeight: 500 } },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: {
            labels: { style: { colors: foreColor, fontSize: '11.5px', fontWeight: 500 } },
        },
        stroke: { curve: 'smooth', width: activeType.value === 'bar' ? 0 : 3 },
        fill:
            activeType.value === 'area'
                ? {
                      type: 'gradient',
                      gradient: { shadeIntensity: 0.35, opacityFrom: 0.45, opacityTo: 0.03 },
                  }
                : { opacity: 0.92 },
    };

    if (props.donut) {
        return {
            ...base,
            labels: props.labels,
            legend: { position: 'bottom', labels: { colors: foreColor }, fontSize: '12px' },
            stroke: { width: 2, colors: [dark ? '#111a27' : '#ffffff'] },
            plotOptions: {
                pie: {
                    donut: {
                        size: '66%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                color: foreColor,
                                fontSize: '12px',
                                fontWeight: 600,
                            },
                            value: {
                                color: dark ? '#f1f5f9' : '#0f172a',
                                fontSize: '20px',
                                fontWeight: 700,
                            },
                        },
                    },
                },
            },
            dataLabels: {
                enabled: false,
            },
        };
    }

    if (props.horizontal && activeType.value === 'bar') {
        base.plotOptions = {
            bar: { horizontal: true, borderRadius: 6, barHeight: '58%', distributed: false },
        };
    } else if (activeType.value === 'bar') {
        base.plotOptions = {
            bar: { borderRadius: 7, columnWidth: '52%' },
        };
    }

    if (activeType.value === 'bar' || activeType.value === 'area' || activeType.value === 'line') {
        base.xaxis = {
            ...base.xaxis,
            categories: props.labels,
        };
    }

    return base;
});
</script>

<template>
    <div class="card chart-card">
        <div class="chart-card-head">
            <div>
                <div class="card-title mb-0">{{ title }}</div>
                <div v-if="subtitle" class="card-sub mb-0">{{ subtitle }}</div>
            </div>
            <div class="row" style="gap: 6px">
                <div v-if="allowSwitch && !donut" class="chart-switcher" role="group" aria-label="Chart type">
                    <button
                        type="button"
                        :class="{ active: activeType === 'area' }"
                        title="Area chart"
                        @click="localType = 'area'"
                    >
                        <i class="pi pi-chart-line" />
                    </button>
                    <button
                        type="button"
                        :class="{ active: activeType === 'bar' }"
                        title="Bar chart"
                        @click="localType = 'bar'"
                    >
                        <i class="pi pi-chart-bar" />
                    </button>
                </div>
                <slot name="action" />
            </div>
        </div>

        <div class="chart-box" :style="{ minHeight: `${height}px` }">
            <div v-if="loading" class="chart-skeleton">
                <Skeleton width="100%" :height="`${height - 20}px`" borderRadius="12px" />
            </div>
            <div v-else-if="!hasData" class="chart-empty">
                <i class="pi pi-chart-pie" />
                <span>No data recorded yet</span>
            </div>
            <apexchart
                v-else
                :key="`${activeType}-${theme.dark}`"
                :type="activeType"
                :height="height"
                :options="options"
                :series="series"
            />
        </div>
    </div>
</template>
