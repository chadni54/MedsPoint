<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Delivery requests</h1>
      <p class="mt-1 text-sm text-slate-600">Every delivery request comes from one order with a ready package.</p>
    </div>
    <RouterLink v-if="canCreate" :to="{ name: 'delivery-add' }" class="btn-primary">+ Create delivery request</RouterLink>
  </header>

  <ListTabs :tabs="TABS" :open="list.tab" :counts="counts" @open="openTab" />

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by request ID, order ID, patient or phone number"
      aria-label="Search by request ID, order ID, patient or phone number"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-if="!list.tab" v-model="list.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.type" aria-label="Delivery type" :class="FILTER">
      <option value="">Type: All</option>
      <option v-for="(label, value) in TYPES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.period" aria-label="Delivery date" :class="FILTER">
      <option value="">Delivery date: All</option>
      <option v-for="(label, value) in PERIODS" :key="value" :value="value">{{ label }}</option>
    </select>
  </form>

  <SelectionBar v-if="canAssign" class="mt-4" :selected="selection.chosen.value" @clear="selection.clear" @assign="assignChosen" />

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <template v-if="list.hasFilters() || counts.all > 0">
      <p class="font-semibold">No delivery requests found</p>
      <p class="mt-1 text-sm text-slate-600">Check the request ID or order ID, or clear the filters.</p>
      <button v-if="list.hasFilters()" type="button" class="btn-outline mt-5" @click="list.clearFilters()">Clear filters</button>
    </template>
    <template v-else>
      <p class="font-semibold">No delivery requests yet</p>
      <p class="mt-1 text-sm text-slate-600">Create one when an order is packed.</p>
    </template>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr>
          <th v-if="canAssign" scope="col"><SelectBox label="Select all deliveries that need a rider" :checked="selection.hasAll.value" :disabled="!selection.selectable.value.length" @change="selection.toggleAll" /></th>
          <th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th>
        </tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="delivery in deliveries" :key="delivery.id">
          <td v-if="canAssign">
            <SelectBox v-if="selection.canSelect(delivery)" :label="`Select ${delivery.request_code}`" :checked="selection.has(delivery)" @change="selection.toggle(delivery)" />
          </td>
          <td class="whitespace-nowrap">
            <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="text-link">{{ delivery.request_code }}</RouterLink>
          </td>
          <td>{{ delivery.patient.full_name }}<span class="block text-slate-600">{{ delivery.patient.patient_code }}</span></td>
          <td class="whitespace-nowrap">{{ delivery.order.order_code }}</td>
          <td class="whitespace-nowrap">{{ TYPES[delivery.delivery_type] }}</td>
          <td class="whitespace-nowrap">{{ formatDayOf(delivery.created_at) }}</td>
          <td><DeliveryDate :delivery="delivery" /></td>
          <td>{{ riderOf(delivery) }}</td>
          <td><DeliveryStatus :status="delivery.status" :rider-cancelled="Boolean(delivery.rider_cancelled)" /></td>
          <td>
            <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="btn-outline">View<span class="sr-only"> {{ delivery.request_code }}</span></RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading delivery requests…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAssignSelectionStore } from '@/modules/schedule/stores/assignSelection';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeliveryDate from '@/modules/deliveries/components/DeliveryDate.vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { PERIODS, STATUSES, TABS, TYPES, riderOf } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { useDeliveryListStore } from '@/modules/deliveries/stores/deliveryList';
import SelectBox from '@/modules/schedule/components/SelectBox.vue';
import SelectionBar from '@/modules/schedule/components/SelectionBar.vue';
import { useSelection } from '@/modules/schedule/composables';
import { formatDayOf } from '@/utils/format';

const COLUMNS = ['Request ID', 'Patient', 'Order ID', 'Type', 'Created on', 'Delivery date', 'Rider', 'Status', 'Action'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const router = useRouter();
const authStore = useAuthStore();
const list = useDeliveryListStore();
list.openFor(authStore.user.id);

const deliveries = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
// Choosing the patient on the form needs the patient search.
const canCreate = computed(() => authStore.can('deliveries.edit') && authStore.can('patients.view'));

const canAssign = computed(() => authStore.can('deliveries.assign'));
const selection = useSelection(deliveries);

function assignChosen() {
  useAssignSelectionStore().choose(selection.chosen.value, { name: 'deliveries' });
  router.push({ name: 'schedule-assign' });
}

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await deliveryService.search(list.query());
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ deliveries: deliveries.value, counts: counts.value, meta: meta.value } = data.data);
    if (deliveries.value.length === 0 && list.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Delivery requests could not be loaded. Try again.';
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
  () => [list.filters.status, list.filters.type, list.filters.period],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
