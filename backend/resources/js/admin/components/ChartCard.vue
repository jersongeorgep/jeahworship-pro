<script setup>
import { computed } from 'vue';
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
});

const theme = useThemeStore();

const CHART_COLORS = ['#3b93e6', '#e91e63', '#16a34a', '#d97706', '#7c3aed', '#0891b2', '#f59e0b', '#ec4899'];

const options = computed(() => {
    const dark = theme.dark;
    const foreColor = dark ? '#94a3b8' : '#64748b';
    const gridColor = dark ? '#223044' : '#eef2f8';

    const base = {
        chart: {
            type: props.type,
            height: props.height,
            toolbar: { show: false },
            background: 'transparent',
            fontFamily: "'Inter', sans-serif",
            animations: { easing: 'easeinout', speed: 500 },
            zoom: { enabled: false },
        },
        theme: { mode: dark ? 'dark' : 'light' },
        colors: CHART_COLORS,
        dataLabels: { enabled: false },
        grid: { borderColor: gridColor, strokeDashArray: 4, padding: { left: 6 } },
        tooltip: { theme: dark ? 'dark' : 'light' },
        legend: { labels: { colors: foreColor } },
        xaxis: {
            labels: { style: { colors: foreColor, fontSize: '11.5px' } },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: {
            labels: { style: { colors: foreColor, fontSize: '11.5px' } },
        },
        stroke: { curve: 'smooth', width: 3 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 0.35, opacityFrom: 0.55, opacityTo: 0.05 },
        },
    };

    if (props.donut) {
        return {
            ...base,
            labels: props.labels,
            legend: { position: 'bottom', labels: { colors: foreColor } },
            stroke: { width: 0 },
            dataLabels: {
                enabled: true,
                formatter: (value) => Math.round(value),
                style: { fontSize: '12px' },
            },
        };
    }

    if (props.horizontal) {
        base.plotOptions = {
            bar: { horizontal: true, borderRadius: 5, barHeight: '62%' },
        };
    } else if (props.type === 'bar') {
        base.plotOptions = {
            bar: { borderRadius: 5, columnWidth: '58%' },
        };
    }

    if (props.type === 'bar' || props.type === 'area') {
        base.xaxis = {
            ...base.xaxis,
            categories: props.labels,
        };
    }

    return base;
});

const chartType = computed(() => (props.donut ? 'donut' : props.type));
</script>

<template>
    <div class="card">
        <div class="spread" style="align-items: flex-start; margin-bottom: 14px">
            <div>
                <div class="card-title mb-0">{{ title }}</div>
                <div v-if="subtitle" class="card-sub" style="margin-bottom: 0">{{ subtitle }}</div>
            </div>
            <slot name="action" />
        </div>
        <div class="chart-box">
            <apexchart :type="chartType" :height="height" :options="options" :series="series" />
        </div>
    </div>
</template>
