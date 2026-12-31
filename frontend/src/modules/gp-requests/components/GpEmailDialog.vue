<template>
  <BaseDialog ref="dialog" title="Edit GP email" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">
      This changes {{ request.request_code }} only. If the address of {{ request.gp_surgery.name }} is wrong, ask an Administrator to correct the surgery.
    </p>
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <FormInput v-model="email" label="GP email (NHSmail) *" type="email" autocomplete="off" maxlength="254" placeholder="Ends with @nhs.net" :error="errors.gp_email?.[0]" />
      <FieldError :message="message" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';

const props = defineProps({ request: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const dialog = ref(null);
const email = ref(props.request.gp_email ?? '');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  if (!email.value.trim()) throw { errors: { gp_email: ['Enter a valid email address.'] } };
  await gpRequestService.update(props.request.id, { version: props.request.version, gp_email: email.value });
  emit('saved');
  dialog.value?.close();
});
</script>
