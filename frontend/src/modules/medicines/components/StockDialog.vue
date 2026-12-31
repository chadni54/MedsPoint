<template>
  <BaseDialog ref="dialog" :title="`Stock of ${name}`" @close="emit('close')">
    <form class="mt-4 space-y-4" novalidate @submit.prevent="submit">
      <p class="text-sm text-slate-700">Medspoint has {{ seen }} {{ medicine.unit }}. Dispensing an order takes its quantity from this number.</p>
      <FormInput v-model="quantity" :label="`New stock (${medicine.unit}) *`" inputmode="numeric" autocomplete="off" maxlength="7" :error="fieldError" />
      <FieldError :message="message" />
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { computed, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { medicineService } from '@/modules/medicines/services/medicineService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ medicine: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const name = `${props.medicine.name} ${props.medicine.strength}`.trim();
// The number this person saw. The server refuses if an order took stock since then.
const seen = ref(props.medicine.stock_quantity);
const quantity = ref(String(seen.value));
const conflict = ref('');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  conflict.value = '';
  try {
    await medicineService.changeStock(props.medicine.id, quantity.value, seen.value);
  } catch (error) {
    if (error.code !== 'STOCK_CHANGED') throw error;
    seen.value = error.errors.stock_quantity;
    conflict.value = error.message;
    emit('saved');
    return;
  }
  flash.show(`Stock of ${name} saved`);
  emit('saved');
  dialog.value?.close();
});
const fieldError = computed(() => conflict.value || errors.value.stock_quantity?.[0] || '');
</script>
