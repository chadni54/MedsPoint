<template>
  <StockForm v-slot="{ errors }" :title="`Adjust stock: ${medicine.label}`" :save="save" @saved="emit('saved', $event)" @close="emit('close')">
    <p class="text-sm text-slate-700">{{ batchName(batch) }}, {{ expiry(batch) }}: Medspoint has {{ seen }} {{ medicine.unit }}.</p>
    <FormInput v-model="form.counted_quantity" :label="`Counted stock (${medicine.unit}) *`" inputmode="numeric" autocomplete="off" maxlength="7" :error="conflict || errors.counted_quantity?.[0]" />
    <FormSelect v-model="form.reason" label="Reason *" :error="errors.reason?.[0]">
      <option value="" disabled>Select reason</option>
      <option v-for="(label, value) in ADJUST_REASONS" :key="value" :value="value">{{ label }}</option>
    </FormSelect>
    <FormInput v-model="form.note" :label="form.reason === 'other' ? 'Note *' : 'Note'" autocomplete="off" maxlength="500" hint="Do not write patient names here." :error="errors.note?.[0]" />
  </StockForm>
</template>

<script setup>
import { reactive, ref } from 'vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import StockForm from '@/modules/inventory/components/StockForm.vue';
import { ADJUST_REASONS, batchName, expiry } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { newUuid } from '@/utils/uuid';

const props = defineProps({ medicine: { type: Object, required: true }, batch: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

// The number this person saw. The server refuses if an order took stock since then.
const seen = ref(props.batch.quantity);
const conflict = ref('');
const form = reactive({ counted_quantity: String(seen.value), reason: '', note: '', request_id: newUuid() });

async function save() {
  conflict.value = '';
  try {
    return await inventoryService.adjust(props.medicine.id, { ...form, batch_id: props.batch.id, seen_quantity: seen.value });
  } catch (error) {
    if (error.code !== 'STOCK_CHANGED') throw error;
    seen.value = error.errors.quantity;
    conflict.value = error.message;
    return null;
  }
}
</script>
