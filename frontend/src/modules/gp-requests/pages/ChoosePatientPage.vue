<template>
  <h1 class="text-2xl font-semibold">New GP request</h1>
  <p class="mt-1 text-sm text-slate-600">
    Use this when a patient orders through pharmacy staff. Website and BeWell orders are entered here too, and appear in the list as Pending.
  </p>

  <section class="card mt-6 max-w-5xl p-6">
    <FormInput v-model="search" label="Patient *" type="search" autocomplete="off" maxlength="120" placeholder="Type part of the name or phone number" />

    <div aria-live="polite">
      <ErrorBox v-if="loadError" class="mt-4">
        {{ loadError }}
        <button type="button" class="btn-outline" @click="load">Try again</button>
      </ErrorBox>
      <template v-else-if="meta">
        <p class="mt-4 text-sm text-slate-600">
          {{ meta.total === 1 ? '1 patient found' : `${meta.total} patients found` }}{{ meta.last_page > 1 ? `. These are the first ${meta.per_page}. Type more of the name.` : '' }}
        </p>
        <div v-if="patients.length" class="card relative mt-2 overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Patient ID</th><th scope="col">Name</th><th scope="col">NHS number</th><th scope="col">GP</th>
                <th scope="col">Prescription type</th><th scope="col"><span class="sr-only">Select</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="patient in patients" :key="patient.id">
                <td class="whitespace-nowrap">{{ patient.patient_code }}</td>
                <td>{{ patient.full_name }}</td>
                <td class="whitespace-nowrap">{{ formatNhsNumber(patient.nhs_number) }}</td>
                <td>{{ patient.gp?.full_name ?? patient.gp_surgery.name }}</td>
                <td>{{ PRESCRIPTION_TYPES[patient.prescription_type] }}</td>
                <td class="text-right">
                  <span v-if="patient.prescription_type === 'erd'" class="text-slate-600">Not needed</span>
                  <span v-else-if="patient.status === 'inactive'" class="text-slate-600">Inactive</span>
                  <RouterLink v-else :to="{ name: 'gp-request-add', params: { patientId: patient.id } }" class="btn-outline" :aria-label="`Select ${patient.full_name}`">
                    Select
                  </RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <WarningBox v-if="erdNames.length" class="mt-4" :title="erdNames.length === 1 ? `${erdNames[0]} is an eRD patient` : `eRD patients: ${erdNames.join(', ')}`">
          No GP request is needed. The NHS releases each batch on schedule.
        </WarningBox>
      </template>
    </div>

    <div class="mt-6 flex justify-end gap-3">
      <RouterLink :to="{ name: 'gp-requests' }" class="btn-outline">Cancel</RouterLink>
      <RouterLink v-if="authStore.can('patients.edit')" :to="{ name: 'patient-add' }" class="btn-outline">+ Add new patient</RouterLink>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { PRESCRIPTION_TYPES } from '@/modules/patients/labels';
import { patientService } from '@/modules/patients/services/patientService';
import { formatNhsNumber } from '@/utils/format';

const TYPING_PAUSE = 300;
const SHORTEST_SEARCH = 2;

const authStore = useAuthStore();
const search = ref('');
const patients = ref([]);
const meta = ref(null);
const loadError = ref('');

const erdNames = computed(() => patients.value.filter((patient) => patient.prescription_type === 'erd').map((patient) => patient.full_name));

let latestRequest = 0;
let typingTimer = null;

async function load() {
  const request = ++latestRequest;
  const text = search.value.trim();
  loadError.value = '';

  if (text.length < SHORTEST_SEARCH) {
    patients.value = [];
    meta.value = null;
    return;
  }

  try {
    const { data } = await patientService.search({ search: text });
    // An older, slower answer must not replace a newer one.
    if (request === latestRequest) ({ patients: patients.value, meta: meta.value } = data.data);
  } catch {
    if (request === latestRequest) loadError.value = 'Patients could not be loaded.';
  }
}

watch(search, () => {
  clearTimeout(typingTimer);
  typingTimer = setTimeout(load, TYPING_PAUSE);
});
onBeforeUnmount(() => clearTimeout(typingTimer));
</script>
