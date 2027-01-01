<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Inventory</h1>
      <p class="mt-1 text-sm text-slate-600">
        {{ tab === 'orders' ? 'Medicines to order for the next 14 days. Staff order from the wholesaler outside Medspoint, then enter the stock here.' : 'What is in stock, what repeat patients need next, and what to order.' }}
      </p>
    </div>
    <RouterLink v-if="tab === 'low'" :to="tabRoute('orders')" class="btn-primary">View order list</RouterLink>
    <RouterLink v-else-if="tab !== 'orders' && authStore.can('inventory.adjust')" :to="{ name: 'inventory-settings' }" class="btn-outline">Forecast settings</RouterLink>
  </header>

  <ListTabs label="Show" :tabs="TABS" :open="tab" :counts="counts && { ...counts, orders: counts.low }" @open="router.push(tabRoute($event))" />

  <form v-if="tab === ''" role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by medicine or product ID"
      aria-label="Search by medicine or product ID"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="status" aria-label="Status" class="h-11 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600">
      <option value="">Status: All</option>
      <option v-for="(label, value) in STATUS_FILTERS" :key="value" :value="value">{{ label }}</option>
    </select>
  </form>
  <div v-else-if="tab === 'forecast'" class="mt-4 flex flex-wrap items-center gap-3">
    <RouterLink v-for="choice in FORECAST_DAYS" :key="choice" :to="tabRoute('forecast', choice)" :class="choice === days ? 'btn-primary' : 'btn-outline'" :aria-current="choice === days ? 'true' : undefined">Next {{ choice }} days</RouterLink>
    <p class="text-sm text-slate-600">Counted from the next due date of every active repeat patient.</p>
  </div>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <ErrorBox v-if="tab === 'low' && counts?.low" class="mt-4">
    <div>
      <p class="font-semibold">{{ counts.low === 1 ? '1 medicine is' : `${counts.low} medicines are` }} low in stock</p>
      <p class="font-normal">Current stock is below 14 days of repeat demand plus the safety buffer. Order {{ counts.low === 1 ? 'it' : 'them' }} in time.</p>
    </div>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">{{ emptyTitle }}</p>
    <template v-if="hasFilters">
      <p class="mt-1 text-sm text-slate-600">Check the spelling, or clear the filters.</p>
      <button type="button" class="btn-outline mt-5" @click="clearFilters">Clear filters</button>
    </template>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in columns" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="medicine in medicines" :key="medicine.id">
          <td class="min-w-40 font-medium">{{ medicine.label }}<span v-if="productOf(medicine)" class="block font-normal text-slate-600">{{ productOf(medicine) }}</span></td>
          <template v-if="tab === 'forecast'">
            <template v-if="medicine.forecast">
              <td>{{ medicine.forecast.patients }}</td>
              <td>{{ medicine.forecast.boxes }}</td>
              <td>{{ medicine.forecast.buffer }}</td>
              <td>{{ medicine.forecast.total }}</td>
            </template>
            <td v-else colspan="4" class="text-slate-600">Add the pack size to see this.</td>
            <td class="whitespace-nowrap">{{ stock(medicine) }}</td>
            <td class="font-medium whitespace-nowrap">{{ medicine.forecast ? toOrder(medicine.forecast) : '—' }}</td>
            <td>
              <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'inventory-patients-due', params: { id: medicine.id }, query: { days } }" class="btn-outline">View<span class="sr-only"> patients due for {{ medicine.label }}</span></RouterLink>
            </td>
          </template>
          <template v-else-if="tab === 'orders'">
            <td>{{ medicine.pack_size ?? '—' }}</td>
            <td class="whitespace-nowrap">{{ stock(medicine) }}</td>
            <td class="whitespace-nowrap">{{ boxes(medicine.demand.total) }}</td>
            <td class="font-medium whitespace-nowrap">{{ toOrder(medicine.demand) }}</td>
            <td>
              <RouterLink v-if="canEdit" :to="{ name: 'inventory-update', params: { id: medicine.id } }" class="btn-outline whitespace-nowrap">Enter stock<span class="sr-only"> of {{ medicine.label }}</span></RouterLink>
            </td>
          </template>
          <template v-else>
            <td>{{ stock(medicine) }}</td>
            <td>{{ medicine.demand?.boxes ?? '—' }}</td>
            <td>{{ medicine.demand?.buffer ?? '—' }}</td>
            <td>{{ medicine.demand?.total ?? '—' }}</td>
            <td><StockBadges :medicine="medicine" /></td>
            <td>{{ medicine.last_change ? formatDate(medicine.last_change.on) : '—' }}</td>
            <td>
              <div class="flex gap-2">
                <RouterLink :to="{ name: 'inventory-medicine', params: { id: medicine.id } }" class="btn-outline">View<span class="sr-only"> {{ medicine.label }}</span></RouterLink>
                <RouterLink v-if="canEdit" :to="{ name: 'inventory-update', params: { id: medicine.id } }" class="btn-outline">Update<span class="sr-only"> {{ medicine.label }}</span></RouterLink>
              </div>
            </td>
          </template>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading inventory…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import StockBadges from '@/modules/inventory/components/StockBadges.vue';
import { FORECAST_DAYS, STATUS_FILTERS, TABS, boxes, inBoxes, productOf, toOrder } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { formatDate } from '@/utils/format';

const TYPING_PAUSE = 300;

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const canEdit = computed(() => authStore.can('inventory.edit'));

// Something else in the address opens the first tab.
const tab = computed(() => (Object.hasOwn(TABS, route.query.tab ?? '') ? (route.query.tab ?? '') : ''));
const days = computed(() => FORECAST_DAYS.find((choice) => String(choice) === route.query.days) ?? FORECAST_DAYS[0]);
const tabRoute = (name, forecastDays = null) => ({ name: 'inventory', query: { ...(name && { tab: name }), ...(forecastDays && { days: forecastDays }) } });

const search = ref('');
const status = ref('');
const page = ref(1);
const medicines = ref([]);
const counts = ref(null);
const buffer = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');

const hasFilters = computed(() => tab.value === '' && Boolean(status.value || search.value.trim()));
const emptyTitle = computed(() => {
  if (hasFilters.value) return 'No medicines found';
  return { low: 'No medicines are low in stock.', orders: 'Nothing to order for the next 14 days.' }[tab.value] ?? 'No medicines yet';
});
const columns = computed(() => {
  const bufferColumn = `Safety buffer${buffer.value ? ` ${buffer.value}%` : ''}`;
  if (tab.value === 'forecast') return ['Medicine', 'Patients due', 'Boxes needed', bufferColumn, 'Total needed', 'Current stock', 'To order', 'Action'];
  if (tab.value === 'orders') return ['Medicine', 'Pack size', 'Current stock', 'Needed with buffer', 'To order', 'Action'];
  return ['Medicine', 'Current stock', 'Needed in 14 days', bufferColumn, 'Total needed', 'Status', 'Last updated', 'Action'];
});
const stock = (medicine) => inBoxes(medicine.stock_quantity, medicine);

let latestRequest = 0;
let typingTimer = null;

function ask() {
  if (tab.value === 'forecast') return inventoryService.forecast({ days: days.value, page: page.value });
  if (tab.value) return inventoryService.list({ status: 'low', page: page.value });
  return inventoryService.list({ search: search.value.trim() || null, status: status.value || null, page: page.value });
}

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';
  try {
    const { data } = await ask();
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ medicines: medicines.value, counts: counts.value, meta: meta.value, safety_buffer_percent: buffer.value } = data.data);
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
  status.value = '';
  search.value = '';
}

watch(
  [tab, days],
  () => {
    // The rows of another tab have other columns.
    medicines.value = [];
    meta.value = null;
    openPage(1);
  },
  { immediate: true },
);
watch(status, () => openPage(1));
watch(search, () => {
  clearTimeout(typingTimer);
  typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
});
onBeforeUnmount(() => clearTimeout(typingTimer));
</script>
