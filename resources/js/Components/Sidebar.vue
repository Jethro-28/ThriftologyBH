<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
  open: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close']);
const page = usePage();
const role = computed(() => page.props.auth?.user?.role || 'customer');
const user = computed(() => page.props.auth?.user);

const menus = {
  admin: [
    { label: 'Dashboard', href: '/admin/dashboard', icon: 'DB' },
    { label: 'Users', href: '/admin/users', icon: 'US' },
    { label: 'Products', href: '/admin/products', icon: 'PR' },
    { label: 'Auctions', href: '/admin/auctions', icon: 'AU' },
    { label: 'Orders', href: '/admin/orders', icon: 'OR' },
    { label: 'Reviews', href: '/admin/reviews', icon: 'RV' },
    { label: 'Payments', href: '/admin/payments', icon: 'PM' },
    { label: 'Vouchers', href: '/admin/vouchers', icon: 'VC' },
    { label: 'Delivery', href: '/admin/delivery', icon: 'DL' },
    { label: 'Reports', href: '/admin/reports', icon: 'RP' },
    { label: 'Logs', href: '/admin/logs', icon: 'LG' },
  ],
  finance: [
    { label: 'Dashboard', href: '/finance/dashboard', icon: 'DB' },
    { label: 'Payments', href: '/finance/payments', icon: 'PM' },
    { label: 'Reports', href: '/finance/reports', icon: 'RP' },
  ],
  logistics: [
    { label: 'Dashboard', href: '/logistics/dashboard', icon: 'DB' },
    { label: 'Orders', href: '/logistics/orders', icon: 'OR' },
    { label: 'Delivery', href: '/logistics/delivery', icon: 'DL' },
  ],
};

const items = computed(() => menus[role.value] || []);
const currentUrl = computed(() => page.url);
const roleCopy = computed(() => ({
  admin: 'Executive control tower',
  finance: 'Revenue and approvals desk',
  logistics: 'Fulfillment and route desk',
}[role.value] || 'Backoffice workspace'));
</script>

<style scoped>
::-webkit-scrollbar {
  width: 6px;
}

::-webkit-scrollbar-track {
  background: transparent;
}

::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.2);
  border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.4);
}

* {
  scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
  scrollbar-width: thin;
}
</style>

<template>
  <div>
    <div v-if="open" class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="emit('close')"></div>

    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 w-80 overflow-y-auto border-r border-white/10 bg-slate-950 p-6 text-white shadow-[0_24px_80px_-24px_rgba(15,23,42,0.7)] transition-transform lg:translate-x-0 scrollbar-thin scrollbar-thumb-white/20 scrollbar-track-transparent hover:scrollbar-thumb-white/40',
        open ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(190,24,93,0.24),_transparent_34%),radial-gradient(circle_at_bottom_right,_rgba(217,119,6,0.18),_transparent_28%)]"></div>

      <div class="relative flex min-h-full flex-col">
        <div class="flex flex-shrink-0 items-center justify-between">
          <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-[1.5rem] bg-gradient-to-br from-rose-900 via-rose-700 to-amber-500 text-lg font-black text-white shadow-lg shadow-rose-950/30">
              T
            </div>
            <div>
              <p class="text-xl font-black tracking-tight text-white">ThriftologyBH</p>
              <p class="text-xs uppercase tracking-[0.24em] text-amber-200">{{ role }} panel</p>
            </div>
          </div>
          <button type="button" class="rounded-xl p-2 text-white/70 lg:hidden" @click="emit('close')">
            X
          </button>
        </div>

        <div class="mt-8 rounded-[1.8rem] border border-white/10 bg-white/8 p-5 backdrop-blur">
          <p class="text-xs font-semibold uppercase tracking-[0.24em] text-white/45">Workspace</p>
          <p class="mt-3 text-lg font-black text-white">{{ roleCopy }}</p>
          <div class="mt-5 rounded-[1.4rem] border border-white/10 bg-white/6 p-4">
            <p class="text-xs uppercase tracking-[0.22em] text-amber-200">Signed in as</p>
            <p class="mt-2 text-sm font-semibold text-white">{{ user?.name || 'Officer' }}</p>
            <p class="mt-1 text-xs text-white/55">{{ user?.email }}</p>
          </div>
        </div>

        <div class="mt-8">
          <p class="mb-3 text-xs font-semibold uppercase tracking-[0.26em] text-white/40">Navigation</p>
          <nav class="space-y-2">
            <Link
              v-for="item in items"
              :key="item.href"
              :href="item.href"
              class="group flex items-center gap-3 rounded-[1.4rem] px-4 py-3 text-sm font-semibold transition-all"
              :class="currentUrl.startsWith(item.href) ? 'bg-gradient-to-r from-rose-900 via-rose-700 to-amber-500 text-white shadow-[0_20px_40px_-20px_rgba(127,29,29,0.95)]' : 'text-white/72 hover:bg-white/8 hover:text-white'"
              @click="emit('close')"
            >
              <span
                class="inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-2xl border text-xs font-black tracking-[0.14em] transition-all"
                :class="currentUrl.startsWith(item.href) ? 'border-white/15 bg-white/10 text-white' : 'border-white/10 bg-white/5 text-white group-hover:shadow-lg'"
              >
                {{ item.icon }}
              </span>
              <span class="flex-1">{{ item.label }}</span>
              <span v-if="currentUrl.startsWith(item.href)" class="inline-flex h-2 w-2 rounded-full bg-white"></span>
            </Link>
          </nav>
        </div>
      </div>
    </aside>
  </div>
</template>
