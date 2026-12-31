<template>
  <BaseDialog ref="dialog" :title="`${item ? 'Edit' : 'Add'} ${isSurgery ? 'GP surgery' : 'GP'}`" @close="emit('close')">
    <p v-if="surgery" class="mt-2 text-sm text-slate-700">{{ surgery.name }}</p>
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <template v-if="isSurgery">
        <FormInput v-model="form.name" label="Surgery name *" maxlength="150" :error="errors.name?.[0]" />
        <FormInput v-model="form.email" label="NHSmail address *" type="email" maxlength="254" placeholder="Ends with @nhs.net" :error="errors.email?.[0]" />
      </template>
      <FormInput v-else v-model="form.full_name" label="GP name *" maxlength="120" :error="errors.full_name?.[0]" />
      <label class="flex w-fit cursor-pointer items-start gap-2.5 text-sm">
        <input v-model="form.is_active" type="checkbox" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
        <span>Active<span class="block text-slate-600">An inactive one cannot be chosen. Patients who have it keep it.</span></span>
      </label>
      <FieldError :message="message" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save' }}</button>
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

/** Adds or edits a surgery, or one of its GPs. */
const props = defineProps({
  kind: { type: String, required: true },
  // The surgery or GP to edit. Without it, the dialog adds one.
  item: { type: Object, default: null },
  // The surgery of a new GP.
  surgery: { type: Object, default: null },
});
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const isSurgery = props.kind === 'surgery';
const form = reactive({
  ...(isSurgery ? { name: props.item?.name ?? '', email: props.item?.email ?? '' } : { full_name: props.item?.full_name ?? '' }),
  is_active: props.item?.is_active ?? true,
});

function save() {
  if (isSurgery) return props.item ? gpSurgeryService.update(props.item.id, form) : gpSurgeryService.add(form);
  return props.item ? gpSurgeryService.updateGp(props.item.id, form) : gpSurgeryService.addGp(props.surgery.id, form);
}

const { errors, message, loading, submit } = useFormSubmit(async () => {
  await save();
  flash.show(isSurgery ? 'GP surgery saved' : 'GP saved');
  emit('saved');
  dialog.value?.close();
});
</script>
