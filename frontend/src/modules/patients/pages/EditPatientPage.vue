<template>
  <RouterLink :to="{ name: 'patient', params: { id } }" class="text-link text-sm">← Patient record</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Edit patient</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!patient" role="status" class="mt-6 text-slate-600">Loading patient…</p>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">
      {{ patient.full_name }} · {{ patient.patient_code }}. Every change is saved in the change history.
    </p>
    <PatientForm
      :key="patient.id"
      :patient="patient"
      submit-label="Save changes"
      :cancel-to="{ name: 'patient', params: { id: patient.id } }"
      :action="save"
    />
  </template>
</template>

<script setup>
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PatientForm from '@/modules/patients/components/PatientForm.vue';
import { usePatient } from '@/modules/patients/composables';
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const flash = useFlashStore();
const { patient, loadError, load } = usePatient(() => props.id, 'patient-edit');

async function save(values, allowLeaving) {
  await patientService.update(patient.value.id, { ...values, version: patient.value.version });
  allowLeaving();
  flash.showOnNextPage(`Changes saved for ${values.full_name}`, 'You can see them in Change history.');
  await router.push({ name: 'patient', params: { id: patient.value.id } });
}
</script>
