<template>
  <span v-if="batches.length === 0">—</span>
  <ul v-else class="space-y-1">
    <li v-for="batch in batches" :key="batch.batch_number">
      <span class="whitespace-nowrap">{{ batch.batch_number || 'No batch number' }} × {{ batch.quantity }}</span>
      <span class="block whitespace-nowrap text-slate-600">{{ batch.expires_on ? `Expires ${formatDate(batch.expires_on)}` : 'No expiry date' }}</span>
      <span v-if="batch.expires_on && batch.expires_on < endsOn" class="flex items-center gap-1 font-medium text-red-800">
        <ExclamationTriangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" />Expires before the supply ends
      </span>
    </li>
  </ul>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { formatDate } from '@/utils/format';

defineProps({
  // { batch_number, expires_on, quantity }
  batches: { type: Array, required: true },
  // The last day on which the patient takes the medicine.
  endsOn: { type: String, required: true },
});
</script>
