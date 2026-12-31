<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!patient" role="status" class="text-slate-600">Loading patient…</p>
  <template v-else-if="refusal">
    <h1 class="text-2xl font-semibold">New GP request</h1>
    <WarningBox class="mt-5" :title="refusal.title">{{ refusal.text }}</WarningBox>
    <RouterLink :to="{ name: 'gp-request-choose-patient' }" class="btn-outline mt-5">Choose another patient</RouterLink>
  </template>
  <GpRequestForm v-else :patient="patient" :defaults="defaults" :review-was-due-on="reviewWasDueOn" />
</template>

<script setup>
import { computed } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import GpRequestForm from '@/modules/gp-requests/components/GpRequestForm.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { todayInUk } from '@/modules/gp-requests/labels';
import { usePatient } from '@/modules/patients/composables';

const props = defineProps({ patientId: { type: String, required: true } });

const { patient, loadError, load } = usePatient(() => props.patientId, 'gp-request-add', 'patientId');

// The server refuses both as well.
const refusal = computed(() => {
  const { full_name: name, prescription_type: type, status } = patient.value;
  if (type === 'erd') return { title: `${name} is an eRD patient`, text: 'No GP request is needed. The NHS releases each batch on schedule.' };
  if (status !== 'active') return { title: `${name} is inactive`, text: 'This patient is inactive. Make the patient active first.' };
  return null;
});
const defaults = computed(() => ({
  source: 'pharmacy_staff',
  gp_surgery: patient.value.gp_surgery,
  gp: patient.value.gp,
  gp_email: patient.value.gp_surgery.email,
}));
const reviewWasDueOn = computed(() => {
  const review = patient.value.next_gp_review;
  return review && review < todayInUk() ? review : null;
});
</script>
