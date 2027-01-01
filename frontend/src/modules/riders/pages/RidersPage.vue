<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Riders</h1>
      <p class="mt-1 text-sm text-slate-600">In-house and freelance riders who deliver for Medspoint.</p>
    </div>
    <RouterLink :to="{ name: 'rider-add' }" class="btn-primary">+ Add rider</RouterLink>
  </header>

  <ListTabs label="Status" :tabs="RIDER_TABS" :open="store.tab" :counts="counts" @open="openTab" />

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="store.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by rider name, rider ID or contact number"
      aria-label="Search by rider name, rider ID or contact number"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="store.filters.type" aria-label="Rider type" class="h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600">
      <option value="">Rider type: All</option>
      <option v-for="(label, value) in RIDER_TYPES" :key="value" :value="value">{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <template v-if="store.hasFilters() || counts.all > 0">
      <p class="font-semibold">No riders found</p>
      <p class="mt-1 text-sm text-slate-600">Check the rider name or rider ID, or clear the filters.</p>
      <button v-if="store.hasFilters()" type="button" class="btn-outline mt-5" @click="store.clearFilters()">Clear filters</button>
    </template>
    <template v-else>
      <p class="font-semibold">No riders yet</p>
      <p class="mt-1 text-sm text-slate-600">Add the first rider.</p>
    </template>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="rider in riders" :key="rider.id">
          <td class="whitespace-nowrap">{{ rider.rider_code }}</td>
          <td>{{ rider.full_name }}</td>
          <td class="whitespace-nowrap">{{ formatMobile(rider.phone) }}</td>
          <td>{{ RIDER_TYPES[rider.rider_type] }}</td>
          <td>
            <span v-if="rider.pin_status === 'locked'" class="inline-flex items-center gap-1 font-medium text-red-800"><ExclamationTriangleIcon class="h-4 w-4" aria-hidden="true" />Locked</span>
            <template v-else>{{ PIN_STATUSES[rider.pin_status] }}</template>
          </td>
          <td>{{ rider.deliveries_today }}</td>
          <td><GreyBadge>{{ RIDER_STATUSES[rider.status] }}</GreyBadge></td>
          <td><RouterLink :to="{ name: 'rider', params: { id: rider.id } }" class="btn-outline">View<span class="sr-only"> {{ rider.full_name }}</span></RouterLink></td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading riders…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { PIN_STATUSES, RIDER_STATUSES, RIDER_TABS, RIDER_TYPES } from '@/modules/riders/labels';
import { riderService } from '@/modules/riders/services/riderService';
import { useRidersPageStore } from '@/modules/riders/stores/ridersPage';
import { formatMobile } from '@/utils/format';

const COLUMNS = ['Rider ID', 'Rider name', 'Contact number', 'Rider type', 'PIN', 'Deliveries today', 'Status', 'Action'];
const TYPING_PAUSE = 300;

const store = useRidersPageStore();
store.openFor(useAuthStore().user.id);

const riders = ref([]);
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
    const { data } = await riderService.search(store.query());
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ riders: riders.value, counts: counts.value, meta: meta.value } = data.data);
    if (riders.value.length === 0 && store.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Riders could not be loaded. Try again.';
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
  () => store.filters.type,
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
