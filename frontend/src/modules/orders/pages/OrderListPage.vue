<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Orders</h1>
      <p class="mt-1 text-sm text-slate-600">Prescriptions entered from RXWeb, from received to delivered.</p>
    </div>
    <RouterLink v-if="authStore.can('orders.edit')" :to="{ name: 'order-add' }" class="btn-primary">+ Enter order</RouterLink>
  </header>

  <nav aria-label="Stage" class="mt-6 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
    <button
      v-for="(label, tab) in TABS"
      :key="tab"
      type="button"
      class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
      :class="tab === list.tab ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
      :aria-current="tab === list.tab ? 'true' : undefined"
      @click="openTab(tab)"
    >
      {{ label }}<template v-if="counts"> ({{ counts[tab || 'all'] }})</template>
    </button>
  </nav>

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by order ID, RXWeb ref, patient or medicine"
      aria-label="Search by order ID, RXWeb ref, patient or medicine"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-if="!list.tab" v-model="list.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.source" aria-label="How it came" :class="FILTER">
      <option value="">How it came: All</option>
      <option v-for="(label, value) in SOURCES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.days" aria-label="Date" title="Orders that are not delivered yet always show" :class="FILTER">
      <option value="">Date: All</option>
      <option v-for="(label, value) in PERIODS" :key="value" :value="value">Date: {{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError || actionError" class="mt-6">
    {{ loadError || actionError }}
    <button v-if="loadError" type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">No orders found</p>
    <p class="mt-1 text-sm text-slate-600">Check the order ID or RXWeb ref, or clear the filters.</p>
    <button type="button" class="btn-outline mt-5" @click="list.clearFilters()">Clear filters</button>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th><th scope="col">{{ isWorkList ? 'Stock' : 'Status' }}</th><th scope="col">Action</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="order in orders" :key="order.id">
          <td class="whitespace-nowrap">
            <RouterLink :to="{ name: 'order', params: { id: order.id } }" class="text-link">{{ order.order_code }}</RouterLink>
          </td>
          <td>{{ order.patient.full_name }}</td>
          <td class="whitespace-nowrap">{{ order.rxweb_order_ref }}</td>
          <td>{{ medicineSummary(order) }}</td>
          <td>{{ SOURCES[order.source] }}</td>
          <td class="whitespace-nowrap">{{ formatDayOf(order.entered_at) }}</td>
          <td><OrderStatus :status="isWorkList ? (order.is_short ? 'not_enough_stock' : 'in_stock') : order.status" /></td>
          <td>
            <button v-if="canStart(order)" type="button" class="btn-primary whitespace-nowrap" :disabled="startingId !== null" @click="start(order)">
              {{ startingId === order.id ? 'Starting…' : 'Start dispensing' }}<span class="sr-only"> {{ order.order_code }}</span>
            </button>
            <RouterLink v-else :to="{ name: 'order', params: { id: order.id } }" class="btn-outline">
              {{ order.status === 'dispensing' && canDispense ? 'Continue' : 'View' }}<span class="sr-only"> {{ order.order_code }}</span>
            </RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading orders…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
  <p v-if="meta?.total && isWorkList" class="mt-2 text-sm text-slate-600">Oldest orders first.</p>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import OrderStatus from '@/modules/orders/components/OrderStatus.vue';
import { PERIODS, SOURCES, STATUSES, TABS, medicineSummary } from '@/modules/orders/labels';
import { orderService } from '@/modules/orders/services/orderService';
import { useOrderListStore } from '@/modules/orders/stores/orderList';
import { formatDayOf } from '@/utils/format';

const COLUMNS = ['Order ID', 'Patient', 'RXWeb ref', 'Medicines', 'How it came', 'Entered on'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const router = useRouter();
const authStore = useAuthStore();
const list = useOrderListStore();
list.openFor(authStore.user.id);

// The dashboard opens a tab with ?tab=to_dispense.
const { tab: startTab } = useRoute().query;
if (startTab in TABS) {
  list.tab = startTab;
  list.page = 1;
}

const orders = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
const actionError = ref('');
const startingId = ref(null);
// The tab that the rows belong to. The open tab changes before its rows arrive.
const shownTab = ref(list.tab);
const isWorkList = computed(() => shownTab.value === 'to_dispense');
const canDispense = computed(() => authStore.can('orders.dispense'));
const canStart = (order) => order.status === 'received' && !order.is_short && canDispense.value;

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  const query = list.query();
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await orderService.search(query);
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ orders: orders.value, counts: counts.value, meta: meta.value } = data.data);
    shownTab.value = query.tab ?? '';
    if (orders.value.length === 0 && list.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Orders could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  list.page = page;
  load();
}

function openTab(tab) {
  list.tab = tab;
  actionError.value = '';
  openPage(1);
}

async function start(order) {
  startingId.value = order.id;
  actionError.value = '';
  try {
    await orderService.startDispensing(order.id);
    await router.push({ name: 'order', params: { id: order.id } });
  } catch (error) {
    // Somebody else started it, or took the stock. The new rows show that.
    actionError.value = `${order.order_code}: ${error.message}`;
    load();
  } finally {
    startingId.value = null;
  }
}

watch(
  () => list.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => [list.filters.status, list.filters.source, list.filters.days],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
