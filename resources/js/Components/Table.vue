<script setup>
defineProps({
  columns: {
    type: Array,
    required: true,
  },
  rows: {
    type: Array,
    default: () => [],
  },
  emptyText: {
    type: String,
    default: 'No records found.',
  },
});
</script>

<template>
  <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
          <tr>
            <th v-for="column in columns" :key="column.key" class="px-5 py-4 text-left text-xs font-black uppercase tracking-[0.22em] text-slate-500">
              {{ column.label }}
            </th>
            <th class="px-5 py-4 text-left text-xs font-black uppercase tracking-[0.22em] text-slate-500">
              Actions
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-if="!rows.length">
            <td :colspan="columns.length + 1" class="px-5 py-10 text-center text-sm text-slate-500">
              {{ emptyText }}
            </td>
          </tr>
          <tr v-for="row in rows" :key="row.id" class="align-top">
            <td v-for="column in columns" :key="column.key" class="px-5 py-4 text-sm text-slate-700">
              <slot :name="`cell-${column.key}`" :row="row">
                {{ row[column.key] }}
              </slot>
            </td>
            <td class="px-5 py-4 text-sm">
              <slot name="actions" :row="row"></slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
