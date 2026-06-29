<script setup>
import { computed } from 'vue';

const props = defineProps({
  data: {
    type: Array,
    required: true, // [{ label, value, color }, ...]
  },
  title: String,
  subtitle: String,
});

const total = computed(() => props.data.reduce((sum, item) => sum + item.value, 0));

const segments = computed(() => {
  let currentAngle = 0;
  return props.data.map((item) => {
    const sliceAngle = (item.value / total.value) * 360;
    const startAngle = currentAngle;
    const endAngle = currentAngle + sliceAngle;
    currentAngle = endAngle;

    const startRad = (startAngle * Math.PI) / 180;
    const endRad = (endAngle * Math.PI) / 180;

    const x1 = 100 + 80 * Math.cos(startRad);
    const y1 = 100 + 80 * Math.sin(startRad);
    const x2 = 100 + 80 * Math.cos(endRad);
    const y2 = 100 + 80 * Math.sin(endRad);

    const largeArc = sliceAngle > 180 ? 1 : 0;

    const path = `M 100 100 L ${x1} ${y1} A 80 80 0 ${largeArc} 1 ${x2} ${y2} Z`;

    return {
      ...item,
      path,
      percentage: ((item.value / total.value) * 100).toFixed(1),
    };
  });
});
</script>

<template>
  <div class="rounded-[2rem] border border-white/60 bg-white/85 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
    <div v-if="title" class="mb-6">
      <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">{{ title }}</p>
      <h3 v-if="subtitle" class="mt-2 text-xl font-black text-slate-900">{{ subtitle }}</h3>
    </div>

    <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
      <svg class="h-64 w-64 flex-shrink-0" viewBox="0 0 200 200">
        <circle cx="100" cy="100" r="60" fill="none" stroke="#f3f4f6" stroke-width="1" />
        <path v-for="(segment, i) in segments" :key="i" :d="segment.path" :fill="segment.color" class="transition-opacity hover:opacity-80" />
      </svg>

      <div class="space-y-4">
        <div v-for="segment in segments" :key="segment.label" class="rounded-[1.5rem] bg-gradient-to-r p-4 from-white/50 to-white/30 border border-white/40">
          <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
              <div class="h-3 w-3 rounded-full" :style="{ backgroundColor: segment.color }"></div>
              <div>
                <p class="text-sm font-bold text-slate-900">{{ segment.label }}</p>
                <p class="text-xs text-slate-500">{{ segment.percentage }}%</p>
              </div>
            </div>
            <p class="font-black text-slate-900">{{ segment.value }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
