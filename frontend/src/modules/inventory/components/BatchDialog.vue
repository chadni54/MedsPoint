<template>
  <StockForm v-slot="{ errors }" :title="`Correct batch: ${medicine.label}`" :save="save" @saved="emit('saved', $event)" @close="emit('close')">
    <p class="text-sm text-slate-700">For a typing mistake. The history keeps the old number and date.</p>
    <FormInput v-model="form.batch_number" label="Batch number *" autocomplete="off" maxlength="50" :error="errors.batch_number?.[0]" />
    <FormInput v-model="form.expires_on" label="Expiry date *" type="date" hint="Only a month on the pack? Use its last day." :error="errors.expires_on?.[0]" />
  </StockForm>
</template>

<script setup>
import { reactive } from 'vue';
import FormInput from '@/components/ui/FormInput.vue';
import StockForm from '@/modules/inventory/components/StockForm.vue';
import { inventoryService } from '@/modules/inventory/services/inventoryService';

const props = defineProps({ medicine: { type: Object, required: true }, batch: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const form = reactive({ batch_number: props.batch.batch_number, expires_on: props.batch.expires_on ?? '' });
const save = () => inventoryService.correctBatch(props.medicine.id, props.batch.id, form);
</script>
