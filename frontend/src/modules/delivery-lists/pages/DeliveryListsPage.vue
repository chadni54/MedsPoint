<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Delivery lists</h1>
      <p class="mt-1 text-sm text-slate-600">Group ready deliveries by type and date, then assign a rider.</p>
    </div>
    <RouterLink v-if="canAssign" :to="{ name: 'delivery-list-add' }" class="btn-primary">+ Create delivery list</RouterLink>
  </header>

  <ListTabs label="Delivery type" :tabs="LIST_TABS" :open="store.tab" :counts="counts" @open="openTab" />

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="store.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by list ID, request ID or rider"
      aria-label="Search by list ID, request ID or rider"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <input v-model="store.filters.date" type="date" aria-label="Delivery date" title="Delivery date" :class="FILTER" />
    <select v-model="store.filters.rider_id" aria-label="Rider" :class="FILTER">
      <option value="">Rider: All</option>
      <option v-for="rider in riders" :key="rider.id" :value="rider.id">{{ rider.full_name }}</option>
    </select>
    <select v-model="store.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, value) in LIST_STATUSES" :key="value" :value="value">{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <template v-if="store.hasFilters() || counts.all > 0">
      <p class="font-semibold">No delivery lists found</p>
      <p class="mt-1 text-sm text-slate-600">Check the list ID or rider, or clear the filters.</p>
      <button v-if="store.hasFilters()" type="button" class="btn-outline mt-5" @click="store.clearFilters()">Clear filters</button>
    </template>
    <template v-else>
      <p class="font-semibold">No delivery lists yet</p>
      <p class="mt-1 text-sm text-slate-600">Create one when packages are ready.</p>
    </template>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="list in lists" :key="list.id">
          <td class="whitespace-nowrap"><RouterLink :to="{ name: 'delivery-list', params: { id: list.id } }" class="text-link">{{ list.list_code }}</RouterLink></td>
          <td class="whitespace-nowrap">{{ TYPES[list.delivery_type] }}</td>
          <td class="whitespace-nowrap">{{ formatDate(list.delivery_date) }}</td>
          <td>{{ list.delivery_count }}</td>
          <td>{{ ridersText(list.riders) }}</td>
          <td>
            <DeliveryStatus :status="list.status" />
            <span v-if="list.failed_count" class="ml-2 whitespace-nowrap text-red-800">{{ list.failed_count }} failed</span>
          </td>
          <td>
            <RouterLink v-if="canAssign && list.status === 'scheduled' && list.delivery_date >= today" :to="{ name: 'schedule-assign', query: { list: list.id } }" class="btn-primary whitespace-nowrap">Assign rider<span class="sr-only"> to {{ list.list_code }}</span></RouterLink>
            <RouterLink v-else :to="{ name: 'delivery-list', params: { id: list.id } }" class="btn-outline">View<span class="sr-only"> {{ list.list_code }}</span></RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading delivery lists…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES } from '@/modules/deliveries/labels';
import { LIST_STATUSES, LIST_TABS, ridersText } from '@/modules/delivery-lists/labels';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { useDeliveryListsPageStore } from '@/modules/delivery-lists/stores/deliveryListsPage';
import { formatDate, ukToday } from '@/utils/format';

const COLUMNS = ['List ID', 'Type', 'Delivery date', 'Deliveries', 'Rider', 'Status', 'Action'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const store = useDeliveryListsPageStore();
store.openFor(authStore.user.id);

const today = ukToday();
const lists = ref([]);
const riders = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
const canAssign = computed(() => authStore.can('deliveries.assign'));

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await deliveryListService.search(store.query());
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ lists: lists.value, riders: riders.value, counts: counts.value, meta: meta.value } = data.data);
    if (lists.value.length === 0 && store.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Delivery lists could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  store.page = page;
  load();
}

function openTab(tab) {
  store.tab = tab;
  openPage(1);
}

watch(
  () => store.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => [store.filters.date, store.filters.rider_id, store.filters.status],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
