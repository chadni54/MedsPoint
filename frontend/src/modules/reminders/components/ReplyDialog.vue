<template>
  <BaseDialog ref="dialog" :title="`Record reply for ${reminder.patient.full_name}`" @close="emit('close')">
    <p class="mt-1 text-sm text-slate-600">{{ medicines }} · ends on {{ formatDate(reminder.medicine_end_date) }}</p>
    <form class="mt-5 space-y-5" novalidate @submit.prevent="submit">
      <ErrorBox v-if="message">
        {{ message }}
        <button v-if="isOutdated" type="button" class="btn-outline" @click="reload">Reload</button>
      </ErrorBox>

      <div role="radiogroup" aria-labelledby="patient-answer">
        <p id="patient-answer" class="text-sm font-semibold text-slate-800">What did the patient say? *</p>
        <label v-for="answer in ANSWERS" :key="answer.value" class="mt-2.5 flex cursor-pointer items-start gap-2.5 text-sm">
          <input v-model="form.answer" type="radio" name="answer" :value="answer.value" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
          <span>{{ answer.label }}<span class="block text-slate-600">{{ answer.hint }}</span></span>
        </label>
        <FieldError :message="errors.answer?.[0]" />
      </div>

      <div role="radiogroup" aria-labelledby="reply-channel">
        <p id="reply-channel" class="text-sm font-semibold text-slate-800">Reply received by *</p>
        <div class="mt-2.5 flex flex-wrap gap-x-8 gap-y-3">
          <label v-for="(label, value) in REPLY_CHANNELS" :key="value" class="flex cursor-pointer items-center gap-2.5 text-sm">
            <input v-model="form.reply_channel" type="radio" name="reply_channel" :value="value" class="h-4.5 w-4.5 accent-brand-600" />{{ label }}
          </label>
        </div>
        <FieldError :message="errors.reply_channel?.[0]" />
      </div>

      <FormInput v-model="form.note" label="Note" autocomplete="off" maxlength="500" placeholder="Optional" :error="errors.note?.[0]" />

      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save reply' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { REPLY_CHANNELS } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { formatDate } from '@/utils/format';

const ANSWERS = [
  { value: 'needs_medicine', label: 'Needs the medicine again', hint: 'Next step: create a GP request' },
  { value: 'not_needed', label: 'Does not need it now', hint: 'No request is created' },
  { value: 'medicine_changed', label: 'Medicine has changed', hint: 'Ask the patient to contact the GP' },
];

// A reminder of the list or of the details page.
const props = defineProps({ reminder: { type: Object, required: true } });
// "saved" gives the answer and the server's message. "outdated" asks the page to load again.
const emit = defineEmits(['saved', 'outdated', 'close']);

const dialog = ref(null);
const form = reactive({ answer: '', reply_channel: '', note: '' });

// The details have each medicine as an object, the list only its name.
const medicines = computed(() => props.reminder.medicines.map((medicine) => medicine.label ?? medicine).join(', '));

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await reminderService.reply(props.reminder.id, { ...form, version: props.reminder.version });
  dialog.value?.close();
  emit('saved', form.answer, data.message);
});
const isOutdated = computed(() => ['VERSION_CONFLICT', 'WRONG_STATUS'].includes(code.value));

function reload() {
  dialog.value.close();
  emit('outdated');
}
</script>
