<template>
  <BaseDialog ref="dialog" :title="`Mark ${rider.full_name} inactive?`" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">An inactive rider cannot log in to the rider app or get deliveries.</p>
    <FieldError :message="message || warning" />
    <div class="mt-6 flex flex-wrap justify-end gap-3">
      <button v-if="open && canViewDeliveries" type="button" class="btn-outline mr-auto" @click="viewDeliveries">View deliveries</button>
      <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
      <button type="button" class="btn-primary" :disabled="loading || open > 0" @click="submit">{{ loading ? 'Saving…' : 'Mark inactive' }}</button>
    </div>
  </BaseDialog>
</template>

<script setup>
import { computed, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { riderService } from '@/modules/riders/services/riderService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({
  rider: { type: Object, required: true },
  canViewDeliveries: { type: Boolean, required: true },
});
const emit = defineEmits(['close', 'saved', 'view-deliveries']);

const flash = useFlashStore();
const dialog = ref(null);
const open = computed(() => props.rider.open_deliveries);
const warning = computed(() => {
  if (!open.value) return '';
  return open.value === 1 ? '1 delivery is not finished. Reassign it first.' : `${open.value} deliveries are not finished. Reassign them first.`;
});

const { message, loading, submit } = useFormSubmit(async () => {
  const { data } = await riderService.deactivate(props.rider.id, props.rider.version);
  flash.show(data.message);
  emit('saved');
  dialog.value?.close();
});

function viewDeliveries() {
  emit('view-deliveries');
  dialog.value.close();
}
</script>
