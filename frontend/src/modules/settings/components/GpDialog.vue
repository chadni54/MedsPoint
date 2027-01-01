<template>
  <BaseDialog ref="dialog" :title="gp ? 'Edit GP' : 'Add GP'" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">{{ surgery.name }}</p>
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <FormInput v-model="form.full_name" label="GP name *" maxlength="120" placeholder="For example Dr. Helen Moss" :error="errors.full_name?.[0]" />
      <label class="flex w-fit cursor-pointer items-start gap-2.5 text-sm">
        <input v-model="form.is_active" type="checkbox" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
        <span>Active<span class="block text-slate-600">An inactive GP cannot be chosen. Patients who have this GP keep it.</span></span>
      </label>
      <FieldError :message="message" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save GP' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { reactive, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({
  surgery: { type: Object, required: true },
  // Without it, the dialog adds a GP.
  gp: { type: Object, default: null },
});
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const form = reactive({ full_name: props.gp?.full_name ?? '', is_active: props.gp?.is_active ?? true });

const { errors, message, loading, submit } = useFormSubmit(async () => {
  await (props.gp ? gpSurgeryService.updateGp(props.gp.id, form) : gpSurgeryService.addGp(props.surgery.id, form));
  flash.show(`${form.full_name.trim()} is saved`);
  emit('saved');
  dialog.value?.close();
});
</script>
