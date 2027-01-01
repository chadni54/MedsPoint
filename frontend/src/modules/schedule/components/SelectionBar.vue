<template>
  <div v-if="selected.length" role="status" class="card flex flex-wrap items-center justify-end gap-3 px-4 py-3 text-sm">
    <p class="mr-auto">
      {{ selected.length }} selected
      <span v-if="hasSeveralDates" class="block font-medium text-red-800">Choose deliveries with the same date.</span>
      <span v-else-if="selected.length > MAX" class="block font-medium text-red-800">Choose {{ MAX }} deliveries or fewer.</span>
    </p>
    <button type="button" class="btn-outline" @click="emit('clear')">Clear selection</button>
    <button type="button" class="btn-primary" :disabled="hasSeveralDates || selected.length > MAX" @click="emit('assign')">Assign rider to {{ deliveriesText(selected.length) }}</button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { deliveriesText } from '@/modules/schedule/labels';

// The same number is in backend/config/schedule.php.
const MAX = 50;

const props = defineProps({ selected: { type: Array, required: true } });
const emit = defineEmits(['clear', 'assign']);

const hasSeveralDates = computed(() => new Set(props.selected.map(({ delivery_date: date }) => date)).size > 1);
</script>
