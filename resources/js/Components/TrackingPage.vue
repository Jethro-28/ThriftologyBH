<template>
  <div class="mx-auto max-w-6xl">
    <div v-if="successMessage" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900 shadow-sm">
      <p class="font-semibold">{{ successMessage }}</p>
    </div>

    <div v-if="errorMessage" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-rose-900 shadow-sm">
      <p class="font-semibold">{{ errorMessage }}</p>
    </div>

    <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Order Tracking</h1>
        <p class="mt-2 text-sm text-gray-600">
          Track pickup and delivery orders with the right status flow for each payment method.
        </p>
      </div>

      <div v-if="orders.length" class="flex flex-wrap gap-3">
        <button
          v-for="filter in filterOptions"
          :key="filter.value"
          type="button"
          class="rounded-full border px-4 py-2.5 text-sm font-semibold transition"
          :class="activeFilter === filter.value
            ? 'border-rose-800 bg-gradient-to-r from-rose-900 to-amber-600 text-white shadow-lg shadow-rose-200'
            : 'border-rose-100 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-800'"
          @click="activeFilter = filter.value"
        >
          {{ filter.label }}
          <span class="ml-2 rounded-full px-2 py-0.5 text-xs" :class="activeFilter === filter.value ? 'bg-white/20 text-white' : 'bg-rose-50 text-rose-700'">
            {{ filterCount(filter.value) }}
          </span>
        </button>
      </div>
    </div>

    <div v-if="orders.length" class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
      <div
        v-for="group in visibleGroups"
        :key="group.key"
        class="rounded-3xl border p-5 shadow-sm"
        :class="group.cardClass"
      >
        <p class="text-xs font-semibold uppercase tracking-[0.2em]" :class="group.labelClass">{{ group.label }}</p>
        <p class="mt-3 text-3xl font-black text-slate-900">{{ groupedOrders[group.key].length }}</p>
        <p class="mt-2 text-sm text-slate-600">{{ group.description }}</p>
      </div>
    </div>

    <div v-if="orders.length === 0" class="py-12 text-center">
      <p class="text-xl text-gray-600">No orders yet</p>
    </div>

    <div v-else-if="filteredGroupKeys.length === 0" class="rounded-3xl border border-dashed border-rose-200 bg-white px-6 py-14 text-center">
      <p class="text-sm font-semibold uppercase tracking-[0.24em] text-rose-700">No matching orders</p>
      <h2 class="mt-3 text-2xl font-bold text-slate-900">There are no orders in this filter right now</h2>
      <p class="mt-3 text-sm leading-7 text-slate-600">Try another status filter to review the rest of your orders.</p>
    </div>

    <div v-else class="space-y-8">
      <section
        v-for="groupKey in filteredGroupKeys"
        :key="groupKey"
        class="rounded-[2rem] border border-rose-100 bg-white/80 p-6 shadow-sm"
      >
        <div class="mb-6 flex flex-col gap-3 border-b border-rose-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em]" :class="groupMeta[groupKey].labelClass">
              {{ groupMeta[groupKey].label }}
            </p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">{{ groupMeta[groupKey].heading }}</h2>
            <p class="mt-2 text-sm text-slate-600">{{ groupMeta[groupKey].description }}</p>
          </div>
          <div class="rounded-2xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
            {{ groupedOrders[groupKey].length }} order<span v-if="groupedOrders[groupKey].length !== 1">s</span>
          </div>
        </div>

        <div class="space-y-6">
          <div
            v-for="order in groupedOrders[groupKey]"
            :key="order.id"
            class="overflow-hidden rounded-[2rem] border border-slate-100 bg-white shadow-[0_24px_60px_-40px_rgba(15,23,42,0.35)]"
          >
            <div class="bg-gradient-to-r from-slate-950 via-rose-950 to-amber-700 px-6 py-5 text-white">
              <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <p class="text-xs font-semibold uppercase tracking-[0.24em] text-white/70">Order Reference</p>
                  <h3 class="mt-2 text-2xl font-black">Order #{{ order.id }}</h3>
                  <p class="mt-2 text-sm text-white/75">{{ formatDate(order.created_at) }}</p>
                  <p class="mt-2 text-xs font-semibold uppercase tracking-[0.18em] text-white/70">
                    Invoice: {{ order.invoice_number || 'Pending' }}
                  </p>
                  <p class="mt-1 text-xs font-semibold uppercase tracking-[0.18em] text-white/70">
                    Receipt: {{ order.receipt_number || 'Pending' }}
                  </p>
                </div>
                <div class="sm:text-right">
                  <p class="text-3xl font-black">BHD {{ parseFloat(order.total_amount).toFixed(3) }}</p>
                  <p class="mt-2 text-sm text-white/75">{{ formatPayment(order) }}</p>
                  <span class="mt-3 inline-flex rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-white">
                    {{ formatStatusLabel(order.status) }}
                  </span>
                </div>
              </div>
            </div>

            <div class="p-6">
              <div class="rounded-[1.75rem] border border-rose-100 bg-gradient-to-br from-white via-rose-50/50 to-amber-50/60 p-5">
                <div class="mb-5 flex items-center justify-between">
                  <div>
                    <h4 class="text-lg font-bold text-slate-900">Order Progress</h4>
                    <p class="text-sm text-slate-500">
                      {{ order.delivery_type === 'pickup' ? 'Pickup flow' : 'Delivery flow' }} matched to your payment method.
                    </p>
                  </div>
                  <div class="hidden rounded-2xl bg-white/80 px-3 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-slate-500 sm:block">
                    Step {{ currentStep(order) }} of {{ getTimelineStatuses(order).length }}
                  </div>
                </div>

                <div class="relative">
                  <div class="absolute left-[1.6rem] right-[1.6rem] top-7 hidden h-1 rounded-full bg-slate-200 sm:block"></div>
                  <div
                    class="absolute left-[1.6rem] top-7 hidden h-1 rounded-full bg-gradient-to-r from-rose-700 via-rose-600 to-amber-500 sm:block"
                    :style="{ width: progressWidth(order) }"
                  ></div>

                  <div class="grid gap-4" :class="timelineGridClass(order)">
                    <div
                      v-for="(status, index) in getTimelineStatuses(order)"
                      :key="status"
                      class="relative flex flex-col items-center text-center"
                    >
                      <div
                        class="relative z-10 flex h-14 w-14 items-center justify-center rounded-2xl border-2 bg-white shadow-sm transition"
                        :class="stepStateClass(order, index)"
                      >
                        <component :is="getStatusIcon(status)" class="h-6 w-6" />
                      </div>

                      <div class="mt-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em]" :class="stepLabelClass(order, index)">
                          {{ formatStatusLabel(status) }}
                        </p>
                        <p class="mt-1 text-[11px] leading-5 text-slate-500">
                          {{ getTimelineDescription(order, status) }}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-6 grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                <div class="rounded-[1.5rem] border border-slate-100 bg-slate-50/80 p-5">
                  <h4 class="mb-4 text-lg font-bold text-gray-900">Items</h4>
                  <div class="space-y-3">
                    <div v-for="item in order.items" :key="item.id" class="flex gap-4 rounded-2xl bg-white p-4 shadow-sm">
                      <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                        <img
                          :src="item.product.image ? `/storage/${item.product.image}` : fallbackImage"
                          :alt="item.product.name"
                          class="block h-full w-full object-cover"
                        >
                      </div>
                      <div class="flex-1">
                        <p class="font-semibold text-gray-900">{{ item.product.name }}</p>
                        <p class="mt-1 text-sm text-gray-600">Quantity: {{ item.quantity }}</p>
                        <p class="mt-1 font-semibold text-rose-800">BHD {{ parseFloat(item.price).toFixed(3) }} each</p>
                      </div>
                      <p class="text-right font-semibold text-gray-900">
                        BHD {{ (item.price * item.quantity).toFixed(3) }}
                      </p>
                    </div>
                  </div>
                </div>

                <div class="space-y-4">
                  <div class="rounded-[1.5rem] border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5">
                    <h4 class="text-lg font-bold text-slate-900">Order Details</h4>
                    <div class="mt-4 space-y-3 text-sm text-slate-700">
                      <p>
                        <span class="font-semibold">Invoice:</span>
                        {{ order.invoice_number || 'Pending' }}
                      </p>
                      <p>
                        <span class="font-semibold">Receipt:</span>
                        {{ order.receipt_number || 'Pending' }}
                      </p>
                      <p>
                        <span class="font-semibold">Delivery:</span>
                        {{ formatDelivery(order.delivery_type) }}
                      </p>
                      <p>
                        <span class="font-semibold">Payment:</span>
                        {{ formatPayment(order) }}
                      </p>
                      <p v-if="order.delivery_type === 'delivery' && order.assigned_to && order.status === 'out_for_delivery'">
                        <span class="font-semibold">Rider:</span>
                        {{ order.assigned_to }}
                      </p>
                      <p v-else-if="order.delivery_type === 'delivery' && order.assigned_to">
                        <span class="font-semibold">Assigned Rider:</span>
                        {{ order.assigned_to }}
                      </p>
                      <p v-if="order.delivery_address">
                        <span class="font-semibold">Address:</span>
                        {{ order.delivery_address }}
                      </p>
                    </div>
                  </div>

                  <div class="rounded-[1.5rem] border border-slate-100 bg-white p-5">
                    <h4 class="text-lg font-bold text-slate-900">Current Stage</h4>
                    <p class="mt-3 text-sm leading-6 text-slate-600">
                      {{ currentStageMessage(order) }}
                    </p>
                    <div v-if="canConfirmReceipt(order)" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                      <p class="text-sm font-semibold text-emerald-900">
                        {{ order.delivery_type === 'pickup' ? 'Already picked up your order?' : 'Already received your delivery?' }}
                      </p>
                      <p class="mt-2 text-sm leading-6 text-emerald-800">
                        Confirm receipt to finish this order. A review and feedback are required before it moves to completed.
                      </p>
                      <button
                        type="button"
                        class="mt-4 inline-flex rounded-2xl bg-gradient-to-r from-emerald-700 to-emerald-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-200 transition hover:from-emerald-800 hover:to-emerald-600"
                        @click="openReceiptModal(order)"
                      >
                        Item Received
                      </button>
                    </div>
                    <div v-else-if="order.status === 'completed' && order.customer_rating" class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                      <p class="text-sm font-semibold text-slate-900">
                        Your review: {{ '★'.repeat(order.customer_rating) }}<span class="text-slate-300">{{ '★'.repeat(5 - order.customer_rating) }}</span>
                      </p>
                      <p v-if="order.customer_feedback" class="mt-2 text-sm leading-6 text-slate-600">
                        "{{ order.customer_feedback }}"
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <Modal :show="showReceiptModal" max-width="lg" @close="closeReceiptModal">
      <div class="p-6 sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Confirm Receipt</p>
        <h2 class="mt-2 text-2xl font-black text-slate-900">
          Complete Order #{{ selectedOrder?.id }}
        </h2>
        <p class="mt-3 text-sm leading-6 text-slate-600">
          Before this order is marked as completed, add your rating and feedback.
        </p>

        <div class="mt-6">
          <p class="text-sm font-semibold text-slate-900">Rating</p>
          <div class="mt-3 flex flex-wrap gap-3">
            <button
              v-for="star in 5"
              :key="star"
              type="button"
              class="flex h-12 w-12 items-center justify-center rounded-2xl border text-lg font-black transition"
              :class="receiptForm.customer_rating >= star
                ? 'border-amber-300 bg-amber-100 text-amber-700'
                : 'border-slate-200 bg-white text-slate-400 hover:border-amber-200 hover:text-amber-600'"
              @click="receiptForm.customer_rating = star"
            >
              ★
            </button>
          </div>
          <p v-if="receiptErrors.customer_rating" class="mt-2 text-sm text-rose-600">{{ receiptErrors.customer_rating }}</p>
        </div>

        <div class="mt-6">
          <label for="receipt-feedback" class="text-sm font-semibold text-slate-900">Feedback / Review</label>
          <textarea
            id="receipt-feedback"
            v-model="receiptForm.customer_feedback"
            rows="5"
            class="mt-3 w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100"
            placeholder="Share your feedback about the order and delivery or pickup experience."
          ></textarea>
          <p v-if="receiptErrors.customer_feedback" class="mt-2 text-sm text-rose-600">{{ receiptErrors.customer_feedback }}</p>
        </div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
          <button
            type="button"
            class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700"
            :disabled="receiptSubmitting"
            @click="closeReceiptModal"
          >
            Cancel
          </button>
          <button
            type="button"
            class="rounded-2xl bg-gradient-to-r from-emerald-700 to-emerald-500 px-5 py-3 text-sm font-bold text-white"
            :disabled="receiptSubmitting"
            @click="submitReceiptConfirmation"
          >
            {{ receiptSubmitting ? 'Submitting...' : 'Submit and Complete' }}
          </button>
        </div>
      </div>
    </Modal>
  </div>
</template>

<script setup>
import { computed, h, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';

const page = usePage();
const isAuthenticated = !!page.props.auth?.user;
const orders = ref([]);
const successMessage = ref('');
const errorMessage = ref('');
const activeFilter = ref('all');
const showReceiptModal = ref(false);
const selectedOrder = ref(null);
const receiptSubmitting = ref(false);
const receiptForm = ref({
  customer_rating: 0,
  customer_feedback: '',
});
const receiptErrors = ref({});
const fallbackImage = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120"%3E%3Crect width="120" height="120" fill="%23f3f4f6"/%3E%3Cpath d="M32 78l18-24 14 18 10-14 14 20H32z" fill="%23cbd5e1"/%3E%3C/svg%3E';

const PendingIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'M12 6v6l4 2m5-2a9 9 0 11-18 0a9 9 0 0118 0Z' }),
    ]);
  },
};

const PaidIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'M3.75 6.75h16.5v10.5H3.75V6.75Zm0 3h16.5M7.5 14.25h2.25' }),
    ]);
  },
};

const PreparingIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'm3 7.5 9-4.5 9 4.5m-18 0 9 4.5m-9-4.5V16.5L12 21m9-13.5V16.5L12 21m0-9V21' }),
    ]);
  },
};

const PickupIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'M4.5 8.25h15m-13.5 0V6.75A2.25 2.25 0 018.25 4.5h7.5A2.25 2.25 0 0118 6.75v1.5m-13.5 0V18a1.5 1.5 0 001.5 1.5h12A1.5 1.5 0 0019.5 18V8.25M9.75 12h4.5' }),
    ]);
  },
};

const DeliveryIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'M3.75 6.75h11.5v7.5H3.75v-7.5Zm11.5 2.25h2.69a1.5 1.5 0 011.2.6l1.36 1.82v2.83h-5.25V9Zm-8.25 8.25a1.5 1.5 0 11-3 0a1.5 1.5 0 013 0Zm12 0a1.5 1.5 0 11-3 0a1.5 1.5 0 013 0Z' }),
    ]);
  },
};

const CompletedIcon = {
  render() {
    return h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' }, [
      h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '1.8', d: 'm5 13 4 4L19 7' }),
    ]);
  },
};

const statusIcons = {
  pending: PendingIcon,
  paid: PaidIcon,
  preparing: PreparingIcon,
  ready_to_pickup: PickupIcon,
  out_for_delivery: DeliveryIcon,
  completed: CompletedIcon,
};

const groupMeta = {
  pending: {
    key: 'pending',
    label: 'Pending',
    heading: 'Orders Waiting To Move',
    description: 'New orders waiting for payment confirmation or store action.',
    labelClass: 'text-amber-700',
    cardClass: 'border-amber-200 bg-amber-50/60',
  },
  preparing: {
    key: 'preparing',
    label: 'Preparing',
    heading: 'Orders Being Prepared',
    description: 'Orders that are already confirmed and currently being arranged.',
    labelClass: 'text-rose-700',
    cardClass: 'border-rose-200 bg-rose-50/60',
  },
  ready_to_pickup: {
    key: 'ready_to_pickup',
    label: 'Ready to Pickup',
    heading: 'Orders Ready For Collection',
    description: 'Pickup orders that are packed and waiting for customer collection.',
    labelClass: 'text-indigo-700',
    cardClass: 'border-indigo-200 bg-indigo-50/60',
  },
  out_for_delivery: {
    key: 'out_for_delivery',
    label: 'Out for Delivery',
    heading: 'Orders On The Way',
    description: 'Delivery orders already dispatched and assigned to a rider.',
    labelClass: 'text-sky-700',
    cardClass: 'border-sky-200 bg-sky-50/60',
  },
  completed: {
    key: 'completed',
    label: 'Completed',
    heading: 'Delivered And Finished',
    description: 'Orders that have already been fulfilled successfully.',
    labelClass: 'text-emerald-700',
    cardClass: 'border-emerald-200 bg-emerald-50/60',
  },
};

const filterOptions = [
  { value: 'all', label: 'All Orders' },
  { value: 'pending', label: 'Pending' },
  { value: 'preparing', label: 'Preparing' },
  { value: 'ready_to_pickup', label: 'Ready to Pickup' },
  { value: 'out_for_delivery', label: 'Out for Delivery' },
  { value: 'completed', label: 'Completed' },
];

const pickupCashTimeline = ['pending', 'preparing', 'ready_to_pickup', 'paid', 'completed'];
const pickupBenefitPayTimeline = ['pending', 'paid', 'preparing', 'ready_to_pickup', 'completed'];
const deliveryTimeline = ['pending', 'paid', 'preparing', 'out_for_delivery', 'completed'];

const getTimelineStatuses = (order) => {
  if (order.delivery_type === 'pickup' && order.payment_method === 'cash') {
    return pickupCashTimeline;
  }

  if (order.delivery_type === 'pickup') {
    return pickupBenefitPayTimeline;
  }

  return deliveryTimeline;
};

const getOrderGroup = (order) => {
  if (order.status === 'preparing') return 'preparing';
  if (order.status === 'ready_to_pickup') return 'ready_to_pickup';
  if (order.status === 'out_for_delivery') return 'out_for_delivery';
  if (order.status === 'completed') return 'completed';
  return 'pending';
};

const groupedOrders = computed(() => ({
  pending: orders.value.filter((order) => getOrderGroup(order) === 'pending'),
  preparing: orders.value.filter((order) => getOrderGroup(order) === 'preparing'),
  ready_to_pickup: orders.value.filter((order) => getOrderGroup(order) === 'ready_to_pickup'),
  out_for_delivery: orders.value.filter((order) => getOrderGroup(order) === 'out_for_delivery'),
  completed: orders.value.filter((order) => getOrderGroup(order) === 'completed'),
}));

const filteredGroupKeys = computed(() => {
  const allKeys = ['pending', 'preparing', 'ready_to_pickup', 'out_for_delivery', 'completed'];

  if (activeFilter.value === 'all') {
    return allKeys.filter((key) => groupedOrders.value[key].length > 0);
  }

  return groupedOrders.value[activeFilter.value]?.length ? [activeFilter.value] : [];
});

const visibleGroups = computed(() => {
  const keys = activeFilter.value === 'all'
    ? ['pending', 'preparing', 'ready_to_pickup', 'out_for_delivery', 'completed']
    : [activeFilter.value];

  return keys
    .filter((key) => key !== 'all')
    .map((key) => ({
      ...groupMeta[key],
      key,
    }));
});

const fetchOrders = async () => {
  if (!isAuthenticated) {
    orders.value = [];
    return;
  }

  try {
    const response = await fetch('/api/orders', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.status === 401) {
      orders.value = [];
      return;
    }

    if (response.ok) {
      const data = await response.json();
      orders.value = data.orders || [];
    }
  } catch (error) {
    console.error('Error fetching orders:', error);
  }
};

const filterCount = (filterValue) => {
  if (filterValue === 'all') {
    return orders.value.length;
  }

  return groupedOrders.value[filterValue]?.length || 0;
};

const canConfirmReceipt = (order) => {
  if (order.status === 'completed') {
    return false;
  }

  if (order.delivery_type === 'pickup') {
    return order.status === 'ready_to_pickup';
  }

  return order.status === 'out_for_delivery' && order.delivery_status === 'delivered';
};

const formatStatusLabel = (status) => ({
  pending: 'Pending',
  paid: 'Paid',
  preparing: 'Preparing',
  ready_to_pickup: 'Ready to Pickup',
  out_for_delivery: 'Out for Delivery',
  completed: 'Completed',
}[status] || status);

const formatPayment = (order) => {
  if (order.payment_method === 'cash' && order.delivery_type === 'pickup') {
    return 'Cash upon Pickup';
  }

  return 'BenefitPay';
};

const formatDelivery = (type) => (type === 'pickup' ? 'Pickup' : 'Home Delivery');

const formatDate = (dateString) => {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
};

const getStatusIcon = (status) => statusIcons[status] || PendingIcon;

const getTimelineIndex = (order) => getTimelineStatuses(order).indexOf(order.status);

const currentStep = (order) => Math.max(1, getTimelineIndex(order) + 1);

const stepStateClass = (order, index) => {
  const currentIndex = getTimelineIndex(order);

  if (currentIndex > index) {
    return 'border-rose-200 bg-gradient-to-br from-rose-700 to-rose-500 text-white shadow-[0_16px_35px_-18px_rgba(159,18,57,0.75)]';
  }

  if (currentIndex === index) {
    return 'border-amber-300 bg-gradient-to-br from-amber-400 to-orange-400 text-white shadow-[0_18px_38px_-20px_rgba(251,146,60,0.8)]';
  }

  return 'border-slate-200 bg-white text-slate-300';
};

const stepLabelClass = (order, index) => (
  getTimelineIndex(order) >= index ? 'text-slate-900' : 'text-slate-400'
);

const progressWidth = (order) => {
  const timeline = getTimelineStatuses(order);
  const currentIndex = Math.max(0, getTimelineIndex(order));
  const percentage = (currentIndex / Math.max(1, timeline.length - 1)) * 100;
  if (percentage <= 0) {
    return '0%';
  }

  return `calc(${percentage}% - 3.2rem)`;
};

const timelineGridClass = (order) => {
  const timeline = getTimelineStatuses(order);

  if (timeline.length === 5) {
    return 'sm:grid-cols-5';
  }

  if (timeline.length === 4) {
    return 'sm:grid-cols-4';
  }

  return 'sm:grid-cols-3';
};

const getTimelineDescription = (order, status) => {
  const pickupCashDescriptions = {
    pending: 'Order placed',
    preparing: 'Store is preparing',
    ready_to_pickup: 'Ready at the shop',
    paid: 'Paid during pickup',
    completed: 'Pickup finished',
  };

  const pickupBenefitPayDescriptions = {
    pending: 'Order placed',
    paid: 'BenefitPay approved',
    preparing: 'Store is preparing',
    ready_to_pickup: 'Ready at the shop',
    completed: 'Pickup finished',
  };

  const deliveryDescriptions = {
    pending: 'Order placed',
    paid: 'BenefitPay approved',
    preparing: 'Packing items',
    out_for_delivery: order.delivery_status === 'delivered'
      ? 'Delivered, waiting for your confirmation'
      : order.assigned_to ? `Rider: ${order.assigned_to}` : 'Rider is on the way',
    completed: 'Delivered successfully',
  };

  if (order.delivery_type === 'pickup' && order.payment_method === 'cash') {
    return pickupCashDescriptions[status];
  }

  if (order.delivery_type === 'pickup') {
    return pickupBenefitPayDescriptions[status];
  }

  return deliveryDescriptions[status];
};

const currentStageMessage = (order) => {
  if (order.delivery_type === 'pickup' && order.payment_method === 'cash') {
    return ({
      pending: 'Your pickup order is waiting for the store to begin processing.',
      preparing: 'The store is currently preparing your pickup order.',
      ready_to_pickup: 'Your order is ready to collect at the shop. Payment will be made during pickup.',
      paid: 'Your pickup payment has been received successfully.',
      completed: 'Your pickup order has been completed successfully.',
    }[order.status] || 'Your pickup order is being updated.');
  }

  if (order.delivery_type === 'pickup') {
    return ({
      pending: 'Your pickup order is waiting for payment confirmation.',
      paid: 'Your BenefitPay payment has been confirmed and preparation can continue.',
      preparing: 'The store is preparing your pickup order.',
      ready_to_pickup: 'Your order is packed and ready for collection.',
      completed: 'Your pickup order has been completed successfully.',
    }[order.status] || 'Your pickup order is being updated.');
  }

  return ({
    pending: 'Your home delivery order is waiting for payment confirmation.',
    paid: 'Your BenefitPay payment has been confirmed and packing can continue.',
    preparing: 'Your items are being prepared for dispatch.',
    out_for_delivery: order.delivery_status === 'delivered'
      ? 'Your order has been marked as delivered. Please confirm receipt and submit your review to complete it.'
      : order.assigned_to
        ? `Your order is out for delivery with rider ${order.assigned_to}.`
        : 'Your order is already out for delivery.',
    completed: 'Your delivery order has been completed successfully.',
  }[order.status] || 'Your delivery order is being updated.');
};

const openReceiptModal = (order) => {
  selectedOrder.value = order;
  receiptForm.value = {
    customer_rating: 0,
    customer_feedback: '',
  };
  receiptErrors.value = {};
  errorMessage.value = '';
  showReceiptModal.value = true;
};

const closeReceiptModal = (force = false) => {
  if (receiptSubmitting.value && !force) {
    return;
  }

  showReceiptModal.value = false;
  selectedOrder.value = null;
  receiptErrors.value = {};
};

const submitReceiptConfirmation = async () => {
  if (!selectedOrder.value) {
    return;
  }

  receiptErrors.value = {};
  errorMessage.value = '';

  if (!receiptForm.value.customer_rating) {
    receiptErrors.value.customer_rating = 'Please select a rating.';
  }

  if (!receiptForm.value.customer_feedback.trim()) {
    receiptErrors.value.customer_feedback = 'Please enter your feedback.';
  }

  if (Object.keys(receiptErrors.value).length > 0) {
    return;
  }

  receiptSubmitting.value = true;

  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const response = await fetch(`/api/orders/${selectedOrder.value.id}/confirm-receipt`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
      },
      credentials: 'same-origin',
      body: JSON.stringify(receiptForm.value),
    });

    const contentType = response.headers.get('content-type') || '';
    const payload = contentType.includes('application/json')
      ? await response.json()
      : { message: 'Unable to confirm receipt right now.' };

    if (!response.ok) {
      if (response.status === 422 && payload.errors) {
        receiptErrors.value = {
          customer_rating: payload.errors.customer_rating?.[0],
          customer_feedback: payload.errors.customer_feedback?.[0],
        };
      } else {
        errorMessage.value = payload.message || 'Unable to confirm receipt right now.';
      }

      return;
    }

    orders.value = orders.value.map((order) => (
      order.id === payload.order.id ? payload.order : order
    ));

    successMessage.value = payload.message || 'Order received successfully.';
    closeReceiptModal(true);
  } catch (error) {
    console.error('Error confirming receipt:', error);
    errorMessage.value = 'Unable to confirm receipt right now.';
  } finally {
    receiptSubmitting.value = false;
  }
};

onMounted(() => {
  const flash = window.sessionStorage.getItem('order-success-message');
  if (flash) {
    successMessage.value = flash;
    window.sessionStorage.removeItem('order-success-message');
  }

  fetchOrders();
});
</script>
