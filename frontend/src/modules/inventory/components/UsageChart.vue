<template>
  <section class="card p-5 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="font-semibold">Dispensed ({{ unit }})</h2>
      <select v-model="by" aria-label="Period" class="h-9 cursor-pointer rounded-md border border-slate-500 bg-white px-2 focus:outline-2 focus:outline-brand-600">
        <option value="day">Each day, last 30 days</option>
        <option value="week">Each week, last 12 weeks</option>
      </select>
    </div>
    <p v-if="loadError" role="alert" class="mt-4 text-red-800">{{ loadError }}</p>
    <p v-else-if="!usage" role="status" class="mt-4 text-slate-600">Loading usage…</p>
    <p v-else-if="highest === 0" class="mt-4 text-slate-600">Nothing was dispensed in this period.</p>
    <template v-else>
      <p class="mt-3 h-5 text-slate-700" aria-hidden="true">{{ pointed ? `${period(pointed)}: ${pointed.quantity}` : `Highest: ${highest}` }}</p>
      <!-- The table below has the same numbers for a screen reader. -->
      <div class="mt-2 border-b border-slate-400" aria-hidden="true" @mouseleave="pointed = null">
        <div class="flex h-32 items-end gap-0.5 border-t border-dashed border-slate-200">
          <div v-for="row in usage" :key="row.from" class="flex h-full min-w-0 flex-1 items-end justify-center" @mouseenter="pointed = row">
            <div
              class="w-full max-w-6 rounded-t"
              :class="row === pointed ? 'bg-brand-700' : 'bg-brand-600'"
              :style="{ height: `${(row.quantity / highest) * 100}%`, minHeight: row.quantity ? '2px' : 0 }"
            />
          </div>
        </div>
      </div>
      <div class="mt-1 flex justify-between text-slate-600" aria-hidden="true">
        <span>{{ formatDate(usage[0].from) }}</span><span>{{ formatDate(usage.at(-1).to) }}</span>
      </div>
      <details class="mt-3">
        <summary class="text-link w-fit cursor-pointer">Show as table</summary>
        <div class="mt-2 max-h-64 overflow-y-auto">
          <table class="data-table">
            <thead><tr><th scope="col">{{ by === 'day' ? 'Day' : 'Week' }}</th><th scope="col">Dispensed</th></tr></thead>
            <tbody>
              <tr v-for="row in usage" :key="row.from"><td>{{ period(row) }}</td><td>{{ row.quantity }}</td></tr>
            </tbody>
          </table>
        </div>
      </details>
    </template>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { formatDate } from '@/utils/format';

const props = defineProps({ medicineId: { type: String, required: true }, unit: { type: String, required: true } });

const by = ref('day');
const usage = ref(null);
const loadError = ref('');
const pointed = ref(null);
const highest = computed(() => Math.max(...usage.value.map(({ quantity }) => quantity)));

const period = ({ from, to }) => (from === to ? formatDate(from) : `${formatDate(from)} to ${formatDate(to)}`);

watch(
  () => [props.medicineId, by.value],
  async ([id, chosen]) => {
    loadError.value = '';
    try {
      const { data } = await inventoryService.usage(id, chosen);
      // An older, slower answer must not replace a newer one.
      if (id !== props.medicineId || chosen !== by.value) return;
      pointed.value = null;
      usage.value = data.data.usage;
    } catch {
      loadError.value = 'Usage could not be loaded.';
    }
  },
  { immediate: true },
);
</script>
