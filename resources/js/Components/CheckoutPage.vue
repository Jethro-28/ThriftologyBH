<template>
  <div class="mx-auto max-w-5xl">
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Checkout</h1>
      <p class="mt-2 text-sm text-gray-600">
        Review your order, choose delivery, confirm payment, and place your order.
      </p>
    </div>

    <div v-if="items.length === 0" class="rounded-2xl bg-white p-8 text-center shadow-lg">
      <h2 class="text-2xl font-bold text-gray-900">Your cart is empty</h2>
      <p class="mt-3 text-gray-600">Add products to continue with checkout.</p>
      <button
        type="button"
        @click="$emit('navigate', '/cart')"
        class="mt-6 rounded-xl bg-gradient-to-r from-rose-900 to-amber-500 px-6 py-3 font-semibold text-white transition hover:from-rose-800 hover:to-amber-400"
      >
        Go to Cart
      </button>
    </div>

    <div v-else class="grid gap-8 lg:grid-cols-[1.1fr_0.9fr]">
      <form @submit.prevent="submitCheckout" class="rounded-2xl bg-white p-8 shadow-lg">
        <div class="mb-8">
          <h2 class="text-xl font-bold text-gray-900">Delivery Method</h2>
          <div class="mt-4 space-y-3">
            <label class="flex items-center justify-between rounded-xl border border-gray-200 p-4 transition hover:border-rose-300">
              <div class="flex items-center">
                <input
                  v-model="formData.delivery_type"
                  type="radio"
                  value="pickup"
                  class="h-4 w-4 text-rose-800"
                >
                <div class="ml-3">
                  <p class="font-semibold text-gray-900">Pickup</p>
                  <p class="text-sm text-gray-500">Collect your order for free</p>
                </div>
              </div>
              <span class="font-semibold text-gray-900">BHD 0.000</span>
            </label>

            <label class="flex items-center justify-between rounded-xl border border-gray-200 p-4 transition hover:border-rose-300">
              <div class="flex items-center">
                <input
                  v-model="formData.delivery_type"
                  type="radio"
                  value="delivery"
                  class="h-4 w-4 text-rose-800"
                >
                <div class="ml-3">
                  <p class="font-semibold text-gray-900">Home Delivery</p>
                  <p class="text-sm text-gray-500">Delivered anywhere in Bahrain</p>
                </div>
              </div>
              <span class="font-semibold text-gray-900">BHD 2.000</span>
            </label>
          </div>
        </div>

        <div v-if="formData.delivery_type === 'delivery'" class="mb-8 border-t pt-8">
          <h2 class="text-xl font-bold text-gray-900">Bahrain Delivery Address</h2>
          <p class="mt-2 text-sm text-gray-500">
            Include area, road, block, building, flat, and any delivery notes.
          </p>
          <textarea
            v-model.trim="formData.delivery_address"
            rows="5"
            placeholder="Example: Flat 12, Building 45, Road 1234, Block 701, Tubli, Bahrain"
            class="mt-4 w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 focus:border-rose-300 focus:outline-none focus:ring-0"
          ></textarea>
          <p v-if="showValidation && !formData.delivery_address.trim()" class="mt-2 text-sm text-rose-600">
            Delivery address in Bahrain is required for home delivery.
          </p>
        </div>

        <div class="mb-8 border-t pt-8">
          <h2 class="text-xl font-bold text-gray-900">Voucher</h2>
          <p class="mt-2 text-sm text-gray-500">
            Apply one collected voucher to this checkout.
          </p>
          <div class="mt-4">
            <select
              v-model="selectedUserVoucherId"
              class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 focus:border-rose-300 focus:outline-none focus:ring-0"
            >
              <option value="">No voucher</option>
              <option
                v-for="item in usableVouchers"
                :key="item.id"
                :value="String(item.id)"
              >
                {{ item.voucher.code }} - {{ voucherLabel(item.voucher) }}
              </option>
            </select>
            <p v-if="selectedVoucher" class="mt-2 text-sm text-emerald-700">
              Voucher applied: -BHD {{ discount.toFixed(3) }}
            </p>
            <p v-else-if="collectedVouchers.length && !usableVouchers.length" class="mt-2 text-sm text-slate-500">
              Your collected vouchers do not match this cart total.
            </p>
          </div>
        </div>

        <div class="mb-8 border-t pt-8">
          <h2 class="text-xl font-bold text-gray-900">Payment Method</h2>
          <p class="mt-2 text-sm text-gray-500">
            {{ paymentMethodHelpText }}
          </p>
          <div class="mt-4 space-y-3">
            <label
              class="flex items-center rounded-xl border border-gray-200 p-4 transition"
              :class="formData.delivery_type === 'delivery' ? 'cursor-not-allowed opacity-50' : 'hover:border-rose-300'"
            >
              <input
                v-model="formData.payment_method"
                type="radio"
                value="cash"
                class="h-4 w-4 text-rose-800"
                :disabled="formData.delivery_type === 'delivery'"
              >
              <div class="ml-3">
                <p class="font-semibold text-gray-900">Cash upon Pickup</p>
                <p class="text-sm text-gray-500">Pay when you collect the order from the shop</p>
              </div>
            </label>

            <label class="flex items-center rounded-xl border border-gray-200 p-4 transition hover:border-rose-300">
              <input
                v-model="formData.payment_method"
                type="radio"
                value="benefitpay"
                class="h-4 w-4 text-rose-800"
              >
              <div class="ml-3">
                <p class="font-semibold text-gray-900">BenefitPay</p>
                <p class="text-sm text-gray-500">Scan the QR code, pay, then upload your proof</p>
              </div>
            </label>
          </div>
        </div>

        <div v-if="formData.payment_method === 'benefitpay'" class="mb-8 border-t pt-8">
          <h2 class="text-xl font-bold text-gray-900">BenefitPay QR Code</h2>
          <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 p-6">
            <div class="flex flex-col items-center gap-4 text-center">
              <img :src="benefitPayQrUrl" alt="BenefitPay QR Code" class="h-56 w-56 rounded-2xl bg-white p-3 shadow-sm">
              <div>
                <p class="font-semibold text-gray-900">Scan to pay BHD {{ total.toFixed(3) }}</p>
                <p class="mt-1 text-sm text-gray-600">Account name: ThriftologyBH</p>
                <p class="text-sm text-gray-600">Reference: Order checkout payment</p>
              </div>
            </div>
          </div>

          <div class="mt-6 rounded-2xl border-2 border-dashed border-rose-200 p-6">
            <input
              ref="fileInput"
              type="file"
              accept="image/*"
              class="hidden"
              @change="handleFileChange"
            >
            <button
              type="button"
              class="w-full rounded-xl py-8 text-center transition hover:bg-rose-50"
              @click="fileInput?.click()"
            >
              <svg class="mx-auto mb-2 h-12 w-12 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
              </svg>
              <p class="font-medium text-gray-700">Upload BenefitPay proof</p>
              <p v-if="fileName" class="mt-2 text-sm text-rose-800">{{ fileName }}</p>
            </button>
            <p v-if="showValidation && !proofImage" class="mt-2 text-sm text-rose-600">
              Payment proof is required for BenefitPay orders.
            </p>
          </div>
        </div>

        <div class="flex gap-4 border-t pt-8">
          <button
            type="button"
            @click="$emit('navigate', '/cart')"
            class="flex-1 rounded-xl border border-gray-300 py-3 font-semibold text-gray-700 transition hover:bg-gray-50"
          >
            Back to Cart
          </button>
          <button
            type="submit"
            :disabled="isLoading"
            class="flex-1 rounded-xl bg-gradient-to-r from-rose-900 to-amber-500 py-3 font-semibold text-white transition hover:from-rose-800 hover:to-amber-400 disabled:cursor-not-allowed disabled:bg-gray-300"
          >
            {{ isLoading ? 'Processing...' : 'Place Order' }}
          </button>
        </div>
      </form>

      <aside class="h-fit rounded-2xl bg-white p-8 shadow-lg">
        <h2 class="text-xl font-bold text-gray-900">Order Summary</h2>
        <div class="mt-6 space-y-4">
          <div v-for="item in items" :key="item.id" class="flex items-start gap-4 rounded-xl bg-gray-50 p-4">
            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-gray-100">
              <img
                :src="item.product.image ? `/storage/${item.product.image}` : fallbackImage"
                :alt="item.product.name"
                class="block h-full w-full object-cover"
              >
            </div>
            <div class="flex-1">
              <p class="font-semibold text-gray-900">{{ item.product.name }}</p>
              <p class="mt-1 text-sm text-gray-500">Qty: {{ item.quantity }}</p>
            </div>
            <p class="font-semibold text-gray-900">BHD {{ lineTotal(item) }}</p>
          </div>
        </div>

        <div class="mt-6 space-y-3 border-t pt-6 text-sm text-gray-700">
          <div class="flex justify-between">
            <span>Subtotal</span>
            <span>BHD {{ subtotal.toFixed(3) }}</span>
          </div>
          <div class="flex justify-between">
            <span>Shipping</span>
            <span>BHD {{ shipping.toFixed(3) }}</span>
          </div>
          <div v-if="discount > 0" class="flex justify-between text-emerald-700">
            <span>Voucher <span v-if="selectedVoucher?.voucher?.code">({{ selectedVoucher.voucher.code }})</span></span>
            <span>-BHD {{ discount.toFixed(3) }}</span>
          </div>
          <div class="flex justify-between">
            <span>Tax (10%)</span>
            <span>BHD {{ tax.toFixed(3) }}</span>
          </div>
        </div>

        <div class="mt-4 flex justify-between border-t pt-4 text-lg font-bold text-gray-900">
          <span>Total</span>
          <span class="text-rose-800">BHD {{ total.toFixed(3) }}</span>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const emit = defineEmits(['navigate', 'order-placed']);

const page = usePage();
const isAuthenticated = computed(() => !!page.props.auth?.user);

const formData = ref({
  delivery_type: 'delivery',
  delivery_address: '',
  payment_method: 'benefitpay',
});

const items = ref([]);
const collectedVouchers = ref([]);
const selectedUserVoucherId = ref('');
const isLoading = ref(false);
const showValidation = ref(false);
const fileName = ref('');
const fileInput = ref(null);
const fallbackImage = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="120" height="120" viewBox="0 0 120 120"%3E%3Crect width="120" height="120" fill="%23f3f4f6"/%3E%3Cpath d="M32 78l18-24 14 18 10-14 14 20H32z" fill="%23cbd5e1"/%3E%3C/svg%3E';
let proofImage = null;

const subtotal = computed(() => items.value.reduce((sum, item) => sum + (Number(item.product.price) * Number(item.quantity)), 0));
const shipping = computed(() => (formData.value.delivery_type === 'delivery' ? 2 : 0));
const usableVouchers = computed(() => collectedVouchers.value.filter((item) => {
  const voucher = item.voucher;
  return !item.used_at && voucher && subtotal.value >= Number(voucher.minimum_spend || 0);
}));
const selectedVoucher = computed(() => usableVouchers.value.find((item) => String(item.id) === String(selectedUserVoucherId.value)) || null);
const discount = computed(() => {
  const voucher = selectedVoucher.value?.voucher;
  if (!voucher) return 0;

  const rawDiscount = voucher.type === 'percent'
    ? subtotal.value * (Number(voucher.value || 0) / 100)
    : Number(voucher.value || 0);
  const cappedDiscount = voucher.maximum_discount ? Math.min(rawDiscount, Number(voucher.maximum_discount)) : rawDiscount;

  return Math.min(subtotal.value, cappedDiscount);
});
const taxableAmount = computed(() => Math.max(0, subtotal.value - discount.value));
const tax = computed(() => taxableAmount.value * 0.10);
const total = computed(() => taxableAmount.value + shipping.value + tax.value);
const paymentMethodHelpText = computed(() => (
  formData.value.delivery_type === 'pickup'
    ? 'Pickup orders can be paid using Cash upon Pickup or BenefitPay.'
    : 'Home delivery orders require BenefitPay before dispatch.'
));
const benefitPayQrUrl = computed(() => {
  const payload = encodeURIComponent(`BenefitPay|ThriftologyBH|BHD ${total.value.toFixed(3)}|Order checkout payment`);
  return `https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=${payload}`;
});

const lineTotal = (item) => (Number(item.product.price) * Number(item.quantity)).toFixed(3);
const voucherLabel = (voucher) => (
  voucher.type === 'percent'
    ? `${Number(voucher.value || 0).toFixed(0)}% off`
    : `BHD ${Number(voucher.value || 0).toFixed(3)} off`
);

const fetchCart = async () => {
  if (!isAuthenticated.value) {
    items.value = [];
    return;
  }

  try {
    const response = await fetch('/api/cart', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.status === 401) {
      items.value = [];
      return;
    }

    if (response.ok) {
      const data = await response.json();
      items.value = data.items || [];
    }
  } catch (error) {
    console.error('Error fetching checkout cart:', error);
  }
};

const fetchVouchers = async () => {
  if (!isAuthenticated.value) {
    collectedVouchers.value = [];
    return;
  }

  try {
    const response = await fetch('/api/vouchers', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.ok) {
      const data = await response.json();
      collectedVouchers.value = data.mine || [];
    }
  } catch (error) {
    console.error('Error fetching vouchers:', error);
  }
};

const handleFileChange = (event) => {
  const file = event.target.files?.[0];
  if (file) {
    fileName.value = file.name;
    proofImage = file;
  }
};

const syncPaymentMethodToDelivery = () => {
  if (formData.value.delivery_type === 'delivery') {
    formData.value.payment_method = 'benefitpay';
    return;
  }

  if (!['cash', 'benefitpay'].includes(formData.value.payment_method)) {
    formData.value.payment_method = 'cash';
  }
};

const isFormValid = () => {
  const needsAddress = formData.value.delivery_type === 'delivery' && !formData.value.delivery_address.trim();
  const needsProof = formData.value.payment_method === 'benefitpay' && !proofImage;

  return !needsAddress && !needsProof;
};

const submitCheckout = async () => {
  showValidation.value = true;

  if (!items.value.length) {
    alert('Your cart is empty.');
    return;
  }

  if (!isFormValid()) {
    return;
  }

  isLoading.value = true;

  try {
    const form = new FormData();
    form.append('delivery_type', formData.value.delivery_type);
    form.append('delivery_address', formData.value.delivery_address);
    form.append('payment_method', formData.value.payment_method);
    if (selectedVoucher.value) {
      form.append('user_voucher_id', selectedVoucher.value.id);
    }

    if (proofImage) {
      form.append('proof_image', proofImage);
    }

    const response = await fetch('/api/checkout', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: form,
    });

    if (response.ok) {
      const data = await response.json();
      window.sessionStorage.setItem('order-success-message', 'Order placed successfully. You can now track it below.');
      emit('order-placed', data.order);
    } else if (response.status === 401) {
      alert('Please log in to continue checkout.');
      emit('navigate', '/login');
    } else {
      const error = await response.json().catch(() => ({}));
      alert(error.message || error.error || 'Failed to place order');
    }
  } catch (error) {
    console.error('Error placing order:', error);
    alert('Error placing order');
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  syncPaymentMethodToDelivery();
  fetchCart();
  fetchVouchers();
});

watch(() => formData.value.delivery_type, () => {
  syncPaymentMethodToDelivery();
});

watch(usableVouchers, () => {
  if (selectedUserVoucherId.value && !selectedVoucher.value) {
    selectedUserVoucherId.value = '';
  }
});
</script>
