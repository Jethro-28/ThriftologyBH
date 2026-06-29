<template>
  <div
    v-if="product"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 px-4 py-6 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    @click.self="emit('close')"
  >
    <div class="max-h-[90vh] w-full max-w-5xl overflow-y-auto rounded-[2rem] bg-white shadow-2xl">
      <div class="grid gap-0 md:grid-cols-[1.05fr_0.95fr]">
        <div class="relative flex max-h-[28rem] min-h-[18rem] items-center justify-center overflow-hidden bg-white p-5 md:min-h-[22rem]">
          <img
            v-if="product.image"
            :src="`/storage/${product.image}`"
            :alt="product.name"
            class="block max-h-full max-w-full object-contain"
          >
          <div v-else class="flex h-full items-center justify-center text-white/40">
            <svg class="h-20 w-20" fill="currentColor" viewBox="0 0 20 20">
              <path d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" />
            </svg>
          </div>
          <div class="absolute left-5 top-5 rounded-full bg-white/95 px-4 py-2 text-xs font-black uppercase tracking-[0.2em] text-rose-800">
            {{ isAuction ? 'Live auction' : 'Ready to ship' }}
          </div>
        </div>

        <div class="flex flex-col p-6 sm:p-8">
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="text-xs font-bold uppercase tracking-[0.24em] text-rose-700">
                Product details
              </p>
              <h2 class="mt-3 text-3xl font-black tracking-tight text-slate-950">
                {{ product.name }}
              </h2>
            </div>
            <button
              type="button"
              class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-2xl leading-none text-slate-600 transition hover:bg-rose-100 hover:text-rose-800"
              aria-label="Close product details"
              @click="emit('close')"
            >
              &times;
            </button>
          </div>

          <p class="mt-5 text-sm leading-7 text-slate-600">
            {{ product.description || 'No description has been added for this product yet.' }}
          </p>

          <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-rose-50 p-4">
              <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">
                {{ isAuction ? 'Starting bid' : 'Price' }}
              </p>
              <p class="mt-2 text-2xl font-black text-slate-950">
                BHD {{ primaryAmount }}
              </p>
            </div>
            <div class="rounded-2xl bg-slate-950 p-4 text-white">
              <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-white/50">
                {{ isAuction ? 'Current bid' : 'Stock' }}
              </p>
              <p class="mt-2 text-2xl font-black text-amber-300">
                {{ isAuction ? `BHD ${currentBid}` : stockLabel }}
              </p>
            </div>
          </div>

          <div class="mt-6">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Available sizes</p>
            <div v-if="sizes.length" class="mt-3 flex flex-wrap gap-2">
              <span
                v-for="size in sizes"
                :key="size"
                class="inline-flex h-10 min-w-10 items-center justify-center rounded-full border border-rose-100 bg-white px-3 text-sm font-black text-slate-800"
              >
                {{ size }}
              </span>
            </div>
            <p v-else class="mt-3 text-sm text-slate-500">No sizes listed.</p>
          </div>

          <div v-if="isAuction" class="mt-6 rounded-[1.5rem] border border-amber-100 bg-amber-50 p-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Auction ends</p>
            <p class="mt-2 text-lg font-black text-rose-800">{{ auctionEndLabel }}</p>
            <p class="mt-1 text-sm text-slate-600">Minimum bid: BHD {{ minimumBid }}</p>
          </div>

          <div class="mt-8">
            <button
              v-if="!isAuction"
              type="button"
              :disabled="isLoading || !isAuthenticated"
              class="inline-flex w-full items-center justify-center rounded-2xl bg-gradient-to-r from-rose-950 via-rose-800 to-amber-500 px-5 py-3 text-sm font-bold text-white transition hover:from-rose-900 hover:to-amber-400 disabled:cursor-not-allowed disabled:bg-slate-300"
              @click="addToCart"
            >
              {{ isLoading ? 'Adding...' : isAuthenticated ? 'Add to Cart' : 'Login to Order' }}
            </button>

            <form v-else class="space-y-3" @submit.prevent="placeBid">
              <input
                v-model.number="bidAmount"
                type="number"
                :min="minimumBid"
                step="0.001"
                placeholder="Enter a higher bid"
                class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-rose-300 focus:outline-none focus:ring-0"
              >
              <button
                type="submit"
                :disabled="isLoading || !isAuthenticated || invalidBid"
                class="inline-flex w-full items-center justify-center rounded-2xl bg-gradient-to-r from-rose-950 via-rose-800 to-amber-500 px-5 py-3 text-sm font-bold text-white transition hover:from-rose-900 hover:to-amber-400 disabled:cursor-not-allowed disabled:bg-slate-300"
              >
                {{ isLoading ? 'Placing Bid...' : isAuthenticated ? 'Place Bid Now' : 'Login to Bid' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
  product: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['added', 'bid-placed', 'close']);

const page = usePage();
const isLoading = ref(false);
const bidAmount = ref(null);
const isAuthenticated = computed(() => !!page.props.auth?.user);
const isAuction = computed(() => props.product?.category === 'bid');
const sizes = computed(() => (Array.isArray(props.product?.sizes) ? props.product.sizes : []));
const primaryAmount = computed(() => formatAmount(isAuction.value ? props.product?.starting_price : props.product?.price));
const currentBid = computed(() => formatAmount(props.product?.current_bid || props.product?.starting_price));
const minimumBid = computed(() => (Number(props.product?.current_bid || props.product?.starting_price || 0) + 0.001).toFixed(3));
const invalidBid = computed(() => Number(bidAmount.value) <= Number(props.product?.current_bid || props.product?.starting_price || 0));
const stockLabel = computed(() => {
  const quantity = Number(props.product?.quantity || 0);
  return quantity > 0 ? `${quantity} left` : 'Available';
});
const auctionEndLabel = computed(() => {
  if (!props.product?.auction_end_time) {
    return 'No end time listed';
  }

  return new Date(props.product.auction_end_time).toLocaleString('en-US', {
    timeZone: 'Asia/Bahrain',
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
});

const formatAmount = (value) => Number.parseFloat(value || 0).toFixed(3);

const addToCart = async () => {
  if (!isAuthenticated.value) {
    router.visit('/login');
    return;
  }

  isLoading.value = true;
  try {
    const response = await fetch('/api/cart/add', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: JSON.stringify({
        product_id: props.product.id,
        quantity: 1,
      }),
    });

    if (response.ok) {
      emit('added');
      alert('Product added to cart!');
    } else if (response.status === 401) {
      router.visit('/login');
    } else {
      const payload = await response.json().catch(() => ({}));
      alert(payload.error || 'Failed to add to cart');
    }
  } catch (error) {
    console.error('Error:', error);
    alert('Error adding to cart');
  } finally {
    isLoading.value = false;
  }
};

const placeBid = async () => {
  if (!isAuthenticated.value) {
    router.visit('/login');
    return;
  }

  if (invalidBid.value) {
    alert('Bid must be higher than current bid');
    return;
  }

  isLoading.value = true;
  try {
    const response = await fetch(`/api/bid/${props.product.id}`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: JSON.stringify({
        amount: bidAmount.value,
      }),
    });

    if (response.ok) {
      emit('bid-placed');
      bidAmount.value = null;
      alert('Bid placed successfully!');
    } else if (response.status === 401) {
      router.visit('/login');
    } else {
      const payload = await response.json().catch(() => ({}));
      alert(payload.error || 'Failed to place bid');
    }
  } catch (error) {
    console.error('Error:', error);
    alert('Error placing bid');
  } finally {
    isLoading.value = false;
  }
};

watch(() => props.product?.id, () => {
  bidAmount.value = null;
});
</script>
