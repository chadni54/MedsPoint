<template>
  <header>
    <h1 class="text-2xl font-semibold">Add reminder</h1>
    <p class="mt-1 text-sm text-slate-600">Choose the patient and medicines. The dates are worked out for you.</p>
  </header>

  <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
    <form ref="formElement" class="card space-y-6 p-6 lg:col-span-2" novalidate @submit.prevent="save">
      <ErrorBox v-if="message">{{ message }}</ErrorBox>
      <PatientPicker v-model="patient" :error="submitErrors.patient_id?.[0]" />

      <ErrorBox v-if="startError">{{ startError }}</ErrorBox>
      <p v-else-if="patient && !start" role="status" class="text-sm text-slate-600">Loading medicines…</p>
      <template v-if="start">
        <WarningBox v-if="!start.is_setup_complete" title="Complete the reminder settings">
          Fill in each time and the staff call days before a reminder is added.
          <template v-if="authStore.can('reminders.settings')" #action><RouterLink :to="{ name: 'reminder-settings' }" class="btn-outline">Open settings</RouterLink></template>
        </WarningBox>
        <WarningBox v-if="!start.patient.reminders_allowed" title="This patient asked for no reminders">No message goes. Staff call the patient instead.</WarningBox>
        <WarningBox v-else-if="!start.patient.email" title="No email address">This patient has no email address. Add one, or call the patient.</WarningBox>

        <p v-if="start.medicines.length === 0" class="card bg-slate-50 px-4 py-3 text-sm">This patient has no order with medicines yet. Enter the order first.</p>
        <template v-else>
          <MedicineDates v-model="form.medicines" :errors="errors" />
          <CountFrom :model-value="start.count_from" />
          <ReminderTimes v-model="form.times" :errors="errors" />
          <FormInput v-model="form.staff_call_days" class="max-w-xs" label="Staff call after the last message (days) *" inputmode="numeric" autocomplete="off" maxlength="2" :error="submitErrors.staff_call_days?.[0]" />
        </template>
      </template>

      <div class="flex justify-end gap-3 border-t border-slate-200 pt-6">
        <RouterLink :to="{ name: 'reminders' }" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading || (Boolean(patient) && !start?.medicines.length)">{{ loading ? 'Saving…' : 'Save reminder' }}</button>
      </div>
    </form>

    <ReminderDates :preview="preview" :has-errors="hasErrors" :message="previewMessage" :labels="labels" :email="start?.patient.email ?? ''" :empty-text="patient ? undefined : 'Select the patient to see the date.'">
      <button v-if="preview?.message" type="button" class="btn-outline mt-4" @click="isMessageOpen = true">Preview message</button>
    </ReminderDates>
  </div>

  <MessageDialog v-if="isMessageOpen" :to="preview.message.to ?? 'No email address'" :parts="[{ title: preview.message.subject, text: preview.message.text }]" @close="isMessageOpen = false" />
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { todayInUk } from '@/modules/gp-requests/labels';
import PatientPicker from '@/modules/orders/components/PatientPicker.vue';
import { patientService } from '@/modules/patients/services/patientService';
import CountFrom from '@/modules/reminders/components/CountFrom.vue';
import MedicineDates, { medicineRow, medicinesOf } from '@/modules/reminders/components/MedicineDates.vue';
import MessageDialog from '@/modules/reminders/components/MessageDialog.vue';
import ReminderDates from '@/modules/reminders/components/ReminderDates.vue';
import ReminderTimes, { timeRow, timesOf } from '@/modules/reminders/components/ReminderTimes.vue';
import { useReminderErrors, useReminderPreview } from '@/modules/reminders/composables';
import { dateAndTime } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { useReminderListStore } from '@/modules/reminders/stores/reminderList';
import { useFlashStore } from '@/stores/flash';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const list = useReminderListStore();

const formElement = ref(null);
const patient = ref(null);
// The starting values of this patient.
const start = ref(null);
const startError = ref('');
const isMessageOpen = ref(false);
const form = reactive({ medicines: [], times: [], staff_call_days: '' });
const { allowLeaving } = useUnsavedChanges(form);

const chosen = computed(() => medicinesOf(form.medicines));
const labels = computed(() => form.medicines.filter((row) => row.is_chosen).map((row) => row.label));

const { preview, errors: previewErrors, message: previewMessage } = useReminderPreview(() =>
  start.value && chosen.value.length && form.times.length ? { patient_id: start.value.patient.id, medicines: chosen.value, times: timesOf(form.times) } : null,
);

const { errors: submitErrors, message, loading, submit, clear } = useFormSubmit(async () => {
  const { data } = await reminderService.create({
    patient_id: start.value?.patient.id ?? null,
    count_from: start.value?.count_from ?? 'medicine_start',
    staff_call_days: form.staff_call_days,
    times: timesOf(form.times),
    medicines: chosen.value,
  });

  allowLeaving();
  const next = data.data.reminders[0].next_reminder;
  list.openFor(authStore.user.id);
  list.showTab('upcoming');
  flash.showOnNextPage(data.message, next ? `The first email will be sent on ${dateAndTime(next).replace(' ', ' at ')}.` : '');
  await router.push({ name: 'reminders' });
});
const { errors, hasErrors } = useReminderErrors(previewErrors, submitErrors, preview);

// What was wrong may be corrected now.
watch(form, clear);

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  else if (message.value) formElement.value?.scrollIntoView();
}

/** Leaves out the reminders that do not fit, as for an order (REM-47). Staff can change the result. */
async function startingTimes(settings, medicines) {
  if (!medicines.length) return settings.times;

  try {
    const { data } = await reminderService.preview({ times: settings.times, medicines });
    const { reminders, unused_times: unused } = data.data;
    const fitting = settings.times.filter((time, index) => !unused.includes(index));
    return fitting.length ? fitting : (reminders[0]?.times ?? settings.times);
  } catch {
    return settings.times;
  }
}

async function loadStart() {
  const patientId = patient.value?.id;
  start.value = null;
  startError.value = '';
  clear();
  if (!patientId) return;

  try {
    const { data } = await reminderService.form(patientId);
    const rows = data.data.medicines.map((medicine) => medicineRow(medicine, medicine.end_date !== null && medicine.end_date >= todayInUk()));
    const times = await startingTimes(data.data, medicinesOf(rows));
    // Another patient was chosen while this one loaded.
    if (patientId !== patient.value?.id) return;
    form.medicines = rows;
    form.times = times.map(timeRow);
    form.staff_call_days = String(data.data.staff_call_days ?? '');
    start.value = data.data;
  } catch (error) {
    if (patientId === patient.value?.id) startError.value = error.status === 409 ? error.message : 'The medicines could not be loaded. Choose the patient again.';
  }
}

watch(() => patient.value?.id, loadStart);

onMounted(async () => {
  // Opened from the patient record.
  if (!route.query.patient) return;
  try {
    patient.value = (await patientService.get(route.query.patient)).data.data.patient;
  } catch {
    startError.value = 'The patient could not be loaded. Search for the patient.';
  }
});
</script>
