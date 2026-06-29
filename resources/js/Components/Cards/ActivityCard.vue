<script setup>
defineProps({
  title: String,
  subtitle: String,
  items: {
    type: Array,
    required: true, // [{ id, title, description, status, time, icon, color }, ...]
  },
});
</script>

<template>
  <div class="rounded-[2rem] border border-white/60 bg-white/85 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
    <div v-if="title" class="mb-6">
      <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">{{ title }}</p>
      <h3 v-if="subtitle" class="mt-2 text-xl font-black text-slate-900">{{ subtitle }}</h3>
    </div>

    <div class="space-y-3">
      <div v-for="item in items" :key="item.id" class="group rounded-[1.8rem] border border-white/60 bg-gradient-to-r from-white/70 to-white/50 p-4 transition-all hover:border-white/80 hover:shadow-[0_10px_30px_-12px_rgba(88,28,45,0.15)]">
        <div class="flex items-start gap-4">
          <div v-if="item.icon" class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl text-lg" :style="{ backgroundColor: item.color || '#fef3c7' }">
            {{ item.icon }}
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between gap-2">
              <div class="flex-1">
                <p class="text-sm font-bold text-slate-900">{{ item.title }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ item.description }}</p>
              </div>
              <span v-if="item.status" class="flex-shrink-0 rounded-full px-2.5 py-1 text-xs font-bold uppercase tracking-[0.1em]" :class="getStatusClass(item.status)">
                {{ item.status }}
              </span>
            </div>
            <p v-if="item.time" class="mt-2 text-xs text-slate-400">{{ item.time }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
function getStatusClass(status) {
  const classes = {
    approved: 'bg-green-100 text-green-700',
    pending: 'bg-yellow-100 text-yellow-700',
    rejected: 'bg-red-100 text-red-700',
    processing: 'bg-blue-100 text-blue-700',
    delivered: 'bg-emerald-100 text-emerald-700',
    'in-transit': 'bg-purple-100 text-purple-700',
    assigned: 'bg-indigo-100 text-indigo-700',
  };
  return classes[status] || 'bg-slate-100 text-slate-700';
}
</script>
