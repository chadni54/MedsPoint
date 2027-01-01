<template>
  <WarningBox v-if="!settings.is_complete" class="mt-5" title="Complete the reminder settings">
    No reminder is created until each time and the staff call days are filled in.
  </WarningBox>

  <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
    <form ref="formElement" class="card space-y-6 p-6 lg:col-span-2" novalidate @submit.prevent="save(false)">
      <ErrorBox v-if="message">{{ message }}</ErrorBox>
      <CountFrom v-model="form.count_from" :can-count-from-delivery="settings.can_count_from_delivery" :error="submitErrors.count_from?.[0]" />
      <ReminderTimes v-model="form.times" label="Reminders for each supply *" :errors="errors" />
      <div class="text-sm"><p class="font-semibold text-slate-800">Send by</p><p class="mt-1">Email</p></div>
      <FormInput
        v-model="form.staff_call_days"
        class="max-w-sm"
        label="If there is no reply to the last reminder *"
        inputmode="numeric"
        autocomplete="off"
        maxlength="2"
        hint="Staff call after this number of days."
        :error="submitErrors.staff_call_days?.[0]"
      />
      <fieldset>
        <legend class="text-sm font-semibold text-slate-800">Order options shown in the message *</legend>
        <div class="mt-2 flex flex-wrap gap-x-8 gap-y-3">
          <label v-for="(label, way) in ORDER_WAYS" :key="way" class="flex cursor-pointer items-center gap-2.5 text-sm">
            <input v-model="form[way]" type="checkbox" class="h-4.5 w-4.5 accent-brand-600" />{{ label }}
          </label>
        </div>
        <FieldError :message="submitErrors.show_website?.[0]" />
      </fieldset>
      <p v-if="settings.updated_by" class="text-sm text-slate-600">Last changed by {{ settings.updated_by }}, {{ formatDateTime(settings.updated_at) }}</p>
      <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-6">
        <button type="button" class="btn-outline" @click="isMessageOpen = true">Preview message</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save settings' }}</button>
      </div>
    </form>

    <div class="space-y-4 text-sm" aria-live="polite">
      <section class="card p-5">
        <h2 class="font-semibold">Example: 30 days of medicine</h2>
        <ul v-if="example" class="mt-3 space-y-2">
          <li v-for="line in exampleLines" :key="line.text" class="flex gap-4"><span class="w-22 shrink-0 font-medium">{{ line.date }}</span><span>{{ line.text }}</span></li>
        </ul>
        <p v-else class="mt-3 text-slate-600">{{ hasErrors ? 'Correct the marked fields to see the dates.' : 'The dates show here.' }}</p>
      </section>
      <section v-if="example" class="card p-5">
        <h2 class="font-semibold">First reminder for each supply</h2>
        <ul class="mt-3 space-y-2">
          <li v-for="line in supplyLines" :key="line.days" class="flex gap-4"><span class="w-22 shrink-0 font-medium">{{ line.days }} days</span><span>{{ line.text }}</span></li>
        </ul>
      </section>
    </div>
  </div>

  <MessageDialog v-if="isMessageOpen" :parts="messageParts" :hint="waysChanged ? 'Save the settings to see your changed order options here.' : ''" @close="isMessageOpen = false" />
  <ConfirmDialog v-if="currentSupplies" title="Create reminders for the current medicines?" confirm-label="Save and create reminders" :action="confirmAndSave" @close="currentSupplies = null">
    <p>{{ patientCount(currentSupplies.patients) }} medicine now and will get a reminder.</p>
    <p class="mt-2 font-medium">{{ currentSupplies.patients_emailed_next }} of them will get an email at the next send time, because their send date has passed.</p>
  </ConfirmDialog>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import CountFrom from '@/modules/reminders/components/CountFrom.vue';
import MessageDialog from '@/modules/reminders/components/MessageDialog.vue';
import ReminderTimes, { timeRow, timesOf } from '@/modules/reminders/components/ReminderTimes.vue';
import { useReminderPreview } from '@/modules/reminders/composables';
import { ORDER_WAYS, countDays, reminderName } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDateTime } from '@/utils/format';

// Each supply ends more than 7 days after the one before, so each has its own reminder in the answer.
const START = '2027-01-01';
const SUPPLIES = [10, 20, 30, 60];
const EXAMPLE = 30;

const props = defineProps({ settings: { type: Object, required: true } });
const emit = defineEmits(['saved']);

const flash = useFlashStore();
const formElement = ref(null);
const isMessageOpen = ref(false);
// { patients, patients_emailed_next } while the person must confirm it (REM-49).
const currentSupplies = ref(null);

const ways = Object.keys(ORDER_WAYS);
const form = reactive({
  count_from: props.settings.count_from,
  staff_call_days: String(props.settings.staff_call_days ?? ''),
  times: props.settings.times.map(timeRow),
  ...Object.fromEntries(ways.map((way) => [way, props.settings[way]])),
});
const { allowLeaving } = useUnsavedChanges(form);

const send = (isConfirmed) => reminderService.saveSettings({ ...form, times: timesOf(form.times), confirm_current_supplies: isConfirmed });

function saved({ data }) {
  // The page shows a new form with the saved values.
  allowLeaving();
  flash.show('Reminder settings saved', 'New reminders will use these settings.');
  emit('saved', data.data.settings);
}

const { errors: submitErrors, message, loading, submit, clear } = useFormSubmit(async () => {
  try {
    saved(await send(false));
  } catch (error) {
    if (error.code !== 'CONFIRM_CURRENT_SUPPLIES') throw error;
    currentSupplies.value = error.errors;
  }
});
const confirmAndSave = async () => saved(await send(true));

// What was wrong may be corrected now.
watch(form, clear);

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  else if (message.value) formElement.value?.scrollIntoView();
}

const { preview, errors: previewErrors } = useReminderPreview(() =>
  form.times.length ? { times: timesOf(form.times), medicines: SUPPLIES.map((days) => ({ start_date: START, days_of_supply: days })) } : null,
);
// A long wait, such as 90 days before, is fine here: it is left out for a shorter supply.
const errors = computed(() => ({ ...previewErrors.value, ...submitErrors.value }));
const hasErrors = computed(() => Object.keys(errors.value).length > 0);

const example = computed(() => (hasErrors.value ? null : preview.value?.reminders[SUPPLIES.indexOf(EXAMPLE)]));
const exampleLines = computed(() => [
  { date: formatDate(START), text: 'Medicine starts' },
  ...example.value.times.map((time, index) => ({ date: formatDate(time.send_date), text: `${reminderName(index)}, ${countDays(time.days_before)} left` })),
  { date: formatDate(example.value.medicine_end_date), text: 'Medicine ends' },
]);
const supplyLines = computed(() => {
  const longest = Math.max(...form.times.map((row) => Number(row.days_before)));
  return preview.value.reminders.map(({ times }, index) => {
    const { days_before: daysBefore } = times[0];
    const day = `Day ${SUPPLIES[index] - daysBefore + 1}`;
    return { days: SUPPLIES[index], text: daysBefore === longest ? day : `${day} (${countDays(daysBefore)} before)` };
  });
});

const waysChanged = computed(() => ways.some((way) => form[way] !== props.settings[way]));
const messageParts = computed(() => {
  const { subject, first, later } = props.settings.example_message;
  return [
    { title: `First message: ${subject}`, text: first },
    { title: 'Later messages', text: later },
  ];
});
const patientCount = (count) => (count === 1 ? '1 patient has' : `${count} patients have`);
</script>
