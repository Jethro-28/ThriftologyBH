<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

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

const emit = defineEmits(['toggle-sidebar', 'update:search']);
const page = usePage();
const profileOpen = ref(false);
const notificationCount = computed(() => page.props.notificationCount || 0);
const user = computed(() => page.props.auth?.user);

const logout = () => {
  router.post(route('logout'));
};
</script>

<template>
  <header class="sticky top-0 z-20 px-4 pt-4 sm:px-6 lg:px-8">
    <div class="rounded-[2rem] border border-white/60 bg-white/80 shadow-[0_20px_70px_-34px_rgba(88,28,45,0.28)] backdrop-blur-xl">
      <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
        <div class="flex items-center gap-3 sm:gap-4">
          <button type="button" class="rounded-xl border border-slate-200 bg-slate-50 p-2 text-slate-600 transition-all hover:bg-slate-100 lg:hidden" @click="emit('toggle-sidebar')">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>
          <div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">{{ title }}</h1>
            <p class="text-sm text-slate-500">Premium operations workspace</p>
          </div>
        </div>

        <div class="flex flex-1 items-center justify-end gap-3 lg:gap-4">
          <div v-if="showSearch" class="w-full max-w-sm">
            <div class="relative">
              <input
                :value="search"
                type="search"
                placeholder="Search records..."
                class="w-full rounded-[1.5rem] border border-slate-200 bg-gradient-to-r from-slate-50 to-slate-50/50 px-4 py-3 pl-10 text-sm text-slate-700 placeholder-slate-400 transition-all focus:border-rose-300 focus:outline-none focus:ring-2 focus:ring-rose-100"
                @input="emit('update:search', $event.target.value)"
              >
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15a7.5 7.5 0 0 1 0 15Z" />
                </svg>
              </span>
            </div>
          </div>

          <button type="button" class="group relative rounded-[1.5rem] border border-slate-200 bg-white/90 px-4 py-3 text-sm font-bold text-slate-700 transition-all hover:border-slate-300 hover:shadow-md">
            <span class="flex items-center gap-2">
              <span class="text-slate-500">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0m6 0H9" />
                </svg>
              </span>
              <span>Alerts</span>
            </span>
            <span v-if="notificationCount" class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-gradient-to-r from-rose-500 to-pink-500 px-1.5 text-[11px] font-bold text-white shadow-lg shadow-rose-500/50">
              {{ notificationCount }}
            </span>
          </button>

          <div class="relative">
            <button type="button" class="group flex items-center gap-2 rounded-[1.5rem] border border-slate-200 bg-white/90 px-2 py-2 transition-all hover:border-slate-300 hover:shadow-md sm:px-3" @click="profileOpen = !profileOpen">
              <img v-if="user?.profile_photo_url" :src="user.profile_photo_url" :alt="user?.name" class="h-9 w-9 rounded-xl object-cover">
              <div v-else class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-rose-400 to-pink-500 text-sm font-bold text-white">
                {{ user?.name?.[0] || 'U' }}
              </div>
              <div class="hidden text-left sm:block">
                <p class="text-sm font-semibold text-slate-900">{{ user?.name }}</p>
                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">{{ user?.role }}</p>
              </div>
              <span class="hidden text-slate-400 transition-transform group-hover:text-slate-600 sm:block" :class="profileOpen ? 'rotate-180' : ''">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                </svg>
              </span>
            </button>

            <div v-if="profileOpen" class="absolute right-0 mt-3 w-56 rounded-[1.8rem] border border-slate-200 bg-white p-2 shadow-xl">
              <Link href="/" class="flex items-center gap-3 rounded-[1.2rem] px-4 py-3 text-sm font-medium text-slate-700 transition-all hover:bg-gradient-to-r hover:from-rose-50 hover:to-pink-50 hover:text-rose-800">
                <svg class="h-5 w-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10.5 12 3l9 7.5M5 9v10h14V9M9 19v-6h6v6" />
                </svg>
                <span>Customer Side</span>
              </Link>
              <button type="button" class="mt-1 flex w-full items-center gap-3 rounded-[1.2rem] px-4 py-3 text-left text-sm font-medium text-rose-600 transition-all hover:bg-rose-50" @click="logout">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                </svg>
                <span>Logout</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>
</template>
