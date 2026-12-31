<template>
  <p v-if="message" role="alert" class="mt-1.5 flex items-start gap-1 text-sm font-medium text-red-800">
    <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    {{ message }}
  </p>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';

defineProps({ message: { type: String, default: '' } });
</script>
