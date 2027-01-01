<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Patients &amp; customers</h1>
      <p class="mt-1 text-sm text-slate-600">
        Staff add patients from RXWeb. Check that the patient is not already here before you add a new one.
      </p>
    </div>
    <div class="flex items-start gap-3">
      <ExportButton v-if="authStore.can('patients.export')" :query="list.query" />
      <button v-if="authStore.can('patients.import')" type="button" class="btn-outline" @click="importing = true">Import</button>
      <RouterLink v-if="canAdd" :to="{ name: 'patient-add' }" class="btn-primary">+ Add patient</RouterLink>
    </div>
  </header>

  <form role="search" class="mt-6 flex flex-wrap gap-3" @submit.prevent="load">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      :placeholder="searchHint"
      :aria-label="searchHint"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="list.filters.prescription_type" aria-label="Prescription type" :class="FILTER">
      <option value="">Prescription type: All</option>
      <option v-for="(label, value) in PRESCRIPTION_TYPES" :key="value" :value="value">{{ label }}</option>
    </select>
    <select v-model="list.filters.gp" aria-label="GP" :class="FILTER">
      <option value="">GP: All</option>
      <optgroup v-for="surgery in surgeries" :key="surgery.id" :label="surgery.name">
        <option :value="`surgery:${surgery.id}`">All of {{ surgery.name }}</option>
        <option v-for="gp in surgery.gps" :key="gp.id" :value="`gp:${gp.id}`">{{ gp.full_name }}</option>
      </optgroup>
    </select>
    <select v-model="list.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div class="card mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr>
          <th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th>
        </tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="patient in patients" :key="patient.id">
          <td class="whitespace-nowrap">
            <RouterLink :to="{ name: 'patient', params: { id: patient.id } }" class="text-link">{{ patient.patient_code }}</RouterLink>
          </td>
          <td>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
              {{ patient.full_name }}
              <PatientFlags :duplicate="patient.is_possible_duplicate" :no-address="!patient.has_address" @compare="compare(patient)" />
            </div>
          </td>
          <td class="whitespace-nowrap">{{ formatNhsNumber(patient.nhs_number) }}</td>
          <td class="whitespace-nowrap">{{ formatMobile(patient.mobile) }}</td>
          <td>{{ patient.gp?.full_name ?? patient.gp_surgery.name }}</td>
          <td>{{ PRESCRIPTION_TYPES[patient.prescription_type] }}</td>
          <td class="whitespace-nowrap">{{ patient.next_reminder_on ? formatDate(patient.next_reminder_on) : '—' }}</td>
          <td><StatusBadge :status="patient.status" /></td>
          <td><ActionsMenu :patient="patient" @change-status="statusPatient = patient" /></td>
        </tr>
      </tbody>
    </table>
    <p v-if="!meta && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading patients…</p>
    <div v-if="meta?.total === 0 && !loading" role="status" class="border-t border-slate-200 px-6 py-12 text-center">
      <template v-if="shownSearch">
        <p class="font-semibold">No patient found for "{{ shownSearch }}"</p>
        <p class="mt-1 text-sm text-slate-600">
          Check the spelling, or search by phone, email{{ canSeeNhsNumber ? ' or NHS number' : '' }}. If this is a new patient, add them.
        </p>
      </template>
      <p v-else class="font-semibold">No patients found</p>
      <RouterLink v-if="canAdd" :to="{ name: 'patient-add' }" class="btn-primary mt-5">+ Add patient</RouterLink>
    </div>
  </div>
  <PageButtons v-if="meta" :meta="meta" @change="openPage" />

  <StatusDialog v-if="statusPatient" :patient="statusPatient" @saved="load" @close="statusPatient = null" />
  <LinkDialog v-if="comparedPatient" :patient="comparedPatient" @close="closeCompare" />
  <ImportDialog v-if="importing" @imported="load" @close="importing = false" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import ActionsMenu from '@/modules/patients/components/ActionsMenu.vue';
import ExportButton from '@/modules/patients/components/ExportButton.vue';
import ImportDialog from '@/modules/patients/components/ImportDialog.vue';
import LinkDialog from '@/modules/patients/components/LinkDialog.vue';
import PatientFlags from '@/modules/patients/components/PatientFlags.vue';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';
import StatusDialog from '@/modules/patients/components/StatusDialog.vue';
import { PRESCRIPTION_TYPES, STATUSES } from '@/modules/patients/labels';
import { gpSurgeryService, patientService } from '@/modules/patients/services/patientService';
import { usePatientListStore } from '@/modules/patients/stores/patientList';
import { formatDate, formatMobile, formatNhsNumber } from '@/utils/format';

const COLUMNS = ['Patient ID', 'Name', 'NHS number', 'Contact number', 'GP', 'Prescription type', 'Next reminder', 'Status', 'Action'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const list = usePatientListStore();
list.openFor(authStore.user.id);

const patients = ref([]);
const meta = ref(null);
const surgeries = ref([]);
const loading = ref(false);
const loadError = ref('');
const shownSearch = ref('');
const statusPatient = ref(null);
const comparedPatient = ref(null);
const importing = ref(false);

const canAdd = computed(() => authStore.can('patients.edit'));
const canSeeNhsNumber = computed(() => authStore.can('patients.view_nhs_number'));
const searchHint = computed(() => (canSeeNhsNumber.value ? 'Search by name, phone, email or NHS number' : 'Search by name, phone or email'));

let latestRequest = 0;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  const query = list.query();
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await patientService.search({ ...query, page: list.page });
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    ({ patients: patients.value, meta: meta.value } = data.data);
    shownSearch.value = query.search;
    if (patients.value.length === 0 && list.page > meta.value.last_page) openPage(meta.value.last_page);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Patients could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  list.page = page;
  load();
}

let typingTimer = null;
watch(
  () => list.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => [list.filters.prescription_type, list.filters.gp, list.filters.status],
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));

async function compare(patient) {
  try {
    const { data } = await patientService.get(patient.id);
    if (data.data.patient.possible_duplicates.length > 0) comparedPatient.value = data.data.patient;
    else load();
  } catch (error) {
    loadError.value = error.message;
  }
}

function closeCompare(changed) {
  comparedPatient.value = null;
  if (changed) load();
}

onMounted(async () => {
  load();
  try {
    surgeries.value = (await gpSurgeryService.all()).data.data.gp_surgeries;
  } catch {
    // The list works without the GP filter.
  }
});
</script>
