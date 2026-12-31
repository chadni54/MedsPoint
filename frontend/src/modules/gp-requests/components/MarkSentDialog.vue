<template>
  <BaseDialog ref="dialog" :title="`Mark ${request.request_code} as sent?`" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">
      You chose the GP online portal. Send the request on the GP website first, then mark it as sent here.
    </p>
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <div class="grid gap-4 sm:grid-cols-2">
        <FormInput v-model="form.sent_on" label="Date sent *" type="date" :min="firstDay" :max="today" :error="errors.sent_on?.[0]" />
        <FormInput v-model="form.portal_reference" label="Portal reference" autocomplete="off" maxlength="60" placeholder="Optional" :error="errors.portal_reference?.[0]" />
      </div>
      <FormInput v-model="form.note" label="Note" autocomplete="off" maxlength="500" placeholder="Add a short note (optional)" :error="errors.note?.[0]" />
      <FieldError :message="message || otherError" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Mark as sent' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { todayInUk } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { formatDayOf } from '@/utils/format';

const props = defineProps({ request: { type: Object, required: true } });
const emit = defineEmits(['close', 'sent']);

const dialog = ref(null);
const today = todayInUk();
const firstDay = formatDayOf(props.request.requested_at).split('/').reverse().join('-');
const form = reactive({ sent_on: today, portal_reference: '', note: '' });

const { errors, message, loading, submit } = useFormSubmit(async () => {
  await gpRequestService.markSent(props.request.id, { ...form, version: props.request.version });
  emit('sent');
});

// Problems of the request itself, such as an inactive surgery, have no field in this dialog.
const otherError = computed(() => (errors.value.source ?? errors.value.gp_surgery_id)?.[0] ?? '');
</script>
