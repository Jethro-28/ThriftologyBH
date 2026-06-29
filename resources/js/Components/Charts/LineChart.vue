<script setup>
import { computed } from 'vue';

const props = defineProps({
  data: {
    type: Array,
    required: true, // [{ label, value }, ...]
  },
  title: String,
  subtitle: String,
  color: {
    type: String,
    default: '#f59e0b',
  },
});

const max = computed(() => Math.max(...props.data.map((d) => d.value), 1));
const min = computed(() => Math.min(...props.data.map((d) => d.value), 0));
const range = computed(() => max.value - min.value || 1);

const points = computed(() => {
  const width = 800;
  const height = 300;
  const padding = 40;
  const graphWidth = width - padding * 2;
  const graphHeight = height - padding * 2;

  return props.data.map((item, index) => {
    const x = padding + (index / (props.data.length - 1 || 1)) * graphWidth;
    const y = padding + graphHeight - ((item.value - min.value) / range.value) * graphHeight;
    return { ...item, x, y };
  });
});

const pathData = computed(() => {
  if (points.value.length === 0) return '';
  let path = `M ${points.value[0].x} ${points.value[0].y}`;
  for (let i = 1; i < points.value.length; i++) {
    path += ` L ${points.value[i].x} ${points.value[i].y}`;
  }
  return path;
});

const areaPathData = computed(() => {
  if (points.value.length === 0) return '';
  let path = `M ${points.value[0].x} 340`;
  for (let i = 0; i < points.value.length; i++) {
    path += ` L ${points.value[i].x} ${points.value[i].y}`;
  }
  path += ` L ${points.value[points.value.length - 1].x} 340 Z`;
  return path;
});
</script>

<template>
  <div class="rounded-[2rem] border border-white/60 bg-white/85 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
    <div v-if="title" class="mb-6">
      <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">{{ title }}</p>
      <h3 v-if="subtitle" class="mt-2 text-xl font-black text-slate-900">{{ subtitle }}</h3>
    </div>

    <div class="overflow-x-auto">
      <svg width="100%" viewBox="0 0 800 350" class="min-w-fit" preserveAspectRatio="none">
        <defs>
          <linearGradient id="areaGradient" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" :stop-color="color" stop-opacity="0.3" />
            <stop offset="100%" :stop-color="color" stop-opacity="0.05" />
          </linearGradient>
        </defs>

        <!-- Grid lines -->
        <line x1="40" y1="40" x2="40" y2="300" stroke="#e2e8f0" stroke-width="2" />
        <line x1="40" y1="300" x2="760" y2="300" stroke="#e2e8f0" stroke-width="2" />

        <!-- Area -->
        <path :d="areaPathData" fill="url(#areaGradient)" />

        <!-- Line -->
        <path :d="pathData" :stroke="color" stroke-width="3" fill="none" />

        <!-- Points -->
        <circle
          v-for="(point, index) in points"
          :key="index"
          :cx="point.x"
          :cy="point.y"
          r="4"
          :fill="color"
          class="hover:r-6 transition-all"
        />
      </svg>
    </div>

    <!-- Legend -->
    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
      <div v-for="(item, i) in data" :key="i" class="rounded-xl bg-slate-50 p-3">
        <p class="text-xs text-slate-500">{{ item.label }}</p>
        <p class="mt-1 text-lg font-black text-slate-900">{{ item.value }}</p>
      </div>
    </div>
  </div>
</template>
