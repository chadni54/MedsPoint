<template>
  <StockForm v-slot="{ errors }" :title="`Stock levels: ${medicine.label}`" :save="save" @saved="emit('saved', $event)" @close="emit('close')">
    <FormInput v-model="form.reorder_level" :label="`Reorder level (${medicine.unit})`" inputmode="numeric" autocomplete="off" maxlength="7" hint="Medspoint says when it is time to order." :error="errors.reorder_level?.[0]" />
    <FormInput v-model="form.minimum_stock" :label="`Minimum stock (${medicine.unit})`" inputmode="numeric" autocomplete="off" maxlength="7" hint="A reserve that should never be used up." :error="errors.minimum_stock?.[0]" />
  </StockForm>
</template>

<script setup>
import { reactive } from 'vue';
import FormInput from '@/components/ui/FormInput.vue';
import StockForm from '@/modules/inventory/components/StockForm.vue';
import { inventoryService } from '@/modules/inventory/services/inventoryService';

const props = defineProps({ medicine: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const form = reactive({
  minimum_stock: String(props.medicine.minimum_stock ?? ''),
  reorder_level: String(props.medicine.reorder_level ?? ''),
});
const save = () =>
  inventoryService.saveLevels(props.medicine.id, {
    minimum_stock: form.minimum_stock.trim() || null,
    reorder_level: form.reorder_level.trim() || null,
  });
</script>
