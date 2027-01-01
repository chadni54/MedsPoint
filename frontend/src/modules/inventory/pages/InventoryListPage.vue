<template>
  <header>
    <h1 class="text-2xl font-semibold">Inventory</h1>
    <p class="mt-1 text-sm text-slate-600">Medicines in stock, and when to order more.</p>
  </header>

  <nav aria-label="Show" class="mt-6 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
    <button
      v-for="(label, value) in TABS"
      :key="value"
      type="button"
      class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
      :class="value === tab ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
      :aria-current="value === tab ? 'true' : undefined"
      @click="tab = value"
    >
      {{ label }}<template v-if="counts"> ({{ counts[TAB_COUNTS[value]] }})</template>
    </button>
  </nav>

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by medicine"
      aria-label="Search by medicine"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-if="!tab" v-model="state" aria-label="State" class="h-11 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600">
      <option value="">State: All</option>
      <option v-for="(label, value) in STATES" :key="value" :value="value">{{ label }}<template v-if="counts"> ({{ counts[value] }})</template></option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">{{ hasFilters ? 'No medicines found' : 'No medicines yet' }}</p>
    <p v-if="!hasFilters" class="mt-1 text-sm text-slate-600">An Administrator adds them on the Medicines page.</p>
    <button v-else type="button" class="btn-outline mt-5" @click="clearFilters">Clear filters</button>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="medicine in medicines" :key="medicine.id">
          <td><RouterLink :to="{ name: 'inventory-medicine', params: { id: medicine.id } }" class="text-link">{{ medicine.label }}</RouterLink></td>
          <td class="whitespace-nowrap">{{ medicine.stock_quantity }} {{ medicine.unit }}</td>
          <td>{{ medicine.reorder_level ?? '—' }}</td>
          <td>{{ runsOut(medicine) }}</td>
          <td>{{ suggestion(medicine) }}</td>
          <td><StockState :medicine="medicine" /></td>
          <td>
            <button v-if="authStore.can('inventory.edit')" type="button" class="btn-outline whitespace-nowrap" @click="receiving = medicine">Stock in<span class="sr-only"> {{ medicine.label }}</span></button>
            <RouterLink v-else :to="{ name: 'inventory-medicine', params: { id: medicine.id } }" class="btn-outline">View<span class="sr-only"> {{ medicine.label }}</span></RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading inventory…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
  <p v-if="meta?.total" class="mt-2 text-sm text-slate-600">Dates and suggested orders are estimates from past use.</p>

  <StockInDialog v-if="receiving" :medicine="receiving" @saved="changed" @close="receiving = null" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import StockInDialog from '@/modules/inventory/components/StockInDialog.vue';
import StockState from '@/modules/inventory/components/StockState.vue';
import { STATES, TABS, TAB_COUNTS, runsOut, suggestion } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { useStockAlertsStore } from '@/modules/inventory/stores/stockAlerts';

const COLUMNS = ['Medicine', 'In stock', 'Reorder level', 'Runs out', 'Suggested order', 'State', 'Action'];
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const stockAlerts = useStockAlertsStore();

const tab = ref('');
const state = ref('');
const search = ref('');
const page = ref(1);
const medicines = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
// The medicine that gets new stock.
const receiving = ref(null);
const hasFilters = computed(() => Boolean(tab.value || state.value || search.value.trim()));

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';
  try {
    const { data } = await inventoryService.list({ search: search.value.trim() || null, view: tab.value || state.value || null, page: page.value });
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ medicines: medicines.value, counts: counts.value, meta: meta.value } = data.data);
    if (medicines.value.length === 0 && page.value > meta.value.last_page) openPage(meta.value.last_page);
  } catch {
    if (request === latestRequest) loadError.value = 'Inventory could not be loaded. Try again.';
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(number) {
  page.value = number;
  load();
}

function clearFilters() {
  tab.value = '';
  state.value = '';
  search.value = '';
}

function changed() {
  load();
  stockAlerts.refresh();
}

watch(tab, () => {
  state.value = '';
});
watch([tab, state], () => openPage(1));
watch(search, () => {
  clearTimeout(typingTimer);
  typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
});
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
