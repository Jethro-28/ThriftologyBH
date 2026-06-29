<script setup>
import { onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import OrderDocumentViewer from '@/Components/OrderDocumentViewer.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, currency, request } from '@/lib/backoffice';

const props = defineProps({
  title: {
    type: String,
    default: 'Payments',
  },
});

const search = ref('');
const statusFilter = ref('');
const rows = ref([]);
const showModal = ref(false);
const showDocumentModal = ref(false);
const selected = ref(null);
const saving = ref(false);
const documentType = ref('invoice');
const form = ref({ payment_status: 'pending' });

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'invoice_number', label: 'Invoice' },
  { key: 'receipt_number', label: 'Receipt' },
  { key: 'name', label: 'Name' },
  { key: 'status', label: 'Status' },
];

const loadRows = async () => {
  const data = await request(`/backoffice/payments${buildQuery({ search: search.value, status: statusFilter.value })}`);
  rows.value = data.data;
};

const openEdit = (row) => {
  selected.value = row;
  form.value = { payment_status: row.payment_status || 'pending' };
  showModal.value = true;
};

const openDocument = (row, type) => {
  selected.value = row;
  documentType.value = type;
  showDocumentModal.value = true;
};

const save = async () => {
  if (!selected.value) return;
  saving.value = true;
  try {
    await request(`/backoffice/payments/${selected.value.id}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(form.value),
    });
    showModal.value = false;
    await loadRows();
  } finally {
    saving.value = false;
  }
};

watch([search, statusFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout :title="title" v-model:search="search">
    <div class="mb-6">
      <select v-model="statusFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Payment Statuses</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No payments found.">
      <template #cell-invoice_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.invoice_number || 'Pending' }}</span>
      </template>
      <template #cell-receipt_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.receipt_number || 'Pending' }}</span>
      </template>
      <template #cell-name="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ row.user?.name }}</p>
          <p class="text-xs text-slate-500">{{ row.payment_method }} • {{ currency(row.total_amount) }}</p>
        </div>
      </template>
      <template #cell-status="{ row }">
        <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.2em] text-violet-600">{{ row.payment_status }}</span>
      </template>
      <template #actions="{ row }">
        <div class="flex flex-wrap gap-2">
          <button type="button" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700" @click="openDocument(row, 'invoice')">Invoice</button>
          <button type="button" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700" @click="openDocument(row, 'receipt')">Receipt</button>
          <button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white" @click="openEdit(row)">Edit</button>
        </div>
      </template>
    </Table>

    <OrderDocumentViewer
      :show="showDocumentModal"
      :order="selected"
      :document-type="documentType"
      @close="showDocumentModal = false"
    />

    <Modal :show="showModal" max-width="2xl" @close="showModal = false">
      <div class="p-6">
        <h2 class="text-2xl font-black text-slate-900">Verify Payment</h2>
        <div class="mt-6 rounded-2xl bg-slate-50 p-4">
          <p class="text-sm font-semibold text-slate-800">Proof Image</p>
          <img
            v-if="selected?.proof_image"
            :src="`/storage/${selected.proof_image}`"
            alt="Payment proof"
            class="mt-3 max-h-80 rounded-2xl object-contain"
          >
          <p v-else class="mt-3 text-sm text-slate-500">No uploaded proof for this payment.</p>
        </div>
        <select v-model="form.payment_status" class="mt-6 w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" :disabled="saving" @click="save">
            {{ saving ? 'Saving...' : 'Save Payment' }}
          </button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
