<template>
  <header>
    <h1 class="text-2xl font-semibold">Activity logs</h1>
    <p class="mt-1 text-sm text-slate-600">Who did what, and when. Nobody can change or delete an entry.</p>
  </header>

  <form role="search" class="mt-5 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="store.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by user or record"
      aria-label="Search by user or record"
      class="h-11 min-w-64 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="store.filters.user_id" aria-label="User" :class="FILTER">
      <option value="">User: All</option>
      <option v-for="user in choices.users" :key="user.id" :value="user.id">{{ user.name }}</option>
    </select>
    <select :value="store.filters.module" aria-label="Module" :class="FILTER" @change="chooseModule($event.target.value)">
      <option value="">Module: All</option>
      <option v-for="module in choices.modules" :key="module.code" :value="module.code">{{ module.name }}</option>
    </select>
    <select v-model="store.filters.action" aria-label="Action" :class="FILTER">
      <option value="">Action: All</option>
      <optgroup v-for="module in shownModules" :key="module.code" :label="module.name">
        <option v-for="action in module.actions" :key="action.code" :value="action.code">{{ action.name }}</option>
      </optgroup>
    </select>
    <select v-model="store.filters.days" aria-label="Date" :class="FILTER">
      <option v-for="(label, days) in DAYS" :key="days" :value="days">{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError || choicesError" class="mt-6">
    {{ loadError || choicesError }}
    <button type="button" class="btn-outline" @click="loadAll">Try again</button>
  </ErrorBox>

  <div v-if="found?.meta.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">No activity found</p>
    <p class="mt-1 text-sm text-slate-600">Check the spelling, or clear the filters.</p>
    <button type="button" class="btn-outline mt-5" @click="store.clearFilters()">Clear filters</button>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="entry in found?.entries" :key="entry.id">
          <td class="whitespace-nowrap">{{ formatDateTime(entry.occurred_at) }}</td>
          <td>{{ entry.user_name }}</td>
          <td>{{ entry.role ?? '—' }}</td>
          <td>{{ entry.module }}</td>
          <td>{{ entry.action }}</td>
          <td>{{ entry.record?.label ?? '—' }}</td>
          <td>
            <RouterLink :to="{ name: 'activity-log', params: { id: entry.id } }" class="btn-outline">
              View<span class="sr-only"> {{ entry.action }}{{ entry.record ? `, ${entry.record.label}` : '' }}</span>
            </RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!found && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading activity…</p>
  </div>
  <PageButtons v-if="found?.meta.total" :meta="found.meta" @change="openPage" />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { usePagedList } from '@/composables/usePagedList';
import { activityLogService } from '@/modules/activity-logs/services/activityLogService';
import { useActivityLogsStore } from '@/modules/activity-logs/stores/activityLogs';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { formatDateTime } from '@/utils/format';

const COLUMNS = ['Date and time', 'User', 'Role', 'Module', 'Action taken', 'Record', 'Action'];
const DAYS = { 1: 'Date: Today', 7: 'Date: Last 7 days', 30: 'Date: Last 30 days', 365: 'Date: Last 12 months' };
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';

const store = useActivityLogsStore();
store.openFor(useAuthStore().user.id);

const { found, loading, loadError, load, openPage } = usePagedList(store, async (query) => (await activityLogService.search(query)).data.data, 'Activity logs');

const choices = ref({ users: [], modules: [] });
const choicesError = ref('');
const shownModules = computed(() => choices.value.modules.filter(({ code }) => !store.filters.module || code === store.filters.module));

/** An action of another module would find nothing. */
function chooseModule(module) {
  store.filters.module = module;
  if (module && !store.filters.action.startsWith(`${module}.`)) store.filters.action = '';
}

async function loadChoices() {
  choicesError.value = '';
  try {
    choices.value = (await activityLogService.filters()).data.data;
  } catch {
    choicesError.value = 'The filters could not be loaded. Try again.';
  }
}

function loadAll() {
  load();
  loadChoices();
}

onMounted(loadChoices);
</script>
