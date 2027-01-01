<template>
  <div role="radiogroup" aria-labelledby="count-from">
    <p id="count-from" class="text-sm font-semibold text-slate-800">Count the medicine days from *</p>
    <div class="mt-2 flex flex-wrap gap-x-10 gap-y-3">
      <label v-for="(choice, value) in COUNT_FROM" :key="value" class="flex items-start gap-2.5 text-sm" :class="isOff(value) ? 'text-slate-500' : 'cursor-pointer'">
        <input v-model="model" type="radio" name="count_from" :value="value" :disabled="isOff(value)" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
        <!-- The Deliveries module switches it on: without a delivery the reminder would wait for ever. -->
        <span>{{ choice.label }}<span class="block text-slate-600">{{ isOff(value) ? 'Available when Medspoint records deliveries' : choice.hint }}</span></span>
      </label>
    </div>
    <FieldError :message="error" />
  </div>
</template>

<script setup>
import FieldError from '@/components/ui/FieldError.vue';
import { COUNT_FROM } from '@/modules/reminders/labels';

const props = defineProps({
  canCountFromDelivery: { type: Boolean, default: false },
  error: { type: String, default: '' },
});
const model = defineModel({ type: String, required: true });

const isOff = (value) => value === 'delivery' && !props.canCountFromDelivery;
</script>
