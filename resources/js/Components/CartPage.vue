<template>
  <div class="max-w-6xl mx-auto">
    <h1 class="text-3xl font-bold mb-8 text-gray-900">Shopping Cart</h1>

    <div v-if="items.length === 0" class="text-center py-12">
      <p class="text-xl text-gray-600 mb-4">Your cart is empty</p>
      <button
        @click="$emit('navigate', '/')"
        class="bg-gradient-to-r from-rose-900 to-amber-500 text-white px-6 py-2 rounded-lg"
      >
        Continue Shopping
      </button>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Items -->
      <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
          <div v-for="item in items" :key="item.id" class="flex gap-4 p-6 border-b last:border-b-0 hover:bg-gray-50 transition">
            <!-- Image -->
            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-lg bg-gray-100">
              <img
                :src="`/storage/${item.product.image}`"
                :alt="item.product.name"
                class="block h-full w-full object-cover"
              />
            </div>

            <!-- Details -->
            <div class="flex-1">
              <h3 class="font-bold text-gray-900">{{ item.product.name }}</h3>
              <p class="text-rose-800 font-semibold mt-1">BHD {{ parseFloat(item.product.price).toFixed(3) }}</p>

              <!-- Quantity -->
              <div class="flex items-center gap-2 mt-4">
                <button
                  @click="decreaseQuantity(item)"
                  class="px-2 py-1 bg-gray-200 hover:bg-gray-300 rounded"
                >
                  âˆ’
                </button>
                <input
                  v-model.number="item.quantity"
                  type="number"
                  min="1"
                  @change="updateQuantity(item)"
                  class="w-12 text-center border border-gray-300 rounded"
                />
                <button
                  @click="increaseQuantity(item)"
                  class="px-2 py-1 bg-gray-200 hover:bg-gray-300 rounded"
                >
                  +
                </button>
              </div>
            </div>

            <!-- Remove -->
            <button
              @click="removeItem(item)"
              class="text-rose-700 hover:text-rose-900 font-semibold text-sm"
            >
              Remove
            </button>
          </div>
        </div>
      </div>

      <!-- Summary -->
      <div class="bg-white rounded-lg shadow-lg p-6 h-fit sticky top-32">
        <h2 class="text-xl font-bold mb-6">Order Summary</h2>

        <div class="space-y-4 mb-6 border-b pb-4">
          <div class="flex justify-between">
            <span>Subtotal:</span>
            <span class="font-semibold">BHD {{ subtotal.toFixed(3) }}</span>
          </div>
          <div class="flex justify-between">
            <span>Shipping:</span>
            <span class="font-semibold">BHD 2.000</span>
          </div>
          <div class="flex justify-between">
            <span>Tax (10%):</span>
            <span class="font-semibold">BHD {{ tax.toFixed(3) }}</span>
          </div>
        </div>

        <div class="flex justify-between items-center mb-6 text-lg font-bold">
          <span>Total:</span>
          <span class="text-rose-800">BHD {{ total.toFixed(3) }}</span>
        </div>

        <button
          @click="$emit('checkout')"
          class="w-full bg-gradient-to-r from-rose-900 to-amber-500 text-white font-bold py-3 rounded-lg hover:shadow-lg transition"
        >
          Proceed to Checkout
        </button>

        <button
          @click="$emit('navigate', '/')"
          class="w-full mt-3 border border-gray-300 text-gray-700 font-semibold py-3 rounded-lg hover:bg-gray-50 transition"
        >
          Continue Shopping
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const emit = defineEmits(['navigate', 'checkout', 'cart-updated']);

const page = usePage();
const isAuthenticated = computed(() => !!page.props.auth?.user);
const items = ref([]);

const subtotal = computed(() => {
  return items.value.reduce((sum, item) => sum + (item.product.price * item.quantity), 0);
});

const tax = computed(() => subtotal.value * 0.10);
const total = computed(() => subtotal.value + tax.value + 2);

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
      emit('cart-updated');
    }
  } catch (error) {
    console.error('Error fetching cart:', error);
  }
};

const updateQuantity = async (item) => {
  try {
    const response = await fetch(`/api/cart/${item.id}`, {
      method: 'PATCH',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: JSON.stringify({
        quantity: item.quantity,
      }),
    });

    if (!response.ok) {
      alert('Failed to update quantity');
      fetchCart();
    } else {
      emit('cart-updated');
    }
  } catch (error) {
    console.error('Error updating quantity:', error);
  }
};

const increaseQuantity = (item) => {
  item.quantity++;
  updateQuantity(item);
};

const decreaseQuantity = (item) => {
  if (item.quantity > 1) {
    item.quantity--;
    updateQuantity(item);
  }
};

const removeItem = async (item) => {
  if (!confirm('Are you sure you want to remove this item?')) return;

  try {
    const response = await fetch(`/api/cart/${item.id}`, {
      method: 'DELETE',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    });

    if (response.ok) {
      items.value = items.value.filter(i => i.id !== item.id);
      emit('cart-updated');
    } else {
      alert('Failed to remove item');
    }
  } catch (error) {
    console.error('Error removing item:', error);
  }
};

onMounted(() => {
  fetchCart();
});
</script>
