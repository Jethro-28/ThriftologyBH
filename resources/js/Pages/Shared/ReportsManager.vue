<script setup>
import { onMounted, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { currency, request } from '@/lib/backoffice';

const props = defineProps({
  title: {
    type: String,
    default: 'Reports',
  },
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

const loadReport = async () => {
  report.value = await request('/backoffice/reports');
};

onMounted(loadReport);
</script>

<template>
  <AppLayout :title="title" :show-search="false">
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Sales Total</p>
        <p class="mt-4 text-3xl font-black text-slate-900">{{ currency(report.summary.salesTotal) }}</p>
      </div>
      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Approved Payments</p>
        <p class="mt-4 text-3xl font-black text-slate-900">{{ report.summary.paymentsApproved }}</p>
      </div>
      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Pending Payments</p>
        <p class="mt-4 text-3xl font-black text-slate-900">{{ report.summary.paymentsPending }}</p>
      </div>
      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Completed Orders</p>
        <p class="mt-4 text-3xl font-black text-slate-900">{{ report.summary.completedOrders }}</p>
      </div>
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-3">
      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-xl font-black text-slate-900">Sales Report</h2>
        <div class="mt-4 space-y-3">
          <div v-for="item in report.salesReport" :key="`sales-${item.id}`" class="rounded-2xl bg-slate-50 p-4">
            <p class="font-semibold text-slate-900">Order #{{ item.id }}</p>
            <p class="text-sm text-slate-500">{{ item.user?.name }} • {{ currency(item.total_amount) }}</p>
          </div>
        </div>
      </div>

      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-xl font-black text-slate-900">Payment Report</h2>
        <div class="mt-4 space-y-3">
          <div v-for="item in report.paymentReport" :key="`pay-${item.id}`" class="rounded-2xl bg-slate-50 p-4">
            <p class="font-semibold text-slate-900">Order #{{ item.id }}</p>
            <p class="text-sm text-slate-500">{{ item.payment_method }} • {{ item.payment_status }}</p>
          </div>
        </div>
      </div>

      <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-xl font-black text-slate-900">Order Report</h2>
        <div class="mt-4 space-y-3">
          <div v-for="item in report.orderReport" :key="`order-${item.id}`" class="rounded-2xl bg-slate-50 p-4">
            <p class="font-semibold text-slate-900">Order #{{ item.id }}</p>
            <p class="text-sm text-slate-500">{{ item.user?.name }} • {{ item.status }}</p>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
