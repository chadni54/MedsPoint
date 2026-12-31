<template>
  <h1 class="text-2xl font-semibold">Add patient</h1>
  <p class="mt-1 text-sm text-slate-600">Enter the details from RXWeb. Fields marked * are required.</p>
  <PatientForm submit-label="Save patient" :cancel-to="{ name: 'patients' }" :action="save" />
</template>

<script setup>
import { useRouter } from 'vue-router';
import PatientForm from '@/modules/patients/components/PatientForm.vue';
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const router = useRouter();
const flash = useFlashStore();

async function save(values, allowLeaving) {
  const { data } = await patientService.add(values);
  allowLeaving();
  flash.showOnNextPage(`Patient ${data.data.patient.patient_code} added`, 'Next: enter the prescription order from RXWeb.');
  await router.push({ name: 'patients' });
}
</script>
