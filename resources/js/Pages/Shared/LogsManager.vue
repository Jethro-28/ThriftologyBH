<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, request } from '@/lib/backoffice';

const search = ref('');
const roleFilter = ref('');
const rows = ref([]);

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'name', label: 'Name' },
  { key: 'role', label: 'Role' },
  { key: 'action', label: 'Action' },
  { key: 'description', label: 'Description' },
  { key: 'ip_address', label: 'IP Address' },
  { key: 'action_at', label: 'Time' },
];

const roleBadgeClass = (role) => ({
  admin: 'bg-rose-50 text-rose-800',
  finance: 'bg-emerald-50 text-emerald-800',
  logistics: 'bg-amber-50 text-amber-800',
}[role] || 'bg-slate-100 text-slate-700');

const formatActionTime = (value) => {
  if (!value) {
    return '-';
  }

  return new Date(value).toLocaleString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
};

const loadRows = async () => {
  const data = await request(`/backoffice/login-logs${buildQuery({ search: search.value, status: roleFilter.value })}`);
  rows.value = data.data;
};

const summary = computed(() => ({
  total: rows.value.length,
  admin: rows.value.filter((row) => row.role === 'admin').length,
  finance: rows.value.filter((row) => row.role === 'finance').length,
  logistics: rows.value.filter((row) => row.role === 'logistics').length,
}));

watch([search, roleFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout title="Activity Logs" v-model:search="search">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div class="rounded-3xl border border-white/60 bg-white p-5 shadow-sm">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Total Records</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ summary.total }}</p>
      </div>
      <div class="rounded-3xl border border-white/60 bg-white p-5 shadow-sm">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Admin</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ summary.admin }}</p>
      </div>
      <div class="rounded-3xl border border-white/60 bg-white p-5 shadow-sm">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Finance</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ summary.finance }}</p>
      </div>
      <div class="rounded-3xl border border-white/60 bg-white p-5 shadow-sm">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-slate-400">Logistics</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ summary.logistics }}</p>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
      <select v-model="roleFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Roles</option>
        <option value="admin">Admin</option>
        <option value="finance">Finance</option>
        <option value="logistics">Logistics</option>
      </select>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No activity logs found.">
      <template #cell-name="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ row.name }}</p>
          <p class="text-xs text-slate-500">{{ row.email }}</p>
        </div>
      </template>

      <template #cell-role="{ row }">
        <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.2em]" :class="roleBadgeClass(row.role)">
          {{ row.role }}
        </span>
      </template>

      <template #cell-action="{ row }">
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase tracking-[0.2em] text-slate-700">
          {{ row.action }}
        </span>
      </template>

      <template #cell-description="{ row }">
        <p class="max-w-xl text-sm text-slate-700">{{ row.description }}</p>
      </template>

      <template #cell-ip_address="{ row }">
        <div>
          <p class="font-medium text-slate-800">{{ row.ip_address || 'Unknown' }}</p>
          <p class="line-clamp-2 text-xs text-slate-500">{{ row.user_agent || 'No user agent' }}</p>
        </div>
      </template>

      <template #cell-action_at="{ row }">
        <span class="text-sm font-medium text-slate-800">{{ formatActionTime(row.action_at) }}</span>
      </template>

      <template #actions>
        <span class="text-xs text-slate-400">Read only</span>
      </template>
    </Table>
  </AppLayout>
</template>
