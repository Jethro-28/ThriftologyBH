<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, currency, request } from '@/lib/backoffice';

const search = ref('');
const rows = ref([]);
const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const currentPage = ref(1);
const itemsPerPage = 6;
const sizeOptions = ['S', 'M', 'L', 'XL'];
const BAHRAIN_TIMEZONE = 'Asia/Bahrain';
const BAHRAIN_OFFSET = '+03:00';
const fallbackImage = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120"%3E%3Crect width="120" height="120" fill="%23f3f4f6"/%3E%3Cpath d="M32 78l18-24 14 18 10-14 14 20H32z" fill="%23cbd5e1"/%3E%3C/svg%3E';
const previewUrl = ref('');
const form = ref({
  name: '',
  description: '',
  starting_price: '',
  auction_end_time: '',
  sizes: [],
  image: null,
  existingImage: '',
});

const columns = [
  { key: 'id', label: 'Item Unique Number' },
  { key: 'image', label: 'Image' },
  { key: 'name', label: 'Name' },
  { key: 'sizes', label: 'Sizes' },
  { key: 'auction_end_time', label: 'Auction Time & Date' },
  { key: 'status', label: 'Status' },
];

const totalPages = computed(() => Math.max(1, Math.ceil(rows.value.length / itemsPerPage)));
const paginatedRows = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  return rows.value.slice(start, start + itemsPerPage);
});

const loadRows = async () => {
  const data = await request(`/backoffice/auctions${buildQuery({ search: search.value })}`);
  rows.value = data.data;
};

const resetForm = () => {
  form.value = {
    name: '',
    description: '',
    starting_price: '',
    auction_end_time: '',
    sizes: [],
    image: null,
    existingImage: '',
  };
  previewUrl.value = '';
};

const openCreate = () => {
  editingId.value = null;
  resetForm();
  showModal.value = true;
};

const openEdit = (row) => {
  editingId.value = row.id;
  form.value = {
    name: row.name || '',
    description: row.description || '',
    starting_price: row.starting_price || '',
    auction_end_time: toBahrainDateTimeInput(row.auction_end_time),
    sizes: Array.isArray(row.sizes) ? [...row.sizes] : [],
    image: null,
    existingImage: row.image ? `/storage/${row.image}` : '',
  };
  previewUrl.value = form.value.existingImage;
  showModal.value = true;
};

const handleImageChange = (event) => {
  const file = event.target.files?.[0] || null;
  form.value.image = file;
  previewUrl.value = file ? URL.createObjectURL(file) : form.value.existingImage;
};

const toggleSize = (size) => {
  if (form.value.sizes.includes(size)) {
    form.value.sizes = form.value.sizes.filter((item) => item !== size);
    return;
  }

  form.value.sizes = [...form.value.sizes, size];
};

const save = async () => {
  saving.value = true;
  try {
    const payload = new FormData();
    payload.append('name', form.value.name);
    payload.append('description', form.value.description || '');
    payload.append('starting_price', form.value.starting_price);
    payload.append('auction_end_time', bahrainInputToIsoString(form.value.auction_end_time));
    form.value.sizes.forEach((size) => payload.append('sizes[]', size));
    if (form.value.image) payload.append('image', form.value.image);

    await request(editingId.value ? `/backoffice/auctions/${editingId.value}` : '/backoffice/auctions', {
      method: 'POST',
      body: payload,
    });

    showModal.value = false;
    resetForm();
    await loadRows();
  } finally {
    saving.value = false;
  }
};

const destroyRow = async (row) => {
  if (!window.confirm(`Delete auction ${row.name}?`)) return;
  await request(`/backoffice/auctions/${row.id}`, { method: 'DELETE' });
  await loadRows();
};

const isAuctionEnded = (row) => !!row.auction_end_time && new Date(row.auction_end_time) <= new Date();

const toBahrainDateTimeInput = (value) => {
  if (!value) return '';

  const date = new Date(value);
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: BAHRAIN_TIMEZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  }).formatToParts(date);

  const lookup = Object.fromEntries(parts.map((part) => [part.type, part.value]));
  return `${lookup.year}-${lookup.month}-${lookup.day}T${lookup.hour}:${lookup.minute}`;
};

const bahrainInputToIsoString = (value) => {
  if (!value) return '';

  return new Date(`${value}:00${BAHRAIN_OFFSET}`).toISOString();
};

const formatDateTime = (value) => {
  if (!value) return 'Not scheduled';

  return new Date(value).toLocaleString('en-US', {
    timeZone: BAHRAIN_TIMEZONE,
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};

const winningPrice = (row) => row.current_bid || row.starting_price || 0;

watch(search, async () => {
  currentPage.value = 1;
  await loadRows();
});

watch(rows, () => {
  if (currentPage.value > totalPages.value) {
    currentPage.value = totalPages.value;
  }
});

watch(showModal, (isOpen) => {
  if (!isOpen) {
    resetForm();
  }
});

onMounted(loadRows);
</script>

<template>
  <AppLayout title="Auctions" v-model:search="search">
    <div class="mb-6 flex justify-end">
      <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" @click="openCreate">Add Auction</button>
    </div>

    <Table :columns="columns" :rows="paginatedRows" empty-text="No auctions found.">
      <template #cell-id="{ row }">
        <span class="font-semibold text-slate-900">#{{ row.id }}</span>
      </template>
      <template #cell-image="{ row }">
        <img
          :src="row.image ? `/storage/${row.image}` : fallbackImage"
          :alt="row.name"
          class="h-16 w-16 rounded-2xl object-cover shadow-sm"
        >
      </template>
      <template #cell-name="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ row.name }}</p>
          <p class="text-xs text-slate-500">Starting {{ currency(row.starting_price) }}</p>
        </div>
      </template>
      <template #cell-sizes="{ row }">
        <div class="flex flex-wrap gap-2">
          <span
            v-for="size in row.sizes || []"
            :key="`${row.id}-${size}`"
            class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold uppercase tracking-[0.16em] text-rose-700"
          >
            {{ size }}
          </span>
          <span v-if="!(row.sizes || []).length" class="text-xs text-slate-400">No sizes</span>
        </div>
      </template>
      <template #cell-auction_end_time="{ row }">
        <div>
          <p class="font-semibold text-slate-900">{{ formatDateTime(row.auction_end_time) }}</p>
          <p class="text-xs text-slate-500">{{ isAuctionEnded(row) ? 'Auction time finished' : 'Scheduled auction' }}</p>
        </div>
      </template>
      <template #cell-status="{ row }">
        <div class="space-y-2">
          <span
            class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.2em]"
            :class="isAuctionEnded(row) ? 'bg-rose-100 text-rose-700' : 'bg-amber-50 text-amber-700'"
          >
            {{ isAuctionEnded(row) ? 'Auction Ended' : 'Live / Scheduled' }}
          </span>
          <div v-if="isAuctionEnded(row)" class="text-xs text-slate-600">
            <p>Winner: <span class="font-semibold text-slate-900">{{ row.auction_winner?.name || 'No winner yet' }}</span></p>
            <p>Winning price: <span class="font-semibold text-slate-900">{{ currency(winningPrice(row)) }}</span></p>
          </div>
        </div>
      </template>
      <template #actions="{ row }">
        <div class="flex gap-2">
          <button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white" @click="openEdit(row)">Edit</button>
          <button type="button" class="rounded-xl bg-rose-500 px-3 py-2 text-xs font-bold text-white" @click="destroyRow(row)">Delete</button>
        </div>
      </template>
    </Table>

    <div v-if="rows.length" class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-rose-100 bg-white px-5 py-4 shadow-sm">
      <p class="text-sm text-slate-600">
        Showing
        <span class="font-bold text-slate-900">{{ ((currentPage - 1) * itemsPerPage) + 1 }}</span>
        to
        <span class="font-bold text-slate-900">{{ Math.min(currentPage * itemsPerPage, rows.length) }}</span>
        of
        <span class="font-bold text-slate-900">{{ rows.length }}</span>
        auctions
      </p>

      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-2xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-rose-300 hover:text-rose-800 disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="currentPage === 1"
          @click="currentPage--"
        >
          Previous
        </button>

        <button
          v-for="page in totalPages"
          :key="`auctions-page-${page}`"
          type="button"
          class="inline-flex h-10 min-w-10 items-center justify-center rounded-2xl border px-3 text-sm font-bold transition"
          :class="currentPage === page ? 'border-rose-500 bg-rose-800 text-white' : 'border-rose-100 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-800'"
          @click="currentPage = page"
        >
          {{ page }}
        </button>

        <button
          type="button"
          class="rounded-2xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-rose-300 hover:text-rose-800 disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="currentPage === totalPages"
          @click="currentPage++"
        >
          Next
        </button>
      </div>
    </div>

    <Modal :show="showModal" max-width="2xl" @close="showModal = false">
      <div class="p-6">
        <h2 class="text-2xl font-black text-slate-900">{{ editingId ? 'Edit Auction' : 'Add Auction' }}</h2>
        <div class="mt-6 grid gap-4">
          <input v-model="form.name" type="text" placeholder="Auction name" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          <textarea v-model="form.description" rows="4" placeholder="Description" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm"></textarea>
          <div class="grid gap-4 md:grid-cols-2">
            <input v-model="form.starting_price" type="number" step="0.001" placeholder="Starting price" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
            <input v-model="form.auction_end_time" type="datetime-local" class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
          </div>
          <p class="text-xs text-slate-500">Auction end time is saved and shown in Bahrain time (UTC+3).</p>

          <div class="rounded-3xl border border-slate-200 p-4">
            <p class="text-sm font-bold text-slate-900">Dress Sizes</p>
            <p class="mt-1 text-xs text-slate-500">Choose one or more sizes for this auction dress.</p>
            <div class="mt-4 flex flex-wrap gap-3">
              <button
                v-for="size in sizeOptions"
                :key="size"
                type="button"
                class="rounded-2xl border px-4 py-2 text-sm font-bold transition"
                :class="form.sizes.includes(size)
                  ? 'border-rose-500 bg-rose-800 text-white'
                  : 'border-slate-200 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-800'"
                @click="toggleSize(size)"
              >
                {{ size }}
              </button>
            </div>
          </div>

          <div class="grid gap-4 md:grid-cols-[1fr_220px]">
            <label class="flex min-h-[13rem] cursor-pointer flex-col items-center justify-center rounded-3xl border-2 border-dashed border-slate-200 px-4 py-6 text-center transition hover:border-rose-300 hover:bg-rose-50/40">
              <input type="file" accept="image/*" class="hidden" @change="handleImageChange">
              <p class="text-sm font-bold text-slate-900">Choose Auction Image</p>
              <p class="mt-2 text-xs text-slate-500">After selecting an image, it will appear in the preview panel.</p>
            </label>

            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
              <p class="text-sm font-bold text-slate-900">Image Preview</p>
              <div class="mt-4 flex h-44 items-center justify-center overflow-hidden rounded-2xl bg-white">
                <img
                  v-if="previewUrl"
                  :src="previewUrl"
                  alt="Auction preview"
                  class="h-full w-full object-cover"
                >
                <div v-else class="px-4 text-center text-xs text-slate-400">
                  No image selected yet
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showModal = false">Cancel</button>
          <button type="button" class="rounded-2xl bg-gradient-to-r from-rose-900 to-amber-500 px-5 py-3 text-sm font-bold text-white" :disabled="saving" @click="save">
            {{ saving ? 'Saving...' : 'Save Auction' }}
          </button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
