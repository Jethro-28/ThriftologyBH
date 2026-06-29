<template>
  <article
    class="group flex h-full cursor-pointer flex-col overflow-hidden rounded-[1.5rem] border border-rose-200 bg-white shadow-[0_18px_48px_-34px_rgba(15,23,42,0.4)] transition duration-300 hover:-translate-y-1 hover:border-rose-300 focus:outline-none focus:ring-4 focus:ring-rose-200"
    role="button"
    tabindex="0"
    @click="emit('view-details', product)"
    @keydown.enter.prevent="emit('view-details', product)"
    @keydown.space.prevent="emit('view-details', product)"
  >
    <div class="relative overflow-hidden bg-slate-950">
      <div class="absolute left-3 top-3 z-10 rounded-full bg-gradient-to-r from-rose-900 to-amber-500 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-white">
        Live auction
      </div>
      <div class="absolute right-3 top-3 z-10 rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-amber-100 backdrop-blur-sm">
        {{ auctionEnded ? 'Closed' : 'Open' }}
      </div>
      <div class="flex h-44 items-center justify-center overflow-hidden bg-white p-3 sm:h-48">
        <img
          v-if="product.image"
          :src="`/storage/${product.image}`"
          :alt="product.name"
          class="block max-h-full max-w-full object-contain opacity-95 transition duration-500 group-hover:scale-105"
        >
        <div v-else class="flex h-full w-full items-center justify-center text-white/40">
          <svg class="h-16 w-16" fill="currentColor" viewBox="0 0 20 20">
            <path d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" />
          </svg>
        </div>
      </div>
    </div>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h3 class="text-base font-black tracking-tight text-slate-900">{{ product.name }}</h3>
          <p class="mt-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Exclusive bidding lane</p>
        </div>
      </div>

      <div class="mt-4 grid grid-cols-2 gap-3">
        <div class="rounded-xl bg-rose-50 p-3">
          <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Starting bid</p>
          <p class="mt-2 text-lg font-black text-slate-900">BHD {{ startingPrice }}</p>
        </div>
        <div class="rounded-xl bg-slate-950 p-3 text-white">
          <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-white/50">Current bid</p>
          <p class="mt-2 text-lg font-black text-amber-300">BHD {{ currentPrice }}</p>
        </div>
      </div>

      <div class="mt-4 rounded-xl border border-amber-100 bg-gradient-to-r from-rose-50 to-amber-50 p-3">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Time left</p>
            <p class="mt-2 text-2xl font-black tracking-tight text-rose-800">{{ countdown }}</p>
            <p class="mt-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">
              Ends {{ formattedEndTime }} Bahrain time
            </p>
          </div>
          <div class="rounded-xl bg-white px-3 py-2 text-[10px] font-bold uppercase tracking-[0.16em] text-amber-700">
            Bid fast
          </div>
        </div>
      </div>

      <div v-if="!auctionEnded" class="mt-4">
        <label class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">
          Your bid amount
        </label>
        <input
          v-model.number="bidAmount"
          type="number"
          :min="minimumBid"
          step="0.001"
          placeholder="Enter a higher bid"
          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-rose-300 focus:outline-none focus:ring-0"
          @click.stop
          @keydown.stop
        >
        <p class="mt-2 text-xs text-slate-500">Minimum bid: BHD {{ minimumBid }}</p>
      </div>

      <button
        v-if="!auctionEnded"
        type="button"
        @click.stop="placeBid"
        @keydown.stop
        :disabled="isLoading || !isAuthenticated || invalidBid"
        class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-gradient-to-r from-rose-950 via-rose-800 to-amber-500 px-4 py-2.5 text-sm font-bold text-white transition hover:from-rose-900 hover:to-amber-400 disabled:cursor-not-allowed disabled:bg-slate-300"
      >
        {{ isLoading ? 'Placing Bid...' : isAuthenticated ? 'Place Bid Now' : 'Login to Bid' }}
      </button>
      <button
        v-else
        type="button"
        disabled
        @keydown.stop
        class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-slate-300 px-4 py-2.5 text-sm font-bold text-white"
      >
        Auction Ended
      </button>
    </div>
  </article>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['bid-placed', 'view-details']);

const page = usePage();
const isLoading = ref(false);
const isAuthenticated = computed(() => !!page.props.auth?.user);
const bidAmount = ref(null);
const countdown = ref('00:00:00');
const auctionEnded = ref(false);
let countdownInterval = null;
const BAHRAIN_TIMEZONE = 'Asia/Bahrain';

const startingPrice = computed(() => Number.parseFloat(props.product.starting_price || 0).toFixed(3));
const currentPrice = computed(() => Number.parseFloat(props.product.current_bid || props.product.starting_price || 0).toFixed(3));
const minimumBid = computed(() => (Number.parseFloat(props.product.current_bid || props.product.starting_price || 0) + 0.001).toFixed(3));
const invalidBid = computed(() => Number(bidAmount.value) <= Number(props.product.current_bid || props.product.starting_price || 0));
const formattedEndTime = computed(() => {
  if (!props.product.auction_end_time) {
    return 'soon';
  }

  return new Date(props.product.auction_end_time).toLocaleString('en-US', {
    timeZone: BAHRAIN_TIMEZONE,
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
});

const calculateCountdown = () => {
  if (!props.product.auction_end_time) {
    countdown.value = 'No timer';
    return;
  }

  const endTime = new Date(props.product.auction_end_time).getTime();
  const now = Date.now();
  const difference = endTime - now;

  if (difference <= 0) {
    auctionEnded.value = true;
    countdown.value = '00:00:00';
    clearInterval(countdownInterval);
    return;
  }

  const hours = Math.floor((difference / (1000 * 60 * 60)) % 24);
  const minutes = Math.floor((difference / (1000 * 60)) % 60);
  const seconds = Math.floor((difference / 1000) % 60);

  countdown.value = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
};

const placeBid = async () => {
  if (!isAuthenticated.value) {
    window.location.href = '/login';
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
      const data = await response.json().catch(() => ({}));
      alert(data.error || 'Failed to place bid');
    }
  } catch (error) {
    console.error('Error:', error);
    alert('Error placing bid');
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  calculateCountdown();
  countdownInterval = setInterval(calculateCountdown, 1000);
});

onUnmounted(() => {
  if (countdownInterval) {
    clearInterval(countdownInterval);
  }
});
</script>
