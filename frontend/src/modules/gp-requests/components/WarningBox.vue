<template>
  <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-red-800 bg-red-50 px-4 py-3 text-sm">
    <div class="flex items-start gap-2">
      <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0 text-red-800" aria-hidden="true" />
      <div>
        <p class="font-semibold text-red-800">{{ title }}</p>
        <p class="mt-0.5"><slot /></p>
      </div>
    </div>
    <slot name="action" />
  </div>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';

defineProps({ title: { type: String, required: true } });
</script>
