<template>
  <BaseDialog ref="dialog" :title="address ? 'Edit delivery address' : 'Add delivery address'" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">Saved for this patient. You can choose it when you create a delivery.</p>
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <FormInput
        v-model="form.address"
        label="Address *"
        maxlength="250"
        placeholder="House number and street, town"
        :error="errors.address?.[0]"
      />
      <FormInput v-model="form.postcode" label="Postcode *" maxlength="10" placeholder="For example, AB1 2CD" :error="errors.postcode?.[0]" />
      <FormInput v-model="form.label" label="Label" maxlength="40" placeholder="For example, Work or Family" :error="errors.label?.[0]" />
      <!-- The primary address changes only by choosing another one. -->
      <label v-if="!address?.is_primary" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm">
        <input v-model="form.is_primary" type="checkbox" class="h-4.5 w-4.5 accent-brand-600" />
        Make this the primary address
      </label>
      <FieldError :message="message" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save address' }}</button>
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
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({
  patientId: { type: String, required: true },
  // Without it, the dialog adds a new address.
  address: { type: Object, default: null },
});
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const form = reactive({
  address: props.address?.address ?? '',
  postcode: props.address?.postcode ?? '',
  label: props.address?.label ?? '',
  is_primary: props.address?.is_primary ?? false,
});

const { errors, message, loading, submit } = useFormSubmit(async () => {
  if (props.address) {
    await patientService.updateAddress(props.patientId, props.address.id, form);
  } else {
    await patientService.addAddress(props.patientId, form);
  }
  flash.show('Address saved', 'You can see the change in Change history.');
  emit('saved');
  dialog.value?.close();
});
</script>
