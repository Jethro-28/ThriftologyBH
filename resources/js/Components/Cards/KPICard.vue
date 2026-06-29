<script setup>
defineProps({
  data: {
    type: Array,
    required: true, // [{ label, value, icon, color, trend }, ...]
  },
});
</script>

<template>
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div v-for="metric in data" :key="metric.label" class="group rounded-[2rem] border border-white/60 bg-gradient-to-br from-white/90 to-white/70 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur transition-all hover:shadow-[0_20px_80px_-36px_rgba(88,28,45,0.32)] hover:border-white/80">
      <div class="flex items-start justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ metric.label }}</p>
          <p class="mt-4 text-3xl font-black tracking-tight text-slate-900">{{ metric.value }}</p>
          <p v-if="metric.subtitle" class="mt-2 text-sm text-slate-500">{{ metric.subtitle }}</p>
        </div>
        <div
          v-if="metric.icon"
          class="flex h-12 w-12 items-center justify-center rounded-2xl text-xl transition-transform group-hover:scale-110"
          :style="{ backgroundColor: metric.color || '#fef3c7' }"
        >
          {{ metric.icon }}
        </div>
      </div>
      <div v-if="metric.trend" class="mt-4 flex items-center gap-2">
        <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-bold" :class="metric.trend.positive ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
          {{ metric.trend.positive ? '↑' : '↓' }} {{ metric.trend.value }}%
        </span>
        <span class="text-xs text-slate-400">vs last period</span>
      </div>
    </div>
  </div>
</template>
