<template>
  <div role="alert" class="flex items-start gap-2 rounded-lg border-2 border-red-800 bg-white px-4 py-3 text-sm text-red-800">
    <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 font-medium"><slot /></div>
  </div>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
</script>
