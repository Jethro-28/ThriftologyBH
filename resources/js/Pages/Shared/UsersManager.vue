<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, request } from '@/lib/backoffice';

const search = ref('');
const roleFilter = ref('');
const rows = ref([]);
const showModal = ref(false);
const saving = ref(false);
const editingId = ref(null);
const form = ref({
  name: '',
  fullname: '',
  address: '',
  contact_no: '',
  email: '',
  role: 'customer',
  password: '',
});

const columns = [
  { key: 'id', label: 'ID' },
  { key: 'name', label: 'Name' },
  { key: 'status', label: 'Status' },
];

const modalTitle = computed(() => (editingId.value ? 'Edit User' : 'Add User'));

const resetForm = () => {
  editingId.value = null;
  form.value = {
    name: '',
    fullname: '',
    address: '',
    contact_no: '',
    email: '',
    role: 'customer',
    password: '',
  };
};

const loadRows = async () => {
  const data = await request(`/backoffice/users${buildQuery({ search: search.value, status: roleFilter.value })}`);
  rows.value = data.data;
};

const openCreate = () => {
  resetForm();
  showModal.value = true;
};

const openEdit = (row) => {
  editingId.value = row.id;
  form.value = {
    name: row.name || '',
    fullname: row.fullname || '',
    address: row.address || '',
    contact_no: row.contact_no || '',
    email: row.email || '',
    role: row.role || 'customer',
    password: '',
  };
  showModal.value = true;
};

const save = async () => {
  saving.value = true;
  try {
    if (editingId.value) {
      await request(`/backoffice/users/${editingId.value}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form.value),
      });
    } else {
      await request('/backoffice/users', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form.value),
      });
    }

    showModal.value = false;
    await loadRows();
  } finally {
    saving.value = false;
  }
};

const destroyRow = async (row) => {
  if (!window.confirm(`Delete ${row.name}?`)) return;
  await request(`/backoffice/users/${row.id}`, { method: 'DELETE' });
  await loadRows();
};

watch([search, roleFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout title="Users" v-model:search="search">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <select v-model="roleFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Roles</option>
        <option value="customer">Customer</option>
        <option value="admin">Admin</option>
        <option value="finance">Finance</option>
        <option value="logistics">Logistics</option>
      </select>
      <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" @click="openCreate">Add User</button>
    </div>

    <Table :columns="columns" :rows="rows" empty-text="No users found.">
      <template #cell-status="{ row }">
        <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.2em] text-rose-800">{{ row.role }}</span>
      </template>
      <template #actions="{ row }">
        <div class="flex gap-2">
          <button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white" @click="openEdit(row)">Edit</button>
          <button type="button" class="rounded-xl bg-rose-500 px-3 py-2 text-xs font-bold text-white" @click="destroyRow(row)">Delete</button>
        </div>
      </template>
    </Table>

    <Modal :show="showModal" max-width="2xl" @close="showModal = false">
      <div class="p-6">
        <h2 class="text-2xl font-black text-slate-900">{{ modalTitle }}</h2>
        <div class="mt-6 grid gap-4 md:grid-cols-2">
          <input v-model="form.name" type="text" placeholder="Short name" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.fullname" type="text" placeholder="Full name" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.email" type="email" placeholder="Email" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <input v-model="form.contact_no" type="text" placeholder="Contact number" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <select v-model="form.role" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
            <option value="admin">Admin</option>
            <option value="finance">Finance</option>
            <option value="logistics">Logistics</option>
          </select>
          <input v-model="form.password" type="password" :placeholder="editingId ? 'New password (optional)' : 'Password'" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <textarea v-model="form.address" rows="4" placeholder="Address" class="md:col-span-2 rounded-2xl border border-slate-200 px-4 py-3 text-sm"></textarea>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" :disabled="saving" @click="save">
            {{ saving ? 'Saving...' : 'Save User' }}
          </button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
