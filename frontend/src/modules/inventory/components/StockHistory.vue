<template>
  <section>
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h2 class="font-semibold">Stock changes</h2>
      <div class="flex flex-wrap gap-3 text-sm">
        <select v-model="filters.kind" aria-label="Change" :class="FILTER">
          <option value="">Change: All</option>
          <option v-for="(label, value) in KINDS" :key="value" :value="value">{{ label }}</option>
        </select>
        <label class="flex items-center gap-2">From <input v-model="filters.from" type="date" :class="FILTER" /></label>
        <label class="flex items-center gap-2">To <input v-model="filters.to" type="date" :class="FILTER" /></label>
      </div>
    </div>
    <ErrorBox v-if="loadError" class="mt-3">
      {{ loadError }}
      <button type="button" class="btn-outline" @click="load">Try again</button>
    </ErrorBox>
    <div class="card relative mt-3 overflow-x-auto" :aria-busy="loading">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody :class="loading && 'opacity-60'">
          <tr v-for="row in movements" :key="row.id">
            <td class="whitespace-nowrap">{{ formatDate(row.happened_on) }}<span v-if="formatDayOf(row.created_at) !== formatDate(row.happened_on)" class="block text-slate-600">entered {{ formatDayOf(row.created_at) }}</span></td>
            <td class="whitespace-nowrap">{{ KINDS[row.kind === 'dispensed' ? 'stock_out' : row.kind] }}</td>
            <td class="whitespace-nowrap tabular-nums">{{ row.kind === 'batch_corrected' ? '—' : changeText(row.quantity_change, medicine) }}</td>
            <td class="whitespace-nowrap tabular-nums">{{ inBoxes(row.stock_after, medicine) }}</td>
            <td>{{ row.batch_number || '—' }}</td>
            <td class="min-w-48 break-words">
              <template v-if="row.order">
                Used for orders ·
                <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: row.order.id } }" class="text-link">{{ row.order.order_code }}</RouterLink>
                <template v-else>{{ row.order.order_code }}</template>
              </template>
              <template v-else>{{ [REASONS[row.reason], row.reference, row.note].filter(Boolean).join(' · ') || '—' }}</template>
            </td>
            <td>{{ row.done_by ?? 'Medspoint' }}</td>
          </tr>
        </tbody>
      </table>
      <p v-if="movements.length === 0 && !loadError" role="status" class="border-t border-slate-200 p-8 text-center text-sm text-slate-600">{{ loading ? 'Loading changes…' : 'No changes found' }}</p>
    </div>
    <p v-if="medicine.expired_quantity" class="mt-3 text-sm text-slate-600">“Stock after” counts expired stock too, until it is taken out.</p>
    <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
  </section>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { KINDS, REASONS, changeText, inBoxes } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { formatDate, formatDayOf } from '@/utils/format';

const COLUMNS = ['Date', 'Change', 'Quantity', 'Stock after', 'Batch', 'Note', 'Staff'];
const FILTER = 'h-10 cursor-pointer rounded-md border border-slate-500 bg-white px-2 focus:outline-2 focus:outline-brand-600';

const props = defineProps({ medicine: { type: Object, required: true } });

const authStore = useAuthStore();
const filters = reactive({ kind: '', from: '', to: '' });
const page = ref(1);
const movements = ref([]);
const meta = ref(null);
const loading = ref(true);
const loadError = ref('');
let latestRequest = 0;

async function load() {
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';
  try {
    const params = { kind: filters.kind || null, from: filters.from || null, to: filters.to || null, page: page.value };
    const { data } = await inventoryService.movements(props.medicine.id, params);
    if (request === latestRequest) ({ movements: movements.value, meta: meta.value } = data.data);
  } catch (error) {
    if (request === latestRequest) loadError.value = Object.values(error.errors ?? {})[0]?.[0] ?? 'The stock changes could not be loaded.';
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(number) {
  page.value = number;
  load();
}

watch(filters, () => openPage(1));
onMounted(load);
</script>
