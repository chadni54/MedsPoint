<template>
  <header class="mt-3">
    <h1 class="text-2xl font-semibold">Change reminder for {{ reminder.patient.full_name }}</h1>
    <p class="mt-1 text-sm text-slate-600">{{ isScheduled ? 'This changes only this reminder, not the order or the settings.' : 'Only the messages that are not sent yet can be changed.' }}</p>
  </header>

  <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
    <form ref="formElement" class="card space-y-6 p-6 lg:col-span-2" novalidate @submit.prevent="save">
      <ErrorBox v-if="message">
        {{ message }}
        <button v-if="isOutdated" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>
      <MedicineDates v-if="isScheduled" v-model="form.medicines" :errors="errors" />
      <p v-else class="text-sm">{{ reminder.medicines.map((medicine) => medicine.label).join(', ') }} · ends on {{ formatDate(reminder.medicine_end_date) }}</p>
      <ReminderTimes v-model="form.times" :label="isScheduled ? 'Reminders *' : 'Reminders that are not sent yet'" :min="isScheduled ? 1 : 0" :first-number="doneCount" :errors="errors" />
      <FormInput v-model="form.staff_call_days" class="max-w-xs" label="Staff call after the last message (days) *" inputmode="numeric" autocomplete="off" maxlength="2" :error="submitErrors.staff_call_days?.[0]" />
      <div class="flex justify-end gap-3 border-t border-slate-200 pt-6">
        <RouterLink :to="{ name: 'reminder', params: { id: reminder.id } }" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save reminder' }}</button>
      </div>
    </form>
    <ReminderDates
      :preview="preview"
      :has-errors="hasErrors"
      :message="previewMessage"
      :labels="labels"
      :email="reminder.patient.email ?? ''"
      :first-label="isScheduled ? undefined : 'Next reminder will be sent on'"
      :empty-text="form.times.length ? undefined : 'No more messages go.'"
    />
  </div>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import MedicineDates, { medicineRow, medicinesOf } from '@/modules/reminders/components/MedicineDates.vue';
import ReminderDates from '@/modules/reminders/components/ReminderDates.vue';
import ReminderTimes, { timeRow, timesOf } from '@/modules/reminders/components/ReminderTimes.vue';
import { useReminderErrors, useReminderPreview } from '@/modules/reminders/composables';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const props = defineProps({ reminder: { type: Object, required: true } });

const router = useRouter();
const flash = useFlashStore();
const formElement = ref(null);

const isScheduled = props.reminder.status === 'scheduled';
const waiting = props.reminder.times.filter(({ status }) => status === 'planned');
// Without the ones that staff took out of the list.
const doneCount = props.reminder.times.filter(({ status }) => ['sent', 'failed'].includes(status)).length;
const form = reactive({
  medicines: props.reminder.medicines.map((medicine) => medicineRow(medicine)),
  times: waiting.map(timeRow),
  staff_call_days: String(props.reminder.staff_call_days),
});
const { allowLeaving } = useUnsavedChanges(form);

const chosen = computed(() => medicinesOf(form.medicines));
const labels = computed(() => form.medicines.filter((row) => row.is_chosen).map((row) => row.label));

const { preview, errors: previewErrors, message: previewMessage } = useReminderPreview(() =>
  chosen.value.length && form.times.length ? { medicines: chosen.value, times: timesOf(form.times) } : null,
);

const { errors: submitErrors, message, code, loading, submit, clear } = useFormSubmit(async () => {
  const { data } = await reminderService.update(props.reminder.id, {
    version: props.reminder.version,
    staff_call_days: form.staff_call_days,
    times: timesOf(form.times),
    ...(isScheduled ? { medicines: chosen.value } : {}),
  });

  allowLeaving();
  flash.showOnNextPage(data.message);
  await router.push({ name: 'reminder', params: { id: props.reminder.id } });
});
const { errors, hasErrors } = useReminderErrors(previewErrors, submitErrors, preview);
const isOutdated = computed(() => ['VERSION_CONFLICT', 'WRONG_STATUS', 'ALREADY_SENT', 'EMAIL_BEING_SENT'].includes(code.value));

// What was wrong may be corrected now.
watch(form, clear);

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  else if (message.value) formElement.value?.scrollIntoView();
}

function reloadPage() {
  allowLeaving();
  window.location.reload();
}
</script>
