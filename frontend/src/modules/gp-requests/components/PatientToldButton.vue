<template>
  <div>
    <button type="button" class="btn-outline whitespace-nowrap" :disabled="loading" @click="submit">{{ loading ? 'Saving…' : 'Mark patient told' }}</button>
    <FieldError :message="message" />
  </div>
</template>

<script setup>
import FieldError from '@/components/ui/FieldError.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ request: { type: Object, required: true } });
const emit = defineEmits(['saved']);
const flash = useFlashStore();

const { message, loading, submit } = useFormSubmit(async () => {
  const { data } = await gpRequestService.markPatientTold(props.request.id, props.request.version);
  flash.show(data.message);
  emit('saved');
});
</script>
