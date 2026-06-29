<template>
  <header class="sticky top-0 z-50 border-b border-rose-100/80 bg-white/90 backdrop-blur-xl">
    <!-- <div class="bg-gradient-to-r from-rose-950 via-rose-900 to-amber-700 text-white">
      <div class="market-container flex flex-wrap items-center justify-between gap-2 py-2 text-xs">
        <div class="flex items-center gap-3 text-white/80">
          <span>Curated Bahrain marketplace experience</span>
        </div>
        <div class="hidden items-center gap-4 text-white/70 sm:flex">
          <span>Seller verified</span>
          <span>Cashless checkout</span>
          <span>Live support</span>
        </div>
      </div>
    </div> -->

    <div class="market-container py-4">
      <div class="flex flex-wrap items-center gap-4 lg:flex-nowrap">
        <Link href="/" class="min-w-fit">
          <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-rose-950 via-rose-800 to-amber-500 text-lg font-black text-white shadow-lg shadow-rose-900/30">
              T
            </div>
            <div>
              <p class="text-lg font-black tracking-tight text-slate-900 sm:text-2xl">ThriftologyBH</p>
            </div>
          </div>
        </Link>

        <form class="order-3 flex w-full items-center gap-2 lg:order-none lg:flex-1" @submit.prevent="submitSearch">
          <div class="flex flex-1 items-center rounded-2xl border border-rose-200 bg-rose-50/80 px-4 shadow-sm shadow-rose-100/40">
            <svg class="h-5 w-5 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0a7 7 0 0114 0Z" />
            </svg>
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search abayas, kaftans, occasion wear..."
              class="w-full border-0 bg-transparent px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0"
            >
          </div>
          <button type="submit" class="market-action hidden shrink-0 sm:inline-flex">
            Search
          </button>
        </form>

        <div class="ml-auto flex items-center gap-2 sm:gap-3">
          <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-rose-200 text-slate-600 transition hover:border-rose-300 hover:text-rose-800 lg:hidden"
            @click.stop="toggleMobileMenu"
            aria-label="Toggle menu"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>

          <button
            v-if="isAuthenticated"
            type="button"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-rose-200 text-slate-600 transition hover:border-rose-300 hover:text-rose-800"
            @click.stop="toggleNotifications"
            aria-label="Notifications"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082A23.848 23.848 0 0018 17.75a1 1 0 00.95-1.316A8.968 8.968 0 0118 12.75V12a6 6 0 10-12 0v.75c0 1.32-.286 2.573-.95 3.684A1 1 0 006 17.75c1.075 0 2.03-.101 3.143-.668m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            <span v-if="notificationCount > 0" class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[11px] font-bold text-white">
              {{ notificationCount }}
            </span>
          </button>

          <Link
            href="/cart"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-rose-200 text-slate-600 transition hover:border-rose-300 hover:text-rose-800"
            aria-label="Cart"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 3h1.386a1.5 1.5 0 011.452 1.124L5.7 6.75m0 0h12.914a1.5 1.5 0 011.474 1.778l-1.09 5.75A1.5 1.5 0 0117.524 15H8.121a1.5 1.5 0 01-1.474-1.222L5.7 6.75Zm2.55 12a1.125 1.125 0 100 2.25a1.125 1.125 0 000-2.25Zm9 0a1.125 1.125 0 100 2.25a1.125 1.125 0 000-2.25Z" />
            </svg>
            <span v-if="cartCount > 0" class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-gradient-to-r from-rose-900 to-amber-500 px-1 text-[11px] font-bold text-white">
              {{ cartCount }}
            </span>
          </Link>

          <div v-if="!isAuthenticated" class="hidden items-center gap-2 lg:flex">
            <Link href="/login" class="market-action-secondary">Login</Link>
            <Link href="/register" class="market-action">Sign up</Link>
          </div>

          <div v-else class="relative hidden lg:block">
            <button
              type="button"
              class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-white px-3 py-2 transition hover:border-rose-300"
              @click.stop="toggleAccountMenu"
            >
              <img :src="user?.profile_photo_url" :alt="user?.name" class="h-9 w-9 rounded-xl object-cover">
              <div class="text-left">
                <p class="text-sm font-semibold text-slate-800">{{ user?.name }}</p>
                <p class="text-xs text-slate-500">My account</p>
              </div>
            </button>

            <div v-if="showMenu" class="absolute right-0 top-full mt-3 w-56 rounded-3xl border border-rose-100 bg-white p-2 shadow-2xl shadow-slate-900/10">
              <Link href="/user/profile" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-rose-50 hover:text-rose-800">Profile</Link>
              <Link href="/vouchers" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-rose-50 hover:text-rose-800">My vouchers</Link>
              <Link href="/bidding-status" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-rose-50 hover:text-rose-800">Bidding status</Link>
              <Link href="/tracking" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-rose-50 hover:text-rose-800">Order tracking</Link>
              <button type="button" class="mt-1 w-full rounded-2xl px-4 py-3 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50" @click="logout">
                Logout
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-8 hidden items-center justify-center gap-6 border-t border-rose-100 pt-4 lg:flex">
        <div class="flex items-center gap-5 text-sm font-semibold text-slate-700">
          <button type="button" class="transition hover:text-rose-800" @click="navigateToSection('#home')">Home</button>
          <button type="button" class="transition hover:text-rose-800" @click="navigateToSection('#shop')">Products</button>
          <button type="button" class="transition hover:text-rose-800" @click="navigateToSection('#auction')">Auctions</button>
        </div>
      </div>
    </div>

    <div v-if="mobileOpen" class="border-t border-rose-100 bg-white lg:hidden">
      <div class="market-container space-y-3 py-4">
        <button type="button" class="block w-full rounded-2xl bg-rose-50 px-4 py-3 text-left text-sm font-semibold text-slate-700" @click="mobileNavigate('#home')">Home</button>
        <button type="button" class="block w-full rounded-2xl bg-rose-50 px-4 py-3 text-left text-sm font-semibold text-slate-700" @click="mobileNavigate('#shop')">Products</button>
        <button type="button" class="block w-full rounded-2xl bg-rose-50 px-4 py-3 text-left text-sm font-semibold text-slate-700" @click="mobileNavigate('#auction')">Auctions</button>
        <div v-if="!isAuthenticated" class="grid grid-cols-2 gap-3 pt-2">
          <Link href="/login" class="market-action-secondary text-center">Login</Link>
          <Link href="/register" class="market-action text-center">Sign up</Link>
        </div>
        <div v-else class="grid gap-3 pt-2">
          <Link href="/user/profile" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">Profile</Link>
          <Link href="/vouchers" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">My vouchers</Link>
          <Link href="/bidding-status" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">Bidding Status</Link>
          <Link href="/tracking" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">Order tracking</Link>
          <button type="button" class="rounded-2xl border border-rose-200 px-4 py-3 text-left text-sm font-semibold text-rose-600" @click="logout">Logout</button>
        </div>
      </div>
    </div>

    <div v-if="showNotifications" class="absolute right-4 top-full z-50 mt-3 w-[min(22rem,calc(100vw-2rem))] sm:right-6 lg:right-8">
      <div class="rounded-3xl border border-rose-100 bg-white p-2 shadow-2xl shadow-slate-900/10">
        <NotificationDropdown
          @close="showNotifications = false"
          @unread-count-updated="notificationCount = $event"
        />
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NotificationDropdown from './NotificationDropdown.vue';

const props = defineProps({
  auth: Object,
  cartCount: {
    type: Number,
    default: 0,
  },
});

const emit = defineEmits(['search']);

const page = usePage();
const mobileOpen = ref(false);
const showMenu = ref(false);
const showNotifications = ref(false);
const searchQuery = ref('');
const notificationCount = ref(page.props.notificationCount || 0);
const lastMenuInteractionAt = ref(0);

const isAuthenticated = computed(() => !!props.auth?.user);
const user = computed(() => props.auth?.user);

const navigateToSection = (selector) => {
  if (window.location.pathname !== '/') {
    router.visit(`/${selector}`);
    return;
  }

  const target = selector === '#home' ? document.body : document.querySelector(selector);
  if (target) {
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
};

const mobileNavigate = (selector) => {
  mobileOpen.value = false;
  navigateToSection(selector);
};

const submitSearch = () => {
  const value = searchQuery.value.trim();
  emit('search', value);
  if (window.location.pathname !== '/') {
    window.sessionStorage.setItem('landing-search', value);
    router.visit('/');
    return;
  }

  navigateToSection('#shop');
};

const logout = () => {
  router.post('/logout');
};

const markMenuInteraction = () => {
  lastMenuInteractionAt.value = Date.now();
};

const toggleMobileMenu = () => {
  markMenuInteraction();
  mobileOpen.value = !mobileOpen.value;
  showMenu.value = false;
  showNotifications.value = false;
};

const toggleNotifications = () => {
  markMenuInteraction();
  showNotifications.value = !showNotifications.value;
  showMenu.value = false;
  mobileOpen.value = false;
};

const toggleAccountMenu = () => {
  markMenuInteraction();
  showMenu.value = !showMenu.value;
  showNotifications.value = false;
  mobileOpen.value = false;
};

const closeFloatingMenus = () => {
  if (Date.now() - lastMenuInteractionAt.value < 250) {
    return;
  }

  mobileOpen.value = false;
  showMenu.value = false;
  showNotifications.value = false;
};

watch([showMenu, showNotifications], ([menuOpen, notificationsOpen]) => {
  if (menuOpen) {
    showNotifications.value = false;
  }

  if (notificationsOpen) {
    showMenu.value = false;
  }
});

watch(() => page.props.notificationCount, (value) => {
  notificationCount.value = value || 0;
});

onMounted(() => {
  window.addEventListener('scroll', closeFloatingMenus, { passive: true });
});

onUnmounted(() => {
  window.removeEventListener('scroll', closeFloatingMenus);
});
</script>
