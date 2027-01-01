<template>
  <span class="whitespace-nowrap">{{ formatDate(delivery.delivery_date) }}</span>
  <span v-if="delivery.has_passed" class="flex items-center gap-1 text-xs font-medium whitespace-nowrap text-red-800">
    <ExclamationTriangleIcon class="h-3.5 w-3.5" aria-hidden="true" />Date passed
  </span>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { formatDate } from '@/utils/format';

defineProps({ delivery: { type: Object, required: true } });
</script>
