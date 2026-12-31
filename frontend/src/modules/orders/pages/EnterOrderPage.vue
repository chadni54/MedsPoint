<template>
  <RouterLink :to="{ name: 'orders' }" class="text-link text-sm">← Orders</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Enter prescription order</h1>
  <p class="mt-1 text-sm text-slate-600">Copy the details from RXWeb. RXWeb is not linked to Medspoint.</p>
  <ErrorBox v-if="loadError" class="mt-5">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!isReady" role="status" class="mt-6 text-slate-600">Loading patient…</p>
  <template v-else>
    <ErrorBox v-if="isInactive" class="mt-5">{{ INACTIVE }}</ErrorBox>
    <OrderForm :start-patient="isInactive ? null : patient" :gp-request-id="isInactive ? '' : gpRequestId" />
  </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import OrderForm from '@/modules/orders/components/OrderForm.vue';
import { INACTIVE } from '@/modules/patients/labels';
import { patientService } from '@/modules/patients/services/patientService';

const { patient: patientId, gp_request: gpRequestId = '' } = useRoute().query;

const patient = ref(null);
const loadError = ref('');
const isReady = ref(!patientId);
const isInactive = computed(() => patient.value !== null && patient.value.status !== 'active');

async function load() {
  loadError.value = '';
  try {
    patient.value = (await patientService.get(patientId)).data.data.patient;
    isReady.value = true;
  } catch (error) {
    loadError.value = error.status === 404 ? 'This patient was not found.' : 'The patient could not be loaded. Try again.';
  }
}

onMounted(() => {
  if (patientId) load();
});
</script>
