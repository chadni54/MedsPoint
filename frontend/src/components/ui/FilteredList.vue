<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">{{ title }}</h1>
      <p class="mt-1 text-sm text-slate-600">{{ description }}</p>
    </div>
    <slot name="action" />
  </header>

  <ListTabs v-if="tabs" label="Status" :tabs="tabs" :open="store.tab" :counts="counts" @open="openTab" />

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="store.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      :placeholder="placeholder"
      :aria-label="placeholder"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-for="select in selects" :key="select.field" v-model="store.filters[select.field]" :aria-label="select.label" :class="FILTER">
      <option value="">{{ select.label }}: All</option>
      <option v-for="[value, label] in select.options" :key="value" :value="value">{{ select.field === 'days' ? 'Date: ' : '' }}{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="meta?.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <template v-if="store.hasFilters()">
      <p class="font-semibold">No {{ items }} found</p>
      <p class="mt-1 text-sm text-slate-600">Check the spelling, or clear the filters.</p>
      <button type="button" class="btn-outline mt-5" @click="store.clearFilters()">Clear filters</button>
    </template>
    <template v-else>
      <p class="font-semibold">No {{ items }}</p>
      <p class="mt-1 text-sm text-slate-600">{{ emptyText }}</p>
    </template>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in columns" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="row in rows" :key="row.id"><slot name="row" :row="row" /></tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading {{ items }}…</p>
  </div>
  <PageButtons v-if="meta?.total" :meta="meta" @change="openPage" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ListTabs from '@/components/ui/ListTabs.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { PERIODS } from '@/modules/orders/labels';

/** A page with tabs, filters and a table that the server fills. The slot "row" has the cells of one row. */
const props = defineProps({
  title: { type: String, required: true },
  description: { type: String, required: true },
  placeholder: { type: String, required: true },
  // As in "No returns found".
  items: { type: String, required: true },
  emptyText: { type: String, required: true },
  columns: { type: Array, required: true },
  // Made with defineListFilters(). It needs the filters search, rider_id and days.
  store: { type: Object, required: true },
  // Gets the filters, and answers with { riders, counts, meta } and the rows.
  search: { type: Function, required: true },
  rowsKey: { type: String, required: true },
  tabs: { type: Object, default: null },
  // Between Rider and Date: { field, label, options: { value: label } }
  choices: { type: Array, default: () => [] },
});

const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

props.store.openFor(useAuthStore().user.id);

const rows = ref([]);
const riders = ref([]);
const counts = ref(null);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');

const selects = computed(() => [
  { field: 'rider_id', label: 'Rider', options: riders.value.map(({ id, full_name: name }) => [id, name]) },
  ...props.choices.map((choice) => ({ ...choice, options: Object.entries(choice.options) })),
  { field: 'days', label: 'Date', options: Object.entries(PERIODS) },
]);

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await props.search(props.store.query());
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    rows.value = data.data[props.rowsKey];
    ({ riders: riders.value, counts: counts.value = null, meta: meta.value } = data.data);
    if (rows.value.length === 0 && props.store.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'The list could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  props.store.page = page;
  load();
}

function openTab(tab) {
  props.store.tab = tab;
  openPage(1);
}

watch(
  () => props.store.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => Object.entries(props.store.filters).filter(([field]) => field !== 'search').map(([, value]) => value).join('|'),
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));
onMounted(load);
</script>
