<template>
  <div class="mx-auto max-w-4xl">
    <h1 class="mb-8 text-3xl font-bold text-gray-900">My Bids</h1>

    <div v-if="bids.length === 0" class="py-12 text-center">
      <p class="text-xl text-gray-600">No bids placed yet</p>
    </div>

    <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div v-for="bid in bids" :key="bid.id" class="overflow-hidden rounded-lg bg-white shadow-lg transition hover:shadow-2xl">
        <div class="relative flex h-36 items-center justify-center overflow-hidden bg-white p-3">
          <img
            v-if="bid.product.image"
            :src="`/storage/${bid.product.image}`"
            :alt="bid.product.name"
            class="block max-h-full max-w-full object-contain"
          />
        </div>

        <div class="p-6">
          <h3 class="mb-2 truncate font-bold text-gray-900">{{ bid.product.name }}</h3>

          <div class="mb-4 space-y-3 border-b pb-4">
            <div class="flex justify-between">
              <span class="text-gray-600">Your Bid:</span>
              <span class="font-bold text-rose-800">BHD {{ formatAmount(bid.amount) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600">Current Bid:</span>
              <span class="font-bold">BHD {{ formatAmount(bid.product.current_bid || bid.product.starting_price) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-600">Status:</span>
              <span :class="['font-bold', statusTone(bid)]">
                {{ statusLabel(bid) }}
              </span>
            </div>
          </div>

          <p class="text-xs text-gray-500">
            Bid placed: {{ formatDate(bid.created_at) }}
          </p>

          <div class="mt-4 rounded-lg p-3" :class="isAuctionEnded(bid.product) ? 'bg-gray-100' : 'bg-amber-50'">
            <p v-if="hasWonAuction(bid)" class="text-sm font-semibold text-emerald-700">
              Auction ended. You won and can proceed to checkout.
            </p>
            <p v-else-if="hasLostAuction(bid)" class="text-sm font-semibold text-rose-700">
              Auction ended. This item was won by another bidder.
            </p>
            <p v-else-if="isAuctionEnded(bid.product)" class="text-sm text-gray-600">
              Auction has ended
            </p>
            <p v-else class="text-sm text-amber-700">
              Time left: <span class="font-semibold">{{ getCountdown(bid.product) }}</span>
            </p>
          </div>

          <div v-if="hasWonAuction(bid)" class="mt-4">
            <button
              type="button"
              class="w-full rounded-lg bg-gradient-to-r from-emerald-600 to-teal-500 px-4 py-2 font-medium text-white transition hover:from-emerald-500 hover:to-teal-400"
              @click="openWinnerModal(bid)"
            >
              Proceed to Checkout
            </button>
          </div>

          <div v-else-if="!isAuctionEnded(bid.product)" class="mt-4 flex gap-2">
            <button
              type="button"
              class="flex-1 rounded-lg bg-gradient-to-r from-rose-900 to-amber-500 px-4 py-2 font-medium text-white transition hover:from-rose-800 hover:to-amber-400"
              @click="bidAgain(bid.product)"
            >
              Bid Again
            </button>
            <button
              type="button"
              class="flex-1 rounded-lg bg-gray-500 px-4 py-2 font-medium text-white transition hover:bg-gray-600"
              @click="dontBid(bid.product)"
            >
              Don't Bid
            </button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="showBidModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="mx-4 w-full max-w-md rounded-lg bg-white p-6">
        <h3 class="mb-4 text-lg font-bold">Place New Bid</h3>
        <p class="mb-4 text-gray-600">{{ selectedProduct?.name }}</p>

        <div class="mb-4">
          <label class="mb-2 block text-sm font-medium text-gray-700">Bid Amount (BHD)</label>
          <input
            v-model="newBidAmount"
            type="number"
            step="0.001"
            min="0"
            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-rose-500"
            placeholder="Enter bid amount"
          />
          <p class="mt-1 text-xs text-gray-500">
            Current bid: BHD {{ formatAmount(selectedProduct?.current_bid || selectedProduct?.starting_price || 0) }}
          </p>
        </div>

        <div class="flex gap-2">
          <button
            type="button"
            class="flex-1 rounded-lg bg-gradient-to-r from-rose-900 to-amber-500 px-4 py-2 font-medium text-white transition hover:from-rose-800 hover:to-amber-400 disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="!newBidAmount || parseFloat(newBidAmount) <= parseFloat(selectedProduct?.current_bid || selectedProduct?.starting_price)"
            @click="submitBid"
          >
            Place Bid
          </button>
          <button
            type="button"
            class="flex-1 rounded-lg bg-gray-500 px-4 py-2 font-medium text-white transition hover:bg-gray-600"
            @click="closeBidModal"
          >
            Cancel
          </button>
        </div>
      </div>
    </div>

    <div v-if="showWinnerModal && selectedWinningBid" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-600">Auction Won</p>
        <h3 class="mt-3 text-2xl font-bold text-gray-900">{{ selectedWinningBid.product.name }}</h3>
        <p class="mt-3 text-sm leading-6 text-gray-600">
          Your highest bid of <span class="font-semibold text-emerald-700">BHD {{ formatAmount(selectedWinningBid.amount) }}</span>
          won this auction. You can add the item to your cart and continue to checkout now.
        </p>

        <div class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
          Final price: BHD {{ formatAmount(selectedWinningBid.product.price || selectedWinningBid.amount) }}
        </div>

        <div class="mt-6 flex gap-3">
          <button
            type="button"
            class="flex-1 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 px-4 py-3 font-semibold text-white transition hover:from-emerald-500 hover:to-teal-400 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="isCheckoutLoading"
            @click="proceedToCheckout"
          >
            {{ isCheckoutLoading ? 'Preparing Checkout...' : 'Proceed to Checkout' }}
          </button>
          <button
            type="button"
            class="flex-1 rounded-xl border border-gray-300 px-4 py-3 font-semibold text-gray-700 transition hover:bg-gray-50"
            @click="closeWinnerModal"
          >
            Later
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const isAuthenticated = !!page.props.auth?.user;
const currentUserId = Number(page.props.auth?.user?.id || 0);

const bids = ref([]);
const showBidModal = ref(false);
const selectedProduct = ref(null);
const newBidAmount = ref('');
const showWinnerModal = ref(false);
const selectedWinningBid = ref(null);
const isCheckoutLoading = ref(false);
let updateInterval = null;

const formatAmount = (value) => Number.parseFloat(value || 0).toFixed(3);

const fetchBids = async () => {
  if (!isAuthenticated) {
    bids.value = [];
    return;
  }

  try {
    const response = await fetch('/api/my-bids', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.status === 401) {
      bids.value = [];
      return;
    }

    if (response.ok) {
      const data = await response.json();
      bids.value = data.bids || [];
      autoOpenWinnerModal();
    }
  } catch (error) {
    console.error('Error fetching bids:', error);
  }
};

const isHighestBid = (bid) => Number(bid.amount) === Number(bid.product.current_bid || bid.product.starting_price);

const isAuctionEnded = (product) => {
  if (!product.auction_end_time) return false;
  return new Date() > new Date(product.auction_end_time);
};

const hasWonAuction = (bid) => (
  isAuctionEnded(bid.product)
  && Number(bid.product.auction_winner_id) === currentUserId
);

const hasLostAuction = (bid) => (
  isAuctionEnded(bid.product)
  && !!bid.product.auction_winner_id
  && Number(bid.product.auction_winner_id) !== currentUserId
);

const statusLabel = (bid) => {
  if (hasWonAuction(bid)) return 'Won';
  if (hasLostAuction(bid)) return 'Lost';
  return isHighestBid(bid) ? 'Leading' : 'Outbid';
};

const statusTone = (bid) => {
  if (hasWonAuction(bid)) return 'text-emerald-700';
  if (hasLostAuction(bid)) return 'text-rose-700';
  return isHighestBid(bid) ? 'text-amber-700' : 'text-rose-700';
};

const getCountdown = (product) => {
  if (!product.auction_end_time) return 'N/A';

  const endTime = new Date(product.auction_end_time).getTime();
  const now = new Date().getTime();
  const difference = endTime - now;

  if (difference <= 0) return '00:00:00';

  const hours = Math.floor((difference / (1000 * 60 * 60)) % 24);
  const minutes = Math.floor((difference / 1000 / 60) % 60);
  const seconds = Math.floor((difference / 1000) % 60);

  return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
};

const formatDate = (dateString) => {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const bidAgain = (product) => {
  selectedProduct.value = product;
  newBidAmount.value = '';
  showBidModal.value = true;
};

const dontBid = (product) => {
  alert(`You have chosen not to bid further on ${product.name}`);
};

const closeBidModal = () => {
  showBidModal.value = false;
  selectedProduct.value = null;
  newBidAmount.value = '';
};

const openWinnerModal = (bid) => {
  selectedWinningBid.value = bid;
  showWinnerModal.value = true;
  window.sessionStorage.setItem(`auction-win-modal-seen-${bid.product.id}`, '1');
};

const closeWinnerModal = () => {
  showWinnerModal.value = false;
  selectedWinningBid.value = null;
};

const autoOpenWinnerModal = () => {
  const params = new URLSearchParams(window.location.search);
  const requestedAuctionId = Number(params.get('auction') || 0);
  const requestedAction = params.get('action');

  if (requestedAuctionId && requestedAction === 'checkout') {
    const requestedBid = bids.value.find((bid) => (
      Number(bid.product.id) === requestedAuctionId && hasWonAuction(bid)
    ));

    if (requestedBid) {
      openWinnerModal(requestedBid);
      return;
    }
  }

  const unseenWinningBid = bids.value.find((bid) => (
    hasWonAuction(bid)
    && !window.sessionStorage.getItem(`auction-win-modal-seen-${bid.product.id}`)
  ));

  if (unseenWinningBid) {
    openWinnerModal(unseenWinningBid);
  }
};

const submitBid = async () => {
  if (!selectedProduct.value || !newBidAmount.value) return;

  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const response = await fetch(`/api/bid/${selectedProduct.value.id}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        amount: parseFloat(newBidAmount.value),
      }),
    });

    const data = await response.json();

    if (response.ok) {
      alert('Bid placed successfully!');
      closeBidModal();
      fetchBids();
    } else {
      alert(data.error || 'Failed to place bid');
    }
  } catch (error) {
    console.error('Error placing bid:', error);
    alert('Failed to place bid');
  }
};

const proceedToCheckout = async () => {
  if (!selectedWinningBid.value) return;

  isCheckoutLoading.value = true;

  try {
    const response = await fetch('/api/cart/add', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: JSON.stringify({
        product_id: selectedWinningBid.value.product.id,
        quantity: 1,
      }),
    });

    const data = await response.json().catch(() => ({}));

    if (response.ok) {
      closeWinnerModal();
      router.visit('/checkout');
      return;
    }

    alert(data.error || 'Unable to prepare checkout for this auction item.');
  } catch (error) {
    console.error('Error preparing auction checkout:', error);
    alert('Unable to prepare checkout for this auction item.');
  } finally {
    isCheckoutLoading.value = false;
  }
};

onMounted(() => {
  fetchBids();
  updateInterval = setInterval(() => {
    bids.value = [...bids.value];
  }, 1000);
});

onUnmounted(() => {
  if (updateInterval) {
    clearInterval(updateInterval);
  }
});
</script>
