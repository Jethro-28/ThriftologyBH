<template>
  <section id="home" class="market-container pt-8 sm:pt-6">
    <div class="">
      <div class="relative overflow-hidden rounded-[1.5rem] border border-white/10 bg-slate-950 text-white shadow-[0_26px_70px_-45px_rgba(17,24,39,0.85)]">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(190,24,93,0.28),_transparent_30%),radial-gradient(circle_at_top_right,_rgba(217,119,6,0.2),_transparent_28%),linear-gradient(135deg,_rgba(15,23,42,0.18),_rgba(15,23,42,0.72))]"></div>

        <div
          v-for="(slide, index) in normalizedSlides"
          :key="`${slide.title}-${index}`"
          class="absolute inset-0 transition-opacity duration-700"
          :class="activeSlide === index ? 'opacity-100' : 'pointer-events-none opacity-0'"
        >
          <div
            class="absolute inset-0 bg-cover bg-center"
            :style="{ backgroundImage: slide.image ? `linear-gradient(90deg, rgba(15,23,42,0.72), rgba(15,23,42,0.35)), url('${slide.image}')` : slide.fallbackBackground }"
          ></div>
        </div>

        <div class="relative min-h-[26rem] px-5 py-7 sm:px-7 sm:py-9 lg:px-9 lg:py-10">
          <div class="max-w-2xl">
            <span class="market-pill !border-white/10 !bg-white/10 !text-amber-100">
              {{ currentSlide.badge }}
            </span>
            <h1 class="mt-4 max-w-xl text-3xl font-black tracking-tight sm:text-4xl lg:text-5xl">
              {{ currentSlide.title }}
            </h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-slate-200">
              {{ currentSlide.copy }}
            </p>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
              <button type="button" class="market-action" @click="$emit('shop')">
                Shop all products
              </button>
              <button
                type="button"
                class="market-action-secondary !border-white/20 !bg-white/10 !text-white hover:!border-amber-300 hover:!text-amber-100"
                @click="$emit('auction')"
              >
                Explore auctions
              </button>
            </div>

            <div class="mt-6 grid max-w-xl gap-3 sm:grid-cols-3">
              <div v-for="metric in metrics" :key="metric.label" class="rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-sm">
                <p class="text-xl font-black text-white">{{ metric.value }}</p>
                <p class="mt-1 text-[11px] uppercase tracking-[0.18em] text-slate-300">{{ metric.label }}</p>
              </div>
            </div>
          </div>
        </div>

        <div class="relative flex flex-wrap items-center justify-between gap-3 border-t border-white/10 px-5 py-3 sm:px-8">
          <div class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold text-white">
            {{ currentSlide.meta }} | {{ activeSlide + 1 }}/{{ normalizedSlides.length }}
          </div>
          <div class="flex gap-2">
            <button
              v-for="(slide, index) in normalizedSlides"
              :key="`dot-${index}`"
              type="button"
              class="h-3 rounded-full transition"
              :class="activeSlide === index ? 'w-10 bg-amber-300' : 'w-3 bg-white/35 hover:bg-white/55'"
              :aria-label="`Go to slide ${index + 1}`"
              @click="setSlide(index)"
            ></button>
          </div>

          <div class="flex gap-2">
            <button type="button" class="rounded-xl border border-white/10 bg-white/10 px-3 py-2 text-xs font-bold text-white transition hover:bg-white/15" @click="previousSlide">
              Prev
            </button>
            <button type="button" class="rounded-xl border border-white/10 bg-white/10 px-3 py-2 text-xs font-bold text-white transition hover:bg-white/15" @click="nextSlide">
              Next
            </button>
          </div>
        </div>
      </div>

      <!-- <div class="grid gap-5">
        <div class="market-card overflow-hidden border-0 bg-gradient-to-br from-rose-950 via-rose-800 to-amber-500 p-6 text-white">
          <p class="text-xs font-bold uppercase tracking-[0.28em] text-amber-100">Royal Souq Mood</p>
          <h3 class="mt-3 text-3xl font-black tracking-tight">A Bahrain-inspired landing page with warmer luxury and stronger contrast</h3>
          <p class="mt-3 text-sm leading-7 text-white/80">
            Deep crimson, pearl surfaces, and gold-tinted gradients bring the page closer to a more regional and premium identity.
          </p>
          <button type="button" class="mt-6 inline-flex rounded-2xl bg-white px-5 py-3 text-sm font-bold text-slate-900" @click="$emit('shop')">
            Browse the catalogue
          </button>
        </div>

        <div class="market-card p-6">
          <p class="text-xs font-bold uppercase tracking-[0.28em] text-rose-700">Storefront Highlights</p>
          <h3 class="mt-2 text-2xl font-black tracking-tight text-slate-900">What changed on the landing page</h3>
          <div class="mt-5 space-y-4">
            <div v-for="perk in perks" :key="perk.title" class="flex gap-4 rounded-2xl bg-rose-50/70 p-4">
              <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-rose-900 to-amber-500 text-white">
                <span class="text-lg">{{ perk.icon }}</span>
              </div>
              <div>
                <p class="font-bold text-slate-900">{{ perk.title }}</p>
                <p class="mt-1 text-sm leading-6 text-slate-600">{{ perk.copy }}</p>
              </div>
            </div>
          </div>
        </div>
      </div> -->
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
  slides: {
    type: Array,
    default: () => [],
  },
});

defineEmits(['shop', 'auction']);

const activeSlide = ref(0);
let autoplayInterval = null;

const fallbackSlides = [
  {
    badge: 'Pearl Edit',
    title: 'Curated Bahraini fashion with a premium gradient storefront',
    copy: 'A more elegant hero now leads the landing page with imagery, stronger hierarchy, and quick paths into shopping and auctions.',
    meta: 'Featured',
    image: null,
    fallbackBackground: 'linear-gradient(135deg, rgba(127,29,29,0.92), rgba(146,64,14,0.75))',
  },
  {
    badge: 'Marketplace Flow',
    title: 'Every product is easier to browse with built-in pagination',
    copy: 'The product section now keeps long catalogues readable without losing the feeling of a modern storefront.',
    meta: 'Catalogue',
    image: null,
    fallbackBackground: 'linear-gradient(135deg, rgba(136,19,55,0.92), rgba(180,83,9,0.75))',
  },
  {
    badge: 'Auction Energy',
    title: 'Live bids now feel focused, urgent, and easier to follow',
    copy: 'The homepage auction area uses cleaner cards and clearer time cues so the section feels premium instead of noisy.',
    meta: 'Live',
    image: null,
    fallbackBackground: 'linear-gradient(135deg, rgba(15,23,42,0.94), rgba(159,18,57,0.72))',
  },
];

const normalizedSlides = computed(() => {
  const source = props.slides.length ? props.slides : fallbackSlides;
  return source.map((slide, index) => ({
    ...fallbackSlides[index % fallbackSlides.length],
    ...slide,
  }));
});

const currentSlide = computed(() => normalizedSlides.value[activeSlide.value] || normalizedSlides.value[0]);

const setSlide = (index) => {
  activeSlide.value = index;
  restartAutoplay();
};

const previousSlide = () => {
  activeSlide.value = activeSlide.value === 0 ? normalizedSlides.value.length - 1 : activeSlide.value - 1;
  restartAutoplay();
};

const nextSlide = () => {
  activeSlide.value = (activeSlide.value + 1) % normalizedSlides.value.length;
};

const startAutoplay = () => {
  if (autoplayInterval || normalizedSlides.value.length <= 1) return;
  autoplayInterval = setInterval(nextSlide, 5000);
};

const stopAutoplay = () => {
  if (!autoplayInterval) return;
  clearInterval(autoplayInterval);
  autoplayInterval = null;
};

const restartAutoplay = () => {
  stopAutoplay();
  startAutoplay();
};

const metrics = [
  { value: 'All', label: 'Products visible' },
  { value: 'Live', label: 'Auction focus' },
  { value: 'BHD', label: 'Local pricing' },
];

watch(normalizedSlides, (slides) => {
  if (!slides.length) {
    activeSlide.value = 0;
    return;
  }

  if (activeSlide.value > slides.length - 1) {
    activeSlide.value = 0;
  }
});

onMounted(startAutoplay);
onUnmounted(stopAutoplay);
</script>
