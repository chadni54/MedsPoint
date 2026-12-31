<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">GP requests</h1>
      <p class="mt-1 text-sm text-slate-600">Repeat prescription requests from the website, BeWell app and pharmacy staff.</p>
    </div>
    <RouterLink v-if="authStore.can('gp_requests.edit')" :to="{ name: 'gp-request-choose-patient' }" class="btn-primary">+ New GP request</RouterLink>
  </header>

  <nav aria-label="Status" class="mt-6 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
    <button
      v-for="(label, status) in TABS"
      :key="status"
      type="button"
      class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
      :class="status === list.tab ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
      :aria-current="status === list.tab ? 'true' : undefined"
      @click="openTab(status)"
    >
      {{ label }}<template v-if="counts"> ({{ counts[status || 'all'] }})</template>
    </button>
  </nav>

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="load">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by patient, request ID or medicine"
      aria-label="Search by patient, request ID or medicine"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="list.filters.gp" aria-label="GP" :class="FILTER">
      <option value="">GP: All</option>
      <optgroup v-for="surgery in surgeries" :key="surgery.id" :label="surgery.name">
        <option :value="`surgery:${surgery.id}`">All of {{ surgery.name }}</option>
        <option v-for="gp in surgery.gps" :key="gp.id" :value="`gp:${gp.id}`">{{ gp.full_name }}</option>
      </optgroup>
    </select>
    <select v-model="list.filters.source" aria-label="Order from" :class="FILTER">
      <option value="">Order from: All</option>
      <option v-for="(label, value) in SOURCES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.days" aria-label="Date" title="Requests that are not decided yet always show" :class="FILTER">
      <option value="">Date: All</option>
      <option v-for="(label, value) in PERIODS" :key="value" :value="value">Date: {{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in columns" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="request in requests" :key="request.id">
          <td class="whitespace-nowrap">
            <RouterLink :to="{ name: 'gp-request', params: { id: request.id } }" class="text-link">{{ request.request_code }}</RouterLink>
          </td>
          <td>{{ request.patient.full_name }}</td>
          <td v-if="!isSentTab">{{ SOURCES[request.source] ?? '—' }}</td>
          <td>{{ medicineSummary(request) }}</td>
          <td>{{ gpName(request) }}</td>
          <template v-if="isSentTab">
            <td>{{ SEND_METHODS[request.send_method] }}</td>
            <td class="whitespace-nowrap">{{ formatDate(request.sent_on) }}</td>
            <td class="whitespace-nowrap">{{ daysWaiting(request.days_waiting) }}</td>
          </template>
          <template v-else>
            <td class="whitespace-nowrap">{{ formatDayOf(request.requested_at) }}</td>
            <td><RequestStatus :request="request" /></td>
          </template>
          <td><NextAction :request="request" /></td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading GP requests…</p>
    <div v-if="meta?.total === 0 && !loading" role="status" class="border-t border-slate-200 px-6 py-12 text-center">
      <p class="font-semibold">No GP requests found</p>
      <p class="mt-1 text-sm text-slate-600">Try another tab, or change the search and filters.</p>
      <button type="button" class="btn-outline mt-5" @click="list.clearFilters()">Clear filters</button>
    </div>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
  <p v-if="meta?.total && HINTS[shownTab]" class="mt-2 text-sm text-slate-600">{{ HINTS[shownTab] }}</p>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import NextAction from '@/modules/gp-requests/components/NextAction.vue';
import RequestStatus from '@/modules/gp-requests/components/RequestStatus.vue';
import { PERIODS, SEND_METHODS, SOURCES, STATUSES, daysWaiting, gpName, medicineSummary } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { useGpRequestListStore } from '@/modules/gp-requests/stores/gpRequestList';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { formatDate, formatDayOf } from '@/utils/format';

const TABS = { '': 'All', ...STATUSES };
const COLUMNS = ['Request ID', 'Patient', 'Order from', 'Medicines', 'GP', 'Requested on', 'Status', 'Action'];
const SENT_COLUMNS = ['Request ID', 'Patient', 'Medicines', 'GP', 'Sent by', 'Sent on', 'Waiting', 'Action'];
const HINTS = { pending: 'Oldest requests should be sent first.', sent: 'Longest wait first.' };
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const list = useGpRequestListStore();
list.openFor(authStore.user.id);

const requests = ref([]);
const counts = ref(null);
const meta = ref(null);
const surgeries = ref([]);
const loading = ref(false);
const loadError = ref('');
// The tab that the rows belong to. The open tab changes before its rows arrive.
const shownTab = ref(list.tab);
const isSentTab = computed(() => shownTab.value === 'sent');
const columns = computed(() => (isSentTab.value ? SENT_COLUMNS : COLUMNS));

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  const query = list.query();
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await gpRequestService.search(query);
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ gp_requests: requests.value, counts: counts.value, meta: meta.value } = data.data);
    shownTab.value = query.status ?? '';
    if (requests.value.length === 0 && list.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'GP requests could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  list.page = page;
  load();
}

function openTab(status) {
  list.tab = status;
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
  () => [list.filters.gp, list.filters.source, list.filters.days],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));

onMounted(async () => {
  load();
  try {
    surgeries.value = (await gpSurgeryService.all()).data.data.gp_surgeries;
  } catch {
    // The list works without the GP filter.
  }
});
</script>
