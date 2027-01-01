<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <ErrorBox v-else-if="reminderError">
    {{ reminderError }}
    <button type="button" class="btn-outline" @click="loadReminder">Try again</button>
  </ErrorBox>
  <p v-else-if="!patient || (reminderId && !reminderItems)" role="status" class="text-slate-600">Loading patient…</p>
  <template v-else-if="refusal">
    <h1 class="text-2xl font-semibold">New GP request</h1>
    <WarningBox class="mt-5" :title="refusal.title">{{ refusal.text }}</WarningBox>
    <RouterLink :to="{ name: 'gp-request-choose-patient' }" class="btn-outline mt-5">Choose another patient</RouterLink>
  </template>
  <template v-else>
    <WarningBox v-if="missing.length" class="mb-5" title="A medicine is not in the medicines list any more">{{ missing.join(', ') }}. Choose the medicine yourself.</WarningBox>
    <GpRequestForm :patient="patient" :defaults="defaults" :review-was-due-on="reviewWasDueOn" :reminder-id="reminderId" />
  </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import GpRequestForm from '@/modules/gp-requests/components/GpRequestForm.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { todayInUk } from '@/modules/gp-requests/labels';
import { medicineService } from '@/modules/medicines/services/medicineService';
import { usePatient } from '@/modules/patients/composables';
import { reminderService } from '@/modules/reminders/services/reminderService';

const props = defineProps({ patientId: { type: String, required: true } });

const { patient, loadError, load } = usePatient(() => props.patientId, 'gp-request-add', 'patientId');

// "Create GP request" on a confirmed reminder (REM-39): the same medicines are filled in.
const reminderId = useRoute().query.reminder || null;
const reminderItems = ref(null);
const reminderError = ref('');
const missing = ref([]);

async function loadReminder() {
  reminderError.value = '';
  try {
    const [reminderAnswer, medicineAnswer] = await Promise.all([reminderService.get(reminderId), medicineService.all()]);
    const { medicines } = reminderAnswer.data.data.reminder;
    const active = medicineAnswer.data.data.medicines.filter((medicine) => medicine.is_active);
    const rows = medicines.map((row) => ({ ...row, medicine_name: active.find(({ id }) => id === row.medicine_id)?.name }));
    missing.value = rows.filter((row) => !row.medicine_name).map((row) => row.label);
    reminderItems.value = rows.filter((row) => row.medicine_name);
  } catch {
    reminderError.value = 'The reminder could not be loaded.';
  }
}

onMounted(() => reminderId && loadReminder());

// The server refuses both as well.
const refusal = computed(() => {
  const { full_name: name, prescription_type: type, status } = patient.value;
  if (type === 'erd') return { title: `${name} is an eRD patient`, text: 'No GP request is needed. The NHS releases each batch on schedule.' };
  if (status !== 'active') return { title: `${name} is inactive`, text: 'This patient is inactive. Make the patient active first.' };
  return null;
});
const defaults = computed(() => ({
  source: reminderId ? 'reminder' : 'pharmacy_staff',
  items: reminderItems.value,
  gp_surgery: patient.value.gp_surgery,
  gp: patient.value.gp,
  gp_email: patient.value.gp_surgery.email,
}));
const reviewWasDueOn = computed(() => {
  const review = patient.value.next_gp_review;
  return review && review < todayInUk() ? review : null;
});
</script>
