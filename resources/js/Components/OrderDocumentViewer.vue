<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import { currency } from '@/lib/backoffice';

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  order: {
    type: Object,
    default: null,
  },
  documentType: {
    type: String,
    default: 'invoice',
  },
});

const emit = defineEmits(['close']);

const shopDetails = {
  name: 'Thriftology Bahrain',
  location: 'Manama, Kingdom of Bahrain',
  contact: 'Backoffice Verification Copy',
};

const items = computed(() => props.order?.items ?? []);
const itemSubtotal = computed(() => items.value.reduce((sum, item) => sum + (Number(item.price || 0) * Number(item.quantity || 0)), 0));
const subtotal = computed(() => Number(props.order?.subtotal_amount ?? itemSubtotal.value));
const discountAmount = computed(() => Number(props.order?.discount_amount || 0));
const shippingAmount = computed(() => {
  if (!props.order) return 0;
  const storedShipping = Number(props.order.shipping_amount || 0);
  if (storedShipping > 0 || props.order.delivery_type !== 'delivery') return storedShipping;
  return 2;
});
const taxableAmount = computed(() => Math.max(0, subtotal.value - discountAmount.value));
const taxAmount = computed(() => {
  const storedTax = Number(props.order?.tax_amount || 0);
  return storedTax > 0 ? storedTax : taxableAmount.value * 0.10;
});
const documentLabel = computed(() => props.documentType === 'receipt' ? 'Receipt' : 'Invoice');
const documentNumber = computed(() => props.documentType === 'receipt'
  ? props.order?.receipt_number || 'Pending'
  : props.order?.invoice_number || 'Pending');

const formatTitle = (value) => {
  if (!value) return 'N/A';
  return String(value).replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
};

const formatDate = (value) => {
  if (!value) return 'N/A';
  return new Intl.DateTimeFormat('en-BH', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Bahrain',
  }).format(new Date(value));
};

const normalizeCountry = (value, fallback = 'Kingdom of Bahrain') => {
  const trimmed = String(value || '').trim();
  if (!trimmed) return fallback;
  if (/bahrain/i.test(trimmed)) return trimmed;
  return `${trimmed}, ${fallback}`;
};

const deliveryLabel = computed(() => props.order?.delivery_type === 'delivery' ? 'Home Delivery' : 'Pickup');
const paymentLabel = computed(() => props.order?.payment_method === 'benefitpay' ? 'BenefitPay' : 'Cash upon Pickup');
const customerAddress = computed(() => {
  if (!props.order) return 'Kingdom of Bahrain';
  if (props.order.delivery_type === 'delivery') {
    return normalizeCountry(props.order.delivery_address || props.order.user?.address);
  }
  return `Pickup at ${shopDetails.name}, ${shopDetails.location}`;
});
const receiptStatusLabel = computed(() => props.order?.payment_status === 'approved' ? 'Payment Received' : 'Awaiting Payment Verification');

const escapeHtml = (value) => String(value ?? '')
  .replace(/&/g, '&amp;')
  .replace(/</g, '&lt;')
  .replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;')
  .replace(/'/g, '&#39;');

const buildPrintableHtml = () => {
  if (!props.order) return '';

  const lineItems = items.value.length
    ? items.value.map((item) => `
        <tr>
          <td>${escapeHtml(item.product?.name || 'Auction Item')}</td>
          <td>${escapeHtml((item.product?.sizes || []).join(', ') || 'N/A')}</td>
          <td>${escapeHtml(item.quantity)}</td>
          <td>${escapeHtml(currency(item.price))}</td>
          <td>${escapeHtml(currency(Number(item.price || 0) * Number(item.quantity || 0)))}</td>
        </tr>
      `).join('')
    : '<tr><td colspan="5">No items recorded.</td></tr>';

  const statusLine = props.documentType === 'receipt'
    ? `<p><strong>Receipt Status:</strong> ${escapeHtml(receiptStatusLabel.value)}</p>`
    : `<p><strong>Order Status:</strong> ${escapeHtml(formatTitle(props.order.status))}</p>`;

  return `<!DOCTYPE html>
  <html lang="en">
    <head>
      <meta charset="utf-8">
      <title>${escapeHtml(documentLabel.value)} ${escapeHtml(documentNumber.value)}</title>
      <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 32px; }
        .header, .meta, .totals { display: flex; justify-content: space-between; gap: 24px; }
        .header { border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 24px; }
        .card { border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px; margin-bottom: 18px; }
        h1 { margin: 0 0 8px; font-size: 28px; }
        h2 { margin: 0 0 12px; font-size: 16px; text-transform: uppercase; letter-spacing: 0.08em; color: #475569; }
        p { margin: 0 0 8px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 12px 10px; text-align: left; font-size: 14px; }
        th { background: #f8fafc; text-transform: uppercase; letter-spacing: 0.06em; font-size: 12px; color: #475569; }
        .totals { margin-top: 20px; }
        .totals-box { margin-left: auto; min-width: 280px; }
        .totals-row { display: flex; justify-content: space-between; margin-bottom: 8px; }
        .grand { font-weight: 700; font-size: 16px; border-top: 1px solid #cbd5e1; padding-top: 12px; }
      </style>
    </head>
    <body>
      <div class="header">
        <div>
          <h1>${escapeHtml(documentLabel.value)}</h1>
          <p><strong>${escapeHtml(documentLabel.value)} No.:</strong> ${escapeHtml(documentNumber.value)}</p>
          <p><strong>Generated:</strong> ${escapeHtml(formatDate(props.order.created_at))}</p>
          ${statusLine}
        </div>
        <div>
          <h2>Issued By</h2>
          <p><strong>${escapeHtml(shopDetails.name)}</strong></p>
          <p>${escapeHtml(shopDetails.location)}</p>
          <p>${escapeHtml(shopDetails.contact)}</p>
        </div>
      </div>

      <div class="meta">
        <div class="card" style="flex: 1;">
          <h2>Customer</h2>
          <p><strong>${escapeHtml(props.order.user?.name || 'Customer')}</strong></p>
          <p>${escapeHtml(props.order.user?.email || 'No email')}</p>
          <p>${escapeHtml(customerAddress.value)}</p>
        </div>
        <div class="card" style="flex: 1;">
          <h2>Order Details</h2>
          <p><strong>Order ID:</strong> #${escapeHtml(props.order.id)}</p>
          <p><strong>Delivery Type:</strong> ${escapeHtml(deliveryLabel.value)}</p>
          <p><strong>Payment Method:</strong> ${escapeHtml(paymentLabel.value)}</p>
          <p><strong>Country:</strong> Kingdom of Bahrain</p>
        </div>
      </div>

      <div class="card">
        <h2>Items</h2>
        <table>
          <thead>
            <tr>
              <th>Item</th>
              <th>Size</th>
              <th>Qty</th>
              <th>Unit Price</th>
              <th>Total</th>
            </tr>
          </thead>
          <tbody>${lineItems}</tbody>
        </table>

        <div class="totals">
          <div class="totals-box">
            <div class="totals-row"><span>Subtotal</span><strong>${escapeHtml(currency(subtotal.value))}</strong></div>
            ${discountAmount.value > 0 ? `<div class="totals-row"><span>Voucher Discount (${escapeHtml(props.order.voucher_code || 'Promo')})</span><strong>-${escapeHtml(currency(discountAmount.value))}</strong></div>` : ''}
            <div class="totals-row"><span>${props.order.delivery_type === 'delivery' ? 'Delivery Fee' : 'Pickup Fee'}</span><strong>${escapeHtml(currency(shippingAmount.value))}</strong></div>
            <div class="totals-row"><span>Tax (10%)</span><strong>${escapeHtml(currency(taxAmount.value))}</strong></div>
            <div class="totals-row grand"><span>Total</span><strong>${escapeHtml(currency(props.order.total_amount))}</strong></div>
          </div>
        </div>
      </div>
    </body>
  </html>`;
};

const printDocument = () => {
  const printableHtml = buildPrintableHtml();

  if (!printableHtml) return;

  const printWindow = window.open('', '_blank', 'width=960,height=720');

  if (!printWindow) return;

  printWindow.document.open();
  printWindow.document.write(printableHtml);
  printWindow.document.close();
  printWindow.focus();
  printWindow.print();
};
</script>

<template>
  <Modal :show="show" max-width="4xl" @close="emit('close')">
    <div v-if="order" class="max-h-[90vh] overflow-y-auto p-6">
      <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
          <p class="text-xs font-black uppercase tracking-[0.28em] text-amber-600">{{ documentLabel }}</p>
          <h2 class="mt-2 text-3xl font-black text-slate-900">{{ documentNumber }}</h2>
          <p class="mt-2 text-sm text-slate-500">Generated {{ formatDate(order.created_at) }} in Bahrain time</p>
        </div>
        <div class="text-right">
          <p class="text-lg font-black text-slate-900">{{ shopDetails.name }}</p>
          <p class="text-sm text-slate-500">{{ shopDetails.location }}</p>
          <p class="text-sm text-slate-500">{{ shopDetails.contact }}</p>
        </div>
      </div>

      <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-3xl border border-slate-200 bg-slate-50 p-5">
          <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-500">Customer</p>
          <p class="mt-3 text-lg font-black text-slate-900">{{ order.user?.name || 'Customer' }}</p>
          <p class="mt-1 text-sm text-slate-600">{{ order.user?.email || 'No email' }}</p>
          <p class="mt-3 text-sm leading-6 text-slate-600">{{ customerAddress }}</p>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-5">
          <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-500">Order Details</p>
          <div class="mt-3 grid gap-3 text-sm text-slate-600">
            <div class="flex items-center justify-between gap-4">
              <span>Order ID</span>
              <strong class="text-slate-900">#{{ order.id }}</strong>
            </div>
            <div class="flex items-center justify-between gap-4">
              <span>Delivery Type</span>
              <strong class="text-slate-900">{{ deliveryLabel }}</strong>
            </div>
            <div class="flex items-center justify-between gap-4">
              <span>Payment Method</span>
              <strong class="text-slate-900">{{ paymentLabel }}</strong>
            </div>
            <div class="flex items-center justify-between gap-4">
              <span>Country</span>
              <strong class="text-slate-900">Kingdom of Bahrain</strong>
            </div>
            <div class="flex items-center justify-between gap-4">
              <span>{{ documentType === 'receipt' ? 'Receipt Status' : 'Order Status' }}</span>
              <strong class="text-slate-900">{{ documentType === 'receipt' ? receiptStatusLabel : formatTitle(order.status) }}</strong>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-6 rounded-3xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between gap-4">
          <div>
            <p class="text-xs font-black uppercase tracking-[0.24em] text-slate-500">Items</p>
            <p class="mt-1 text-sm text-slate-500">Verification copy for admin, finance, and logistics.</p>
          </div>
          <div class="rounded-full bg-amber-50 px-4 py-2 text-xs font-black uppercase tracking-[0.22em] text-amber-700">
            {{ items.length }} item<span v-if="items.length !== 1">s</span>
          </div>
        </div>

        <div class="mt-5 overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-[0.2em] text-slate-500">Item</th>
                <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-[0.2em] text-slate-500">Size</th>
                <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-[0.2em] text-slate-500">Qty</th>
                <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-[0.2em] text-slate-500">Unit Price</th>
                <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-[0.2em] text-slate-500">Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="!items.length">
                <td colspan="5" class="px-4 py-6 text-sm text-slate-500">No items recorded for this order.</td>
              </tr>
              <tr v-for="item in items" :key="item.id">
                <td class="px-4 py-4">
                  <p class="font-semibold text-slate-900">{{ item.product?.name || 'Auction Item' }}</p>
                  <p class="text-xs text-slate-500">{{ item.product?.category === 'bid' ? 'Auction product' : 'Store product' }}</p>
                </td>
                <td class="px-4 py-4 text-sm text-slate-600">{{ item.product?.sizes?.join(', ') || 'N/A' }}</td>
                <td class="px-4 py-4 text-sm text-slate-600">{{ item.quantity }}</td>
                <td class="px-4 py-4 text-sm font-semibold text-slate-900">{{ currency(item.price) }}</td>
                <td class="px-4 py-4 text-sm font-semibold text-slate-900">{{ currency(Number(item.price || 0) * Number(item.quantity || 0)) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mt-6 ml-auto max-w-sm space-y-3 rounded-3xl bg-slate-50 p-5">
          <div class="flex items-center justify-between text-sm text-slate-600">
            <span>Subtotal</span>
            <strong class="text-slate-900">{{ currency(subtotal) }}</strong>
          </div>
          <div v-if="discountAmount > 0" class="flex items-center justify-between text-sm text-emerald-700">
            <span>Voucher Discount <span v-if="order.voucher_code">({{ order.voucher_code }})</span></span>
            <strong>-{{ currency(discountAmount) }}</strong>
          </div>
          <div class="flex items-center justify-between text-sm text-slate-600">
            <span>{{ order.delivery_type === 'delivery' ? 'Delivery Fee' : 'Pickup Fee' }}</span>
            <strong class="text-slate-900">{{ currency(shippingAmount) }}</strong>
          </div>
          <div class="flex items-center justify-between text-sm text-slate-600">
            <span>Tax (10%)</span>
            <strong class="text-slate-900">{{ currency(taxAmount) }}</strong>
          </div>
          <div class="flex items-center justify-between border-t border-slate-200 pt-3 text-base font-black text-slate-900">
            <span>Total Amount</span>
            <span>{{ currency(order.total_amount) }}</span>
          </div>
        </div>
      </div>

      <div class="mt-6 flex flex-wrap justify-end gap-3">
        <button type="button" class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700" @click="emit('close')">
          Close
        </button>
        <button type="button" class="rounded-2xl bg-slate-900 px-5 py-3 text-sm font-bold text-white" @click="printDocument">
          Print {{ documentLabel }}
        </button>
      </div>
    </div>
  </Modal>
</template>
