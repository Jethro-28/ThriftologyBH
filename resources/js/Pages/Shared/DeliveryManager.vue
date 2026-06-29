<script setup>
import { onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import OrderDocumentViewer from '@/Components/OrderDocumentViewer.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, request } from '@/lib/backoffice';

const props = defineProps({
  title: {
    type: String,
    default: 'Delivery',
  },
});

const search = ref('');
const statusFilter = ref('');
const rows = ref([]);
const showModal = ref(false);
const showDocumentModal = ref(false);
const saving = ref(false);
const selected = ref(null);
const documentType = ref('invoice');
const form = ref({
  assigned_to: '',
  delivery_status: 'pending',
});

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'invoice_number', label: 'Invoice' },
  { key: 'receipt_number', label: 'Receipt' },
  { key: 'name', label: 'Name' },
  { key: 'status', label: 'Status' },
];

const loadRows = async () => {
  const data = await request(`/backoffice/delivery${buildQuery({ search: search.value, status: statusFilter.value })}`);
  rows.value = data.data;
};

const openEdit = (row) => {
  selected.value = row;
  form.value = {
    assigned_to: row.assigned_to || '',
    delivery_status: row.delivery_status || 'pending',
  };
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
    await request(`/backoffice/delivery/${selected.value.id}`, {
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
        <option value="">All Delivery Statuses</option>
        <option value="pending">Pending</option>
        <option value="assigned">Assigned</option>
        <option value="in_transit">In Transit</option>
        <option value="delivered">Delivered</option>
      </select>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No delivery records found.">
      <template #cell-invoice_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.invoice_number || 'Pending' }}</span>
      </template>
      <template #cell-receipt_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.receipt_number || 'Pending' }}</span>
      </template>
      <template #cell-name="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ row.user?.name }}</p>
          <p class="text-xs text-slate-500">{{ row.assigned_to || 'Not assigned yet' }}</p>
        </div>
      </template>
      <template #cell-status="{ row }">
        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.2em] text-amber-700">{{ row.delivery_status }}</span>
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

    <Modal :show="showModal" max-width="lg" @close="showModal = false">
      <div class="p-6">
        <h2 class="text-2xl font-black text-slate-900">Assign Delivery</h2>
        <div class="mt-6 grid gap-4">
          <input v-model="form.assigned_to" type="text" placeholder="Assigned rider / driver" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <select v-model="form.delivery_status" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
            <option value="pending">Pending</option>
            <option value="assigned">Assigned</option>
            <option value="in_transit">In Transit</option>
            <option value="delivered">Delivered</option>
          </select>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" :disabled="saving" @click="save">
            {{ saving ? 'Saving...' : 'Save Delivery' }}
          </button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
