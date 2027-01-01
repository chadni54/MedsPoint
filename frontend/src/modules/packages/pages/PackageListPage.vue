<template>
  <header>
    <h1 class="text-2xl font-semibold">Packages</h1>
    <p class="mt-1 text-sm text-slate-600">Pack each dispensed order, attach the barcode and mark the package ready.</p>
  </header>

  <ListTabs :tabs="TABS" :open="list.tab" :counts="counts" @open="openTab" />

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by package ID, order ID or patient"
      aria-label="Search by package ID, order ID or patient. You can also scan a barcode."
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-if="!list.tab" v-model="list.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.days" aria-label="Date" title="Packages that are not delivered yet always show" :class="FILTER">
      <option value="">Date: All</option>
      <option v-for="(label, value) in PERIODS" :key="value" :value="value">Date: {{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">No packages found</p>
    <p class="mt-1 text-sm text-slate-600">Check the package ID or order ID, or clear the filters.</p>
    <button type="button" class="btn-outline mt-5" @click="list.clearFilters()">Clear filters</button>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="row in packages" :key="row.order.id">
          <td class="whitespace-nowrap">
            <RouterLink v-if="row.id" :to="{ name: 'package', params: { id: row.id } }" class="text-link">{{ row.package_code }}</RouterLink>
            <template v-else>—</template>
          </td>
          <td class="whitespace-nowrap">
            <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: row.order.id } }" class="text-link">{{ row.order.order_code }}</RouterLink>
            <template v-else>{{ row.order.order_code }}</template>
          </td>
          <td>{{ row.patient.full_name }}</td>
          <td class="whitespace-nowrap">
            <RouterLink v-if="row.delivery && authStore.can('deliveries.view')" :to="{ name: 'delivery', params: { id: row.delivery.id } }" class="text-link">{{ row.delivery.request_code }}</RouterLink>
            <template v-else>{{ row.delivery?.request_code ?? '—' }}</template>
          </td>
          <td><OrderStatus :status="row.status" /></td>
          <td class="whitespace-nowrap">{{ row.ready_at ? formatDateTime(row.ready_at) : '—' }}</td>
          <td class="whitespace-nowrap">
            <template v-if="row.status === 'to_pack'">
              <RouterLink v-if="authStore.can('orders.dispense')" :to="packLink(row.order.id)" class="btn-primary">Pack order<span class="sr-only"> {{ row.order.order_code }}</span></RouterLink>
            </template>
            <RouterLink v-else-if="row.status === 'ready' && !row.delivery && authStore.can('deliveries.edit')" :to="deliveryLink(row)" class="btn-outline">Create delivery request<span class="sr-only"> for {{ row.package_code }}</span></RouterLink>
            <RouterLink v-else :to="{ name: 'package', params: { id: row.id } }" class="btn-outline">View<span class="sr-only"> {{ row.package_code }}</span></RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading packages…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import OrderStatus from '@/modules/orders/components/OrderStatus.vue';
import { PERIODS } from '@/modules/orders/labels';
import { STATUSES, TABS, deliveryLink, packLink } from '@/modules/packages/labels';
import { packageService } from '@/modules/packages/services/packageService';
import { usePackageListStore } from '@/modules/packages/stores/packageList';
import { formatDateTime } from '@/utils/format';

const COLUMNS = ['Package ID', 'Order ID', 'Patient', 'Delivery request', 'Status', 'Ready on', 'Action'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const list = usePackageListStore();
list.openFor(authStore.user.id);

const packages = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await packageService.search(list.query());
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ packages: packages.value, counts: counts.value, meta: meta.value } = data.data);
    if (packages.value.length === 0 && list.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Packages could not be loaded. Try again.';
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
  openPage(1);
}

watch(
  () => list.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => [list.filters.status, list.filters.days],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
