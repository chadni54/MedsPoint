<template>
  <span class="flex flex-wrap gap-1">
    <span v-for="label in labels" :key="label.text" class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="label.isWarning ? WARNING : GREY">
      <ExclamationTriangleIcon v-if="label.isWarning" class="h-3.5 w-3.5" aria-hidden="true" />{{ label.text }}
    </span>
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { STATUSES } from '@/modules/inventory/labels';

const GREY = 'border-transparent bg-slate-200 text-slate-800';
const WARNING = 'border-red-800 bg-white text-red-800';

const props = defineProps({ medicine: { type: Object, required: true } });
const labels = computed(() =>
  [
    { text: STATUSES[props.medicine.status], isWarning: props.medicine.status === 'low' },
    props.medicine.expired_quantity > 0 && { text: 'Expired stock', isWarning: true },
    props.medicine.expiring_quantity > 0 && { text: 'Expiring soon', isWarning: false },
    !props.medicine.is_active && { text: 'Inactive', isWarning: false },
  ].filter(Boolean),
);
</script>
