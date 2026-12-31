<template>
  <!-- Sticky, so that it is also seen after an action far down a long list. -->
  <div role="status" class="sticky top-4 z-10">
    <div v-if="flash.message" class="mb-6 flex gap-2 rounded-lg bg-blue-700 px-4 py-3 text-white">
      <CheckIcon class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
      <div>
        <p class="font-semibold">{{ flash.message.title }}</p>
        <p v-if="flash.message.text" class="text-sm">{{ flash.message.text }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { CheckIcon } from '@heroicons/vue/20/solid';
import { useFlashStore } from '@/stores/flash';

const flash = useFlashStore();
</script>
