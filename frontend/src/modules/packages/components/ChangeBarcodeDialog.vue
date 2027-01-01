<template>
  <BaseDialog ref="dialog" :title="`Change the barcode of ${item.package_code}`" @close="emit('close')">
    <form novalidate @submit.prevent="submit">
      <p class="mt-2 mb-4 text-sm text-slate-700">The barcode is now {{ item.barcode }}. Attach the new one, then scan or type its number.</p>
      <!-- A scanner types Enter after the number. Staff check the number before it is saved. -->
      <FormInput v-model="barcode" label="New barcode number *" autocomplete="off" maxlength="50" autofocus :error="errors.barcode?.[0]" @keydown.enter.prevent />
      <FieldError :message="message" />
      <div class="mt-6 flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save barcode' }}</button>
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
import { packageService } from '@/modules/packages/services/packageService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({
  // The package. "package" is a reserved word.
  item: { type: Object, required: true },
});
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const barcode = ref('');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { data } = await packageService.changeBarcode(props.item.id, barcode.value);
  flash.show(data.message);
  emit('saved');
  dialog.value?.close();
});
</script>
