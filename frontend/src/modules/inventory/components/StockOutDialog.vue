<template>
  <StockForm v-slot="{ errors }" :title="`Stock out: ${medicine.label}`" :save="save" @saved="emit('saved', $event)" @close="emit('close')">
    <p class="text-sm text-slate-700">For stock that leaves without an order. Dispensing takes its own stock.</p>
    <FormSelect v-model="form.batch_id" label="Batch *" :error="errors.batch_id?.[0]">
      <option value="" disabled>Select batch</option>
      <option v-for="batch in medicine.batches" :key="batch.id" :value="batch.id">{{ batchName(batch) }} · {{ expiry(batch) }} · {{ batch.quantity }} in stock</option>
    </FormSelect>
    <FormInput v-model="form.quantity" :label="`Quantity (${medicine.unit}) *`" inputmode="numeric" autocomplete="off" maxlength="7" :error="errors.quantity?.[0]" />
    <FormSelect v-model="form.reason" label="Reason *" :error="errors.reason?.[0]">
      <option value="" disabled>Select reason</option>
      <option v-for="(label, value) in OUT_REASONS" :key="value" :value="value">{{ label }}</option>
    </FormSelect>
    <FormInput v-model="form.note" :label="form.reason === 'other' ? 'Note *' : 'Note'" autocomplete="off" maxlength="500" hint="Do not write patient names here." :error="errors.note?.[0]" />
  </StockForm>
</template>

<script setup>
import { reactive } from 'vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import StockForm from '@/modules/inventory/components/StockForm.vue';
import { OUT_REASONS, batchName, expiry } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { newUuid } from '@/utils/uuid';

const props = defineProps({
  medicine: { type: Object, required: true },
  // Chosen already when the dialog opens from a batch.
  batch: { type: Object, default: null },
});
const emit = defineEmits(['close', 'saved']);

const form = reactive({
  batch_id: props.batch?.id ?? (props.medicine.batches.length === 1 ? props.medicine.batches[0].id : ''),
  quantity: props.batch?.is_expired ? String(props.batch.quantity) : '',
  reason: props.batch?.is_expired ? 'expired' : '',
  note: '',
  request_id: newUuid(),
});

const save = () => inventoryService.stockOut(props.medicine.id, form);
</script>
