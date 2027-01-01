<template>
  <!-- The frame of the dialogs that change stock. -->
  <BaseDialog ref="dialog" :title="title" @close="emit('close')">
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <slot :errors="errors" />
      <FieldError :message="message || errors.request_id?.[0] || ''" />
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
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({
  title: { type: String, required: true },
  // Saves the form and returns the answer, or null when the dialog must stay open.
  save: { type: Function, required: true },
});
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const response = await props.save();
  if (!response) return;

  flash.show(response.data.message);
  emit('saved', response.data.data.medicine);
  dialog.value?.close();
});
</script>
