<script setup>
import { computed, onMounted, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { currency, request } from '@/lib/backoffice';
import KPICard from '@/Components/Cards/KPICard.vue';
import ActivityCard from '@/Components/Cards/ActivityCard.vue';
import PieChart from '@/Components/Charts/PieChart.vue';
import DashboardHeader from '@/Components/Dashboard/DashboardHeader.vue';

const props = defineProps({
  title: {
    type: String,
    default: 'Dashboard',
  },
  role: {
    type: String,
    default: 'admin',
  },
});

const loading = ref(true);
const stats = ref({
  totalUsers: 0,
  totalProducts: 0,
  activeAuctions: 0,
  ordersToday: 0,
  revenue: 0,
});

const report = ref({
  summary: {
    salesTotal: 0,
    paymentsApproved: 0,
    paymentsPending: 0,
    completedOrders: 0,
  },
  salesReport: [],
  paymentReport: [],
  orderReport: [],
});

const paymentRows = ref([]);
const deliveryRows = ref([]);
const orderRows = ref([]);

const roleTheme = computed(() => ({
  admin: {
    eyebrow: 'Admin Command',
    intro: 'A premium executive dashboard for marketplace oversight, sales visibility, and team-wide operations.',
    accent: 'from-rose-950 via-rose-800 to-amber-500',
    subtle: 'from-rose-50 to-amber-50',
  },
  finance: {
    eyebrow: 'Finance Desk',
    intro: 'A refined finance workspace focused on approvals, revenue flow, and payment confidence.',
    accent: 'from-slate-950 via-rose-900 to-amber-500',
    subtle: 'from-amber-50 to-rose-50',
  },
  logistics: {
    eyebrow: 'Logistics Desk',
    intro: 'A clearer delivery workspace for tracking fulfillment, dispatch readiness, and order movement.',
    accent: 'from-slate-950 via-slate-800 to-amber-500',
    subtle: 'from-slate-50 to-amber-50',
  },
}[props.role]));

const loadDashboard = async () => {
  loading.value = true;

  try {
    const calls = [request('/backoffice/stats')];

    if (props.role === 'admin') {
      calls.push(request('/backoffice/reports'));
      calls.push(request('/backoffice/payments?limit=20'));
      calls.push(request('/backoffice/delivery?limit=20'));
    } else if (props.role === 'finance') {
      calls.push(request('/backoffice/reports'));
      calls.push(request('/backoffice/payments?limit=20'));
    } else if (props.role === 'logistics') {
      calls.push(request('/backoffice/orders?limit=20'));
      calls.push(request('/backoffice/delivery?limit=20'));
    }

    const results = await Promise.all(calls);
    stats.value = results[0];

    if (props.role === 'admin') {
      report.value = results[1];
      paymentRows.value = results[2].data || [];
      deliveryRows.value = results[3].data || [];
    } else if (props.role === 'finance') {
      report.value = results[1];
      paymentRows.value = results[2].data || [];
    } else if (props.role === 'logistics') {
      orderRows.value = results[1].data || [];
      deliveryRows.value = results[2].data || [];
    }
  } finally {
    loading.value = false;
  }
};

const metrics = computed(() => {
  if (props.role === 'finance') {
    return [
      { label: 'Approved Revenue', value: currency(report.value.summary.salesTotal), icon: '💰', color: '#f59e0b', subtitle: `${report.value.summary.paymentsApproved} approvals` },
      { label: 'Pending Payments', value: report.value.summary.paymentsPending, icon: '⏳', color: '#f97316', subtitle: 'Need finance review' },
      { label: 'Orders Today', value: stats.value.ordersToday, icon: '📦', color: '#ec4899', subtitle: 'Fresh payment activity' },
      { label: 'Portfolio Total', value: currency(stats.value.revenue), icon: '📊', color: '#8b5cf6', subtitle: 'Approved order value' },
    ];
  }

  if (props.role === 'logistics') {
    const assigned = deliveryRows.value.filter((item) => item.delivery_status === 'assigned').length;
    const inTransit = deliveryRows.value.filter((item) => item.delivery_status === 'in_transit').length;
    const delivered = deliveryRows.value.filter((item) => item.delivery_status === 'delivered').length;

    return [
      { label: 'Orders Today', value: stats.value.ordersToday, icon: '📦', color: '#06b6d4', subtitle: 'New fulfillment load' },
      { label: 'Assigned Runs', value: assigned, icon: '✓', color: '#3b82f6', subtitle: 'Ready for dispatch' },
      { label: 'In Transit', value: inTransit, icon: '🚚', color: '#f59e0b', subtitle: 'Active deliveries' },
      { label: 'Delivered', value: delivered, icon: '✅', color: '#10b981', subtitle: 'Completed drop-offs' },
    ];
  }

  return [
    { label: 'Total Users', value: stats.value.totalUsers, icon: '👥', color: '#6366f1', subtitle: 'Marketplace audience' },
    { label: 'Store Products', value: stats.value.totalProducts, icon: '🛍️', color: '#ec4899', subtitle: 'Active sell listings' },
    { label: 'Live Auctions', value: stats.value.activeAuctions, icon: '🔨', color: '#f59e0b', subtitle: 'Open bidding lanes' },
    { label: 'Approved Revenue', value: currency(stats.value.revenue), icon: '💎', color: '#10b981', subtitle: `${stats.value.ordersToday} orders today` },
  ];
});

const chartSeries = computed(() => {
  if (props.role === 'finance') {
    return [
      { label: 'Approved', value: report.value.summary.paymentsApproved, tone: 'bg-amber-500' },
      { label: 'Pending', value: report.value.summary.paymentsPending, tone: 'bg-rose-700' },
      { label: 'Completed', value: report.value.summary.completedOrders, tone: 'bg-slate-900' },
    ];
  }

  if (props.role === 'logistics') {
    return [
      { label: 'Orders Today', value: stats.value.ordersToday, tone: 'bg-amber-500' },
      { label: 'Active Auctions', value: stats.value.activeAuctions, tone: 'bg-rose-700' },
      { label: 'Products', value: stats.value.totalProducts, tone: 'bg-slate-900' },
    ];
  }

  return [
    { label: 'Users', value: stats.value.totalUsers, tone: 'bg-slate-900' },
    { label: 'Products', value: stats.value.totalProducts, tone: 'bg-rose-700' },
    { label: 'Auctions', value: stats.value.activeAuctions, tone: 'bg-amber-500' },
    { label: 'Orders', value: stats.value.ordersToday, tone: 'bg-rose-950' },
  ];
});

const chartMax = computed(() => Math.max(...chartSeries.value.map((item) => item.value), 1));

const pieChartData = computed(() => {
  if (props.role === 'finance') {
    return [
      { label: 'Approved', value: report.value.summary.paymentsApproved, color: '#10b981' },
      { label: 'Pending', value: report.value.summary.paymentsPending, color: '#f59e0b' },
      { label: 'Completed', value: report.value.summary.completedOrders, color: '#6366f1' },
    ];
  }

  if (props.role === 'logistics') {
    const assigned = deliveryRows.value.filter((item) => item.delivery_status === 'assigned').length;
    const inTransit = deliveryRows.value.filter((item) => item.delivery_status === 'in_transit').length;
    const delivered = deliveryRows.value.filter((item) => item.delivery_status === 'delivered').length;

    return [
      { label: 'Assigned', value: assigned, color: '#3b82f6' },
      { label: 'In Transit', value: inTransit, color: '#f59e0b' },
      { label: 'Delivered', value: delivered, color: '#10b981' },
    ];
  }

  return [
    { label: 'Users', value: stats.value.totalUsers, color: '#6366f1' },
    { label: 'Products', value: stats.value.totalProducts, color: '#ec4899' },
    { label: 'Auctions', value: stats.value.activeAuctions, color: '#f59e0b' },
  ];
});

const activityItems = computed(() => {
  if (props.role === 'finance') {
    return paymentRows.value.slice(0, 5).map((item) => ({
      id: item.id,
      title: `Order #${item.id}`,
      description: item.user?.name || 'Unknown customer',
      status: item.payment_status,
      time: `${currency(item.total_amount)} • ${item.payment_method}`,
      icon: '💳',
      color: '#fecaca',
    }));
  }

  if (props.role === 'logistics') {
    return deliveryRows.value.slice(0, 5).map((item) => ({
      id: item.id,
      title: `Order #${item.id}`,
      description: item.user?.name || 'Unknown',
      status: item.delivery_status,
      time: item.assigned_to || 'Unassigned',
      icon: '🚚',
      color: '#bfdbfe',
    }));
  }

  return paymentRows.value.slice(0, 5).map((item) => ({
    id: item.id,
    title: `Payment #${item.id}`,
    description: item.user?.name || 'Unknown',
    status: item.payment_status,
    time: `${currency(item.total_amount)}`,
    icon: '💰',
    color: '#fecaca',
  }));
});

const quickActions = computed(() => {
  if (props.role === 'admin') {
    return [
      { label: 'New Product', description: 'Add to catalog', icon: '➕' },
      { label: 'Manage Users', description: 'User administration', icon: '👥' },
      { label: 'Payment Review', description: 'Pending approvals', icon: '✓' },
      { label: 'View Reports', description: 'Analytics & insights', icon: '📊' },
    ];
  }

  if (props.role === 'finance') {
    return [
      { label: 'Approve Payment', description: 'Process pending', icon: '✓' },
      { label: 'Generate Report', description: 'Financial report', icon: '📄' },
      { label: 'View Ledger', description: 'Transaction history', icon: '📋' },
      { label: 'Export Data', description: 'Download records', icon: '⬇️' },
    ];
  }

  if (props.role === 'logistics') {
    return [
      { label: 'Assign Orders', description: 'Route assignment', icon: '🗺️' },
      { label: 'Track Delivery', description: 'Live tracking', icon: '📍' },
      { label: 'Print Labels', description: 'Shipping labels', icon: '🏷️' },
      { label: 'Delivery Report', description: 'Daily summary', icon: '📋' },
    ];
  }

  return [];
});

const adminHighlights = computed(() => [
  {
    title: 'Payments waiting for review',
    value: paymentRows.value.filter((item) => item.payment_status === 'pending').length,
    copy: 'Finance-sensitive approvals needing attention.',
  },
  {
    title: 'Deliveries in transit',
    value: deliveryRows.value.filter((item) => item.delivery_status === 'in_transit').length,
    copy: 'Orders currently moving through the logistics lane.',
  },
  {
    title: 'Completed orders',
    value: report.value.summary.completedOrders,
    copy: 'Marketplace orders already closed successfully.',
  },
]);

const financeHighlights = computed(() => paymentRows.value.slice(0, 5));
const logisticsHighlights = computed(() => deliveryRows.value.slice(0, 5));
const logisticsOrders = computed(() => orderRows.value.slice(0, 5));

onMounted(loadDashboard);
</script>

<template>
  <AppLayout :title="title" :show-search="false">
    <template #header>
      <DashboardHeader
        :title="title"
        :subtitle="roleTheme.eyebrow"
        :description="roleTheme.intro"
        :accent-color="roleTheme.accent"
      />
    </template>

    <!-- KPI Cards Section -->
    <section class="space-y-6">
      <KPICard :data="metrics" />

      <!-- Charts and Analytics Section -->
      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Pie Chart -->
        <PieChart
          :data="pieChartData"
          :title="props.role === 'finance' ? 'Payment Status' : props.role === 'logistics' ? 'Delivery Status' : 'Operational Overview'"
          :subtitle="props.role === 'finance' ? 'Distribution of payments' : props.role === 'logistics' ? 'Distribution of deliveries' : 'System-wide distribution'"
        />

        <!-- Bar Chart -->
        <div class="rounded-[2rem] border border-white/60 bg-white/85 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
          <div class="mb-6">
            <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">Performance metrics</p>
            <h3 class="mt-2 text-xl font-black text-slate-900">Operational trends</h3>
          </div>

          <div class="grid min-h-[16rem] grid-cols-3 gap-4 sm:grid-cols-4">
            <div v-for="item in chartSeries" :key="item.label" class="flex flex-col justify-end">
              <div class="flex flex-1 items-end">
                <div
                  class="w-full rounded-t-[1.5rem] transition-all duration-500 hover:opacity-80"
                  :class="item.tone"
                  :style="{ height: `${Math.max((item.value / chartMax) * 100, 8)}%` }"
                ></div>
              </div>
              <div class="mt-4">
                <p class="text-lg font-black text-slate-900">{{ item.value }}</p>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">{{ item.label }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Activity Section -->
      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Recent Transactions -->
        <ActivityCard
          :title="props.role === 'logistics' ? 'Order Queue' : 'Recent Activity'"
          :subtitle="props.role === 'finance' ? 'Recent payment activity' : props.role === 'logistics' ? 'Recent order movement' : 'Recent sales stream'"
          :items="activityItems"
        />

        <!-- Summary Stats -->
        <div class="rounded-[2rem] border border-white/60 bg-white/85 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
          <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">
            {{ props.role === 'finance' ? 'Approval ledger' : props.role === 'logistics' ? 'Dispatch tracker' : 'System summary' }}
          </p>
          <h2 class="mt-2 text-xl font-black tracking-tight text-slate-900">
            {{ props.role === 'finance' ? 'Revenue confidence panel' : props.role === 'logistics' ? 'Delivery command panel' : 'Marketplace confidence panel' }}
          </h2>

          <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded-[1.5rem] border border-white/50 bg-gradient-to-br from-blue-50 to-blue-100/50 p-5">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-600">Today</p>
                  <p class="mt-3 text-3xl font-black text-blue-900">{{ stats.ordersToday }}</p>
                </div>
                <span class="text-4xl">📅</span>
              </div>
              <p class="mt-2 text-sm text-blue-700">Orders created in current window</p>
            </div>
            <div class="rounded-[1.5rem] border border-white/50 bg-gradient-to-br from-green-50 to-green-100/50 p-5">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.22em] text-green-600">Revenue</p>
                  <p class="mt-3 text-3xl font-black text-green-900">{{ currency(stats.revenue) }}</p>
                </div>
                <span class="text-4xl">💰</span>
              </div>
              <p class="mt-2 text-sm text-green-700">Approved marketplace value</p>
            </div>
            <div class="rounded-[1.5rem] border border-white/50 bg-gradient-to-br from-purple-50 to-purple-100/50 p-5">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.22em] text-purple-600">Products</p>
                  <p class="mt-3 text-3xl font-black text-purple-900">{{ stats.totalProducts }}</p>
                </div>
                <span class="text-4xl">🛍️</span>
              </div>
              <p class="mt-2 text-sm text-purple-700">Sell listings visible</p>
            </div>
            <div class="rounded-[1.5rem] border border-white/50 bg-gradient-to-br from-amber-50 to-amber-100/50 p-5">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-600">Auctions</p>
                  <p class="mt-3 text-3xl font-black text-amber-900">{{ stats.activeAuctions }}</p>
                </div>
                <span class="text-4xl">🔨</span>
              </div>
              <p class="mt-2 text-sm text-amber-700">Open bidding lanes</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div v-if="quickActions.length > 0" class="rounded-[2rem] border border-white/60 bg-gradient-to-br from-white/90 to-white/70 p-6 shadow-[0_20px_60px_-36px_rgba(88,28,45,0.22)] backdrop-blur">
        <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-400">Quick actions</p>
        <h3 class="mt-2 text-xl font-black text-slate-900">Frequently used operations</h3>
        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <button v-for="action in quickActions" :key="action.label" class="group rounded-[1.5rem] border border-white/60 bg-white/70 p-4 text-left transition-all hover:border-white/80 hover:bg-white/90 hover:shadow-[0_10px_30px_-12px_rgba(88,28,45,0.15)]">
            <div class="flex items-center gap-3">
              <span class="text-2xl">{{ action.icon }}</span>
              <div class="flex-1">
                <p class="text-sm font-bold text-slate-900">{{ action.label }}</p>
                <p class="text-xs text-slate-500">{{ action.description }}</p>
              </div>
            </div>
          </button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>
