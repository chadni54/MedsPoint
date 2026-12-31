<template>
  <BaseDialog ref="dialog" :title="title" @close="emit('close')">
    <div class="mt-2 text-sm text-slate-700"><slot /></div>
    <FieldError :message="message" />
    <div class="mt-6 flex justify-end gap-3">
      <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
      <button type="button" class="btn-primary" :disabled="loading" @click="submit">
        {{ loading ? 'Saving…' : confirmLabel }}
      </button>
    </div>
  </BaseDialog>
</template>

<script setup>
import { ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';

const props = defineProps({
  title: { type: String, required: true },
  confirmLabel: { type: String, required: true },
  // Runs on confirm. If it fails, its message shows here and the dialog stays open.
  action: { type: Function, required: true },
});
const emit = defineEmits(['close']);
const dialog = ref(null);

const { message, loading, submit } = useFormSubmit(async () => {
  await props.action();
  dialog.value?.close();
});
</script>
