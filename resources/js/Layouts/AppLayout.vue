<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import Sidebar from '@/Components/Sidebar.vue';
import Topbar from '@/Components/Topbar.vue';

defineProps({
  title: {
    type: String,
    required: true,
  },
  search: {
    type: String,
    default: '',
  },
  showSearch: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(['update:search']);
const sidebarOpen = ref(false);
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-50">
    <Head :title="title" />

    <Sidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <div class="relative lg:pl-80">
      <div class="pointer-events-none fixed inset-0 z-0">
        <div class="absolute inset-x-0 top-0 h-96 bg-[radial-gradient(circle_at_top_center,_rgba(127,29,29,0.08),_transparent_50%)]"></div>
        <div class="absolute right-0 top-20 h-72 w-72 bg-[radial-gradient(circle,_rgba(180,83,9,0.08),_transparent_60%)]"></div>
        <div class="absolute left-0 bottom-0 h-96 w-96 bg-[radial-gradient(circle,_rgba(147,51,234,0.05),_transparent_70%)]"></div>
      </div>

      <div class="relative z-10">
        <Topbar
          :title="title"
          :search="search"
          :show-search="showSearch"
          @toggle-sidebar="sidebarOpen = true"
          @update:search="emit('update:search', $event)"
        />

        <main class="relative space-y-6 px-4 py-6 sm:px-6 lg:px-8">
          <div v-if="$slots.header" class="mb-6">
            <slot name="header" />
          </div>

          <div class="space-y-6">
            <slot />
          </div>
        </main>

        <footer class="border-t border-white/20 bg-white/30 px-4 py-6 text-center text-sm text-slate-600 backdrop-blur-sm sm:px-6 lg:px-8">
          <p>ThriftologyBH &copy; 2026 | Premium Operations Dashboard | All rights reserved</p>
        </footer>
      </div>
    </div>
  </div>
</template>
