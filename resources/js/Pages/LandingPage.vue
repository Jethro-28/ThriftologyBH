<template>
  <div class="market-shell min-h-screen">
    <Navbar :auth="auth" :cart-count="cartCount" @search="applySearch" />

    <main>
      <template v-if="currentView === 'home'">
        <HeroSlider :slides="heroSlides" @shop="scrollToSection('#shop')" @auction="scrollToSection('#auction')" />

        <section v-if="isAuthenticated" id="vouchers-preview" class="market-container py-8">
          <div class="rounded-[1.75rem] border border-amber-100 bg-white/90 p-5 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
              <div>
                <span class="market-pill">Customer vouchers</span>
                <h2 class="mt-4 text-2xl font-black tracking-tight text-slate-900">Collect vouchers before checkout</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                  Available vouchers appear here after login. Collect one now, then apply it during checkout.
                </p>
              </div>
              <button type="button" class="market-action-secondary w-fit" @click="router.visit('/vouchers')">
                View My Vouchers
              </button>
            </div>

            <div v-if="voucherMessage" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
              {{ voucherMessage }}
            </div>
            <div v-if="voucherError" class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
              {{ voucherError }}
            </div>

            <div v-if="landingVouchers.length" class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              <article
                v-for="voucher in landingVouchers"
                :key="voucher.id"
                class="rounded-[1.4rem] border border-rose-100 bg-gradient-to-br from-white to-amber-50/50 p-5"
              >
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <p class="text-xs font-black uppercase tracking-[0.22em] text-rose-700">{{ voucher.code }}</p>
                    <h3 class="mt-2 text-lg font-black text-slate-900">{{ voucher.name }}</h3>
                  </div>
                  <span class="rounded-2xl bg-rose-900 px-3 py-2 text-sm font-black text-white">{{ voucherLabel(voucher) }}</span>
                </div>
                <div class="mt-4 space-y-1 text-sm text-slate-600">
                  <p>Minimum spend <strong class="text-slate-900">{{ currency(voucher.minimum_spend) }}</strong></p>
                  <p>Expires <strong class="text-slate-900">{{ formatVoucherDate(voucher.expires_at) }}</strong></p>
                </div>
                <button
                  type="button"
                  class="mt-5 w-full rounded-2xl px-4 py-3 text-sm font-bold transition disabled:cursor-not-allowed"
                  :class="voucher.is_collected ? 'bg-slate-100 text-slate-500' : 'bg-gradient-to-r from-rose-900 to-amber-500 text-white'"
                  :disabled="voucher.is_collected || collectingVoucherId === voucher.id"
                  @click="collectVoucher(voucher)"
                >
                  {{ voucher.is_collected ? 'Collected' : collectingVoucherId === voucher.id ? 'Collecting...' : 'Collect Voucher' }}
                </button>
              </article>
            </div>

            <div v-else class="mt-5 rounded-[1.25rem] border border-dashed border-amber-200 bg-amber-50/50 px-5 py-8 text-center">
              <p class="text-sm font-semibold text-slate-600">No active vouchers are available right now.</p>
            </div>
          </div>
        </section>

        <section id="shop" class="market-container py-8">
          <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div>
              <span class="market-pill">Product listings</span>
              <h2 class="market-section-title mt-4">All products</h2>
              <p class="market-section-copy">
                Every product is available in one browsable catalogue with category filtering, keyword search, and pagination to keep scanning easy.
              </p>
            </div>
            <div class="flex flex-wrap gap-3">
              <button type="button" class="market-action-secondary w-fit" @click="resetFilters">
                Show all
              </button>
              <button type="button" class="market-action w-fit" @click="scrollToSection('#auction')">
                View auctions
              </button>
            </div>
          </div>

          <div v-if="filteredSellProducts.length" class="mt-6">
            <div class="mb-4 flex flex-col gap-3 rounded-[1.25rem] border border-rose-100 bg-white/80 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
              <p>
                Showing <span class="font-bold text-slate-900">{{ productRangeLabel }}</span> of
                <span class="font-bold text-slate-900">{{ filteredSellProducts.length }}</span> products
              </p>
              <p class="text-xs font-semibold uppercase tracking-[0.2em] text-rose-700">
                Page {{ productPage }} of {{ totalProductPages }}
              </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <ProductCard
              v-for="product in paginatedSellProducts"
              :key="product.id"
              :product="product"
              @added="refreshCart"
              @view-details="openProductDetails"
            />
            </div>

            <div class="mt-6 flex flex-col gap-4 rounded-[1.25rem] border border-rose-100 bg-white/85 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
              <button type="button" class="market-action-secondary" :disabled="productPage === 1" @click="productPage--">
                Previous
              </button>
              <div class="flex flex-wrap justify-center gap-2">
                <button
                  v-for="pageNumber in totalProductPages"
                  :key="`product-page-${pageNumber}`"
                  type="button"
                  class="inline-flex h-11 min-w-11 items-center justify-center rounded-2xl border px-4 text-sm font-bold transition"
                  :class="productPage === pageNumber ? 'border-rose-500 bg-rose-800 text-white' : 'border-rose-100 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-800'"
                  @click="productPage = pageNumber"
                >
                  {{ pageNumber }}
                </button>
              </div>
              <button type="button" class="market-action-secondary" :disabled="productPage === totalProductPages" @click="productPage++">
                Next
              </button>
            </div>
          </div>
          <div v-else class="market-card mt-6 px-6 py-12 text-center">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-rose-700">No matching products</p>
            <h3 class="mt-3 text-2xl font-black tracking-tight text-slate-900">Nothing matched that search yet</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600">
              Try a broader keyword or switch categories to explore the rest of the catalogue.
            </p>
            <button type="button" class="market-action mt-6" @click="resetFilters">Show all products</button>
          </div>
        </section>

        <section id="auction" class="market-container py-8">
          <div class="space-y-5">
            <div class="market-card bg-slate-950 p-6 text-white">
              <span class="market-pill !border-white/10 !bg-white/10 !text-amber-100">Auction spotlight</span>
              <h2 class="mt-3 text-2xl font-black tracking-tight sm:text-3xl">Browse all auctions.</h2>
              <p class="mt-3 text-sm leading-6 text-white/75">
                View every auction listing with pagination, countdowns, and current bid details.
              </p> 
            </div>

            <div>
              <div v-if="biddingProducts.length" class="mt-0">
                <div class="mb-4 flex flex-col gap-3 rounded-[1.25rem] border border-rose-100 bg-white/80 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                  <p>
                    Showing <span class="font-bold text-slate-900">{{ auctionRangeLabel }}</span> of
                    <span class="font-bold text-slate-900">{{ biddingProducts.length }}</span> auctions
                  </p>
                  <p class="text-xs font-semibold uppercase tracking-[0.2em] text-rose-700">
                    Page {{ auctionPage }} of {{ totalAuctionPages }}
                  </p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                  <BiddingCard
                    v-for="product in paginatedBiddingProducts"
                    :key="product.id"
                    :product="product"
                    @bid-placed="refreshProducts"
                    @view-details="openProductDetails"
                  />
                </div>

                <div class="mt-6 flex flex-col gap-4 rounded-[1.25rem] border border-rose-100 bg-white/85 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                  <button type="button" class="market-action-secondary" :disabled="auctionPage === 1" @click="auctionPage--">
                    Previous
                  </button>
                  <div class="flex flex-wrap justify-center gap-2">
                    <button
                      v-for="pageNumber in totalAuctionPages"
                      :key="`auction-page-${pageNumber}`"
                      type="button"
                      class="inline-flex h-11 min-w-11 items-center justify-center rounded-2xl border px-4 text-sm font-bold transition"
                      :class="auctionPage === pageNumber ? 'border-rose-500 bg-rose-800 text-white' : 'border-rose-100 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-800'"
                      @click="auctionPage = pageNumber"
                    >
                      {{ pageNumber }}
                    </button>
                  </div>
                  <button type="button" class="market-action-secondary" :disabled="auctionPage === totalAuctionPages" @click="auctionPage++">
                    Next
                  </button>
                </div>
              </div>
              <div v-else class="market-card px-6 py-12 text-center">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-rose-700">Auction queue empty</p>
                <h3 class="mt-3 text-2xl font-black tracking-tight text-slate-900">No live bidding items right now</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">Once auction products are available, they'll appear here in the new spotlight layout.</p>
              </div>
            </div>
          </div>
        </section>

      </template>

      <div v-if="currentView === 'cart'" class="market-container py-10">
        <CartPage @navigate="handleNavigation" @checkout="currentView = 'checkout'" @cart-updated="refreshCart" />
      </div>

      <div v-if="currentView === 'checkout'" class="market-container py-10">
        <CheckoutPage @navigate="handleNavigation" @order-placed="handleOrderPlaced" />
      </div>

      <div v-if="currentView === 'tracking'" class="market-container py-10">
        <TrackingPage />
      </div>

      <div v-if="currentView === 'bidding-status'" class="market-container py-10">
        <BiddingStatus />
      </div>

      <div v-if="currentView === 'vouchers'" class="market-container py-10">
        <VouchersPage />
      </div>
    </main>

    <ProductDetailsModal
      :product="selectedProduct"
      @close="selectedProduct = null"
      @added="refreshCart"
      @bid-placed="refreshProducts"
    />

    <Footer />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import BiddingCard from '../Components/BiddingCard.vue';
import BiddingStatus from '../Components/BiddingStatus.vue';
import CartPage from '../Components/CartPage.vue';
import CheckoutPage from '../Components/CheckoutPage.vue';
import Footer from '../Components/Footer.vue';
import HeroSlider from '../Components/HeroSlider.vue';
import Navbar from '../Components/Navbar.vue';
import ProductCard from '../Components/ProductCard.vue';
import ProductDetailsModal from '../Components/ProductDetailsModal.vue';
import TrackingPage from '../Components/TrackingPage.vue';
import VouchersPage from '../Components/VouchersPage.vue';

const page = usePage();
const auth = computed(() => page.props.auth);
const isAuthenticated = computed(() => !!page.props.auth?.user);

const currentView = ref('home');
const sellProducts = ref([]);
const biddingProducts = ref([]);
const cartCount = ref(0);
const landingVouchers = ref([]);
const collectingVoucherId = ref(null);
const voucherMessage = ref('');
const voucherError = ref('');
const searchTerm = ref('');
const activeCategory = ref('all');
const productPage = ref(1);
const auctionPage = ref(1);
const selectedProduct = ref(null);
const productsPerPage = 8;
const auctionsPerPage = 4;

const categories = [
  {
    name: 'All Items',
    slug: 'all',
    label: 'Browse all',
    copy: 'Everything in the storefront, from modest everyday pieces to elevated event-ready picks.',
    tone: 'from-slate-950 via-slate-800 to-slate-700',
  },
  {
    name: 'New Arrivals',
    slug: 'new',
    label: 'Just in',
    copy: 'Fresh listings framed like a modern curated drop with stronger visual rhythm.',
    tone: 'from-rose-950 via-rose-800 to-amber-600',
  },
  {
    name: 'Premium Picks',
    slug: 'premium',
    label: 'Editor choice',
    copy: 'Standout pieces surfaced with richer contrast, polish, and more premium positioning.',
    tone: 'from-amber-500 via-rose-700 to-rose-950',
  },
  {
    name: 'Budget Finds',
    slug: 'budget',
    label: 'Value lane',
    copy: 'Affordable options remain easy to discover without losing the premium storefront feel.',
    tone: 'from-rose-900 via-rose-700 to-amber-500',
  },
];

const filteredSellProducts = computed(() => {
  let products = [...sellProducts.value];

  if (activeCategory.value === 'new') {
    products = products.slice().reverse();
  } else if (activeCategory.value === 'premium') {
    products = products.filter((product) => Number(product.price || 0) >= 25);
  } else if (activeCategory.value === 'budget') {
    products = products.filter((product) => Number(product.price || 0) < 25);
  }

  if (searchTerm.value) {
    const query = searchTerm.value.toLowerCase();
    products = products.filter((product) =>
      [product.name, product.description]
        .filter(Boolean)
        .some((value) => value.toLowerCase().includes(query)),
    );
  }

  return products;
});

const totalProductPages = computed(() => Math.max(1, Math.ceil(filteredSellProducts.value.length / productsPerPage)));
const paginatedSellProducts = computed(() => {
  const start = (productPage.value - 1) * productsPerPage;
  return filteredSellProducts.value.slice(start, start + productsPerPage);
});
const productRangeLabel = computed(() => {
  if (!filteredSellProducts.value.length) return '0-0';
  const start = (productPage.value - 1) * productsPerPage + 1;
  const end = Math.min(productPage.value * productsPerPage, filteredSellProducts.value.length);
  return `${start}-${end}`;
});

const totalAuctionPages = computed(() => Math.max(1, Math.ceil(biddingProducts.value.length / auctionsPerPage)));
const paginatedBiddingProducts = computed(() => {
  const start = (auctionPage.value - 1) * auctionsPerPage;
  return biddingProducts.value.slice(start, start + auctionsPerPage);
});
const auctionRangeLabel = computed(() => {
  if (!biddingProducts.value.length) return '0-0';
  const start = (auctionPage.value - 1) * auctionsPerPage + 1;
  const end = Math.min(auctionPage.value * auctionsPerPage, biddingProducts.value.length);
  return `${start}-${end}`;
});

const heroSlides = computed(() => {
  const featuredProducts = sellProducts.value.slice(0, 2);
  const featuredAuction = biddingProducts.value[0];

  return [
    {
      badge: 'Pearl Edit',
      title: 'Curated Bahraini-inspired fashion, beautifully staged',
      copy: 'Browse standout thrift pieces in a richer storefront with premium gradients, stronger hierarchy, and cleaner product discovery.',
      meta: 'Featured',
      image: featuredProducts[0]?.image ? `/storage/${featuredProducts[0].image}` : null,
    },
    {
      badge: 'Souq Select',
      title: 'Shop every product with a calmer, polished flow',
      copy: 'The product section now shows every available listing with intuitive pagination and a more elevated card layout.',
      meta: `${sellProducts.value.length || 0} items`,
      image: featuredProducts[1]?.image ? `/storage/${featuredProducts[1].image}` : null,
    },
    {
      badge: 'Majlis Auction',
      title: 'Follow live bids without losing clarity',
      copy: 'Auction cards now highlight time left and current bids while staying aligned with the rest of the landing page design.',
      meta: `${biddingProducts.value.length || 0} auctions`,
      image: featuredAuction?.image ? `/storage/${featuredAuction.image}` : null,
    },
  ];
});

const fetchProducts = async () => {
  try {
    const response = await fetch('/api/products', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    if (response.ok) {
      const data = await response.json();
      sellProducts.value = data.sellProducts || [];
      biddingProducts.value = data.biddingProducts || [];
    }
  } catch (error) {
    console.error('Error fetching products:', error);
  }
};

const currency = (value) => `BHD ${Number(value || 0).toFixed(3)}`;
const voucherLabel = (voucher) => (
  voucher.type === 'percent'
    ? `${Number(voucher.value || 0).toFixed(0)}% off`
    : `${currency(voucher.value)} off`
);
const formatVoucherDate = (value) => (
  value ? new Intl.DateTimeFormat('en-BH', { dateStyle: 'medium' }).format(new Date(value)) : 'No expiry'
);

const fetchLandingVouchers = async () => {
  if (!isAuthenticated.value) {
    landingVouchers.value = [];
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
      landingVouchers.value = (data.available || []).slice(0, 3);
    }
  } catch (error) {
    voucherError.value = 'Unable to load vouchers right now.';
  }
};

const collectVoucher = async (voucher) => {
  collectingVoucherId.value = voucher.id;
  voucherMessage.value = '';
  voucherError.value = '';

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
      voucherMessage.value = 'Voucher collected. You can apply it during checkout.';
      await fetchLandingVouchers();
    } else {
      const payload = await response.json().catch(() => ({}));
      voucherError.value = payload.message || 'Unable to collect this voucher.';
    }
  } catch (error) {
    voucherError.value = 'Unable to collect this voucher.';
  } finally {
    collectingVoucherId.value = null;
  }
};

const refreshCart = async () => {
  if (!isAuthenticated.value) {
    cartCount.value = 0;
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
      cartCount.value = 0;
      return;
    }

    if (response.ok) {
      const data = await response.json();
      cartCount.value = data.items?.length || 0;
    }
  } catch (error) {
    console.error('Error fetching cart:', error);
  }
};

const refreshProducts = async () => {
  await fetchProducts();
};

const scrollToSection = (selector) => {
  const element = document.querySelector(selector);
  if (element) {
    element.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
};

const applySearch = (value) => {
  searchTerm.value = value;
  activeCategory.value = 'all';
  productPage.value = 1;

  if (currentView.value === 'home') {
    setTimeout(() => {
      scrollToSection('#shop');
    }, 50);
  }
};

const resetFilters = () => {
  searchTerm.value = '';
  activeCategory.value = 'all';
  productPage.value = 1;
};

const openProductDetails = (product) => {
  selectedProduct.value = product;
};

const selectCategory = (category) => {
  activeCategory.value = category;
  productPage.value = 1;
};

const handleNavigation = (view) => {
  if (view.startsWith('/')) {
    router.visit(view);
  } else {
    currentView.value = view;
    window.scrollTo(0, 0);
  }
};

const handleOrderPlaced = () => {
  refreshCart();
  handleNavigation('tracking');
};

const initializeView = () => {
  const pathname = window.location.pathname;

  if (pathname === '/cart') {
    currentView.value = 'cart';
  } else if (pathname === '/checkout') {
    currentView.value = 'checkout';
  } else if (pathname === '/tracking') {
    currentView.value = 'tracking';
  } else if (pathname === '/bidding-status') {
    currentView.value = 'bidding-status';
  } else if (pathname === '/vouchers') {
    currentView.value = 'vouchers';
  } else {
    currentView.value = 'home';
  }
};

watch(filteredSellProducts, () => {
  if (productPage.value > totalProductPages.value) {
    productPage.value = totalProductPages.value;
  }
});

watch(biddingProducts, () => {
  if (auctionPage.value > totalAuctionPages.value) {
    auctionPage.value = totalAuctionPages.value;
  }
});

onMounted(() => {
  const pendingSearch = window.sessionStorage.getItem('landing-search');
  if (pendingSearch) {
    searchTerm.value = pendingSearch;
    window.sessionStorage.removeItem('landing-search');
  }

  fetchProducts();
  refreshCart();
  fetchLandingVouchers();
  initializeView();
});
</script>
