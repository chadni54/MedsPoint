<template>
  <StockForm v-slot="{ errors }" :title="`Stock in: ${medicine.label}`" :save="save" @saved="emit('saved', $event)" @close="emit('close')">
    <div v-if="hasPacks">
      <div class="grid grid-cols-2 gap-4">
        <FormInput v-model="packs" :label="`Packs of ${medicine.pack_size}`" inputmode="numeric" autocomplete="off" maxlength="7" :invalid="Boolean(errors.quantity)" />
        <FormInput v-model="loose" :label="`Loose ${medicine.unit}`" inputmode="numeric" autocomplete="off" maxlength="7" :invalid="Boolean(errors.quantity)" />
      </div>
      <p class="mt-1.5 text-sm text-slate-600" role="status">Total: {{ total ?? '—' }} {{ medicine.unit }}</p>
      <FieldError :message="errors.quantity?.[0]" />
    </div>
    <FormInput v-else v-model="loose" :label="`Quantity (${medicine.unit}) *`" inputmode="numeric" autocomplete="off" maxlength="7" :error="errors.quantity?.[0]" />
    <div class="grid gap-4 sm:grid-cols-2">
      <FormInput v-model="form.batch_number" label="Batch number *" autocomplete="off" maxlength="50" :error="errors.batch_number?.[0]" />
      <FormInput v-model="form.expires_on" label="Expiry date *" type="date" hint="Only a month on the pack? Use its last day." :error="errors.expires_on?.[0]" />
    </div>
    <FormInput v-model="form.reference" label="Supplier or delivery note" autocomplete="off" maxlength="60" :error="errors.reference?.[0]" />
    <FormInput v-model="form.note" label="Note" autocomplete="off" maxlength="500" hint="Do not write patient names here." :error="errors.note?.[0]" />
  </StockForm>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import StockForm from '@/modules/inventory/components/StockForm.vue';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { newUuid } from '@/utils/uuid';

const props = defineProps({ medicine: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const hasPacks = props.medicine.pack_size > 1;
const packs = ref('');
const loose = ref('');
// One ID for this dialog, so that saving again after a lost connection adds the stock once.
const form = reactive({ batch_number: '', expires_on: '', reference: '', note: '', request_id: newUuid() });

/** Null while something else than whole numbers is typed. The server then explains it. */
const total = computed(() => {
  const numbers = [packs.value, loose.value].map((text) => text.trim());
  if (numbers.every((text) => text === '') || numbers.some((text) => !/^\d*$/.test(text))) return null;
  return Number(numbers[0]) * (props.medicine.pack_size ?? 1) + Number(numbers[1]);
});

const save = () => inventoryService.stockIn(props.medicine.id, { ...form, quantity: total.value });
</script>
