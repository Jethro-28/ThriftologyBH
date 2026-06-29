<template>
  <div class="max-h-96 overflow-y-auto">
    <div v-if="notifications.length === 0" class="p-4 text-center text-gray-500">
      No notifications
    </div>

    <div v-else>
      <div v-if="unreadCount > 0" class="border-b px-4 py-2">
        <button
          class="text-sm font-semibold text-rose-800 hover:text-rose-950"
          @click="markAllAsRead"
        >
          Mark all as read
        </button>
      </div>

      <button
        v-for="notification in notifications"
        :key="notification.id"
        type="button"
        :class="[
          'block w-full border-b px-4 py-3 text-left transition hover:bg-rose-50',
          !notification.read ? 'bg-rose-50' : '',
        ]"
        @click="handleNotificationClick(notification)"
      >
        <p class="text-sm text-gray-800">{{ notification.message }}</p>
        <p class="mt-1 text-xs text-gray-500">{{ formatTime(notification.created_at) }}</p>
      </button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const emit = defineEmits(['close', 'unread-count-updated']);

const page = usePage();
const isAuthenticated = !!page.props.auth?.user;
const notifications = ref([]);
const unreadCount = ref(0);

const inferActionUrl = (notification) => {
  const message = String(notification.message || '').toLowerCase();

  if (notification.action_url) {
    return notification.action_url;
  }

  if (message.includes('won the auction') || message.includes('outbid') || message.includes('bid')) {
    return '/bidding-status';
  }

  if (message.includes('order') || message.includes('checkout')) {
    return '/checkout';
  }

  return null;
};

const fetchNotifications = async () => {
  if (!isAuthenticated) {
    notifications.value = [];
    unreadCount.value = 0;
    return;
  }

  try {
    const response = await fetch('/api/notifications', {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (response.status === 401) {
      notifications.value = [];
      unreadCount.value = 0;
      return;
    }

    if (response.ok) {
      const data = await response.json();
      notifications.value = data.notifications || [];
      unreadCount.value = data.unreadCount || 0;
      emit('unread-count-updated', unreadCount.value);
    }
  } catch (error) {
    console.error('Error fetching notifications:', error);
  }
};

const markAsRead = async (notification) => {
  if (notification.read) return true;

  try {
    const response = await fetch(`/api/notifications/${notification.id}/read`, {
      method: 'PATCH',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    });

    if (response.ok) {
      notification.read = true;
      unreadCount.value = Math.max(0, unreadCount.value - 1);
      emit('unread-count-updated', unreadCount.value);
      return true;
    }
  } catch (error) {
    console.error('Error marking notification as read:', error);
  }

  return false;
};

const handleNotificationClick = async (notification) => {
  await markAsRead(notification);

  const actionUrl = inferActionUrl(notification);

  emit('close');

  if (actionUrl) {
    router.visit(actionUrl);
  }
};

const markAllAsRead = async () => {
  try {
    const response = await fetch('/api/notifications/mark-all-as-read', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    });

    if (response.ok) {
      notifications.value.forEach((notification) => {
        notification.read = true;
      });
      unreadCount.value = 0;
      emit('unread-count-updated', 0);
    }
  } catch (error) {
    console.error('Error marking all as read:', error);
  }
};

const formatTime = (dateString) => {
  const date = new Date(dateString);
  const now = new Date();
  const difference = now - date;

  const seconds = Math.floor(difference / 1000);
  const minutes = Math.floor(seconds / 60);
  const hours = Math.floor(minutes / 60);
  const days = Math.floor(hours / 24);

  if (days > 0) return `${days}d ago`;
  if (hours > 0) return `${hours}h ago`;
  if (minutes > 0) return `${minutes}m ago`;
  return 'just now';
};

onMounted(() => {
  fetchNotifications();
});
</script>
