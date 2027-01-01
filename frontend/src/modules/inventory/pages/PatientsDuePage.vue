<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← {{ isForecast ? 'Forecast' : (medicine?.label ?? 'Medicine stock') }}</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicine" role="status" class="mt-6 text-slate-600">Loading patients…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">{{ medicine.label }}</h1>
    <p class="mt-1 text-sm text-slate-600">Repeat patients who need this medicine in the next {{ days }} days</p>

    <section class="card mt-5 p-5 text-sm">
      <h2 class="font-semibold">Next {{ days }} days</h2>
      <p class="mt-2">{{ summary }}</p>
    </section>

    <div class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody :class="loading && 'opacity-60'">
          <tr v-for="patient in patients" :key="patient.id">
            <td class="whitespace-nowrap">{{ patient.patient_code }}</td>
            <td class="font-medium">{{ patient.full_name }}</td>
            <td>{{ medicine.label }}</td>
            <td>{{ patient.boxes ?? '—' }}</td>
            <td class="whitespace-nowrap">{{ formatDate(patient.due_on) }} <GreyBadge v-if="patient.is_overdue">Overdue</GreyBadge></td>
            <td><RouterLink :to="{ name: 'patient', params: { id: patient.id } }" class="btn-outline whitespace-nowrap">View patient<span class="sr-only"> {{ patient.full_name }}</span></RouterLink></td>
          </tr>
        </tbody>
      </table>
      <p v-if="patients.length === 0" role="status" class="border-t border-slate-200 p-10 text-center text-sm text-slate-600">No patients are due</p>
    </div>
    <PageButtons v-if="meta.total" :meta="meta" @change="openPage" />
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { FORECAST_DAYS, boxes, inBoxes } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { formatDate } from '@/utils/format';

const COLUMNS = ['Patient ID', 'Patient', 'Medicine', 'Boxes', 'Next due date', 'Action'];
// Of the low stock alert. The details of a medicine link here with it.
const ALERT_DAYS = 14;

const props = defineProps({ id: { type: String, required: true } });

const route = useRoute();
const days = computed(() => FORECAST_DAYS.find((choice) => String(choice) === route.query.days) ?? ALERT_DAYS);
const isForecast = computed(() => days.value !== ALERT_DAYS);
const returnTo = computed(() => (isForecast.value ? { name: 'inventory', query: { tab: 'forecast', days: days.value } } : { name: 'inventory-medicine', params: { id: props.id } }));

const medicine = ref(null);
const patients = ref([]);
const meta = ref(null);
const page = ref(1);
const loading = ref(false);
const loadError = ref('');

const summary = computed(() => {
  const { forecast } = medicine.value;
  const count = `${meta.value.total} ${meta.value.total === 1 ? 'patient' : 'patients'}`;
  const stock = `Current stock ${inBoxes(medicine.value.stock_quantity, medicine.value)}`;
  if (!forecast) return [count, stock, 'Add the pack size to see the boxes'].join(' · ');
  return [count, `${boxes(forecast.boxes)} needed + ${forecast.buffer} safety buffer = ${forecast.total}`, stock, `To order ${forecast.to_order || 'none'}`].join(' · ');
});

let latestRequest = 0;

async function load() {
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';
  try {
    const { data } = await inventoryService.patientsDue(props.id, { days: days.value, page: page.value });
    if (request === latestRequest) ({ medicine: medicine.value, patients: patients.value, meta: meta.value } = data.data);
  } catch (error) {
    if (request === latestRequest) loadError.value = error.status === 404 ? 'This medicine was not found.' : 'The patients could not be loaded. Try again.';
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(number) {
  page.value = number;
  load();
}

watch(
  [() => props.id, days],
  () => {
    medicine.value = null;
    openPage(1);
  },
  { immediate: true },
);
</script>
