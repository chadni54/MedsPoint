<template>
  <BaseDialog ref="dialog" :title="medicine ? 'Edit medicine' : 'Add medicine'" @close="emit('close')">
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <FormInput v-model="form.name" label="Medicine name *" autocomplete="off" maxlength="150" :error="errors.name?.[0]" />
      <FormInput
        v-model="form.strength"
        label="Strength"
        autocomplete="off"
        maxlength="50"
        placeholder="For example: 20 mg"
        hint="Leave it empty if the medicine has none."
        :error="errors.strength?.[0]"
      />
      <FormSelect v-model="form.unit" label="Unit *" :error="errors.unit?.[0]">
        <option value="" disabled>Select unit</option>
        <option v-for="unit in MEDICINE_UNITS" :key="unit" :value="unit">{{ unit }}</option>
      </FormSelect>
      <FormInput
        v-model="form.pack_size"
        :label="`Pack size${form.unit ? ` (${form.unit})` : ''}`"
        inputmode="numeric"
        autocomplete="off"
        maxlength="5"
        hint="How many are in one pack. Staff can then enter new stock in packs."
        :error="errors.pack_size?.[0]"
      />
      <label class="flex w-fit cursor-pointer items-start gap-2.5 text-sm">
        <input v-model="form.is_active" type="checkbox" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
        <span>Active<span class="block text-slate-600">An inactive one cannot be chosen. Requests that have it keep it.</span></span>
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
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { MEDICINE_UNITS, medicineService } from '@/modules/medicines/services/medicineService';
import { useFlashStore } from '@/stores/flash';

// Without a medicine, the dialog adds one.
const props = defineProps({ medicine: { type: Object, default: null } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const form = reactive({
  name: props.medicine?.name ?? '',
  strength: props.medicine?.strength ?? '',
  unit: props.medicine?.unit ?? '',
  pack_size: String(props.medicine?.pack_size ?? ''),
  is_active: props.medicine?.is_active ?? true,
});

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const payload = { ...form, pack_size: form.pack_size.trim() || null };
  await (props.medicine ? medicineService.update(props.medicine.id, payload) : medicineService.add(payload));
  flash.show('Medicine saved');
  emit('saved');
  dialog.value?.close();
});
</script>
