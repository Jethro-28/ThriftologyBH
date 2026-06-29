<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, currency, request } from '@/lib/backoffice';

const search = ref('');
const statusFilter = ref('');
const rows = ref([]);
const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const form = ref({
  name: '',
  code: '',
  type: 'fixed',
  value: '',
  minimum_spend: 0,
  maximum_discount: '',
  usage_limit: '',
  per_customer_limit: 1,
  starts_at: '',
  expires_at: '',
  is_active: true,
});

const columns = [
  { key: 'code', label: 'Code' },
  { key: 'value', label: 'Value' },
  { key: 'window', label: 'Valid Window' },
  { key: 'usage', label: 'Usage' },
  { key: 'status', label: 'Status' },
];

const loadRows = async () => {
  const data = await request(`/backoffice/vouchers${buildQuery({ search: search.value, status: statusFilter.value })}`);
  rows.value = data.data || [];
};

const resetForm = () => {
  form.value = {
    name: '',
    code: '',
    type: 'fixed',
    value: '',
    minimum_spend: 0,
    maximum_discount: '',
    usage_limit: '',
    per_customer_limit: 1,
    starts_at: '',
    expires_at: '',
    is_active: true,
  };
};

const toDatetimeLocal = (value) => {
  if (!value) return '';
  const date = new Date(value);
  const offsetDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
  return offsetDate.toISOString().slice(0, 16);
};

const openCreate = () => {
  editingId.value = null;
  resetForm();
  generateCode();
  showModal.value = true;
};

const openEdit = (row) => {
  editingId.value = row.id;
  form.value = {
    name: row.name || '',
    code: row.code || '',
    type: row.type || 'fixed',
    value: row.value || '',
    minimum_spend: row.minimum_spend ?? 0,
    maximum_discount: row.maximum_discount ?? '',
    usage_limit: row.usage_limit ?? '',
    per_customer_limit: row.per_customer_limit ?? 1,
    starts_at: toDatetimeLocal(row.starts_at),
    expires_at: toDatetimeLocal(row.expires_at),
    is_active: !!row.is_active,
  };
  showModal.value = true;
};

const payload = computed(() => ({
  name: form.value.name,
  code: form.value.code,
  type: form.value.type,
  value: form.value.value,
  minimum_spend: form.value.minimum_spend || 0,
  maximum_discount: form.value.maximum_discount || null,
  usage_limit: form.value.usage_limit || null,
  per_customer_limit: form.value.per_customer_limit || 1,
  starts_at: form.value.starts_at || null,
  expires_at: form.value.expires_at || null,
  is_active: form.value.is_active,
}));

const generateCode = () => {
  const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  const suffix = Array.from({ length: 8 }, () => alphabet[Math.floor(Math.random() * alphabet.length)]).join('');
  form.value.code = `TBH-${suffix}`;
};

const save = async () => {
  saving.value = true;
  try {
    await request(editingId.value ? `/backoffice/vouchers/${editingId.value}` : '/backoffice/vouchers', {
      method: editingId.value ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload.value),
    });
    showModal.value = false;
    resetForm();
    await loadRows();
  } finally {
    saving.value = false;
  }
};

const destroyRow = async (row) => {
  if (!window.confirm(`Delete voucher ${row.code}?`)) return;
  await request(`/backoffice/vouchers/${row.id}`, { method: 'DELETE' });
  await loadRows();
};

const voucherValue = (row) => (
  row.type === 'percent'
    ? `${Number(row.value || 0).toFixed(0)}%`
    : currency(row.value)
);

const formatDate = (value) => (value ? new Intl.DateTimeFormat('en-BH', { dateStyle: 'medium' }).format(new Date(value)) : 'Open');

watch([search, statusFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout title="Vouchers" v-model:search="search">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <select v-model="statusFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Vouchers</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
      <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" @click="openCreate">Add Voucher</button>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No vouchers found.">
      <template #cell-code="{ row }">
        <div>
          <p class="font-black uppercase tracking-[0.12em] text-slate-900">{{ row.code }}</p>
          <p class="text-xs text-slate-500">{{ row.name }}</p>
        </div>
      </template>
      <template #cell-value="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ voucherValue(row) }}</p>
          <p class="text-xs text-slate-500">Min {{ currency(row.minimum_spend) }}</p>
        </div>
      </template>
      <template #cell-window="{ row }">
        <p class="text-sm text-slate-700">{{ formatDate(row.starts_at) }} to {{ formatDate(row.expires_at) }}</p>
      </template>
      <template #cell-usage="{ row }">
        <p class="text-sm font-semibold text-slate-900">{{ row.used_count || 0 }} used</p>
        <p class="text-xs text-slate-500">{{ row.collected_count || 0 }} collected<span v-if="row.usage_limit"> / {{ row.usage_limit }}</span></p>
      </template>
      <template #cell-status="{ row }">
        <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.18em]" :class="row.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
          {{ row.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>
      <template #actions="{ row }">
        <div class="flex gap-2">
          <button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white" @click="openEdit(row)">Edit</button>
          <button type="button" class="rounded-xl bg-rose-500 px-3 py-2 text-xs font-bold text-white" @click="destroyRow(row)">Delete</button>
        </div>
      </template>
    </Table>

    <Modal :show="showModal" max-width="3xl" @close="showModal = false">
      <form class="space-y-5 p-6" @submit.prevent="save">
        <div>
          <p class="text-xs font-black uppercase tracking-[0.24em] text-rose-700">{{ editingId ? 'Edit voucher' : 'New voucher' }}</p>
          <h2 class="mt-2 text-2xl font-black text-slate-900">{{ editingId ? 'Update Voucher' : 'Add Voucher' }}</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <input v-model="form.name" type="text" required placeholder="Voucher name" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <div class="flex gap-2">
            <input v-model="form.code" type="text" placeholder="Generated code" class="min-w-0 flex-1 rounded-2xl border border-slate-200 px-4 py-3 text-sm uppercase">
            <button type="button" class="rounded-2xl border border-rose-200 px-4 py-3 text-sm font-bold text-rose-800 transition hover:bg-rose-50" @click="generateCode">
              Generate
            </button>
          </div>
          <div class="rounded-2xl border border-slate-200 p-2">
            <div class="grid grid-cols-2 gap-2">
              <button
                type="button"
                class="rounded-xl px-4 py-2.5 text-sm font-bold transition"
                :class="form.type === 'percent' ? 'bg-rose-800 text-white' : 'bg-slate-50 text-slate-700'"
                @click="form.type = 'percent'"
              >
                Percentage %
              </button>
              <button
                type="button"
                class="rounded-xl px-4 py-2.5 text-sm font-bold transition"
                :class="form.type === 'fixed' ? 'bg-rose-800 text-white' : 'bg-slate-50 text-slate-700'"
                @click="form.type = 'fixed'"
              >
                BHD Amount
              </button>
            </div>
          </div>
          <input
            v-model="form.value"
            type="number"
            min="0.001"
            :max="form.type === 'percent' ? 100 : undefined"
            step="0.001"
            required
            :placeholder="form.type === 'percent' ? 'Discount percentage, e.g. 10' : 'Discount amount, e.g. 2.500'"
            class="rounded-2xl border border-slate-200 px-4 py-3 text-sm"
          >
          <input v-model="form.minimum_spend" type="number" min="0" step="0.001" placeholder="Minimum spend" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.maximum_discount" type="number" min="0" step="0.001" placeholder="Max discount (optional)" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.usage_limit" type="number" min="1" placeholder="Total usage limit (optional)" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.per_customer_limit" type="number" min="1" required placeholder="Per customer limit" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.starts_at" type="datetime-local" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.expires_at" type="datetime-local" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
        </div>

        <label class="flex items-center gap-3 rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">
          <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-rose-700">
          Active voucher
        </label>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="submit" :disabled="saving" class="rounded-2xl bg-slate-900 px-5 py-3 text-sm font-bold text-white disabled:opacity-50">
            {{ saving ? 'Saving...' : 'Save Voucher' }}
          </button>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>
