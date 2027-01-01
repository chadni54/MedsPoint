<template>
  <BaseDialog ref="dialog" :title="`Cancel ${delivery.request_code}?`" @close="emit('close')">
    <form novalidate @submit.prevent="submit">
      <p class="mt-2 mb-4 text-sm text-slate-700">The order stays packed, and you can create a new request for it.</p>
      <FormInput v-model="reason" label="Reason *" autocomplete="off" maxlength="250" placeholder="For example: wrong order" :error="errors.reason?.[0]" />
      <FieldError :message="message" />
      <div class="mt-6 flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Keep request</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Cancel request' }}</button>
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
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ delivery: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const reason = ref('');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { data } = await deliveryService.cancel(props.delivery.id, { version: props.delivery.version, reason: reason.value });
  flash.show(data.message);
  emit('saved');
  dialog.value?.close();
});
</script>
