<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button :type="type" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-rose-900 to-amber-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:from-rose-800 hover:to-amber-400 focus:bg-rose-900 active:bg-rose-950 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 disabled:opacity-50 transition ease-in-out duration-150">
        <slot />
    </button>
</template>
