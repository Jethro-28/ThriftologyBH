<script setup>
defineProps({
  icon: String,
  title: String,
  description: String,
  value: String,
  change: String,
  positive: Boolean,
});
</script>

<template>
  <div class="group rounded-[1.8rem] border border-white/60 bg-gradient-to-br from-white/90 to-white/70 p-5 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] transition-all hover:shadow-[0_20px_80px_-36px_rgba(88,28,45,0.32)] hover:border-white/80">
    <div class="flex items-start justify-between gap-3">
      <div class="flex-1">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ title }}</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ value }}</p>
        <p class="mt-2 text-sm text-slate-500">{{ description }}</p>
      </div>
      <div v-if="icon" class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-100 to-orange-100 text-xl transition-transform group-hover:scale-110">
        {{ icon }}
      </div>
    </div>
    <div v-if="change" class="mt-4 flex items-center gap-2">
      <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold" :class="positive ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
        {{ positive ? '↑' : '↓' }} {{ change }}
      </span>
      <span class="text-xs text-slate-400">vs last period</span>
    </div>
  </div>
</template>
