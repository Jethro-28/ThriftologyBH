<template>
  <article
    class="group flex h-full cursor-pointer flex-col overflow-hidden rounded-[1.5rem] border border-rose-100 bg-white shadow-[0_18px_45px_-32px_rgba(15,23,42,0.32)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_24px_56px_-34px_rgba(127,29,29,0.32)] focus:outline-none focus:ring-4 focus:ring-rose-200"
    role="button"
    tabindex="0"
    @click="emit('view-details', product)"
    @keydown.enter.prevent="emit('view-details', product)"
    @keydown.space.prevent="emit('view-details', product)"
  >
    <div class="relative overflow-hidden bg-gradient-to-br from-rose-50 via-amber-50 to-white">
      <div class="absolute left-3 top-3 z-10 rounded-full bg-white/90 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-rose-800 shadow-sm">
        Ready to ship
      </div>
      <div class="flex h-44 items-center justify-center overflow-hidden bg-white p-3 sm:h-48">
        <img
          v-if="product.image"
          :src="`/storage/${product.image}`"
          :alt="product.name"
          class="block max-h-full max-w-full object-contain transition duration-500 group-hover:scale-105"
        >
        <div v-else class="flex h-full w-full items-center justify-center text-slate-300">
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
        </div>
      </div>

      <p class="mt-3 min-h-[3rem] text-xs leading-5 text-slate-600">
        {{ shortDescription }}
      </p>

      <!-- <div class="mt-5 grid grid-cols-3 gap-2 rounded-2xl bg-slate-50 p-3 text-center">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Type</p>
          <p class="mt-1 text-sm font-bold text-slate-700">Dress</p>
        </div>
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Style</p>
          <p class="mt-1 text-sm font-bold text-slate-700">Curated</p>
        </div>
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Stock</p>
          <p class="mt-1 text-sm font-bold text-amber-700">Available</p>
        </div>
      </div> -->

      <div class="mt-5 flex items-end justify-between gap-4">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Price</p>
          <p class="mt-1 text-2xl font-black tracking-tight text-slate-900">BHD {{ formattedPrice }}</p>
        </div>
      </div>

      <button
        type="button"
        @click.stop="addToCart"
        @keydown.stop
        :disabled="isLoading || !isAuthenticated"
        class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-gradient-to-r from-rose-950 via-rose-800 to-amber-500 px-4 py-2.5 text-sm font-bold text-white transition hover:from-rose-900 hover:to-amber-400 disabled:cursor-not-allowed disabled:bg-slate-300"
      >
        {{ isLoading ? 'Adding...' : isAuthenticated ? 'Add to Cart' : 'Login to Order' }}
      </button>
    </div>
  </article>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['added', 'view-details']);

const page = usePage();
const isLoading = ref(false);
const isAuthenticated = computed(() => !!page.props.auth?.user);

const formattedPrice = computed(() => Number.parseFloat(props.product.price || 0).toFixed(3));
const shortDescription = computed(() => {
  const value = props.product.description || 'Well-kept Bahraini fashion piece prepared for a smooth marketplace checkout.';
  return value.length > 92 ? `${value.slice(0, 89)}...` : value;
});

const addToCart = async () => {
  if (!isAuthenticated.value) {
    window.location.href = '/login';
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
</script>
