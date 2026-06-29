<script setup>
defineProps({
  title: String,
  subtitle: String,
  description: String,
  accentColor: {
    type: String,
    default: 'from-rose-950 via-rose-800 to-amber-500',
  },
});
</script>

<template>
  <div class="overflow-hidden rounded-[2rem] border border-white/40 bg-gradient-to-r text-white" :class="accentColor">
    <div class="relative px-6 py-12 sm:px-8 md:py-16">
      <!-- Decorative elements -->
      <div class="absolute inset-0 opacity-10">
        <div class="absolute -top-20 -right-20 h-64 w-64 rounded-full bg-white blur-3xl"></div>
        <div class="absolute -bottom-20 -left-20 h-64 w-64 rounded-full bg-white blur-3xl"></div>
      </div>

      <!-- Content -->
      <div class="relative">
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-white/70">{{ subtitle }}</p>
        <h2 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl md:text-5xl">{{ title }}</h2>
        <p class="mt-4 max-w-2xl text-sm leading-7 text-white/80 md:text-base">{{ description }}</p>

        <!-- Stats row -->
        <div class="mt-8 grid grid-cols-3 gap-4 sm:gap-6">
          <div class="rounded-[1.5rem] bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-sm">
            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Workspace</p>
            <p class="mt-2 text-lg font-black text-white">Premium Ready</p>
          </div>
          <div class="rounded-[1.5rem] bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-sm">
            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Status</p>
            <p class="mt-2 text-lg font-black text-white">Live</p>
          </div>
          <div class="rounded-[1.5rem] bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-sm">
            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Updates</p>
            <p class="mt-2 text-lg font-black text-white">Latest</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
