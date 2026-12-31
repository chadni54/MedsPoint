<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(page)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="text-slate-600">Loading GP requests…</p>
  <div v-else-if="meta.total === 0" class="card px-6 py-10 text-center"><p class="font-semibold">No GP requests yet</p></div>
  <template v-else>
    <div class="card relative overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="request in requests" :key="request.id">
            <td class="whitespace-nowrap">
              <RouterLink :to="{ name: 'gp-request', params: { id: request.id } }" class="text-link">{{ request.request_code }}</RouterLink>
            </td>
            <td class="whitespace-nowrap">{{ formatDayOf(request.requested_at) }}</td>
            <td>{{ SOURCES[request.source] ?? '—' }}</td>
            <td>{{ medicineSummary(request) }}</td>
            <td class="whitespace-nowrap">{{ sentBy(request) }}</td>
            <td><RequestStatus :request="request" sent-label="Sent, waiting for GP" /></td>
            <td><NextAction :request="request" prominent /></td>
          </tr>
        </tbody>
      </table>
    </div>
    <PageButtons :meta="meta" @change="load" />
    <template v-for="request in requests" :key="request.id">
      <WarningBox v-if="hasRejection(request) && !request.is_patient_told" class="mt-4" :title="rejectionTitle(request)">
        {{ request.request_code }}. Ask the patient to contact the GP surgery.
        <template v-if="authStore.can('gp_requests.decide')" #action><PatientToldButton :request="request" @saved="load(page)" /></template>
      </WarningBox>
    </template>
  </template>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import NextAction from '@/modules/gp-requests/components/NextAction.vue';
import PatientToldButton from '@/modules/gp-requests/components/PatientToldButton.vue';
import RequestStatus from '@/modules/gp-requests/components/RequestStatus.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { SOURCES, hasRejection, medicineSummary, sentBy } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { formatDayOf } from '@/utils/format';

/** The GP requests tab of the patient record (screens 30 and 32). */
const COLUMNS = ['Request ID', 'Date', 'Order from', 'Medicines', 'Sent by', 'Status', 'Action'];

const props = defineProps({ patientId: { type: String, required: true } });

const authStore = useAuthStore();
const requests = ref([]);
const meta = ref(null);
const page = ref(1);
const loadError = ref('');

const rejectionTitle = (request) => request.rejections.map((item) => `${item.label} was rejected: ${item.rejection_reason}`).join('. ');

async function load(newPage) {
  page.value = newPage;
  loadError.value = '';
  try {
    const { data } = await gpRequestService.search({ patient_id: props.patientId, days: null, page: newPage });
    ({ gp_requests: requests.value, meta: meta.value } = data.data);
  } catch {
    loadError.value = 'GP requests could not be loaded.';
  }
}

onMounted(() => load(1));
</script>
