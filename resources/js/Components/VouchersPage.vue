<template>
  <div class="mx-auto max-w-6xl">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <span class="market-pill">My account</span>
        <h1 class="mt-4 text-3xl font-black text-slate-900">Vouchers</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Collect available vouchers and keep unused offers ready for checkout.</p>
      </div>
      <button type="button" class="market-action-secondary w-fit" @click="loadVouchers">Refresh</button>
    </div>

    <div v-if="message" class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">{{ message }}</div>
    <div v-if="error" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-800">{{ error }}</div>

    <section class="mb-10">
      <div class="mb-4 flex items-center justify-between">
        <h2 class="text-xl font-black text-slate-900">Available to collect</h2>
        <p class="text-sm text-slate-500">{{ available.length }} voucher<span v-if="available.length !== 1">s</span></p>
      </div>

      <div v-if="available.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article v-for="voucher in available" :key="voucher.id" class="rounded-[1.5rem] border border-rose-100 bg-white p-5 shadow-sm">
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="text-xs font-black uppercase tracking-[0.22em] text-rose-700">{{ voucher.code }}</p>
              <h3 class="mt-2 text-lg font-black text-slate-900">{{ voucher.name }}</h3>
            </div>
            <span class="rounded-2xl bg-amber-50 px-3 py-2 text-sm font-black text-amber-700">{{ voucherLabel(voucher) }}</span>
          </div>
          <p class="mt-4 text-sm text-slate-600">Minimum spend {{ currency(voucher.minimum_spend) }}</p>
          <p class="mt-1 text-xs text-slate-500">Expires {{ formatDate(voucher.expires_at) }}</p>
          <button
            type="button"
            class="mt-5 w-full rounded-2xl px-4 py-3 text-sm font-bold transition disabled:cursor-not-allowed"
            :class="voucher.is_collected ? 'bg-slate-100 text-slate-500' : 'bg-gradient-to-r from-rose-900 to-amber-500 text-white'"
            :disabled="voucher.is_collected || collectingId === voucher.id"
            @click="collectVoucher(voucher)"
          >
            {{ voucher.is_collected ? 'Collected' : collectingId === voucher.id ? 'Collecting...' : 'Collect Voucher' }}
          </button>
        </article>
      </div>

      <div v-else class="rounded-[1.5rem] border border-dashed border-rose-200 bg-white px-6 py-12 text-center">
        <p class="text-sm font-semibold text-slate-600">No vouchers are available right now.</p>
      </div>
    </section>

    <section>
      <div class="mb-4 flex items-center justify-between">
        <h2 class="text-xl font-black text-slate-900">Collected vouchers</h2>
        <p class="text-sm text-slate-500">{{ mine.length }} total</p>
      </div>

      <div v-if="mine.length" class="grid gap-4 md:grid-cols-2">
        <article v-for="item in mine" :key="item.id" class="rounded-[1.5rem] border border-slate-100 bg-white p-5 shadow-sm">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="text-xs font-black uppercase tracking-[0.22em] text-rose-700">{{ item.voucher?.code }}</p>
              <h3 class="mt-2 text-lg font-black text-slate-900">{{ item.voucher?.name }}</h3>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-[0.18em]" :class="item.used_at ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-700'">
              {{ item.used_at ? 'Used' : 'Ready' }}
            </span>
          </div>
          <div class="mt-4 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
            <p>Value: <strong class="text-slate-900">{{ voucherLabel(item.voucher) }}</strong></p>
            <p>Minimum: <strong class="text-slate-900">{{ currency(item.voucher?.minimum_spend) }}</strong></p>
            <p>Collected: <strong class="text-slate-900">{{ formatDate(item.collected_at) }}</strong></p>
            <p>Expires: <strong class="text-slate-900">{{ formatDate(item.voucher?.expires_at) }}</strong></p>
          </div>
        </article>
      </div>

      <div v-else class="rounded-[1.5rem] border border-dashed border-slate-200 bg-white px-6 py-12 text-center">
        <p class="text-sm font-semibold text-slate-600">You have not collected any vouchers yet.</p>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';

const available = ref([]);
const mine = ref([]);
const message = ref('');
const error = ref('');
const collectingId = ref(null);

const currency = (value) => `BHD ${Number(value || 0).toFixed(3)}`;
const voucherLabel = (voucher) => {
  if (!voucher) return 'Voucher';
  return voucher.type === 'percent'
    ? `${Number(voucher.value || 0).toFixed(0)}% off`
    : `${currency(voucher.value)} off`;
};
const formatDate = (value) => (value ? new Intl.DateTimeFormat('en-BH', { dateStyle: 'medium' }).format(new Date(value)) : 'No expiry');

const loadVouchers = async () => {
  error.value = '';
  try {
    const response = await fetch('/api/vouchers', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.ok) {
      const data = await response.json();
      available.value = data.available || [];
      mine.value = data.mine || [];
    }
  } catch (err) {
    error.value = 'Unable to load vouchers.';
  }
};

const collectVoucher = async (voucher) => {
  collectingId.value = voucher.id;
  message.value = '';
  error.value = '';

  try {
    const response = await fetch(`/api/vouchers/${voucher.id}/collect`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    });

    if (response.ok) {
      message.value = 'Voucher collected successfully.';
      await loadVouchers();
    } else {
      const payload = await response.json().catch(() => ({}));
      error.value = payload.message || 'Unable to collect voucher.';
    }
  } catch (err) {
    error.value = 'Unable to collect voucher.';
  } finally {
    collectingId.value = null;
  }
};

onMounted(loadVouchers);
</script>
