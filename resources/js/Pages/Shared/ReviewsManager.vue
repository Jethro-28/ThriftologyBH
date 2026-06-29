<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Table from '@/Components/Table.vue';
import { buildQuery, request } from '@/lib/backoffice';

const props = defineProps({
  title: {
    type: String,
    default: 'Customer Reviews',
  },
});

const search = ref('');
const ratingFilter = ref('');
const deliveryTypeFilter = ref('');
const rows = ref([]);
const showReviewModal = ref(false);
const selected = ref(null);

const columns = [
  { key: 'id', label: 'Order ID' },
  { key: 'customer', label: 'Customer' },
  { key: 'delivery_type', label: 'Delivery Type' },
  { key: 'rating', label: 'Rating' },
  { key: 'feedback', label: 'Feedback' },
  { key: 'received_at', label: 'Confirmed' },
];

const loadRows = async () => {
  const data = await request(`/backoffice/orders${buildQuery({
    search: search.value,
    status: 'completed',
    delivery_type: deliveryTypeFilter.value,
  })}`);

  const filtered = (data.data || []).filter((row) => row.customer_rating || row.customer_feedback);

  rows.value = ratingFilter.value
    ? filtered.filter((row) => String(row.customer_rating || '') === ratingFilter.value)
    : filtered;
};

const openReview = (row) => {
  selected.value = row;
  showReviewModal.value = true;
};

const formatDeliveryType = (type) => (type === 'delivery' ? 'Home Delivery' : 'Pickup');

const formatRating = (rating) => {
  if (!rating) {
    return 'No rating';
  }

  return `${rating}/5`;
};

const previewFeedback = (feedback) => {
  if (!feedback) {
    return 'No written feedback';
  }

  return feedback.length > 90 ? `${feedback.slice(0, 90)}...` : feedback;
};

const formatDate = (dateString) => {
  if (!dateString) {
    return 'Not available';
  }

  return new Date(dateString).toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
};

const averageRating = computed(() => {
  const rated = rows.value.filter((row) => row.customer_rating);

  if (!rated.length) {
    return '0.0';
  }

  const total = rated.reduce((sum, row) => sum + Number(row.customer_rating || 0), 0);
  return (total / rated.length).toFixed(1);
});

watch([search, ratingFilter, deliveryTypeFilter], loadRows);
onMounted(loadRows);
</script>

<template>
  <AppLayout :title="title" v-model:search="search">
    <div class="grid gap-4 md:grid-cols-3">
      <div class="rounded-[1.75rem] border border-amber-200 bg-amber-50/70 p-5">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-amber-700">Total Reviews</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ rows.length }}</p>
      </div>
      <div class="rounded-[1.75rem] border border-emerald-200 bg-emerald-50/70 p-5">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-emerald-700">Average Rating</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ averageRating }}</p>
      </div>
      <div class="rounded-[1.75rem] border border-sky-200 bg-sky-50/70 p-5">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-sky-700">With Feedback</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ rows.filter((row) => row.customer_feedback).length }}</p>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-4">
      <select v-model="ratingFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Ratings</option>
        <option value="5">5 Stars</option>
        <option value="4">4 Stars</option>
        <option value="3">3 Stars</option>
        <option value="2">2 Stars</option>
        <option value="1">1 Star</option>
      </select>

      <select v-model="deliveryTypeFilter" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        <option value="">All Delivery Types</option>
        <option value="delivery">Home Delivery</option>
        <option value="pickup">Pickup</option>
      </select>
    </div>

    <div class="mt-6">
      <Table :columns="columns" :rows="rows" empty-text="No customer reviews found.">
        <template #cell-customer="{ row }">
          <div>
            <p class="font-semibold text-slate-900">{{ row.user?.name }}</p>
            <p class="text-xs text-slate-500">{{ row.user?.email }}</p>
          </div>
        </template>
        <template #cell-delivery_type="{ row }">
          <span
            class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.2em]"
            :class="row.delivery_type === 'delivery' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700'"
          >
            {{ formatDeliveryType(row.delivery_type) }}
          </span>
        </template>
        <template #cell-rating="{ row }">
          <div>
            <p class="font-semibold text-slate-900">{{ formatRating(row.customer_rating) }}</p>
            <p v-if="row.customer_rating" class="text-amber-500">{{ '★'.repeat(row.customer_rating) }}<span class="text-slate-300">{{ '★'.repeat(5 - row.customer_rating) }}</span></p>
          </div>
        </template>
        <template #cell-feedback="{ row }">
          <p class="max-w-sm text-sm leading-6 text-slate-600">{{ previewFeedback(row.customer_feedback) }}</p>
        </template>
        <template #cell-received_at="{ row }">
          <span class="text-sm text-slate-600">{{ formatDate(row.customer_received_at) }}</span>
        </template>
        <template #actions="{ row }">
          <button
            type="button"
            class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white"
            @click="openReview(row)"
          >
            View Review
          </button>
        </template>
      </Table>
    </div>

    <Modal :show="showReviewModal" max-width="lg" @close="showReviewModal = false">
      <div class="p-6">
        <p class="text-xs font-black uppercase tracking-[0.22em] text-emerald-700">Customer Review</p>
        <h2 class="mt-2 text-2xl font-black text-slate-900">Order #{{ selected?.id }}</h2>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
          <div class="rounded-[1.5rem] border border-slate-100 bg-slate-50 p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Customer</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ selected?.user?.name || 'Unknown Customer' }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ selected?.user?.email }}</p>
          </div>
          <div class="rounded-[1.5rem] border border-slate-100 bg-slate-50 p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Order Context</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ formatDeliveryType(selected?.delivery_type) }}</p>
            <p class="mt-1 text-sm text-slate-600">Confirmed {{ formatDate(selected?.customer_received_at) }}</p>
          </div>
        </div>

        <div class="mt-4 rounded-[1.5rem] border border-amber-200 bg-amber-50 p-5">
          <p class="text-sm font-semibold text-slate-900">Rating</p>
          <p class="mt-2 text-2xl font-black text-amber-500">
            {{ selected?.customer_rating ? '★'.repeat(selected.customer_rating) : 'No rating yet' }}
            <span v-if="selected?.customer_rating" class="text-slate-300">{{ '★'.repeat(5 - selected.customer_rating) }}</span>
          </p>
        </div>

        <div class="mt-4 rounded-[1.5rem] border border-slate-100 bg-white p-5">
          <p class="text-sm font-semibold text-slate-900">Feedback</p>
          <p class="mt-3 text-sm leading-7 text-slate-600">
            {{ selected?.customer_feedback || 'No written feedback submitted.' }}
          </p>
        </div>

        <div class="mt-6 flex justify-end">
          <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="showReviewModal = false">Close</button>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
