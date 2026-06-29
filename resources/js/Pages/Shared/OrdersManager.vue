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
    default: 'Orders',
  },
});

const search = ref('');
const statusFilter = ref('');
const deliveryTypeFilter = ref('');
const rows = ref([]);
const showModal = ref(false);
const showDocumentModal = ref(false);
const saving = ref(false);
const selected = ref(null);
const documentType = ref('invoice');
const form = ref({ status: 'pending' });

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'invoice_number', label: 'Invoice' },
  { key: 'receipt_number', label: 'Receipt' },
  { key: 'name', label: 'Name' },
  { key: 'delivery_type', label: 'Delivery Type' },
  { key: 'status', label: 'Status' },
];

const loadRows = async () => {
  const data = await request(`/backoffice/orders${buildQuery({
    search: search.value,
    status: statusFilter.value,
    delivery_type: deliveryTypeFilter.value,
  })}`);
  rows.value = data.data;
};

const openEdit = (row) => {
  selected.value = row;
  form.value = { status: row.status || 'pending' };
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
    await request(`/backoffice/orders/${selected.value.id}`, {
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

watch([search, statusFilter, deliveryTypeFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout :title="title" v-model:search="search">
    <div class="mb-6 flex flex-wrap gap-4">
      <select v-model="statusFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Statuses</option>
        <option value="pending">Pending</option>
        <option value="paid">Paid</option>
        <option value="preparing">Preparing</option>
        <option value="ready_to_pickup">Ready to Pickup</option>
        <option value="out_for_delivery">Out for Delivery</option>
        <option value="completed">Completed</option>
      </select>

      <select v-model="deliveryTypeFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Delivery Types</option>
        <option value="delivery">Home Delivery</option>
        <option value="pickup">Pickup</option>
      </select>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No orders found.">
      <template #cell-invoice_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.invoice_number || 'Pending' }}</span>
      </template>
      <template #cell-receipt_number="{ row }">
        <span class="font-semibold text-slate-900">{{ row.receipt_number || 'Pending' }}</span>
      </template>
      <template #cell-name="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ row.user?.name }}</p>
          <p class="text-xs text-slate-500">{{ currency(row.total_amount) }}</p>
        </div>
      </template>
      <template #cell-delivery_type="{ row }">
        <span
          class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.2em]"
          :class="row.delivery_type === 'delivery'
            ? 'bg-sky-50 text-sky-700'
            : 'bg-indigo-50 text-indigo-700'"
        >
          {{ row.delivery_type === 'delivery' ? 'Home Delivery' : 'Pickup' }}
        </span>
      </template>
      <template #cell-status="{ row }">
        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.2em] text-amber-700">{{ row.status }}</span>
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
        <h2 class="text-2xl font-black text-slate-900">Update Order Status</h2>
        <select v-model="form.status" class="mt-6 w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <option value="pending">Pending</option>
          <option value="paid">Paid</option>
          <option value="preparing">Preparing</option>
          <option value="ready_to_pickup">Ready to Pickup</option>
          <option value="out_for_delivery">Out for Delivery</option>
          <option value="completed">Completed</option>
        </select>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" :disabled="saving" @click="save">
            {{ saving ? 'Saving...' : 'Save Status' }}
          </button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
